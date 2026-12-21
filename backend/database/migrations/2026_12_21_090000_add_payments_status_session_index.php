<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Index tambahan untuk lookup pembayaran based on status.
 *
 * Filter "Lunas" pada daftar sesi resolving payment berdasarkan
 * `status = PAID`, dan dashboard mencari sesi lunas via `session_id`.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('payments', function (Blueprint $collection) {
            // Cari sesi lunas: payment PAID → session_id.
            $collection->index(['status' => 1, 'session_id' => 1]);
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('payments', function (Blueprint $collection) {
            $collection->dropIndex(['status' => 1, 'session_id' => 1]);
        });
    }
};
