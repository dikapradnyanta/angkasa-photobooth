<?php

namespace Tests\Feature\Console;

use App\Models\AdminUser;
use App\Models\Kiosk;
use App\Models\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Tests untuk perintah `db:reset` — pengosongan database + pembuatan admin.
 */
#[Group('db-reset')]
class ResetDatabaseTest extends TestCase
{
    use RefreshMongoDatabase;

    #[Test]
    public function it_clears_data_and_creates_admin_with_kiosk(): void
    {
        Session::factory()->done()->create();

        $this->artisan('db:reset', [
            '--admin-email' => 'admin@angkasa.digital',
            '--admin-password' => 'angkasa nyahu',
            '--force' => true,
        ])->assertSuccessful();

        $this->assertSame(0, Session::query()->count(), 'Data lama harus hilang.');

        $admin = AdminUser::where('email', 'admin@angkasa.digital')->first();
        $this->assertNotNull($admin);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check('angkasa nyahu', $admin->password));
    }

    #[Test]
    public function it_fails_without_password(): void
    {
        $this->artisan('db:reset', ['--force' => true])->assertFailed();
    }

    #[Test]
    public function it_creates_kiosk_for_the_new_admin(): void
    {
        $this->artisan('db:reset', [
            '--admin-email' => 'admin@angkasa.digital',
            '--admin-password' => 'angkasa nyahu',
            '--force' => true,
        ])->assertSuccessful();

        $admin = AdminUser::where('email', 'admin@angkasa.digital')->first();
        $kiosk = Kiosk::where('_id', $admin->kiosk_id)->first();

        $this->assertNotNull($kiosk, 'Admin harus punya kiosk sendiri.');
    }

    #[Test]
    public function it_fails_for_invalid_role(): void
    {
        $this->artisan('db:reset', [
            '--admin-password' => 'angkasa nyahu',
            '--role' => 'root',
            '--force' => true,
        ])->assertFailed();
    }
}
