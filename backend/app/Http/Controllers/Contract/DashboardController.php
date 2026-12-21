<?php

namespace App\Http\Controllers\Contract;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\Asset;
use App\Models\Kiosk;
use App\Models\Payment;
use App\Models\Preset;
use App\Models\Session;
use Carbon\Carbon;
use Carbon\CarbonTimeZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use MongoDB\BSON\UTCDateTime;

class DashboardController extends Controller
{
    private const TIMEZONE = 'Asia/Jakarta';

    private const COLORS = ['#8E8AE0', '#ABA7FF', '#605A7D', '#8E8AE0'];

    /**
     * Field sesi yang dibutuhkan daftar/summary.
     *
     * `photos`, `decoration_data`, `preset_snapshot`, dan `final_image_url`
     * sengaja tidak diambil: isinya bisa base64 puluhan KB per foto sehingga
     * dokumen sesi jadi ratusan KB dan endpoint list ikut lambat.
     *
     * @var list<string>
     */
    private const SESSION_LIST_FIELDS = [
        '_id',
        'session_number',
        'kiosk_id',
        'preset_id',
        'payment_id',
        'customer_name',
        'status',
        'amount_idr',
        'download_count',
        'created_at',
        'booth_release_pending_at',
        'booth_released_at',
    ];

    public function syncPhotos(Request $request, string $id): JsonResponse
    {
        $session = str_starts_with($id, 'SES-') ? $this->findByCode($id) : Session::where('_id', $id)->first();

        if (! $session) {
            abort(404);
        }

        if (! $request->user()->canAccessKiosk((string) $session->kiosk_id)) {
            return $this->forbidden();
        }

        $maxPhotos = (int) ($session->preset_snapshot['photo_count'] ?? 20);

        $data = $request->validate([
            'photos' => ['required', 'array', 'min:1', "max:{$maxPhotos}"],
            'photos.*.cloudinary_id' => ['required', 'string', 'max:255'],
            'photos.*.url' => ['required', 'url'],
            'photos.*.thumbnail_url' => ['sometimes', 'nullable', 'url'],
            'preset' => ['sometimes', 'nullable', 'string'],
            'themeId' => ['sometimes', 'nullable', 'string'],
            'frameColor' => ['sometimes', 'nullable', 'string'],
        ]);

        Cache::put('session:'.$id, $data, now()->addHours(6));

        return response()->json([
            'status' => 'success',
            'data' => ['id' => $id, 'photos' => count($data['photos'])],
        ]);
    }

    public function sessionPhotos(Request $request, string $id): JsonResponse
    {
        $session = str_starts_with($id, 'SES-') ? $this->findByCode($id) : Session::where('_id', $id)->first();

        if (! $session) {
            abort(404);
        }

        if (! $request->user()->canAccessKiosk((string) $session->kiosk_id)) {
            return $this->forbidden();
        }

        $data = Cache::get('session:'.$id, []);

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $id,
                'photos' => $data['photos'] ?? [],
                'frameColor' => $data['frameColor'] ?? null,
            ],
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        $range = $request->input('range');
        $range = in_array($range, ['Harian', 'Mingguan', 'Bulanan'], true) ? $range : 'Harian';

        if ($forbidden = $this->forbiddenKiosk($request)) {
            return $forbidden;
        }

        $kioskId = $this->kioskIdFor($request);
        $tz = new CarbonTimeZone(self::TIMEZONE);
        $now = Carbon::now($tz);

        $today = $this->totals($now->copy()->startOfDay()->utc(), $now->copy()->utc(), $kioskId);
        $yesterday = $this->totals($now->copy()->subDay()->startOfDay()->utc(), $now->copy()->subDay()->utc(), $kioskId);
        $week = $this->totals($now->copy()->startOfWeek()->utc(), $now->copy()->utc(), $kioskId);
        $lastWeek = $this->totals($now->copy()->subWeek()->startOfWeek()->utc(), $now->copy()->subWeek()->utc(), $kioskId);
        $month = $this->totals($now->copy()->startOfMonth()->utc(), $now->copy()->utc(), $kioskId);
        $lastMonth = $this->totals($now->copy()->subMonth()->startOfMonth()->utc(), $now->copy()->subMonth()->utc(), $kioskId);

        $recentSessions = Session::query()
            ->select(self::SESSION_LIST_FIELDS)
            ->when($kioskId !== null, fn ($q) => $q->where('kiosk_id', $kioskId))
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();
        $recentRelations = $this->loadRelations($recentSessions);
        $recent = $recentSessions
            ->map(fn (Session $session): array => $this->mapSession(
                $session,
                $recentRelations['presets'],
                $recentRelations['bySessionId'],
                $recentRelations['byPaymentId'],
            ))
            ->values()
            ->all();

        return response()->json([
            'status' => 'success',
            'message' => 'Data dashboard berhasil dimuat',
            'data' => [
                'summary' => [
                    'today' => $this->summaryItem($today, $yesterday, 'comparison_yesterday_pct'),
                    'this_week' => $this->summaryItem($week, $lastWeek, 'comparison_last_week_pct'),
                    'this_month' => $this->summaryItem($month, $lastMonth, 'comparison_last_month_pct'),
                ],
                'chart' => $this->chart($range, $now, $kioskId),
                'top_presets' => $this->topPresets($now->copy()->startOfMonth()->utc(), $now->copy()->utc(), $kioskId),
                'kiosk_telemetry' => $this->telemetry(Kiosk::forAdmin($request->user())),
                'recent_sessions' => $recent,
            ],
        ]);
    }

    public function sessions(Request $request): JsonResponse
    {
        if ($forbidden = $this->forbiddenKiosk($request)) {
            return $forbidden;
        }

        $query = Session::query();

        if ($kioskId = $this->kioskIdFor($request)) {
            $query->where('kiosk_id', $kioskId);
        }

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('_id', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('session_number', 'like', "%{$search}%");
            });
        }

        $status = $request->input('status', 'Semua');

        // "Lunas" ditentukan oleh payment (status PAID), bukan status sesi.
        if ($status === 'Lunas') {
            $paidSessionIds = Payment::where('status', 'PAID')
                ->when($kioskId !== null, fn ($q) => $q->where('kiosk_id', $kioskId))
                ->pluck('session_id')
                ->map(fn ($id): string => (string) $id)
                ->unique()
                ->values()
                ->all();

            $query->whereIn('_id', $paidSessionIds);
        } else {
            $statusQuery = match ($status) {
                'Kedaluwarsa' => fn ($q) => $q->where('status', 'EXPIRED'),
                'Proses' => fn ($q) => $q->whereIn('status', ['PENDING', 'ACTIVE', 'CAPTURING', 'DECORATING']),
                'Dibatalkan' => fn ($q) => $q->where('status', 'CANCELLED'),
                default => fn ($q) => $q->where('status', '!=', 'CANCELLED'),
            };
            $statusQuery($query);
        }

        $tz = new CarbonTimeZone(self::TIMEZONE);
        $from = $request->input('from');
        if (is_string($from) && $from !== '') {
            $query->where('created_at', '>=', new UTCDateTime(Carbon::createFromFormat('Y-m-d', $from, $tz)->startOfDay()->utc()->getTimestampMs()));
        }
        $to = $request->input('to');
        if (is_string($to) && $to !== '') {
            $query->where('created_at', '<=', new UTCDateTime(Carbon::createFromFormat('Y-m-d', $to, $tz)->endOfDay()->utc()->getTimestampMs()));
        }

        $sortBy = $request->input('sort_by');
        $sortBy = in_array($sortBy, ['created_at', 'amount_idr', 'session_number'], true) ? $sortBy : 'created_at';
        $sortOrder = $request->input('sort_order') === 'asc' ? 'asc' : 'desc';
        $page = max(1, (int) $request->input('page', 1));
        $limit = min(100, max(1, (int) $request->input('limit', 10)));

        $total = $query->count();
        $pageSessions = $query->select(self::SESSION_LIST_FIELDS)
            ->orderBy($sortBy, $sortOrder)
            ->skip(($page - 1) * $limit)
            ->take($limit)
            ->get();
        $relations = $this->loadRelations($pageSessions);
        $items = $pageSessions
            ->map(fn (Session $session): array => $this->mapSession(
                $session,
                $relations['presets'],
                $relations['bySessionId'],
                $relations['byPaymentId'],
            ))
            ->values()
            ->all();

        return response()->json([
            'status' => 'success',
            'data' => $items,
            'meta' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'total_pages' => (int) ceil($total / $limit),
                'has_next_page' => ($page * $limit) < $total,
                'has_prev_page' => $page > 1,
            ],
        ]);
    }

    public function sessionDetail(string $id, Request $request): JsonResponse
    {
        if ($forbidden = $this->forbiddenKiosk($request)) {
            return $forbidden;
        }

        $kioskId = $this->kioskIdFor($request);
        $session = str_starts_with($id, 'SES-')
            ? $this->findByCode($id, $kioskId)
            : Session::where('_id', $id)->first();

        if (! $session) {
            abort(404);
        }

        if (! $request->user()->canAccessKiosk($session->kiosk_id ? (string) $session->kiosk_id : null)) {
            return $this->forbidden();
        }

        $preset = $session->preset_id ? Preset::where('_id', $session->preset_id)->first() : null;
        $payment = $session->payment_id ? Payment::where('_id', $session->payment_id)->first() : null;
        $payment ??= Payment::where('session_id', (string) $session->_id)->first();
        $qr = $payment?->qrInfo();
        $photos = collect($session->photos ?? [])->map(fn (array $photo, int $index): array => [
            'id' => (string) ($photo['id'] ?? $index + 1),
            'pose_index' => (int) ($photo['pose_index'] ?? $index + 1),
            'raw_photo_url' => $photo['url'] ?? '',
            'thumbnail_url' => $photo['thumbnail_url'] ?? ($photo['url'] ?? ''),
        ])->values()->all();

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $this->sessionCode($session),
                'customer_name' => $session->customer_name ?? '-',
                'status' => $session->status,
                'status_label' => $this->statusLabel($session->status, $payment?->status),
                // Sesi yang masih menahan bilik → dashboard bisa lepas paksa (AB-79).
                'booth_held' => (bool) ($session->booth_release_pending_at && ! $session->booth_released_at),
                'preset_snapshot' => $preset ? [
                    'id' => (string) $preset->_id,
                    'name' => $preset->name,
                    'category' => $preset->layout['category'] ?? 'Photostrip',
                ] : null,
                'pricing' => [
                    'amount' => (int) ($payment?->amount_idr ?? $session->amount_idr ?? 0),
                    'amount_formatted' => $this->rupiah((int) ($payment?->amount_idr ?? $session->amount_idr ?? 0)),
                ],
                'payment' => $payment ? [
                    'method' => $payment->method,
                    'status' => $payment->status,
                    'paid_at' => $payment->paid_at?->toIso8601String(),
                    'invoice_ref' => $payment->invoice_ref,
                    'order_id' => $payment->midtrans_order_id,
                    'amount_idr' => (int) $payment->amount_idr,
                    'expired_at' => $payment->expired_at?->toIso8601String(),
                    // QR bayar + link QRIS (dari payload Midtrans) supaya operator
                    // bisa menampilkan dan menyalinnya dari dashboard.
                    'qr_url' => $qr['qr_url'] ?? null,
                    'qr_url_v2' => $qr['qr_url_v2'] ?? null,
                    'qr_string' => $qr['qr_string'] ?? null,
                ] : null,
                'print_job' => [
                    'status' => $session->status === 'DONE' ? 'Tercetak' : 'Menunggu',
                    'copies' => (int) ($session->print_copies ?? 2),
                ],
                'photos' => $photos,
                'decoration' => $session->decoration_data ?? [],
                'tokens' => [
                    'decoration_token' => $session->share_token,
                    'decoration_url' => '/editor?token='.$session->share_token,
                    'share_token' => $session->share_token,
                    'share_download_url' => '/share/'.$session->share_token,
                    'share_expires_at' => $session->share_link_expires_at?->toIso8601String(),
                ],
            ],
        ]);
    }

    public function presets(Request $request): JsonResponse
    {
        $data = Preset::query()
            ->visibleForKiosk($this->kioskIdFor($request))
            ->orderBy('sort_order')
            ->get()->map(function (Preset $preset): array {
                $layout = $preset->layout ?? [];

                return [
                    'id' => (string) $preset->_id,
                    'code' => $preset->slug,
                    'name' => $preset->name,
                    'category' => $layout['category'] ?? 'Photostrip',
                    'description' => $preset->description,
                    'active' => (bool) $preset->is_active,
                    'badge' => $layout['badge'] ?? null,
                    'accent_color' => $layout['accent_color'] ?? '#8E8AE0',
                    'layout_config' => $layout,
                    'pricing_config' => [
                        'session_price' => (int) $preset->price_idr,
                        'print_price_per_copy' => (int) ($layout['print_price_per_copy'] ?? 0),
                        'free_prints_included' => (int) ($layout['free_prints_included'] ?? 0),
                    ],
                    'active_frame_ids' => $layout['active_frame_ids'] ?? [],
                    'active_sticker_ids' => $layout['active_sticker_ids'] ?? [],
                ];
            })->values()->all();

        return response()->json(['status' => 'success', 'data' => $data]);
    }

    public function assets(Request $request): JsonResponse
    {
        $query = Asset::query()
            ->where('admin_user_id', (string) $request->user()->_id)
            ->where('is_active', true);
        $type = $request->input('type');
        if (is_string($type) && $type !== '') {
            $query->where('type', strtoupper($type));
        }

        $assets = $query->orderBy('sort_order')->get();
        $map = function (Asset $asset): array {
            return [
                'id' => (string) $asset->_id,
                'name' => $asset->name,
                'type' => strtolower($asset->type),
                'url' => $asset->url,
                'thumbnail_url' => $asset->thumbnail_url,
                'tags' => $asset->tags ?? [],
                'meta' => $asset->meta ?? [],
                'layout' => $asset->layout ?? 'single',
            ];
        };

        return response()->json([
            'status' => 'success',
            'data' => [
                'frames' => $assets->where('type', 'FRAME')->map($map)->values()->all(),
                'stickers' => $assets->where('type', 'STICKER')->map($map)->values()->all(),
            ],
        ]);
    }

    public function booth(Request $request): JsonResponse
    {
        if ($forbidden = $this->forbiddenKiosk($request)) {
            return $forbidden;
        }

        $kiosk = Kiosk::forAdmin($request->user());

        if (! $kiosk) {
            return response()->json([
                'error' => ['code' => 'KIOSK_NOT_FOUND', 'message' => 'Kiosk belum terdaftar.'],
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->telemetry($kiosk),
        ]);
    }

    public function updateBooth(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'location' => ['required', 'string', 'max:160'],
            'screen_timeout_seconds' => ['required', 'integer', 'min:30', 'max:600'],
        ]);

        if ($forbidden = $this->forbiddenKiosk($request)) {
            return $forbidden;
        }

        $kiosk = Kiosk::forAdmin($request->user());

        if (! $kiosk) {
            return response()->json([
                'error' => ['code' => 'KIOSK_NOT_FOUND', 'message' => 'Kiosk belum terdaftar.'],
            ], 404);
        }

        Kiosk::where('_id', (string) $kiosk->_id)->update([
            'name' => $data['name'],
            'location' => $data['location'],
            'screen_timeout_seconds' => $data['screen_timeout_seconds'],
        ]);

        return $this->booth($request);
    }

    private function kioskIdFor(Request $request): ?string
    {
        /** @var AdminUser $admin */
        $admin = $request->user();

        return $admin->scopedKioskId();
    }

    private function forbiddenKiosk(Request $request): ?JsonResponse
    {
        /** @var AdminUser $admin */
        $admin = $request->user();
        $requested = $request->input('kiosk_id');

        if ($requested && ! $admin->canAccessKiosk((string) $requested)) {
            return $this->forbidden();
        }

        return null;
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => 'FORBIDDEN',
                'message' => 'Akses ke kiosk lain tidak diizinkan.',
            ],
        ], 403);
    }

    private function kioskMatch(?string $kioskId): array
    {
        return $kioskId !== null ? ['kiosk_id' => $kioskId] : [];
    }

    private function totals(Carbon $fromUtc, Carbon $toUtc, ?string $kioskId): array
    {
        $from = new UTCDateTime($fromUtc->getTimestampMs());
        $to = new UTCDateTime($toUtc->getTimestampMs());

        $session = collect(Session::raw(fn ($collection) => $collection->aggregate([
            ['$match' => array_merge(['created_at' => ['$gte' => $from, '$lte' => $to]], $this->kioskMatch($kioskId))],
            ['$group' => [
                '_id' => null,
                'sessions' => ['$sum' => 1],
                'done' => ['$sum' => ['$cond' => [['$eq' => ['$status', 'DONE']], 1, 0]]],
            ]],
        ])))->first();

        // "Lunas" = sesi yang pembayarannya benar-benar PAID (bukan hanya status sesi).
        // Pakai query biasa (bukan agregat mentah) supaya _id string tetap cocok.
        $paidPayments = Payment::query()
            ->where('status', 'PAID')
            ->where('paid_at', '>=', $fromUtc)
            ->where('paid_at', '<=', $toUtc)
            ->when($kioskId !== null, fn ($q) => $q->where('kiosk_id', $kioskId))
            ->get(['session_id', 'amount_idr']);

        // Revenue = seluruh payment PAID pada periode ini (tidak diubah semantik).
        $revenue = (int) $paidPayments->sum('amount_idr');
        $paidSessionIds = $paidPayments
            ->pluck('session_id')
            ->map(fn ($id): string => (string) $id)
            ->unique()
            ->values()
            ->all();

        // Sesi lunas = sesi dibuat pada rentang ini yang punya payment PAID.
        $lunasCount = $paidSessionIds === [] ? 0 : Session::query()
            ->whereIn('_id', $paidSessionIds)
            ->where('created_at', '>=', $fromUtc)
            ->where('created_at', '<=', $toUtc)
            ->when($kioskId !== null, fn ($q) => $q->where('kiosk_id', $kioskId))
            ->count();

        return [
            'sessions' => $lunasCount,
            'total_sessions' => $session ? (int) $session['sessions'] : 0,
            'done' => $session ? (int) $session['done'] : 0,
            'revenue' => $revenue,
        ];
    }

    private function summaryItem(array $current, array $previous, string $comparisonKey): array
    {
        $pct = $this->percentageChange($current['revenue'], $previous['revenue']);

        return [
            'revenue' => $current['revenue'],
            'revenue_formatted' => $this->rupiah($current['revenue']),
            // Sesi lunas (payment PAID) — dasar untuk KPI "Total Sesi Foto".
            'sessions' => $current['sessions'],
            // Semua sesi yang dibuat pada periode ini, lunas atau tidak.
            'total_sessions' => $current['total_sessions'],
            'prints' => $current['done'],
            'downloads' => $current['done'],
            'comparison_yesterday_pct' => $pct,
            $comparisonKey => $pct,
        ];
    }

    private function chart(string $range, Carbon $now, ?string $kioskId): array
    {
        $granularity = match ($range) {
            'Mingguan' => 'daily',
            'Bulanan' => 'monthly',
            default => 'hourly',
        };

        $from = match ($granularity) {
            'daily' => $now->copy()->subDays(6)->startOfDay()->utc(),
            'monthly' => $now->copy()->subDays(29)->startOfDay()->utc(),
            default => $now->copy()->startOfDay()->utc(),
        };
        $to = $now->copy()->utc();
        $format = $granularity === 'hourly' ? '%H:00' : '%Y-%m-%d';

        $fromMs = new UTCDateTime($from->getTimestampMs());
        $toMs = new UTCDateTime($to->getTimestampMs());

        $sessionRows = collect(Session::raw(fn ($collection) => $collection->aggregate([
            ['$match' => array_merge(['created_at' => ['$gte' => $fromMs, '$lte' => $toMs]], $this->kioskMatch($kioskId))],
            ['$group' => [
                '_id' => ['$dateToString' => ['format' => $format, 'date' => '$created_at', 'timezone' => self::TIMEZONE]],
                'sessions' => ['$sum' => 1],
            ]],
        ])))->keyBy('_id');

        $paymentRows = collect(Payment::raw(fn ($collection) => $collection->aggregate([
            ['$match' => array_merge(['paid_at' => ['$gte' => $fromMs, '$lte' => $toMs], 'status' => 'PAID'], $this->kioskMatch($kioskId))],
            ['$group' => [
                '_id' => ['$dateToString' => ['format' => $format, 'date' => '$paid_at', 'timezone' => self::TIMEZONE]],
                'revenue' => ['$sum' => '$amount_idr'],
            ]],
        ])))->keyBy('_id');

        $labels = $this->labels($granularity, $from, $now);
        $series = $labels->map(function (string $label) use ($sessionRows, $paymentRows): array {
            $sessionRow = $sessionRows->get($label);
            $paymentRow = $paymentRows->get($label);
            $display = str_contains($label, '-')
                ? Carbon::createFromFormat('Y-m-d', $label)->format('d M')
                : $label;

            return [
                'label' => $display,
                'sessions' => $sessionRow ? (int) $sessionRow['sessions'] : 0,
                'revenue' => $paymentRow ? (int) $paymentRow['revenue'] : 0,
            ];
        })->values()->all();

        $peak = collect(Session::raw(fn ($collection) => $collection->aggregate([
            ['$match' => array_merge(['created_at' => ['$gte' => $fromMs, '$lte' => $toMs]], $this->kioskMatch($kioskId))],
            ['$group' => [
                '_id' => ['$hour' => ['date' => '$created_at', 'timezone' => self::TIMEZONE]],
                'sessions' => ['$sum' => 1],
            ]],
            ['$sort' => ['sessions' => -1]],
            ['$limit' => 1],
        ])))->first();

        return [
            'range' => $range,
            'metric' => 'sessions',
            'labels' => collect($series)->pluck('label')->all(),
            'series' => $series,
            'trend_summary' => [
                'peak_hour' => $peak ? sprintf('%02d:00', (int) $peak['_id']) : '-',
                'peak_sessions' => $peak ? (int) $peak['sessions'] : 0,
                'total_range_sessions' => collect($series)->sum('sessions'),
                'total_range_revenue' => collect($series)->sum('revenue'),
            ],
        ];
    }

    private function labels(string $granularity, Carbon $fromUtc, Carbon $now): Collection
    {
        if ($granularity === 'hourly') {
            return collect(range(0, 23))->map(fn (int $hour): string => sprintf('%02d:00', $hour));
        }

        $tz = new CarbonTimeZone(self::TIMEZONE);
        $current = $fromUtc->copy()->setTimezone($tz)->startOfDay();
        $end = $now->copy()->endOfDay();
        $labels = collect();

        while ($current->lte($end)) {
            $labels->push($current->format('Y-m-d'));
            $current->addDay();
        }

        return $labels;
    }

    private function topPresets(Carbon $fromUtc, Carbon $toUtc, ?string $kioskId): array
    {
        $from = new UTCDateTime($fromUtc->getTimestampMs());
        $to = new UTCDateTime($toUtc->getTimestampMs());

        $rows = collect(Session::raw(fn ($collection) => $collection->aggregate([
            ['$match' => array_merge(['created_at' => ['$gte' => $from, '$lte' => $to]], $this->kioskMatch($kioskId))],
            ['$group' => [
                '_id' => '$preset_id',
                'count' => ['$sum' => 1],
                'revenue' => ['$sum' => '$amount_idr'],
            ]],
            ['$sort' => ['count' => -1]],
            ['$limit' => 4],
        ])));

        $totalQuery = Session::where('created_at', '>=', $from)->where('created_at', '<=', $to);

        if ($kioskId !== null) {
            $totalQuery->where('kiosk_id', $kioskId);
        }

        $total = $totalQuery->count();
        $ids = $rows->pluck('_id')->filter()->map(fn ($id): string => (string) $id)->values()->all();
        $presets = Preset::whereIn('_id', $ids)->get()->keyBy(fn (Preset $preset): string => (string) $preset->_id);

        return $rows->map(function (Session $row, int $index) use ($presets, $total): array {
            $preset = $presets->get((string) $row['_id']);
            $layout = $preset?->layout ?? [];
            $revenue = (int) $row['revenue'];

            return [
                'id' => (string) $row['_id'],
                'name' => $preset?->name ?? '(Preset dihapus)',
                'category' => $layout['category'] ?? 'Photostrip',
                'count' => (int) $row['count'],
                'percentage' => $total > 0 ? round(((int) $row['count'] / $total) * 100, 1) : 0.0,
                'revenue' => $revenue,
                'revenue_formatted' => $this->rupiah($revenue),
                'color' => self::COLORS[$index % count(self::COLORS)],
            ];
        })->values()->all();
    }

    private function telemetry(?Kiosk $kiosk): array
    {
        $info = $kiosk?->hardware_info ?? [];
        $online = $kiosk?->status === 'ONLINE';
        $camera = $info['camera'] ?? [];
        $printer = $info['printer'] ?? [];
        $payment = $info['payment'] ?? [];
        $paperRemaining = (int) ($printer['paper_remaining'] ?? 0);
        $paperCapacity = (int) ($printer['paper_capacity'] ?? 700);

        return [
            'booth_id' => $kiosk ? (string) $kiosk->_id : '',
            'booth_name' => $kiosk?->name ?? 'AngkasaBooth',
            'location' => $kiosk?->location ?? '-',
            'is_online' => $online,
            'last_ping_at' => $kiosk?->last_ping_at?->toIso8601String(),
            'hardware' => [
                'camera' => [
                    'status' => $camera['status'] ?? ($online ? 'Optimal' : 'Standby'),
                    'name' => $camera['name'] ?? 'KameraBooth',
                    'fps' => (int) ($camera['fps'] ?? 30),
                    'resolution' => $camera['resolution'] ?? '1080p',
                    'temperature_celsius' => (float) ($camera['temperature_celsius'] ?? 0),
                ],
                'printer' => [
                    'status' => $printer['status'] ?? ($online ? 'Siap Cetak' : 'Offline'),
                    'name' => $printer['name'] ?? 'DNP DS-RX1HS',
                    'paper_remaining' => $paperRemaining,
                    'total_capacity' => $paperCapacity,
                    'paper_percentage' => $paperCapacity > 0 ? round($paperRemaining / $paperCapacity * 100, 1) : 0.0,
                    'ribbon_status' => $printer['ribbon_status'] ?? 'OK',
                ],
                'payment' => [
                    'status' => $payment['status'] ?? ($online ? 'Aktif Terhubung' : 'Offline'),
                    'gateway' => $payment['gateway'] ?? 'QRIS Midtrans',
                    'ping_ms' => (int) ($payment['ping_ms'] ?? 0),
                    'qris_active' => (bool) ($payment['qris_active'] ?? $online),
                ],
            ],
            'screen_timeout_seconds' => (int) ($kiosk?->screen_timeout_seconds ?? $info['screen_timeout_seconds'] ?? 120),
        ];
    }

    /**
     * Muat preset & payment untuk sekumpulan sesi dalam 2 query (bukan N+1).
     *
     * @param  Collection<int, Session>  $sessions
     * @return array{presets: Collection<string, Preset>, bySessionId: Collection<string, Payment>, byPaymentId: Collection<string, Payment>}
     */
    private function loadRelations(Collection $sessions): array
    {
        $presetIds = $sessions->pluck('preset_id')->filter()->map(fn ($id): string => (string) $id)->unique()->values()->all();
        $sessionIds = $sessions->map(fn (Session $s): string => (string) $s->_id)->all();
        $paymentIds = $sessions->pluck('payment_id')->filter()->map(fn ($id): string => (string) $id)->unique()->values()->all();

        $presets = $presetIds
            ? Preset::whereIn('_id', $presetIds)->get()->keyBy(fn (Preset $preset): string => (string) $preset->_id)
            : collect();

        // Dua peta terpisah: session_id → payment, dan payment _id → payment.
        // Kalau digabung, _id payment bisa menimpa kunci session_id yang lain.
        $bySessionId = $sessionIds
            ? Payment::whereIn('session_id', $sessionIds)->get()->keyBy(fn (Payment $p): string => (string) $p->session_id)
            : collect();

        $byPaymentId = $paymentIds
            ? Payment::whereIn('_id', $paymentIds)->get()->keyBy(fn (Payment $p): string => (string) $p->_id)
            : collect();

        return [
            'presets' => $presets,
            'bySessionId' => $bySessionId,
            'byPaymentId' => $byPaymentId,
        ];
    }

    /**
     * @param  Collection<string, Preset>  $presets
     * @param  Collection<string, Payment>  $bySessionId
     * @param  Collection<string, Payment>  $byPaymentId
     */
    private function mapSession(Session $session, Collection $presets, Collection $bySessionId, Collection $byPaymentId): array
    {
        $preset = $session->preset_id ? $presets->get((string) $session->preset_id) : null;
        $payment = $session->payment_id
            ? $byPaymentId->get((string) $session->payment_id)
            : $bySessionId->get((string) $session->_id);
        $createdAt = $session->created_at?->copy()->setTimezone(new CarbonTimeZone(self::TIMEZONE));

        return [
            'id' => $this->sessionCode($session),
            '_id' => (string) $session->_id,
            'booth_id' => $session->kiosk_id,
            'customer_name' => $session->customer_name ?? '-',
            'preset' => [
                'id' => $preset ? (string) $preset->_id : null,
                'name' => $preset?->name ?? '-',
                'category' => ($preset?->layout ?? [])['category'] ?? 'Photostrip',
                'poses' => (int) ($preset?->photo_count ?? 0),
                'prints' => (int) ($preset?->photo_count ?? 0),
            ],
            'created_at_formatted' => $createdAt?->format('d M Y, H:i').' WIB',
            'amount' => (int) ($payment?->amount_idr ?? $session->amount_idr ?? 0),
            'payment' => [
                'method' => $payment?->method ?? '-',
                'status' => $payment?->status ?? '-',
                'paid_at' => $payment?->paid_at?->toIso8601String(),
            ],
            'status' => $session->status,
            'status_label' => $this->statusLabel($session->status, $payment?->status),
            // Sesi yang masih menahan bilik → dashboard bisa lepas paksa (AB-79).
            'booth_held' => (bool) ($session->booth_release_pending_at && ! $session->booth_released_at),
            'print_status' => $session->status === 'DONE' ? 'Tercetak' : 'Menunggu',
            'download_count' => (int) ($session->download_count ?? 0),
            // Daftar tidak membawa preview base64 (bisa puluhan KB/foto); detail
            // sesi tetap menyediakan foto lengkap.
            'preview_image_url' => null,
        ];
    }

    private function findByCode(string $code, ?string $kioskId = null): ?Session
    {
        if (! preg_match('/^SES-(\d{8})-(\d+)$/', $code, $matches)) {
            return null;
        }

        $tz = new CarbonTimeZone(self::TIMEZONE);
        $day = Carbon::createFromFormat('Ymd', $matches[1], $tz)->startOfDay();

        $query = Session::where('session_number', (int) $matches[2])
            ->where('created_at', '>=', new UTCDateTime($day->copy()->utc()->getTimestampMs()))
            ->where('created_at', '<=', new UTCDateTime($day->copy()->endOfDay()->utc()->getTimestampMs()));

        if ($kioskId !== null) {
            $query->where('kiosk_id', $kioskId);
        }

        return $query->first();
    }

    private function sessionCode(Session $session): string
    {
        $date = $session->created_at?->copy()->setTimezone(new CarbonTimeZone(self::TIMEZONE))->format('Ymd') ?? now()->format('Ymd');

        return 'SES-'.$date.'-'.str_pad((string) ($session->session_number ?? 0), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Label status sesi.
     *
     * "Lunas" HANYA untuk sesi yang pembayarannya PAID, konsisten dengan filter
     * dan KPI dashboard. Status sesi sendiri tidak pernah dianggap lunas.
     */
    private function statusLabel(string $status, ?string $paymentStatus = null): string
    {
        if ($paymentStatus === 'PAID') {
            return 'Lunas';
        }

        return match ($status) {
            'EXPIRED' => 'Kedaluwarsa',
            'CANCELLED' => 'Dibatalkan',
            default => 'Proses',
        };
    }

    private function percentageChange(int $current, int $previous): float
    {
        if ($previous === 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function rupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}
