<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model as MongoModel;

/**
 * Model DailyStat — rollup statistik harian untuk dashboard AngkasaBooth.
 *
 * Koleksi: `daily_stats`
 *
 * Setiap dokumen merepresentasikan statistik satu hari (WIB) untuk satu kiosk.
 * Dokumen bersifat idempoten: upsert berdasarkan (date, kiosk_id).
 *
 * Struktur dokumen:
 * {
 *   "_id"      : ObjectId,
 *   "date"     : "2026-11-17",          // YYYY-MM-DD WIB
 *   "kiosk_id" : "kiosk-001",
 *   "hourly"   : {                       // 24 slot: "00"–"23" (jam WIB)
 *     "00": { sessions: 0, completed: 0, revenue_idr: 0 },
 *     ...
 *     "23": { sessions: 0, completed: 0, revenue_idr: 0 }
 *   },
 *   "by_preset": {                       // key = preset_id
 *     "<preset_id>": { sessions: 0, completed: 0, revenue_idr: 0, preset_name: "..." }
 *   },
 *   "totals"   : { sessions: 0, completed: 0, revenue_idr: 0 },
 *   "updated_at": ISODate
 * }
 *
 * @property string $_id
 * @property string $date Tanggal WIB format YYYY-MM-DD
 * @property string $kiosk_id
 * @property array $hourly Statistik per jam (00–23)
 * @property array $by_preset Statistik per preset
 * @property array $totals Agregat total hari itu
 * @property Carbon $updated_at
 */
class DailyStat extends MongoModel
{
    use HasFactory;

    protected $connection = 'mongodb';

    protected $collection = 'daily_stats';

    /** Tidak perlu created_at — cukup updated_at */
    const CREATED_AT = null;

    protected $fillable = [
        'date',
        'kiosk_id',
        'hourly',
        'by_preset',
        'totals',
    ];

    protected $attributes = [
        'hourly' => [],
        'by_preset' => [],
        'totals' => ['sessions' => 0, 'completed' => 0, 'revenue_idr' => 0],
    ];

    protected function casts(): array
    {
        return [
            'hourly' => 'array',
            'by_preset' => 'array',
            'totals' => 'array',
        ];
    }

    /**
     * Buat template hourly kosong (24 slot: "00"–"23").
     * Digunakan saat dokumen baru dibuat.
     */
    public static function emptyHourly(): array
    {
        $slots = [];
        for ($h = 0; $h < 24; $h++) {
            $slots[str_pad($h, 2, '0', STR_PAD_LEFT)] = [
                'sessions' => 0,
                'completed' => 0,
                'revenue_idr' => 0,
            ];
        }

        return $slots;
    }

    /**
     * Cari atau buat dokumen DailyStat untuk kombinasi date + kiosk_id.
     * Idempoten: panggilan berulang mengembalikan dokumen yang sama.
     */
    public static function findOrCreateForDay(string $date, string $kioskId): static
    {
        return static::firstOrCreate(
            ['date' => $date, 'kiosk_id' => $kioskId],
            [
                'hourly' => static::emptyHourly(),
                'by_preset' => [],
                'totals' => ['sessions' => 0, 'completed' => 0, 'revenue_idr' => 0],
            ]
        );
    }
}
