<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Index migration untuk koleksi `daily_stats` (rollup harian AB-16).
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('daily_stats', function (Blueprint $collection) {
            // Satu dokumen per tanggal WIB dan kiosk — jaga idempotensi upsert.
            $collection->unique(['date' => 1, 'kiosk_id' => 1]);
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('daily_stats', function (Blueprint $collection) {
            $collection->dropIndexIfExists(['date' => 1, 'kiosk_id' => 1]);
        });
    }
};
