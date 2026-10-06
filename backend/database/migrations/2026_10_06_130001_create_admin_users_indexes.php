<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Index migration untuk koleksi `admin_users`.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('admin_users', function (Blueprint $collection) {
            // Email harus unik (primary identifier untuk login)
            $collection->unique('email');

            // Cari admin berdasarkan Google ID (untuk OAuth callback)
            $collection->index('google_id');

            // Filter admin berdasarkan role dan status aktif
            $collection->index(['role' => 1, 'is_active' => 1]);
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('admin_users', function (Blueprint $collection) {
            $collection->dropIndex(['email' => 1]);
            $collection->dropIndex(['google_id' => 1]);
            $collection->dropIndex(['role' => 1, 'is_active' => 1]);
        });
    }
};
