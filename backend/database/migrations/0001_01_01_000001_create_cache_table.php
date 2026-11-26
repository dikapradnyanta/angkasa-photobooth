<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Migration ini sengaja dikosongkan.
 *
 * Project AngkasaBooth menggunakan MongoDB. Cache driver di CI dan production
 * menggunakan `array` (CI) atau Redis — bukan database SQL.
 * Koleksi `cache` / `cache_locks` tidak butuh DDL SQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        // No-op: Cache driver = array/redis, bukan database SQL.
    }

    public function down(): void
    {
        // No-op
    }
};
