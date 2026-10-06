<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Index migration untuk koleksi `payments`.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('payments', function (Blueprint $collection) {
            // midtrans_order_id harus unik
            $collection->unique('midtrans_order_id');

            // Cari payment berdasarkan session
            $collection->unique('session_id');  // 1 sesi = 1 payment

            // Filter berdasarkan status untuk dashboard
            $collection->index(['status' => 1, 'created_at' => -1]);

            // Rekap pembayaran per kiosk
            $collection->index(['kiosk_id' => 1, 'status' => 1]);

            // Laporan harian: payment yang berhasil per tanggal
            $collection->index(['paid_at' => -1]);

            // Cari payment berdasarkan Midtrans txn ID (untuk webhook)
            $collection->index('midtrans_txn_id');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('payments', function (Blueprint $collection) {
            $collection->dropIndex(['midtrans_order_id' => 1]);
            $collection->dropIndex(['session_id' => 1]);
            $collection->dropIndex(['status' => 1, 'created_at' => -1]);
            $collection->dropIndex(['kiosk_id' => 1, 'status' => 1]);
            $collection->dropIndex(['paid_at' => -1]);
            $collection->dropIndex(['midtrans_txn_id' => 1]);
        });
    }
};
