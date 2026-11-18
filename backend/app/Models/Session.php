<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\SessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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
 * @property string $share_token Token unik 32 char untuk akses client
 * @property string $status PENDING|ACTIVE|CAPTURING|DECORATING|DONE|EXPIRED|CANCELLED
 * @property int $amount_idr Harga sesi dalam rupiah (Int64, dari preset)
 * @property array $photos Embedded: [{cloudinary_id, url, thumbnail_url, taken_at}]
 * @property array $decoration_data Embedded: [{type, asset_id, x, y, scale, rotation, ...}]
 * @property string|null $final_image_url URL foto final setelah merge dengan dekorasi
 * @property string|null $payment_id Referensi ke payments._id
 * @property Carbon|null $started_at Waktu sesi mulai aktif (UTC)
 * @property Carbon|null $completed_at Waktu sesi selesai (UTC)
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Session extends MongoModel
{
    /** @use HasFactory<SessionFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $collection = 'sessions';

    protected $fillable = [
        'session_number',
        'kiosk_id',
        'preset_id',
        'share_token',
        'status',
        'amount_idr',
        'photos',
        'decoration_data',
        'final_image_url',
        'payment_id',
        'started_at',
        'completed_at',
    ];

    protected $attributes = [
        'status' => 'PENDING',
        'photos' => [],
        'decoration_data' => [],
    ];

    protected function casts(): array
    {
        return [
            'session_number' => 'integer',
            'amount_idr' => 'integer',   // Int64 rupiah
            'photos' => 'array',
            'decoration_data' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** Status yang valid */
    const STATUSES = ['PENDING', 'ACTIVE', 'CAPTURING', 'DECORATING', 'DONE', 'EXPIRED', 'CANCELLED'];

    /** Status yang masih bisa diakses client */
    const ACCESSIBLE_STATUSES = ['ACTIVE', 'CAPTURING', 'DECORATING'];

    /**
     * Scope: cari sesi berdasarkan share_token (digunakan middleware EnsureClientToken).
     */
    public function scopeByShareToken($query, string $token)
    {
        return $query->where('share_token', $token);
    }

    /** Scope: sesi yang sedang aktif di kiosk tertentu */
    public function scopeActiveForKiosk($query, string $kioskId)
    {
        return $query->where('kiosk_id', $kioskId)
            ->whereIn('status', ['ACTIVE', 'CAPTURING', 'DECORATING']);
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
}
