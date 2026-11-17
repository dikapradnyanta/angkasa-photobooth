<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\CounterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;
use MongoDB\Laravel\Connection;
use MongoDB\Laravel\Eloquent\Model as MongoModel;
use MongoDB\Operation\FindOneAndUpdate;

/**
 * Model Counter — atomic counter untuk sequence number.
 *
 * Koleksi: `counters`
 * Digunakan untuk generate nomor urut yang unik dan aman (race-condition safe)
 * via MongoDB findAndModify (atomic increment).
 *
 * Contoh dokumen:
 *   { "_id": "...", "name": "session_number", "seq": 12345 }
 *   { "_id": "...", "name": "payment_number", "seq": 456 }
 *
 * @property string $_id
 * @property string $name Identifier counter (e.g. 'session_number')
 * @property int $seq Nilai sequence saat ini
 * @property Carbon $updated_at
 */
class Counter extends MongoModel
{
    /** @use HasFactory<CounterFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $collection = 'counters';

    /**
     * Counter tidak punya created_at — hanya updated_at.
     */
    const CREATED_AT = null;

    protected $fillable = [
        'name',
        'seq',
    ];

    protected function casts(): array
    {
        return [
            'seq' => 'integer',
        ];
    }

    /**
     * Atomic increment — aman dari race condition.
     * Menggunakan findOneAndUpdate dengan $inc operator via raw MongoDB driver.
     *
     * @param  string  $name  Nama counter
     * @param  int  $start  Nilai awal jika counter belum ada
     * @return int Nilai baru setelah increment
     */
    public static function nextVal(string $name, int $start = 1): int
    {
        /** @var Connection $connection */
        $connection = (new static)->getConnection();

        /** @var Collection $collection */
        $collection = $connection->getCollection('counters');

        $result = $collection->findOneAndUpdate(
            ['name' => $name],
            ['$inc' => ['seq' => 1], '$set' => ['updated_at' => new UTCDateTime]],
            [
                'upsert' => true,
                'returnDocument' => FindOneAndUpdate::RETURN_DOCUMENT_AFTER,
            ]
        );

        return (int) ($result['seq'] ?? $start);
    }

    /**
     * Reset counter ke nilai tertentu (hanya untuk admin/test).
     */
    public static function resetTo(string $name, int $value = 0): void
    {
        static::updateOrCreate(['name' => $name], ['seq' => $value]);
    }
}
