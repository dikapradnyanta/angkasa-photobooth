<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Kiosk;
use App\Models\Payment;
use App\Models\Preset;
use App\Models\Session;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

/**
 * Isolasi data per akun admin: setiap admin memakai kiosk sendiri,
 * admin lama tanpa kiosk_id dan superadmin tetap melihat data global.
 */
class KioskIsolationTest extends TestCase
{
    use RefreshMongoDatabase;

    #[Test]
    public function registration_creates_a_dedicated_kiosk(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Admin Satu',
            'email' => 'admin-satu@example.test',
            'password' => 'rahasia123',
        ])->assertCreated();

        $admin = AdminUser::where('email', 'admin-satu@example.test')->firstOrFail();

        $this->assertNotNull($admin->kiosk_id);
        $this->assertNotNull(Kiosk::find((string) $admin->kiosk_id));
        $this->assertSame(1, Kiosk::count());
    }

    #[Test]
    public function for_admin_backfills_a_kiosk_only_once(): void
    {
        $admin = AdminUser::factory()->create();
        $this->assertNull($admin->kiosk_id);

        $first = Kiosk::forAdmin($admin);
        $second = Kiosk::forAdmin($admin->fresh());

        $this->assertNotNull($first);
        $this->assertNotNull($second);
        $this->assertSame((string) $first->_id, (string) $second->_id);
        $this->assertSame(1, Kiosk::count());
    }

    #[Test]
    public function list_endpoints_only_show_the_logged_in_admins_kiosk(): void
    {
        [$adminA, $adminB, $sessionA, $sessionB] = $this->makeTwoIsolatedAdmins();
        $paymentB = Payment::factory()->create([
            'session_id' => (string) $sessionB->_id,
            'kiosk_id' => (string) $sessionB->kiosk_id,
        ]);

        Sanctum::actingAs($adminA);

        $sessionIds = collect($this->getJson('/api/admin/sessions')->assertOk()->json('data'))
            ->pluck('_id')->all();
        $this->assertContains((string) $sessionA->_id, $sessionIds);
        $this->assertNotContains((string) $sessionB->_id, $sessionIds);

        $invoiceRefs = collect($this->getJson('/api/admin/invoices')->assertOk()->json('data'))
            ->pluck('invoice_ref')->all();
        $this->assertNotContains($paymentB->invoice_ref, $invoiceRefs);

        auth()->forgetGuards();
        Sanctum::actingAs($adminB);

        $sessionIds = collect($this->getJson('/api/admin/sessions')->assertOk()->json('data'))
            ->pluck('_id')->all();
        $this->assertContains((string) $sessionB->_id, $sessionIds);
        $this->assertNotContains((string) $sessionA->_id, $sessionIds);

        $invoiceRefs = collect($this->getJson('/api/admin/invoices')->assertOk()->json('data'))
            ->pluck('invoice_ref')->all();
        $this->assertContains($paymentB->invoice_ref, $invoiceRefs);
    }

    #[Test]
    public function cross_kiosk_item_access_returns_403(): void
    {
        [$adminA, , , $sessionB] = $this->makeTwoIsolatedAdmins();
        $paymentB = Payment::factory()->create([
            'session_id' => (string) $sessionB->_id,
            'kiosk_id' => (string) $sessionB->kiosk_id,
        ]);

        Sanctum::actingAs($adminA);

        $this->getJson('/api/admin/sessions/'.$sessionB->_id)
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $this->patchJson('/api/admin/sessions/'.$sessionB->_id.'/status', ['status' => 'CAPTURING'])
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $this->postJson('/api/admin/invoices/'.$paymentB->_id.'/mark-paid')
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN');
    }

    #[Test]
    public function booth_session_uses_the_logged_in_admins_kiosk(): void
    {
        $kioskA = Kiosk::factory()->create(['name' => 'Kiosk A']);
        $kioskB = Kiosk::factory()->create(['name' => 'Kiosk B']);
        $adminA = AdminUser::factory()->create(['kiosk_id' => (string) $kioskA->_id]);
        $preset = Preset::factory()->create();

        auth()->forgetGuards();
        Sanctum::actingAs($adminA, ['booth']);

        $this->postJson('/api/booth/sessions', ['preset_id' => (string) $preset->_id])
            ->assertCreated();

        $session = Session::query()->orderBy('created_at', 'desc')->firstOrFail();
        $this->assertSame((string) $kioskA->_id, (string) $session->kiosk_id);
        $this->assertNotSame((string) $kioskB->_id, (string) $session->kiosk_id);
    }

    #[Test]
    public function admins_without_kiosk_and_superadmins_keep_global_scope(): void
    {
        $kiosk = Kiosk::factory()->create();
        Session::factory()->active()->create(['kiosk_id' => (string) $kiosk->_id]);

        Sanctum::actingAs(AdminUser::factory()->create());
        $this->getJson('/api/admin/sessions')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.current_page', 1);

        auth()->forgetGuards();
        $superadmin = AdminUser::factory()->superAdmin()->create([
            'kiosk_id' => (string) Kiosk::factory()->create()->_id,
        ]);
        Sanctum::actingAs($superadmin);

        $this->getJson('/api/admin/sessions')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    #[Test]
    public function cancelling_a_session_hides_it_from_history_and_invoices(): void
    {
        $kiosk = Kiosk::factory()->create();
        $admin = AdminUser::factory()->create(['kiosk_id' => (string) $kiosk->_id]);
        $session = Session::factory()->active()->create(['kiosk_id' => (string) $kiosk->_id]);
        $payment = Payment::factory()->create([
            'session_id' => (string) $session->_id,
            'kiosk_id' => (string) $kiosk->_id,
        ]);

        Sanctum::actingAs($admin);

        $this->deleteJson('/api/admin/sessions/'.$session->_id)
            ->assertOk()
            ->assertJsonPath('data.status', 'CANCELLED');

        $payment->refresh();
        $this->assertSame('FAILED', $payment->status);
        $this->assertNotNull($payment->cancelled_at);

        $this->getJson('/api/v1/sessions')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->getJson('/api/admin/invoices')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->getJson('/api/v1/sessions?status=Dibatalkan')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.status', 'CANCELLED');
    }

    /**
     * @return array{AdminUser, AdminUser, Session, Session}
     */
    private function makeTwoIsolatedAdmins(): array
    {
        $kioskA = Kiosk::factory()->create(['name' => 'Kiosk A']);
        $kioskB = Kiosk::factory()->create(['name' => 'Kiosk B']);
        $adminA = AdminUser::factory()->create(['kiosk_id' => (string) $kioskA->_id]);
        $adminB = AdminUser::factory()->create(['kiosk_id' => (string) $kioskB->_id]);
        $sessionA = Session::factory()->active()->create(['kiosk_id' => (string) $kioskA->_id]);
        $sessionB = Session::factory()->active()->create(['kiosk_id' => (string) $kioskB->_id]);

        return [$adminA, $adminB, $sessionA, $sessionB];
    }
}
