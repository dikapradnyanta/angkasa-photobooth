<?php

namespace App\Http\Controllers\Admin;

use App\Events\SessionStatusChanged;
use App\Http\Controllers\Controller;
use App\Models\Counter;
use App\Models\Kiosk;
use App\Models\Payment;
use App\Models\Preset;
use App\Models\Session;
use App\Services\AuditLogger;
use App\Services\PaymentStateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Controller untuk manajemen sesi foto — AB-13.
 *
 * Sesi adalah inti dari sistem AngkasaBooth. Setiap sesi merepresentasikan
 * satu penggunaan kiosk oleh pengunjung, dari PENDING hingga DONE/CANCELLED.
 *
 * State Machine:
 *   PENDING → ACTIVE → CAPTURING → DECORATING → DONE
 *   (dari status apapun non-terminal) → CANCELLED
 *   PENDING | ACTIVE → EXPIRED
 *
 * Endpoint (semua di bawah middleware auth:sanctum + role.admin):
 *   POST   /api/admin/sessions                    — buat sesi baru
 *   GET    /api/admin/sessions                    — list sesi (paginated, filter)
 *   GET    /api/admin/sessions/{id}               — detail sesi
 *   PATCH  /api/admin/sessions/{id}/status        — ubah status (validasi state machine)
 *   PATCH  /api/admin/sessions/{id}/price         — override harga sesi
 *   POST   /api/admin/sessions/{id}/force-release — lepas bilik paksa (pemulihan deadlock)
 *   DELETE /api/admin/sessions/{id}               — cancel sesi (PENDING/ACTIVE only)
 */
class SessionController extends Controller
{
    // =========================================================================
    // CREATE
    // =========================================================================

    /**
     * POST /api/admin/sessions
     * Buat sesi baru untuk kiosk + preset tertentu.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kiosk_id' => ['required', 'string'],
            'preset_id' => ['required', 'string'],
        ]);

        if (! $request->user()->canAccessKiosk($validated['kiosk_id'])) {
            return $this->forbidden();
        }

        // Validasi: kiosk harus ada
        $kiosk = Kiosk::find($validated['kiosk_id']);
        if (! $kiosk) {
            return response()->json([
                'error' => [
                    'code' => 'KIOSK_NOT_FOUND',
                    'message' => 'Kiosk tidak ditemukan.',
                ],
            ], 404);
        }

        // Validasi: preset harus ada dan aktif
        $preset = Preset::find($validated['preset_id']);
        if (! $preset || ! $preset->is_active) {
            return response()->json([
                'error' => [
                    'code' => 'PRESET_NOT_FOUND',
                    'message' => 'Preset tidak ditemukan atau tidak aktif.',
                ],
            ], 404);
        }

        // Validasi: kiosk tidak boleh punya sesi aktif
        $activeSession = Session::activeForKiosk($kiosk->_id)->first();
        if ($activeSession) {
            return response()->json([
                'error' => [
                    'code' => 'KIOSK_BUSY',
                    'message' => 'Kiosk sedang menjalankan sesi lain. Selesaikan atau batalkan sesi tersebut terlebih dahulu.',
                    'active_session_id' => (string) $activeSession->_id,
                ],
            ], 409);
        }

        // Generate nomor sesi via Counter atomik
        $sessionNumber = Counter::nextVal('session_number');

        // Generate share_token unik (32 char) untuk akses client via QR
        $shareToken = Str::random(32);

        // Snapshot harga dari preset (agar tidak berubah saat preset diupdate)
        $session = Session::create([
            'session_number' => $sessionNumber,
            'kiosk_id' => (string) $kiosk->_id,
            'preset_id' => (string) $preset->_id,
            'preset_snapshot' => Session::presetSnapshot($preset, (string) $request->user()->_id),
            'share_token' => $shareToken,
            'handoff_token' => Str::random(32),
            'handoff_expires_at' => now()->addMinutes(5),
            'status' => 'PENDING',
            'amount_idr' => $preset->price_idr,
            'photos' => [],
            'decoration_data' => [],
        ]);

        return response()->json([
            'data' => $this->formatSession($session, $preset, $kiosk),
            'message' => 'Sesi berhasil dibuat.',
        ], 201);
    }

    // =========================================================================
    // LIST WITH CURSOR PAGINATION (AB-20)
    // =========================================================================

    /**
     * GET /api/admin/sessions/list
     * Daftar sesi dengan cursor pagination — cocok untuk "Sesi Terbaru & Riwayat".
     *
     * Query params:
     *   limit     : int 1–100         (default: 15)
     *   cursor    : string            (opaque cursor, base64(_id hex) dari last item)
     *   sort      : created_at|-created_at  (default: -created_at = terbaru dulu)
     *   status    : PENDING|ACTIVE|CAPTURING|DECORATING|DONE|EXPIRED|CANCELLED
     *   preset_id : string
     *   kiosk_id  : string
     *
     * Response:
     *   data[]        : list sesi (kode tampil, waktu, preset, nominal, metode bayar, status)
     *   meta.next_cursor : cursor untuk halaman berikutnya (null jika sudah habis)
     *   meta.has_more    : boolean
     *   meta.limit       : jumlah per halaman
     */
    public function listCursor(Request $request): JsonResponse
    {
        $limit = min(max((int) $request->get('limit', 15), 1), 100);
        $sortParam = $request->get('sort', '-created_at');
        $cursor = $request->get('cursor');

        // Tentukan arah sort dari parameter
        $sortAsc = $sortParam === 'created_at';

        // ── Bangun query dengan filter ───────────────────────────────────────
        $query = Session::query();

        if ($forbidden = $this->applyKioskScope($query, $request)) {
            return $forbidden;
        }

        if ($request->filled('status')) {
            $query->where('status', strtoupper($request->input('status')));
        }
        if ($request->filled('kiosk_id')) {
            $query->where('kiosk_id', $request->input('kiosk_id'));
        }
        if ($request->filled('preset_id')) {
            $query->where('preset_id', $request->input('preset_id'));
        }

        // ── Terapkan cursor (keyset pagination via _id) ──────────────────────
        // _id MongoDB adalah ObjectId yang monotonically increasing = safe as cursor
        if ($cursor) {
            $decodedId = base64_decode($cursor, strict: true);

            if ($decodedId !== false && strlen($decodedId) > 0) {
                // Sort DESC (terbaru dulu): ambil yang _id < cursor
                // Sort ASC (terlama dulu): ambil yang _id > cursor
                $operator = $sortAsc ? '>' : '<';
                $query->where('_id', $operator, $decodedId);
            }
        }

        // Ambil limit+1 untuk deteksi has_more
        $query->orderBy('_id', $sortAsc ? 'asc' : 'desc');
        $sessions = $query->limit($limit + 1)->get();

        $hasMore = $sessions->count() > $limit;
        $items = $sessions->take($limit);
        $nextCursor = null;

        if ($hasMore && $items->isNotEmpty()) {
            $lastId = (string) $items->last()->_id;
            $nextCursor = base64_encode($lastId);
        }

        // ── Ambil info preset & payment untuk tampilan list ───────────────────
        $presetIds = $items->pluck('preset_id')->unique()->filter()->values()->all();
        $presets = Preset::whereIn('_id', $presetIds)->get()->keyBy(fn ($p) => (string) $p->_id);

        $sessionIds = $items->map(fn ($s) => (string) $s->_id)->all();
        $payments = Payment::whereIn('session_id', $sessionIds)
            ->get()
            ->keyBy('session_id');

        // ── Format setiap sesi untuk tampilan list ────────────────────────────
        $data = $items->map(function (Session $session) use ($presets, $payments): array {
            $presetId = (string) $session->preset_id;
            $preset = $presets->get($presetId);
            $payment = $payments->get((string) $session->_id);

            return [
                'id' => (string) $session->_id,
                'kode_tampil' => 'AK-'.$session->session_number,
                'status' => $session->status,
                'kiosk_id' => $session->kiosk_id,
                'preset' => [
                    'id' => $presetId,
                    'name' => $preset?->name ?? '(Preset dihapus)',
                ],
                'amount_idr' => $session->amount_idr,
                'payment' => $payment ? [
                    'id' => (string) $payment->_id,
                    'method' => $payment->method,
                    'status' => $payment->status,
                    'amount_idr' => $payment->amount_idr,
                ] : null,
                'created_at' => $session->created_at?->toIso8601String(),
                'started_at' => $session->started_at?->toIso8601String(),
                'completed_at' => $session->completed_at?->toIso8601String(),
                'is_terminal' => $session->isTerminal(),
            ];
        })->values()->all();

        return response()->json([
            'data' => $data,
            'meta' => [
                'limit' => $limit,
                'has_more' => $hasMore,
                'next_cursor' => $nextCursor,
                'sort' => $sortParam,
            ],
        ]);
    }

    // =========================================================================
    // LIST (offset pagination — AB-13, dipertahankan untuk kompatibilitas)
    // =========================================================================

    /**
     * GET /api/admin/sessions
     * List sesi dengan pagination, filter, dan search.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Session::query()->orderBy('created_at', 'desc');

        if ($forbidden = $this->applyKioskScope($query, $request)) {
            return $forbidden;
        }

        // Filter: status
        if ($request->filled('status')) {
            $query->where('status', strtoupper($request->status));
        }

        // Filter: kiosk_id
        if ($request->filled('kiosk_id')) {
            $query->where('kiosk_id', $request->kiosk_id);
        }

        // Filter: preset_id
        if ($request->filled('preset_id')) {
            $query->where('preset_id', $request->preset_id);
        }

        // Filter: tanggal mulai
        if ($request->filled('date_from')) {
            $query->where('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->where('created_at', '<=', $request->date_to.' 23:59:59');
        }

        $perPage = min((int) $request->get('per_page', 15), 100);
        $sessions = $query->paginate($perPage);

        $items = collect($sessions->items())->map(fn (Session $s) => $this->formatSession($s));

        return response()->json([
            'data' => $items,
            'meta' => [
                'current_page' => $sessions->currentPage(),
                'per_page' => $sessions->perPage(),
                'total' => $sessions->total(),
                'last_page' => $sessions->lastPage(),
            ],
        ]);
    }

    // =========================================================================
    // DETAIL
    // =========================================================================

    /**
     * GET /api/admin/sessions/{id}
     * Detail sesi lengkap beserta data preset dan kiosk terkait.
     */
    public function show(string $id, Request $request): JsonResponse
    {
        $session = $this->resolveSession($request, $id);

        if ($session instanceof JsonResponse) {
            return $session;
        }

        $preset = Preset::find($session->preset_id);
        $kiosk = Kiosk::find($session->kiosk_id);

        return response()->json([
            'data' => $this->formatSession($session, $preset, $kiosk),
        ]);
    }

    // =========================================================================
    // UBAH STATUS (STATE MACHINE)
    // =========================================================================

    /**
     * PATCH /api/admin/sessions/{id}/status
     * Ubah status sesi dengan validasi state machine.
     *
     * Body: { "status": "ACTIVE" | "CAPTURING" | "DECORATING" | "DONE" | "CANCELLED" | "EXPIRED" }
     */
    public function updateStatus(string $id, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', Session::STATUSES)],
        ]);

        $newStatus = strtoupper($validated['status']);
        $session = $this->resolveSession($request, $id);

        if ($session instanceof JsonResponse) {
            return $session;
        }

        // Tolak jika sudah di status yang sama
        if ($session->status === $newStatus) {
            return response()->json([
                'error' => [
                    'code' => 'SAME_STATUS',
                    'message' => "Sesi sudah dalam status '{$newStatus}'.",
                ],
            ], 422);
        }

        // Validasi state machine — tolak transisi ilegal
        if (! $session->canTransitionTo($newStatus)) {
            $allowed = Session::ALLOWED_TRANSITIONS[$session->status] ?? [];

            return response()->json([
                'error' => [
                    'code' => 'INVALID_TRANSITION',
                    'message' => "Transisi dari '{$session->status}' ke '{$newStatus}' tidak diizinkan.",
                    'current_status' => $session->status,
                    'allowed_next' => $allowed,
                ],
            ], 422);
        }

        // Lakukan transisi (set timestamp otomatis di model)
        $oldStatus = $session->status;
        $session->transitionTo($newStatus);
        $session->save();

        // Dispatch event → UpdateDailyStatOnStatusChange (AB-16)
        SessionStatusChanged::dispatch($session, $oldStatus, $newStatus);

        return response()->json([
            'data' => $this->formatSession($session),
            'message' => "Status sesi berhasil diubah ke '{$newStatus}'.",
        ]);
    }

    // =========================================================================
    // CETAK ULANG
    // =========================================================================

    /**
     * POST /api/admin/sessions/{id}/print-retry
     * Catat cetak ulang setelah printer error/kertas habis.
     */
    public function printRetry(string $id, Request $request): JsonResponse
    {
        $session = $this->resolveSession($request, $id);

        if ($session instanceof JsonResponse) {
            return $session;
        }

        if ($session->status !== 'DONE') {
            return response()->json([
                'error' => [
                    'code' => 'SESSION_NOT_PRINTABLE',
                    'message' => 'Hanya sesi DONE yang bisa dicetak ulang.',
                ],
            ], 422);
        }

        $before = (int) $session->print_retry_count;
        $session->print_retry_count = $before + 1;
        $session->save();

        AuditLogger::record(
            $request,
            'session.print_retry',
            'Session',
            (string) $session->_id,
            ['print_retry_count' => $before],
            ['print_retry_count' => $session->print_retry_count],
        );

        return response()->json([
            'data' => ['print_retry_count' => $session->print_retry_count],
            'message' => 'Cetak ulang tercatat.',
        ]);
    }

    // =========================================================================
    // FORCE RELEASE (PEMULIHAN DEADLOCK KIOSK)
    // =========================================================================

    /**
     * POST /api/admin/sessions/{id}/force-release
     * Lepaskan bilik secara paksa: sesi belum dibayar dibatalkan, sesi yang
     * sudah lunas hanya dilepas (AB-79: dashboard harus bisa freeing bilik
     * yang tersesesi terlantar).
     */
    public function forceRelease(string $id, Request $request, PaymentStateService $payments): JsonResponse
    {
        $session = $this->resolveSession($request, $id);

        if ($session instanceof JsonResponse) {
            return $session;
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        if ($session->booth_released_at) {
            return response()->json([
                'data' => $this->formatSession($session),
                'message' => 'Bilik sudah dilepas untuk sesi ini.',
            ]);
        }

        if (! $session->booth_release_pending_at) {
            return response()->json([
                'error' => [
                    'code' => 'RELEASE_NOT_PENDING',
                    'message' => 'Sesi tidak menunggu pelepasan bilik.',
                ],
            ], 422);
        }

        $paymentPaid = Payment::forSession((string) $session->_id)
            ->where('status', 'PAID')
            ->exists();

        $oldStatus = $session->status;

        if (! $paymentPaid && ! $session->isTerminal()) {
            // Sesi belum dibayar: batalkan agar pengunjung tidak bisa
            // melanjutkan pembayaran pada sesi yang sudah ditinggalkan.
            $session->transitionTo('CANCELLED');

            foreach (Payment::forSession((string) $session->_id)->where('status', 'PENDING')->get() as $payment) {
                $payments->markUnsettled($payment, 'FAILED', [
                    'cancelled_at' => now(),
                    'cancel_reason' => 'Sesi dibatalkan dari dashboard',
                ]);
            }
        }

        $session->booth_released_at = now();
        $session->save();

        SessionStatusChanged::dispatch($session, $oldStatus, $session->status);

        AuditLogger::record(
            $request,
            'session.force_release',
            'Session',
            (string) $session->_id,
            before: ['booth_released_at' => null],
            after: [
                'booth_released_at' => $session->booth_released_at?->toIso8601String(),
                'force_release_reason' => $validated['reason'],
            ],
        );

        return response()->json([
            'data' => $this->formatSession($session),
            'message' => 'Bilik berhasil dilepas secara paksa.',
        ]);
    }

    // =========================================================================
    // OVERRIDE HARGA
    // =========================================================================

    /**
     * PATCH /api/admin/sessions/{id}/price
     * Ubah snapshot harga sesi sebelum pembayaran dibuat.
     *
     * Body: { "amount_idr": 50000 }
     */
    public function updatePrice(string $id, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount_idr' => ['required', 'integer', 'min:0', 'max:99999999'],
        ]);

        $session = $this->resolveSession($request, $id);

        if ($session instanceof JsonResponse) {
            return $session;
        }

        if ($session->isTerminal()) {
            return response()->json([
                'error' => [
                    'code' => 'ALREADY_TERMINAL',
                    'message' => "Sesi sudah dalam status terminal '{$session->status}' dan harganya tidak bisa diubah.",
                ],
            ], 422);
        }

        if (Payment::forSession((string) $session->_id)->exists()) {
            return response()->json([
                'error' => [
                    'code' => 'PAYMENT_EXISTS',
                    'message' => 'Pembayaran sudah dibuat untuk sesi ini. Harga tidak bisa diubah.',
                ],
            ], 409);
        }

        $before = ['amount_idr' => $session->amount_idr];
        $session->amount_idr = $validated['amount_idr'];
        $session->save();

        AuditLogger::record(
            $request,
            'session.price_override',
            'Session',
            (string) $session->_id,
            $before,
            ['amount_idr' => $session->amount_idr]
        );

        return response()->json([
            'data' => $this->formatSession(
                $session,
                Preset::find($session->preset_id),
                Kiosk::find($session->kiosk_id)
            ),
            'message' => 'Harga sesi berhasil diubah.',
        ]);
    }

    // =========================================================================
    // KUNCI DEKORASI
    // =========================================================================

    /**
     * PATCH /api/admin/sessions/{id}/decoration-lock
     * Kunci/buka kunci dekorasi sesi.
     *
     * Body: { "locked": true | false }
     */
    public function updateDecorationLock(string $id, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'locked' => ['required', 'boolean'],
        ]);

        $session = $this->resolveSession($request, $id);

        if ($session instanceof JsonResponse) {
            return $session;
        }

        $before = ['decoration_locked' => (bool) $session->decoration_locked];
        $session->decoration_locked = $validated['locked'];
        $session->save();

        AuditLogger::record(
            $request,
            'session.decoration_lock',
            'Session',
            (string) $session->_id,
            $before,
            ['decoration_locked' => (bool) $session->decoration_locked]
        );

        return response()->json([
            'data' => [
                'decoration_locked' => (bool) $session->decoration_locked,
            ],
            'message' => 'Status kunci dekorasi berhasil diubah.',
        ]);
    }

    // =========================================================================
    // CANCEL (DELETE)
    // =========================================================================

    /**
     * DELETE /api/admin/sessions/{id}
     * Batalkan sesi — hanya bisa dari status non-terminal.
     * Ini adalah soft-cancel: status berubah ke CANCELLED.
     */
    public function destroy(string $id, Request $request, PaymentStateService $payments): JsonResponse
    {
        $session = $this->resolveSession($request, $id);

        if ($session instanceof JsonResponse) {
            return $session;
        }

        if ($session->isTerminal()) {
            return response()->json([
                'error' => [
                    'code' => 'ALREADY_TERMINAL',
                    'message' => "Sesi sudah dalam status terminal '{$session->status}' dan tidak bisa dibatalkan.",
                ],
            ], 422);
        }

        $oldStatus = $session->status;
        $session->transitionTo('CANCELLED');
        $session->save();

        foreach (Payment::forSession((string) $session->_id)->where('status', 'PENDING')->get() as $payment) {
            $payments->markUnsettled($payment, 'FAILED', [
                'cancelled_at' => now(),
                'cancel_reason' => 'Sesi dibatalkan',
            ]);
        }

        // Dispatch event → UpdateDailyStatOnStatusChange (AB-16)
        SessionStatusChanged::dispatch($session, $oldStatus, 'CANCELLED');

        return response()->json([
            'data' => $this->formatSession($session),
            'message' => 'Sesi berhasil dibatalkan.',
        ]);
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    private function applyKioskScope($query, Request $request): ?JsonResponse
    {
        $kioskId = $request->user()->scopedKioskId();

        if ($kioskId === null) {
            return null;
        }

        if ($request->filled('kiosk_id') && (string) $request->input('kiosk_id') !== $kioskId) {
            return $this->forbidden();
        }

        $query->where('kiosk_id', $kioskId);

        return null;
    }

    private function resolveSession(Request $request, string $id): Session|JsonResponse
    {
        $session = Session::find($id);

        if (! $session) {
            return response()->json([
                'error' => [
                    'code' => 'SESSION_NOT_FOUND',
                    'message' => 'Sesi tidak ditemukan.',
                ],
            ], 404);
        }

        if (! $request->user()->canAccessKiosk($session->kiosk_id ? (string) $session->kiosk_id : null)) {
            return $this->forbidden();
        }

        return $session;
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

    /**
     * Format Session menjadi response lengkap.
     * Jika preset/kiosk tidak diisi, tidak di-eager-load (hemat query di list).
     */
    private function formatSession(Session $session, ?Preset $preset = null, ?Kiosk $kiosk = null): array
    {
        $data = $session->toArray();

        // Pastikan _id diserialisasi sebagai string
        $data['_id'] = (string) $session->_id;

        // Tambah field computed
        $data['photo_count'] = $session->photoCount();
        $data['is_terminal'] = $session->isTerminal();
        $data['is_accessible'] = $session->isAccessible();
        $data['allowed_next'] = Session::ALLOWED_TRANSITIONS[$session->status] ?? [];

        // Embed snapshot preset (jika tersedia)
        if ($preset) {
            $data['preset'] = [
                'id' => (string) $preset->_id,
                'name' => $preset->name,
                'price_idr' => $preset->price_idr,
                'photo_count' => $preset->photo_count,
                'duration_sec' => $preset->duration_sec,
            ];
        }

        // Embed info kiosk (jika tersedia)
        if ($kiosk) {
            $data['kiosk'] = [
                'id' => (string) $kiosk->_id,
                'name' => $kiosk->name,
                'location' => $kiosk->location,
                'status' => $kiosk->status,
            ];
        }

        return $data;
    }
}
