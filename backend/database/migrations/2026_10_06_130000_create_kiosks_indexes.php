<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Index migration untuk koleksi `kiosks`.
 *
 * Tidak membuat koleksi (MongoDB otomatis buat saat insert pertama).
 * Hanya mendefinisikan index untuk performa query.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('kiosks', function (Blueprint $collection) {
            // Query kiosk berdasarkan status (filter ONLINE/OFFLINE/MAINTENANCE)
            $collection->index('status');

            // Query kiosk berdasarkan lokasi
            $collection->index('location');

            // Cek apakah kiosk sedang menjalankan sesi
            $collection->index('current_session_id');

            // Monitoring: kiosk yang belum ping dalam waktu lama
            $collection->index('last_ping_at');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('kiosks', function (Blueprint $collection) {
            $collection->dropIndex(['status' => 1]);
            $collection->dropIndex(['location' => 1]);
            $collection->dropIndex(['current_session_id' => 1]);
            $collection->dropIndex(['last_ping_at' => 1]);
        });
    }
};
