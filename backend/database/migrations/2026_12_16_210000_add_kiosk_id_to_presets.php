<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Preset jadi milik booth (AB-79).
 *
 * `kiosk_id` nullable: preset lama / preset superadmin bernilai null dan
 * tetap dipakai semua booth sebagai katalog bersama. Preset yang dibuat
 * operator dari dashboard terisi kiosk_id miliknya sehingga hanya tampil di
 * booth tersebut.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('presets', function (Blueprint $collection) {
            $collection->index(['kiosk_id' => 1, 'is_active' => 1, 'sort_order' => 1]);
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('presets', function (Blueprint $collection) {
            $collection->dropIndex(['kiosk_id' => 1, 'is_active' => 1, 'sort_order' => 1]);
        });
    }
};
