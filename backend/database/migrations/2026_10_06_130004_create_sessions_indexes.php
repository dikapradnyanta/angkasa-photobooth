<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Index migration untuk koleksi `photo_sessions`.
 *
 * Nama koleksi `photo_sessions` (bukan `sessions`) untuk menghindari konflik
 * dengan koleksi `sessions` bawaan Laravel (HTTP session driver).
 *
 * photo_sessions adalah koleksi paling sering di-query — index sangat penting.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('photo_sessions', function (Blueprint $collection) {
            // share_token harus unik — dipakai EnsureClientToken middleware
            $collection->unique('share_token');

            // session_number unik untuk nomor urut yang mudah dibaca
            $collection->unique('session_number');

            // Query sesi per kiosk (monitoring kiosk)
            $collection->index(['kiosk_id' => 1, 'status' => 1]);

            // Query sesi berdasarkan preset (laporan penggunaan)
            $collection->index(['preset_id' => 1, 'created_at' => -1]);

            // Dashboard: semua sesi diurutkan terbaru
            $collection->index(['created_at' => -1]);

            // Laporan keuangan: sesi selesai per periode
            // Compound index untuk aggregation pipeline
            $collection->index(['status' => 1, 'completed_at' => -1]);

            // Cari sesi berdasarkan payment_id
            $collection->index('payment_id');

            // TTL index: hapus sesi PENDING/EXPIRED otomatis setelah 24 jam
            // (MongoDB akan hapus dokumen di mana expired_at < now)
            // Note: field ini perlu ditambahkan di aplikasi saat sesi dibuat
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('photo_sessions', function (Blueprint $collection) {
            $collection->dropIndex(['share_token' => 1]);
            $collection->dropIndex(['session_number' => 1]);
            $collection->dropIndex(['kiosk_id' => 1, 'status' => 1]);
            $collection->dropIndex(['preset_id' => 1, 'created_at' => -1]);
            $collection->dropIndex(['created_at' => -1]);
            $collection->dropIndex(['status' => 1, 'completed_at' => -1]);
            $collection->dropIndex(['payment_id' => 1]);
        });
    }
};
