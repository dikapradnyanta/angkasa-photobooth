<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\KioskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model as MongoModel;
use Throwable;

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

    /**
     * Kiosk milik admin — backfill sekali untuk admin lama yang belum punya kiosk_id.
     * Mengembalikan null bila gagal, tanpa melempar exception.
     */
    public static function forAdmin(AdminUser $admin): ?self
    {
        try {
            if ($admin->kiosk_id) {
                $kiosk = self::where('_id', (string) $admin->kiosk_id)->first();

                if ($kiosk) {
                    return $kiosk;
                }
            }

            $claimed = AdminUser::whereNotNull('kiosk_id')
                ->pluck('kiosk_id')
                ->map(fn ($id): string => (string) $id)
                ->all();

            $kiosk = self::all()->first(
                fn (self $candidate): bool => ! in_array((string) $candidate->_id, $claimed, true)
            );

            $kiosk ??= self::create([
                'name' => 'Kiosk '.$admin->name,
                'location' => '-',
                'status' => 'OFFLINE',
                'hardware_info' => [],
                'timezone' => 'Asia/Jakarta',
                'last_ping_at' => now(),
            ]);

            $admin->update(['kiosk_id' => (string) $kiosk->_id]);

            return $kiosk;
        } catch (Throwable) {
            return null;
        }
    }
}
