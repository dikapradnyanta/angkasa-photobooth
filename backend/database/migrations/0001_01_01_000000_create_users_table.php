<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Migration ini sengaja dikosongkan.
 *
 * Project AngkasaBooth menggunakan MongoDB sebagai satu-satunya database.
 * Koleksi `users`, `password_reset_tokens`, dan `sessions` (session driver)
 * dikelola oleh MongoDB secara schema-less — tidak butuh DDL SQL.
 *
 * Jika suatu saat butuh SQL (testing isolasi), tambahkan connection() eksplisit.
 */
return new class extends Migration
{
    public function up(): void
    {
        // No-op: MongoDB tidak butuh DDL untuk membuat koleksi.
    }

    public function down(): void
    {
        // No-op
    }
};
