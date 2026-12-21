<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\SessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Log;
use MongoDB\Laravel\Eloquent\Model as MongoModel;

/**
 * Model Session — sesi foto di kiosk AngkasaBooth.
 *
 * Koleksi: `sessions`
 *
 * Dokumen ini adalah inti dari sistem — mencatat satu sesi booth dari awal
 * hingga selesai. Photos dan decoration_data di-embed agar akses cepat.
 *
 * @property string $_id
 * @property int $session_number Nomor urut sesi (dari Counter, Int64)
 * @property string $kiosk_id Referensi ke kiosks._id
 * @property string $preset_id Referensi ke presets._id
 * @property array $preset_snapshot Salinan preset saat sesi dibuat
 * @property string $share_token Token unik 32 char untuk akses client
 * @property string $share_token Token unik 32 char untuk akses client/unduh
 * @property string|null $handoff_token Token QR sekali pakai untuk ponsel (TTL 5 menit)
 * @property Carbon|null $handoff_expires_at Masa berlaku handoff token
 * @property Carbon|null $handoff_used_at Waktu handoff token ditukar
 * @property Carbon|null $booth_release_pending_at Penanda sesi baru yang wajib dilepas via kasir
 * @property Carbon|null $booth_released_at Waktu bilik dilepas untuk antrean berikutnya
 * @property string $status PENDING|ACTIVE|CAPTURING|DECORATING|DONE|EXPIRED|CANCELLED
 * @property int $amount_idr Harga sesi dalam rupiah (Int64, dari preset)
 * @property int $print_retry_count Jumlah cetak ulang yang tercatat
 * @property array $photos Embedded: [{cloudinary_id, url, thumbnail_url, taken_at}]
 * @property array $decoration_data Embedded: [{type, asset_id, x, y, scale, rotation, ...}]
 * @property string|null $final_image_url URL foto final setelah merge dengan dekorasi
 * @property string|null $payment_id Referensi ke payments._id
 * @property Carbon|null $started_at Waktu sesi mulai aktif (UTC)
 * @property Carbon|null $phase_started_at Waktu masuk status saat ini (UTC)
 * @property Carbon|null $completed_at Waktu sesi selesai (UTC)
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Session extends MongoModel
{
    /** @use HasFactory<SessionFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'photo_sessions';

    protected $collection = 'photo_sessions';

    protected $fillable = [
        'session_number',
        'kiosk_id',
        'preset_id',
        'preset_snapshot',
        'share_token',
        'handoff_token',
        'handoff_expires_at',
        'handoff_used_at',
        'booth_release_pending_at',
        'booth_released_at',
        'status',
        'amount_idr',
        'print_retry_count',
        'photos',
        'decoration_data',
        'decoration_locked',
        'final_image_url',
        'payment_id',
        'started_at',
        'phase_started_at',
        'completed_at',
        'share_link_expires_at',  // TTL tautan unduh foto (default 24 jam dari completed_at)
    ];

    protected $attributes = [
        'status' => 'PENDING',
        'print_retry_count' => 0,
        'photos' => [],
        'decoration_data' => [],
        'decoration_locked' => false,
    ];

    protected function casts(): array
    {
        return [
            'session_number' => 'integer',
            'amount_idr' => 'integer',   // Int64 rupiah
            'print_retry_count' => 'integer',
            'photos' => 'array',
            'decoration_data' => 'array',
            'decoration_locked' => 'boolean',
            'preset_snapshot' => 'array',
            'started_at' => 'datetime',
            'phase_started_at' => 'datetime',
            'completed_at' => 'datetime',
            'share_link_expires_at' => 'datetime',
            'handoff_expires_at' => 'datetime',
            'handoff_used_at' => 'datetime',
            'booth_release_pending_at' => 'datetime',
            'booth_released_at' => 'datetime',
        ];
    }

    /** Status yang valid */
    const STATUSES = ['PENDING', 'ACTIVE', 'CAPTURING', 'DECORATING', 'DONE', 'EXPIRED', 'CANCELLED'];

    /** Status yang masih bisa diakses client */
    const ACCESSIBLE_STATUSES = ['ACTIVE', 'CAPTURING', 'DECORATING'];

    /**
     * State machine: transisi status yang diizinkan.
     * Key = status saat ini, Value = array status tujuan yang boleh.
     */
    const ALLOWED_TRANSITIONS = [
        'PENDING' => ['ACTIVE', 'CANCELLED', 'EXPIRED'],
        'ACTIVE' => ['CAPTURING', 'CANCELLED', 'EXPIRED'],
        'CAPTURING' => ['DECORATING', 'CANCELLED'],
        'DECORATING' => ['DONE', 'CANCELLED'],
        'DONE' => [],       // terminal
        'EXPIRED' => [],       // terminal
        'CANCELLED' => [],       // terminal
    ];

    /**
     * Scope: cari sesi berdasarkan share_token (digunakan middleware EnsureClientToken).
     */
    public function scopeByShareToken($query, string $token)
    {
        return $query->where('share_token', $token);
    }

    /** Scope: cari sesi berdasarkan handoff token QR. */
    public function scopeByHandoffToken($query, string $token)
    {
        return $query->where('handoff_token', $token);
    }

    /** @return array<string, mixed> */
    public static function presetSnapshot(Preset $preset, ?string $adminUserId = null, ?string $selectedFrameId = null): array
    {
        $layout = $preset->layout ?? [];
        $photoCount = (int) $preset->photo_count;
        $frameIds = array_values(array_unique(array_filter(array_map('strval', array_merge(
            (array) ($layout['active_frame_ids'] ?? []),
            isset($layout['frame_asset_id']) ? [(string) $layout['frame_asset_id']] : []
        )))));
        $frameOptions = [];

        if ($frameIds) {
            $ownerId = (string) ($adminUserId ?? $preset->admin_user_id ?? '');
            $frames = Asset::query()
                ->where('admin_user_id', $ownerId)
                ->where('type', 'FRAME')
                ->where('is_active', true)
                ->whereIn('_id', $frameIds)
                ->get()
                ->sortBy(fn (Asset $asset): int => (int) array_search((string) $asset->_id, $frameIds, true))
                ->values();

            foreach ($frames as $frame) {
                $framePhotoCount = $frame->framePhotoCount();

                if ($framePhotoCount !== null && $framePhotoCount !== $photoCount) {
                    continue;
                }

                $geometry = $frame->frameGeometry($photoCount);
                $geometry['name'] = $frame->name;
                $frameOptions[] = $geometry;
            }
        }

        $selectedIndex = 0;

        if ($selectedFrameId) {
            $index = array_search((string) $selectedFrameId, array_column($frameOptions, 'asset_id'), true);
            $selectedIndex = $index === false ? 0 : $index;
        }

        $stickers = $adminUserId
            ? Asset::query()
                ->where('admin_user_id', $adminUserId)
                ->where('type', 'STICKER')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get()
            : collect();

        return [
            'preset_id' => (string) $preset->getKey(),
            'name' => $preset->name,
            'price_idr' => (int) $preset->price_idr,
            'photo_count' => $photoCount,
            'duration_sec' => (int) $preset->duration_sec,
            'layout' => $layout,
            'allowed_filters' => $preset->allowed_filters ?? [],
            'selected_frame_id' => $frameOptions[$selectedIndex]['asset_id'] ?? null,
            'frame_geometry' => $frameOptions[$selectedIndex] ?? null,
            'frame_options' => array_values($frameOptions),
            'stickers' => Asset::resolveStickerAssets($stickers, $preset),
        ];
    }

    /**
     * Scope: sesi yang sedang aktif di kiosk tertentu.
     *
     * Sesi EXPIRED / CANCELLED tidak lagi menahan kiosk: keduanya sudah
     * "dilepas" oleh state machine, jadi tidak boleh memblokir sesi berikutnya
     * (AB-79: sesi nyangkut setelah refresh kiosk).
     */
    public function scopeActiveForKiosk($query, string $kioskId)
    {
        return $query->where('kiosk_id', $kioskId)
            ->whereNotIn('status', ['EXPIRED', 'CANCELLED'])
            ->where(function ($query) {
                $query->whereIn('status', ['ACTIVE', 'CAPTURING', 'DECORATING'])
                    ->orWhereNotNull('booth_release_pending_at');
            })
            ->whereNull('booth_released_at');
    }

    /** Apakah sesi masih bisa diakses client? */
    public function isAccessible(): bool
    {
        return in_array($this->status, self::ACCESSIBLE_STATUSES);
    }

    /** Apakah sesi sudah selesai (terminal state)? */
    public function isTerminal(): bool
    {
        return in_array($this->status, ['DONE', 'EXPIRED', 'CANCELLED']);
    }

    /**
     * Apakah transisi ke status baru diizinkan oleh state machine?
     */
    public function canTransitionTo(string $newStatus): bool
    {
        $allowed = self::ALLOWED_TRANSITIONS[$this->status] ?? [];

        return in_array($newStatus, $allowed);
    }

    /**
     * Lakukan transisi status dengan validasi state machine.
     * Lempar exception jika transisi tidak valid.
     *
     * @throws \InvalidArgumentException
     */
    public function transitionTo(string $newStatus): void
    {
        if (! in_array($newStatus, self::STATUSES)) {
            throw new \InvalidArgumentException("Status '{$newStatus}' tidak valid.");
        }

        if (! $this->canTransitionTo($newStatus)) {
            throw new \InvalidArgumentException(
                "Transisi dari '{$this->status}' ke '{$newStatus}' tidak diizinkan."
            );
        }

        $this->status = $newStatus;
        $this->phase_started_at = now();

        // Set timestamp otomatis berdasarkan status baru
        match ($newStatus) {
            'ACTIVE' => $this->started_at = now(),
            'DONE' => (function () {
                $this->completed_at = now();
                $this->activateShareLink(); // aktifkan tautan unduh 24 jam
            })(),
            'CANCELLED', 'EXPIRED' => $this->booth_released_at = now(),
            default => null,
        };
    }

    /**
     * Maju bertahap ke status target mengikuti alur normal sesi.
     * Transisi ilegal diabaikan agar tidak menggagalkan operasi client.
     */
    public function advanceTo(string $target): void
    {
        $flow = ['ACTIVE', 'CAPTURING', 'DECORATING', 'DONE'];
        $currentIndex = array_search($this->status, $flow, true);
        $targetIndex = array_search($target, $flow, true);

        if ($currentIndex === false || $targetIndex === false || $targetIndex <= $currentIndex) {
            Log::warning('Session advanceTo skipped', [
                'session_id' => (string) $this->getKey(),
                'from' => $this->status,
                'target' => $target,
            ]);

            return;
        }

        for ($index = $currentIndex + 1; $index <= $targetIndex; $index++) {
            $nextStatus = $flow[$index];

            if ($this->canTransitionTo($nextStatus)) {
                $this->transitionTo($nextStatus);
            } else {
                Log::warning('Session advanceTo illegal transition', [
                    'session_id' => (string) $this->getKey(),
                    'from' => $this->status,
                    'to' => $nextStatus,
                ]);
            }
        }
    }

    /** Jumlah foto yang sudah diambil */
    public function photoCount(): int
    {
        return count($this->photos ?? []);
    }

    /** Tambah foto ke embedded array */
    public function addPhoto(array $photo): void
    {
        $photos = $this->photos ?? [];
        $photos[] = array_merge($photo, ['taken_at' => now()->toIso8601String()]);
        $this->update(['photos' => $photos]);
    }

    // ─── Share Link (AB-15) ───────────────────────────────────────────────────

    /** Durasi default tautan unduh foto dalam jam */
    const SHARE_LINK_TTL_HOURS = 24;

    /**
     * Aktifkan tautan unduh foto saat sesi selesai (DONE).
     * Set share_link_expires_at ke completed_at + 24 jam.
     *
     * @param  int  $hours  Durasi aktif dalam jam (default 24)
     */
    public function activateShareLink(int $hours = self::SHARE_LINK_TTL_HOURS): void
    {
        $base = $this->completed_at ?? now();
        $this->share_link_expires_at = $base->copy()->addHours($hours);
    }

    /**
     * Apakah tautan unduh foto masih valid (belum expired)?
     * Harus DONE dan share_link_expires_at > sekarang.
     */
    public function isShareLinkValid(): bool
    {
        if ($this->status !== 'DONE') {
            return false;
        }

        if (! $this->share_link_expires_at) {
            return false;
        }

        return $this->share_link_expires_at->isFuture();
    }

    /**
     * Apakah tautan unduh foto sudah expired?
     */
    public function isShareLinkExpired(): bool
    {
        if (! $this->share_link_expires_at) {
            return true;
        }

        return $this->share_link_expires_at->isPast();
    }
}
