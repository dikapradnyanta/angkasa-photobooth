<?php

namespace Tests\Feature;

use App\Contracts\StorageInterface;
use App\Events\SessionStatusChanged;
use App\Models\Session;
use Illuminate\Support\Facades\Event;
use Mockery;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

#[Group('scheduler')]
class JobSafetyFixTest extends TestCase
{
    use RefreshMongoDatabase;

    #[Test]
    public function expiry_tidak_menimpa_status_yang_sudah_berubah_menjadi_done(): void
    {
        $session = Session::factory()->create([
            'status' => 'PENDING',
            'created_at' => now()->subMinutes(30),
        ]);
        $sessionId = (string) $session->getKey();

        Event::fake([SessionStatusChanged::class]);

        $raced = false;
        Session::retrieved(function (Session $retrieved) use ($sessionId, &$raced): void {
            if ($raced || (string) $retrieved->getKey() !== $sessionId) {
                return;
            }

            // Simulasi status berubah setelah SELECT, sebelum compare-and-set.
            $raced = true;
            Session::where('_id', $retrieved->getKey())->update(['status' => 'DONE']);
        });

        $this->artisan('sessions:expire-stale')->assertExitCode(0);

        $this->assertSame('DONE', $session->fresh()->status);
        Event::assertNotDispatched(SessionStatusChanged::class);
    }

    #[Test]
    public function purge_mempertahankan_foto_yang_gagal_dihapus(): void
    {
        $session = Session::factory()->create([
            'status' => 'DONE',
            'share_link_expires_at' => now()->subHour(),
            'final_image_url' => 'https://example.test/final.jpg',
            'photos' => [
                ['cloudinary_id' => 'angkasa/berhasil', 'url' => 'https://example.test/1.jpg'],
                ['cloudinary_id' => 'angkasa/gagal', 'url' => 'https://example.test/2.jpg'],
            ],
        ]);

        $storage = Mockery::mock(StorageInterface::class);
        $storage->shouldReceive('delete')
            ->twice()
            ->andReturnUsing(fn (string $publicId): bool => $publicId === 'angkasa/berhasil');
        $this->app->instance(StorageInterface::class, $storage);

        $this->artisan('photos:purge-expired')->assertExitCode(0);

        $fresh = $session->fresh();
        $this->assertSame(['angkasa/gagal'], array_column($fresh->photos, 'cloudinary_id'));
        $this->assertSame('https://example.test/final.jpg', $fresh->final_image_url);
    }

    #[Test]
    public function tidak_ada_listener_untuk_session_status_changed(): void
    {
        $this->assertArrayNotHasKey(SessionStatusChanged::class, Event::getRawListeners());
    }
}
