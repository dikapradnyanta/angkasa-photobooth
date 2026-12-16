<?php

namespace App\Console\Commands;

use App\Models\AdminUser;
use App\Models\Kiosk;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Command: db:reset
 *
 * Mengosongkan database MongoDB (semua koleksi) lalu menjalankan ulang
 * migration dan membuat akun admin awal.
 *
 * Dipakai untuk environment bersih: setelah reset, admin login dengan
 * email+password, dan user baru bisa daftar lewat /admin/daftar (registrasi
 * otomatis membuat kiosk untuk admin tersebut).
 *
 * Collection yang di-drop ikut menghilangkan index-nya, karena itu `migrate`
 * dijalankan ulang supaya index koleksi terbentuk kembali.
 */
class ResetDatabase extends Command
{
    protected $signature = 'db:reset
        {--admin-email= : Email admin awal (default: admin@angkasa.digital)}
        {--admin-password= : Password admin awal}
        {--admin-name=Admin Angkasa : Nama admin awal}
        {--role=admin : Role admin awal (admin|superadmin)}
        {--force : Jalankan tanpa konfirmasi interaktif}';

    protected $description = 'Kosongkan database MongoDB, jalankan migration, lalu buat akun admin.';

    public function handle(): int
    {
        $email = strtolower((string) $this->option('admin-email') ?: 'admin@angkasa.digital');
        $password = (string) $this->option('admin-password');
        $role = (string) $this->option('role');

        if ($password === '') {
            $this->error('Password admin wajib diisi (--admin-password).');

            return self::FAILURE;
        }

        if (! in_array($role, ['admin', 'superadmin'], true)) {
            $this->error('Role harus admin atau superadmin.');

            return self::FAILURE;
        }

        $connection = DB::connection('mongodb');
        $database = $connection->getDatabaseName();

        $this->warn("Database yang akan dikosongkan: {$database}");

        if (! $this->option('force') && ! $this->confirm("Kosongkan database {$database}?")) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        $collections = $connection->getMongoDB()->listCollectionNames();

        // User Atlas production tidak punya izin dropDatabase — drop per koleksi.
        foreach ($collections as $name) {
            $connection->getMongoDB()->dropCollection($name);
        }
        $this->info('✔ Database dikosongkan ('.count($collections).' koleksi dihapus).');

        Artisan::call('migrate', ['--force' => true]);
        $this->info('✔ Migration dijalankan ulang (index koleksi dibuat ulang).');

        $admin = AdminUser::create([
            'name' => (string) $this->option('admin-name'),
            'email' => $email,
            'password' => $password,
            'role' => $role,
            'is_active' => true,
        ]);

        // Setiap admin punya kiosk sendiri; kiosk inilah yang dipakai booth.
        Kiosk::forAdmin($admin);

        $this->info("✔ Admin dibuat: {$admin->email} (role {$admin->role})");
        $this->line("  Password: {$password}");
        $this->line('  User baru bisa daftar di /admin/daftar (kiosk dibuat otomatis).');

        return self::SUCCESS;
    }
}
