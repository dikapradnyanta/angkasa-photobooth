<?php

namespace Tests\Unit\Middleware;

use App\Http\Middleware\EnsureAdmin;
use App\Models\AdminUser;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Unit test untuk EnsureAdmin middleware.
 * Test ini tidak memerlukan DB (mock request langsung).
 */
class EnsureAdminTest extends TestCase
{
    private EnsureAdmin $middleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->middleware = new EnsureAdmin;
    }

    private function makeRequestWithUser(?object $user): Request
    {
        $request = Request::create('/api/admin/me', 'GET');
        $request->setUserResolver(fn () => $user);

        return $request;
    }

    #[Test]
    public function it_returns_401_when_no_user(): void
    {
        $request = $this->makeRequestWithUser(null);

        $response = $this->middleware->handle($request, fn ($r) => new JsonResponse(['ok' => true]));

        $this->assertEquals(401, $response->status());
        $this->assertEquals('UNAUTHENTICATED', $response->getData(true)['error']['code']);
    }

    #[Test]
    public function it_returns_403_when_user_is_not_admin_user_instance(): void
    {
        // User biasa (bukan AdminUser)
        $user = new User(['name' => 'Regular', 'email' => 'user@test.com']);
        $request = $this->makeRequestWithUser($user);

        $response = $this->middleware->handle($request, fn ($r) => new JsonResponse(['ok' => true]));

        $this->assertEquals(403, $response->status());
        $this->assertEquals('FORBIDDEN', $response->getData(true)['error']['code']);
    }

    #[Test]
    public function it_returns_403_when_admin_is_inactive(): void
    {
        $admin = new AdminUser;
        $admin->role = 'admin';
        $admin->is_active = false;

        $request = $this->makeRequestWithUser($admin);

        $response = $this->middleware->handle($request, fn ($r) => new JsonResponse(['ok' => true]));

        $this->assertEquals(403, $response->status());
        $this->assertEquals('ACCOUNT_INACTIVE', $response->getData(true)['error']['code']);
    }

    #[Test]
    public function it_returns_403_when_role_is_invalid(): void
    {
        $admin = new AdminUser;
        $admin->role = 'unknown_role';
        $admin->is_active = true;

        $request = $this->makeRequestWithUser($admin);

        $response = $this->middleware->handle($request, fn ($r) => new JsonResponse(['ok' => true]));

        $this->assertEquals(403, $response->status());
    }

    #[Test]
    public function it_passes_for_active_admin_with_admin_role(): void
    {
        $admin = new AdminUser;
        $admin->role = 'admin';
        $admin->is_active = true;

        $request = $this->makeRequestWithUser($admin);

        $passed = false;
        $this->middleware->handle($request, function ($r) use (&$passed) {
            $passed = true;

            return new JsonResponse(['ok' => true]);
        });

        $this->assertTrue($passed, 'Middleware harus melewati request admin aktif');
    }

    #[Test]
    public function it_passes_for_active_superadmin(): void
    {
        $admin = new AdminUser;
        $admin->role = 'superadmin';
        $admin->is_active = true;

        $request = $this->makeRequestWithUser($admin);

        $passed = false;
        $this->middleware->handle($request, function ($r) use (&$passed) {
            $passed = true;

            return new JsonResponse(['ok' => true]);
        });

        $this->assertTrue($passed);
    }
}
