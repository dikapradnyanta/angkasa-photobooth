<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Migration ini sengaja dikosongkan.
 *
 * Personal access tokens untuk Sanctum disimpan di MongoDB melalui model
 * App\Models\PersonalAccessToken yang di-extend dengan DocumentModel.
 * Model ini sudah didaftarkan via Sanctum::usePersonalAccessTokenModel()
 * di AppServiceProvider — koleksi `personal_access_tokens` dibuat otomatis
 * oleh MongoDB saat pertama kali token dibuat, tanpa DDL SQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        // No-op: Sanctum tokens disimpan di MongoDB (PersonalAccessToken model).
    }

    public function down(): void
    {
        // No-op
    }
};
