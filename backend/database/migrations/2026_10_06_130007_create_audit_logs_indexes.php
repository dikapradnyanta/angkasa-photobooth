<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Index migration untuk koleksi `audit_logs`.
 *
 * Koleksi ini append-only dan tumbuh besar — index sangat penting.
 * Pertimbangkan TTL index untuk auto-delete log lama (default: 90 hari).
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('audit_logs', function (Blueprint $collection) {
            // Filter log per admin
            $collection->index(['admin_user_id' => 1, 'created_at' => -1]);

            // Filter log berdasarkan aksi (e.g. 'session.cancel')
            $collection->index(['action' => 1, 'created_at' => -1]);

            // Filter log berdasarkan resource yang dikenai aksi
            $collection->index(['resource_type' => 1, 'resource_id' => 1, 'created_at' => -1]);

            // Timeline semua aksi (dashboard audit)
            $collection->index(['created_at' => -1]);

            // TTL index: hapus log otomatis setelah 90 hari
            // MongoDB menghapus dokumen di mana created_at < (now - 90 hari)
            $collection->index(['created_at' => 1], [
                'name' => 'audit_logs_ttl',
                'expireAfterSeconds' => 60 * 60 * 24 * 90,  // 90 hari
            ]);
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('audit_logs', function (Blueprint $collection) {
            $collection->dropIndex(['admin_user_id' => 1, 'created_at' => -1]);
            $collection->dropIndex(['action' => 1, 'created_at' => -1]);
            $collection->dropIndex(['resource_type' => 1, 'resource_id' => 1, 'created_at' => -1]);
            $collection->dropIndex(['created_at' => -1]);
            $collection->dropIndex('audit_logs_ttl');
        });
    }
};
