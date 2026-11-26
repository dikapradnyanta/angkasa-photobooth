<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Index migration untuk koleksi `presets`.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('presets', function (Blueprint $collection) {
            // Slug harus unik (digunakan di URL/API)
            $collection->unique('slug');

            // Filter preset aktif, diurutkan untuk UI kiosk
            $collection->index(['is_active' => 1, 'sort_order' => 1]);

            // Filter berdasarkan harga (untuk future fitur filter/sort)
            $collection->index('price_idr');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('presets', function (Blueprint $collection) {
            $collection->dropIndex(['slug' => 1]);
            $collection->dropIndex(['is_active' => 1, 'sort_order' => 1]);
            $collection->dropIndex(['price_idr' => 1]);
        });
    }
};
