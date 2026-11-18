<?php

namespace Tests;

use Illuminate\Support\Facades\DB;

/**
 * Trait RefreshMongoDatabase
 *
 * Pengganti RefreshDatabase untuk koneksi MongoDB.
 * MongoDB standalone (non-replica-set) tidak mendukung transaksi multi-dokumen,
 * sehingga RefreshDatabase bawaan Laravel akan error saat mencoba beginTransaction().
 *
 * Trait ini membersihkan koleksi MongoDB sebelum setiap test dengan cara
 * menghapus semua dokumen (truncate) agar tidak ada sisa data antar test.
 *
 * Penggunaan:
 *   class MyTest extends TestCase
 *   {
 *       use RefreshMongoDatabase;
 *   }
 */
trait RefreshMongoDatabase
{
    /**
     * Daftar koleksi MongoDB yang perlu dibersihkan sebelum setiap test.
     * Tambahkan koleksi baru di sini jika ada model baru.
     */
    protected array $mongoCollections = [
        'photo_sessions',
        'admin_users',
        'personal_access_tokens',
        'presets',
        'kiosks',
        'assets',
        'payments',
        'audit_logs',
        'settings',
        'counters',
        'sessions',
        'users',
        'password_reset_tokens',
        'daily_stats',
    ];

    /**
     * Hook otomatis Laravel setUpTraits.
     * Dipanggil oleh TestCase::setUp() -> setUpTraits() untuk SEMUA test
     * yang memakai trait ini, bahkan jika test class meng-override setUp().
     */
    public function setUpRefreshMongoDatabase(): void
    {
        $this->clearMongoCollections();
    }

    /**
     * Setup fallback jika test class tidak meng-override setUp().
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->clearMongoCollections();
    }

    /**
     * Hapus seluruh koleksi (termasuk index) agar setiap test mulai bersih.
     * Drop lebih aman dari deleteMany karena juga menghapus index yang mungkin
     * terbuat oleh migrasi SQL yang tidak sengaja berjalan di koneksi MongoDB
     * (contoh: create_users_table.php membuat koleksi `sessions` dengan index `id_1`).
     *
     * @param  array<string>|null  $collections  Koleksi yang di-clear; null membersihkan semua koleksi MongoDB.
     */
    protected function clearMongoCollections(?array $collections = null): void
    {
        $connection = DB::connection('mongodb');
        $targets = $collections ?? $this->mongoCollections;

        foreach ($targets as $collection) {
            try {
                $connection->getMongoDB()->dropCollection($collection);
            } catch (\Throwable) {
                try {
                    $connection->collection($collection)->raw(function ($col) {
                        try {
                            $col->deleteMany([]);
                        } catch (\Throwable) {
                        }
                    });
                } catch (\Throwable) {
                    // Koleksi belum ada — aman untuk diabaikan
                }
            }
        }
    }
}
