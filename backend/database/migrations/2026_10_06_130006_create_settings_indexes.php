<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Index migration untuk koleksi `settings`.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('settings', function (Blueprint $collection) {
            // Key harus unik (singleton per key)
            $collection->unique('key');

            // Filter setting yang bisa diakses public (untuk kiosk tanpa auth)
            $collection->index('is_public');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('settings', function (Blueprint $collection) {
            $collection->dropIndex(['key' => 1]);
            $collection->dropIndex(['is_public' => 1]);
        });
    }
};
