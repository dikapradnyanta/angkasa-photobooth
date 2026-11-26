<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Index migration untuk koleksi `assets`.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('assets', function (Blueprint $collection) {
            // Cloudinary ID harus unik
            $collection->unique('cloudinary_id');

            // Filter dan sort asset per tipe di UI
            $collection->index(['type' => 1, 'is_active' => 1, 'sort_order' => 1]);

            // Filter asset berdasarkan tag (e.g. 'holiday', 'birthday')
            // multikey index otomatis untuk array field
            $collection->index('tags');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('assets', function (Blueprint $collection) {
            $collection->dropIndex(['cloudinary_id' => 1]);
            $collection->dropIndex(['type' => 1, 'is_active' => 1, 'sort_order' => 1]);
            $collection->dropIndex(['tags' => 1]);
        });
    }
};
