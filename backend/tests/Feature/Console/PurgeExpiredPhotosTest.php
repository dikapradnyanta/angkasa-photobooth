<?php

namespace Tests\Feature\Console;

use App\Contracts\StorageInterface;
use App\Models\Session;
use Illuminate\Support\Facades\Log;
use Mockery;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

#[Group('retention')]
#[Group('ab87')]
class PurgeExpiredPhotosTest extends TestCase
{
    use RefreshMongoDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearMongoCollections(['photo_sessions']);
    }

    // =========================================================================
    // Helper — buat session
    // =========================================================================

    private function makeSession(array $overrides = []): Session
    {
        return Session::create(array_merge([
            'kiosk_id' => 'kiosk-retention-test',
            'preset_id' => 'preset-retention-test',
            'status' => 'DONE',
            'session_number' => rand(1000, 9999),
            'amount_idr' => 50000,
            'photos' => [
                [
                    'cloudinary_id' => 'angkasa/photo-'.uniqid(),
                    'url' => 'https://res.cloudinary.com/test/image/upload/photo.jpg',
                    'thumbnail_url' => 'https://res.cloudinary.com/test/image/upload/thumb.jpg',
                    'taken_at' => now()->toIso8601String(),
                ],
            ],
            'decoration_data' => [],
            'completed_at' => now()->subDays(2),
            'share_link_expires_at' => now()->subHours(2),   // sudah expired
        ], $overrides));
    }

    private function mockStorage(bool $deleteReturns = true): StorageInterface
    {
        $mock = Mockery::mock(StorageInterface::class);
        $mock->shouldReceive('delete')
            ->andReturn($deleteReturns);

        return $mock;
    }

    // =========================================================================
    // A. Skenario Utama
    // =========================================================================

    #[Test]
    public function hapus_foto_sesi_yang_share_link_sudah_kedaluwarsa(): void
    {
        $session = $this->makeSession();
        $cloudinaryId = $session->photos[0]['cloudinary_id'];

        $mock = Mockery::mock(StorageInterface::class);
        $mock->shouldReceive('delete')
            ->once()
            ->with($cloudinaryId, Mockery::any())
            ->andReturn(true);

        $this->app->instance(StorageInterface::class, $mock);

        $this->artisan('photos:purge-expired')
            ->assertExitCode(0);

        // Photos harus dikosongkan di DB
        $session->refresh();
        $this->assertEmpty($session->photos);
        $this->assertNull($session->final_image_url);
    }

    #[Test]
    public function tidak_menghapus_foto_sesi_yang_belum_kedaluwarsa(): void
    {
        // Share link masih valid — tidak boleh dihapus
        $this->makeSession([
            'share_link_expires_at' => now()->addHours(10),  // belum expired
        ]);

        $mock = Mockery::mock(StorageInterface::class);
        $mock->shouldReceive('delete')->never();  // tidak boleh dipanggil!

        $this->app->instance(StorageInterface::class, $mock);

        $this->artisan('photos:purge-expired')
            ->assertExitCode(0);
    }

    #[Test]
    public function tidak_menghapus_foto_sesi_non_done(): void
    {
        // Status bukan DONE (misal CANCELLED dengan share_link_expires_at lewat)
        $this->makeSession([
            'status' => 'CANCELLED',
            'share_link_expires_at' => now()->subHours(5),
        ]);

        $mock = Mockery::mock(StorageInterface::class);
        $mock->shouldReceive('delete')->never();

        $this->app->instance(StorageInterface::class, $mock);

        $this->artisan('photos:purge-expired')
            ->assertExitCode(0);
    }

    #[Test]
    public function metadata_sesi_tetap_ada_setelah_foto_dihapus(): void
    {
        $session = $this->makeSession([
            'amount_idr' => 75000,
        ]);
        $sessionId = (string) $session->_id;

        $this->app->instance(StorageInterface::class, $this->mockStorage(true));

        $this->artisan('photos:purge-expired')->assertExitCode(0);

        // Sesi masih ada di DB
        $found = Session::find($sessionId);
        $this->assertNotNull($found, 'Sesi harus tetap ada di database');
        $this->assertEquals('DONE', $found->status);
        $this->assertEquals(75000, $found->amount_idr);
        // Photos sudah dikosongkan
        $this->assertEmpty($found->photos);
    }

    #[Test]
    public function idempoten_sesi_yang_sudah_bersih_dilewati(): void
    {
        // Sesi expired tapi photos sudah kosong (sudah diproses sebelumnya)
        $this->makeSession([
            'photos' => [],  // sudah bersih
        ]);

        $mock = Mockery::mock(StorageInterface::class);
        $mock->shouldReceive('delete')->never();  // tidak boleh dipanggil lagi

        $this->app->instance(StorageInterface::class, $mock);

        $this->artisan('photos:purge-expired')
            ->assertExitCode(0);
    }

    // =========================================================================
    // B. Error Handling
    // =========================================================================

    #[Test]
    public function kegagalan_cloudinary_dicatat_di_log_dan_job_tetap_berjalan(): void
    {
        $session1 = $this->makeSession();
        $session2 = $this->makeSession();

        // Cloudinary selalu gagal (return false)
        $mock = Mockery::mock(StorageInterface::class);
        $mock->shouldReceive('delete')->andReturn(false);

        $this->app->instance(StorageInterface::class, $mock);

        Log::shouldReceive('warning')
            ->atLeast()->once()
            ->with('[photos:purge-expired] Cloudinary delete gagal (result != ok)', Mockery::any());

        Log::shouldReceive('info')->zeroOrMoreTimes();
        Log::shouldReceive('error')->zeroOrMoreTimes();

        // Job harus tetap selesai dengan exit code SUCCESS meski ada error
        $this->artisan('photos:purge-expired')
            ->assertExitCode(0);
    }

    #[Test]
    public function exception_cloudinary_dicatat_dan_job_lanjut_ke_foto_berikutnya(): void
    {
        $session = $this->makeSession([
            'photos' => [
                ['cloudinary_id' => 'angkasa/photo-akan-exception', 'url' => 'http://x.com/1.jpg', 'thumbnail_url' => 'http://x.com/t1.jpg', 'taken_at' => now()->toIso8601String()],
                ['cloudinary_id' => 'angkasa/photo-akan-sukses',    'url' => 'http://x.com/2.jpg', 'thumbnail_url' => 'http://x.com/t2.jpg', 'taken_at' => now()->toIso8601String()],
            ],
        ]);

        $callCount = 0;
        $mock = Mockery::mock(StorageInterface::class);
        $mock->shouldReceive('delete')
            ->twice()
            ->andReturnUsing(function () use (&$callCount) {
                $callCount++;
                if ($callCount === 1) {
                    throw new \RuntimeException('Cloudinary connection timeout');
                }

                return true; // foto ke-2 berhasil
            });

        $this->app->instance(StorageInterface::class, $mock);

        Log::shouldReceive('error')
            ->once()
            ->with('[photos:purge-expired] Exception saat hapus foto', Mockery::any());
        Log::shouldReceive('info')->zeroOrMoreTimes();
        Log::shouldReceive('warning')->zeroOrMoreTimes();

        // Job tidak crash meski ada exception
        $this->artisan('photos:purge-expired')
            ->assertExitCode(0);
    }

    #[Test]
    public function foto_tanpa_cloudinary_id_dilewati_tanpa_error(): void
    {
        $this->makeSession([
            'photos' => [
                // Foto tanpa cloudinary_id (edge case)
                ['url' => 'http://x.com/1.jpg', 'thumbnail_url' => 'http://x.com/t1.jpg', 'taken_at' => now()->toIso8601String()],
            ],
        ]);

        $mock = Mockery::mock(StorageInterface::class);
        $mock->shouldReceive('delete')->never();

        $this->app->instance(StorageInterface::class, $mock);

        $this->artisan('photos:purge-expired')
            ->assertExitCode(0);
    }

    // =========================================================================
    // C. Multiple Sessions
    // =========================================================================

    #[Test]
    public function memproses_semua_sesi_expired_bukan_hanya_satu(): void
    {
        $session1 = $this->makeSession();
        $session2 = $this->makeSession();
        $session3 = $this->makeSession();

        // Session 4 — belum expired, tidak boleh diproses
        $this->makeSession(['share_link_expires_at' => now()->addDays(1)]);

        $deletedIds = [];
        $mock = Mockery::mock(StorageInterface::class);
        $mock->shouldReceive('delete')
            ->times(3) // 3 sesi expired, masing-masing 1 foto
            ->andReturnUsing(function (string $publicId) use (&$deletedIds) {
                $deletedIds[] = $publicId;

                return true;
            });

        $this->app->instance(StorageInterface::class, $mock);

        $this->artisan('photos:purge-expired')->assertExitCode(0);

        $this->assertCount(3, $deletedIds);

        // Semua sesi expired sudah bersih
        foreach ([$session1, $session2, $session3] as $s) {
            $s->refresh();
            $this->assertEmpty($s->photos);
        }
    }

    #[Test]
    public function sesi_dengan_banyak_foto_semua_foto_dihapus(): void
    {
        $session = $this->makeSession([
            'photos' => [
                ['cloudinary_id' => 'angkasa/p1', 'url' => 'http://x.com/1.jpg', 'thumbnail_url' => 'http://x.com/t1.jpg', 'taken_at' => now()->toIso8601String()],
                ['cloudinary_id' => 'angkasa/p2', 'url' => 'http://x.com/2.jpg', 'thumbnail_url' => 'http://x.com/t2.jpg', 'taken_at' => now()->toIso8601String()],
                ['cloudinary_id' => 'angkasa/p3', 'url' => 'http://x.com/3.jpg', 'thumbnail_url' => 'http://x.com/t3.jpg', 'taken_at' => now()->toIso8601String()],
                ['cloudinary_id' => 'angkasa/p4', 'url' => 'http://x.com/4.jpg', 'thumbnail_url' => 'http://x.com/t4.jpg', 'taken_at' => now()->toIso8601String()],
            ],
        ]);

        $mock = Mockery::mock(StorageInterface::class);
        $mock->shouldReceive('delete')
            ->times(4)
            ->andReturn(true);

        $this->app->instance(StorageInterface::class, $mock);

        $this->artisan('photos:purge-expired')->assertExitCode(0);

        $session->refresh();
        $this->assertEmpty($session->photos);
    }

    // =========================================================================
    // D. Dry-Run Mode
    // =========================================================================

    #[Test]
    public function dry_run_tidak_menghapus_foto_apapun(): void
    {
        $session = $this->makeSession();
        $photosBefore = $session->photos;

        $mock = Mockery::mock(StorageInterface::class);
        $mock->shouldReceive('delete')->never();

        $this->app->instance(StorageInterface::class, $mock);

        $this->artisan('photos:purge-expired --dry-run')
            ->assertExitCode(0);

        $session->refresh();
        // Photos tidak berubah dalam dry-run
        $this->assertNotEmpty($session->photos);
        $this->assertCount(count($photosBefore), $session->photos);
    }

    // =========================================================================
    // E. Log Output
    // =========================================================================

    #[Test]
    public function job_mencatat_ringkasan_di_log(): void
    {
        $this->makeSession();

        $this->app->instance(StorageInterface::class, $this->mockStorage(true));

        Log::shouldReceive('info')
            ->once()
            ->with('[photos:purge-expired] Selesai', Mockery::on(function ($context) {
                return isset($context['total_sessions'])
                    && isset($context['total_photos'])
                    && isset($context['total_errors'])
                    && isset($context['dry_run']);
            }));

        $this->artisan('photos:purge-expired')->assertExitCode(0);
    }

    // =========================================================================
    // F. Command Keluar dengan SUCCESS
    // =========================================================================

    #[Test]
    public function command_exit_success_saat_tidak_ada_sesi_expired(): void
    {
        // DB kosong — tidak ada yang diproses
        $this->app->instance(StorageInterface::class, $this->mockStorage());

        $this->artisan('photos:purge-expired')
            ->assertExitCode(0);
    }

    #[Test]
    public function command_dapat_dijalankan_ulang_tanpa_efek_samping(): void
    {
        $session = $this->makeSession();

        $mock = Mockery::mock(StorageInterface::class);
        $mock->shouldReceive('delete')->once()->andReturn(true);

        $this->app->instance(StorageInterface::class, $mock);

        // Run pertama
        $this->artisan('photos:purge-expired')->assertExitCode(0);
        $session->refresh();
        $this->assertEmpty($session->photos);

        // Run kedua — session sudah bersih, delete tidak dipanggil lagi
        $mock2 = Mockery::mock(StorageInterface::class);
        $mock2->shouldReceive('delete')->never();
        $this->app->instance(StorageInterface::class, $mock2);

        $this->artisan('photos:purge-expired')->assertExitCode(0);
    }
}
