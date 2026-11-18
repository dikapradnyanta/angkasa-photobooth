<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use Illuminate\Database\Seeder;

/**
 * Seeder untuk membuat akun admin awal di AngkasaBooth.
 *
 * Jalankan: php artisan db:seed --class=AdminUserSeeder
 * atau via dev.sh: ./dev.sh seed
 *
 * PENTING: Seeder ini hanya untuk environment dev/staging.
 * Untuk production, buat admin via Google OAuth atau artisan command.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin default (login via email+password) — hanya untuk dev
        if (app()->isLocal()) {
            AdminUser::updateOrCreate(
                ['email' => 'admin@angkasabooth.dev'],
                [
                    'name' => 'Dev Admin',
                    'password' => 'password123',
                    'role' => 'admin',
                    'is_active' => true,
                ]
            );

            AdminUser::updateOrCreate(
                ['email' => 'superadmin@angkasabooth.dev'],
                [
                    'name' => 'Dev Superadmin',
                    'password' => 'password123',
                    'role' => 'superadmin',
                    'is_active' => true,
                ]
            );

            $this->command->info('✅ Dev admin accounts seeded:');
            $this->command->table(
                ['Email', 'Password', 'Role'],
                [
                    ['admin@angkasabooth.dev', 'password123', 'admin'],
                    ['superadmin@angkasabooth.dev', 'password123', 'superadmin'],
                ]
            );
        }

        // Admin untuk Google OAuth — tambahkan email yang diizinkan login via Google
        // Kosong secara default; tim menambahkan via artisan command atau manual
        $this->command->warn('ℹ️  Tambahkan email tim ke koleksi admin_users untuk login Google OAuth.');
    }
}
