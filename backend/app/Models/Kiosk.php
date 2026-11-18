<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\KioskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model as MongoModel;

/**
 * Model Kiosk — mesin photobooth fisik.
 *
 * Koleksi: `kiosks`
 *
 * @property string $_id
 * @property string $name Nama display kiosk (e.g. "Kiosk Lobby 1")
 * @property string $location Lokasi fisik
 * @property string $status ONLINE | OFFLINE | MAINTENANCE
 * @property string|null $current_session_id ID sesi yang sedang berjalan
 * @property array $hardware_info Embedded: {os, app_version, ip}
 * @property string $timezone Timezone lokal kiosk (default: Asia/Jakarta)
 * @property Carbon $last_ping_at Terakhir kali kiosk mengirim heartbeat
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Kiosk extends MongoModel
{
    /** @use HasFactory<KioskFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $collection = 'kiosks';

    protected $fillable = [
        'name',
        'location',
        'status',
        'current_session_id',
        'hardware_info',
        'timezone',
        'last_ping_at',
    ];

    protected $attributes = [
        'status' => 'OFFLINE',
        'hardware_info' => [],
        'timezone' => 'Asia/Jakarta',
    ];

    protected function casts(): array
    {
        return [
            'hardware_info' => 'array',
            'last_ping_at' => 'datetime',
        ];
    }

    /** Status yang valid */
    const STATUSES = ['ONLINE', 'OFFLINE', 'MAINTENANCE'];

    /** Scope: kiosk yang sedang online */
    public function scopeOnline($query)
    {
        return $query->where('status', 'ONLINE');
    }

    /** Apakah kiosk sedang menjalankan sesi? */
    public function hasActiveSession(): bool
    {
        return ! empty($this->current_session_id);
    }
}
