<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\SessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model as MongoModel;

/**
 * Model Session (sesi booth) — disimpan di koleksi `sessions` MongoDB.
 *
 * Setiap sesi punya `share_token` unik yang dipakai client (pengunjung)
 * untuk mengakses dekorasi foto mereka. Token ini **bukan** Sanctum token —
 * hanya string acak yang diverifikasi oleh middleware EnsureClientToken.
 *
 * @property string $_id
 * @property string $kiosk_id
 * @property string $preset_id
 * @property string $share_token Token unik untuk akses client
 * @property string $status PENDING | ACTIVE | DECORATING | DONE | EXPIRED | CANCELLED
 * @property int $amount_idr Harga dalam rupiah (int64)
 * @property array $photos Embedded array foto
 * @property array $decoration_data Embedded layer stiker/teks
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
        'kiosk_id',
        'preset_id',
        'share_token',
        'status',
        'amount_idr',
        'photos',
        'decoration_data',
    ];

    protected $attributes = [
        'status' => 'PENDING',
        'photos' => [],
        'decoration_data' => [],
    ];

    protected function casts(): array
    {
        return [
            'amount_idr' => 'integer',
            'photos' => 'array',
            'decoration_data' => 'array',
        ];
    }

    /**
     * Status yang valid untuk sebuah sesi.
     */
    const STATUSES = ['PENDING', 'ACTIVE', 'DECORATING', 'DONE', 'EXPIRED', 'CANCELLED'];

    /**
     * Scope: cari sesi berdasarkan share_token (digunakan middleware client).
     */
    public function scopeByShareToken($query, string $token)
    {
        return $query->where('share_token', $token);
    }

    /**
     * Apakah sesi masih bisa diakses client (belum expired/cancelled)?
     */
    public function isAccessible(): bool
    {
        return in_array($this->status, ['ACTIVE', 'DECORATING']);
    }
}
