<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Migration ini sengaja dikosongkan.
 *
 * Project AngkasaBooth menggunakan MongoDB. Queue driver di CI = `sync`
 * (tidak perlu tabel jobs). Di production dipakai Redis atau queue lain
 * yang bukan database SQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        // No-op: Queue driver = sync/redis, bukan database SQL.
    }

    public function down(): void
    {
        // No-op
    }
};
