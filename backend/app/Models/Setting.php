<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model as MongoModel;

/**
 * Model Setting — konfigurasi sistem AngkasaBooth (key-value store).
 *
 * Koleksi: `settings`
 * Dokumen bersifat singleton per key — tidak ada multiple record per key.
 *
 * Contoh keys:
 *   - system.maintenance_mode   (bool)
 *   - payment.midtrans_env      ('sandbox'|'production')
 *   - session.default_duration  (int, detik)
 *   - ui.booth_idle_timeout     (int, detik)
 *
 * @property string $_id
 * @property string $key Identifier unik (dot notation)
 * @property mixed $value Nilai (bisa string, int, bool, array)
 * @property string $type STRING | INT | BOOL | JSON
 * @property string|null $description Keterangan untuk admin
 * @property bool $is_public Apakah bisa diakses tanpa auth (untuk kiosk)
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Setting extends MongoModel
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $collection = 'settings';

    protected $fillable = [
        'key',
        'value',
        'type',
        'description',
        'is_public',
    ];

    protected $attributes = [
        'type' => 'STRING',
        'is_public' => false,
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
        ];
    }

    /** Tipe nilai yang valid */
    const TYPES = ['STRING', 'INT', 'BOOL', 'JSON'];

    /**
     * Ambil nilai setting berdasarkan key.
     * Helper static untuk dipakai di seluruh aplikasi.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();

        if (! $setting) {
            return $default;
        }

        return match ($setting->type) {
            'INT' => (int) $setting->value,
            'BOOL' => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
            'JSON' => is_array($setting->value) ? $setting->value : json_decode($setting->value, true),
            default => $setting->value,
        };
    }

    /**
     * Set atau update nilai setting.
     */
    public static function set(string $key, mixed $value, string $type = 'STRING'): static
    {
        return static::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'type' => $type]
        );
    }
}
