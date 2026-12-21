<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\PresetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model as MongoModel;

/**
 * Model Preset — template/paket foto untuk sesi booth.
 *
 * Koleksi: `presets`
 *
 * @property string $_id
 * @property string $name Nama paket (e.g. "2 Orang - Strip")
 * @property string $slug URL-friendly identifier
 * @property string|null $description
 * @property int $price_idr Harga dalam rupiah (Int64, tidak ada desimal)
 * @property int $duration_sec Durasi sesi dalam detik
 * @property int $photo_count Jumlah foto yang diambil
 * @property array $layout Embedded: {columns, rows, orientation, frame_asset_id}
 * @property array $allowed_filters Array filter ID yang tersedia
 * @property string|null $kiosk_id Booth pemilik preset (null = katalog bersama)
 * @property bool $is_active
 * @property int $sort_order Urutan tampil di UI
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Preset extends MongoModel
{
    /** @use HasFactory<PresetFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $collection = 'presets';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price_idr',
        'duration_sec',
        'photo_count',
        'layout',
        'allowed_filters',
        'kiosk_id',
        'is_active',
        'sort_order',
    ];

    protected $attributes = [
        'is_active' => true,
        'sort_order' => 0,
        'allowed_filters' => [],
        'layout' => [],
    ];

    protected function casts(): array
    {
        return [
            'price_idr' => 'integer',   // Int64 rupiah
            'duration_sec' => 'integer',
            'photo_count' => 'integer',
            'sort_order' => 'integer',
            'layout' => 'array',
            'allowed_filters' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /** Scope: hanya preset yang aktif */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /**
     * Scope: preset yang boleh dipakai booth tertentu.
     *
     * Preset dengan `kiosk_id` null adalah katalog bersama (preset lama dan
     * preset buatan superadmin); preset dengan kiosk_id terisi hanya milik
     * booth itu (AB-79).
     */
    public function scopeVisibleForKiosk($query, ?string $kioskId)
    {
        if ($kioskId === null || $kioskId === '') {
            return $query;
        }

        return $query->where(function ($query) use ($kioskId) {
            $query->whereNull('kiosk_id')->orWhere('kiosk_id', $kioskId);
        });
    }

    /** Apakah preset ini boleh dipakai booth tertentu? */
    public function isVisibleForKiosk(?string $kioskId): bool
    {
        $owner = $this->kiosk_id;

        if ($owner === null || $owner === '') {
            return true;
        }

        return $kioskId !== null && $kioskId !== '' && (string) $owner === $kioskId;
    }

    /** Format harga ke rupiah dengan titik ribuan */
    public function formattedPrice(): string
    {
        return 'Rp '.number_format($this->price_idr, 0, ',', '.');
    }
}
