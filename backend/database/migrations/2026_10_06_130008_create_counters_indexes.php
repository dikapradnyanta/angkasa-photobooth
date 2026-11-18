<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Index migration untuk koleksi `counters`.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('counters', function (Blueprint $collection) {
            // Name harus unik — primary key untuk counter lookup
            $collection->unique('name');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('counters', function (Blueprint $collection) {
            $collection->dropIndex(['name' => 1]);
        });
    }
};
