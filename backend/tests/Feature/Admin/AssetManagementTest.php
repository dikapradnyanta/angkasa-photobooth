<?php

namespace Tests\Feature\Admin;

use App\Contracts\StorageInterface;
use App\Models\AdminUser;
use App\Models\Asset;
use App\Models\Preset;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Mockery;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Tests\RefreshMongoDatabase;
use Tests\TestCase;

#[Group('asset')]
class AssetManagementTest extends TestCase
{
    use RefreshMongoDatabase;

    private AdminUser $admin;

    private AdminUser $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearMongoCollections(['assets', 'admin_users', 'presets']);
        $this->admin = AdminUser::factory()->create();
        $this->other = AdminUser::factory()->create();
        Sanctum::actingAs($this->admin);
    }

    private function makeAsset(AdminUser $admin, array $overrides = []): Asset
    {
        return Asset::factory()->create(array_merge([
            'admin_user_id' => (string) $admin->_id,
            'type' => 'FRAME',
            'is_active' => true,
        ], $overrides));
    }

    #[Test]
    public function index_only_returns_assets_owned_by_authenticated_admin(): void
    {
        $mine = $this->makeAsset($this->admin, ['name' => 'Frame Saya']);
        $this->makeAsset($this->other, ['name' => 'Frame Orang Lain']);

        $this->getJson('/api/admin/assets')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Frame Saya')
            ->assertJsonMissing(['name' => 'Frame Orang Lain']);

        $this->getJson('/api/v1/assets')
            ->assertOk()
            ->assertJsonCount(1, 'data.frames')
            ->assertJsonPath('data.frames.0.id', (string) $mine->_id);
    }

    #[Test]
    public function show_update_and_delete_reject_other_admins_asset(): void
    {
        $theirs = $this->makeAsset($this->other);

        $this->getJson('/api/admin/assets/'.$theirs->_id)->assertNotFound();
        $this->patchJson('/api/admin/assets/'.$theirs->_id, ['name' => 'Diubah'])->assertNotFound();
        $this->deleteJson('/api/admin/assets/'.$theirs->_id)->assertNotFound();

        $this->assertNotNull(Asset::find($theirs->_id));
    }

    #[Test]
    public function store_assigns_asset_to_authenticated_admin(): void
    {
        $storage = Mockery::mock(StorageInterface::class);
        $storage->shouldReceive('upload')->once()->andReturn([
            'public_id' => 'angkasabooth/frame/test',
            'url' => 'https://res.cloudinary.com/demo/image/upload/sample.jpg',
            'secure_url' => 'https://res.cloudinary.com/demo/image/upload/sample.jpg',
            'thumbnail_url' => 'https://res.cloudinary.com/demo/image/upload/w_200/sample.jpg',
        ]);
        $this->app->instance(StorageInterface::class, $storage);

        $this->postJson('/api/admin/assets', [
            'name' => 'Frame Baru',
            'type' => 'FRAME',
            'file' => UploadedFile::fake()->image('frame.png'),
        ])->assertCreated()
            ->assertJsonPath('data.admin_user_id', (string) $this->admin->_id);
    }

    #[Test]
    public function booth_presets_only_resolve_frames_owned_by_authenticated_admin(): void
    {
        $frame = $this->makeAsset($this->other, ['type' => 'FRAME', 'layout' => 'sheet']);
        Preset::factory()->create([
            'is_active' => true,
            'layout' => ['active_frame_ids' => [(string) $frame->_id]],
        ]);

        Sanctum::actingAs($this->admin, ['booth']);
        $this->getJson('/api/booth/presets')
            ->assertOk()
            ->assertJsonPath('data.0.frame_layout', 'single');

        auth()->forgetGuards();
        Sanctum::actingAs($this->other, ['booth']);
        $this->getJson('/api/booth/presets')
            ->assertOk()
            ->assertJsonPath('data.0.frame_layout', 'sheet');
    }

    #[Test]
    public function store_validates_and_persists_normalized_frame_slots(): void
    {
        $storage = Mockery::mock(StorageInterface::class);
        $storage->shouldReceive('upload')->twice()->andReturn([
            'public_id' => 'angkasabooth/frame/test',
            'url' => 'https://res.cloudinary.com/demo/image/upload/sample.jpg',
            'secure_url' => 'https://res.cloudinary.com/demo/image/upload/sample.jpg',
            'thumbnail_url' => 'https://res.cloudinary.com/demo/image/upload/w_200/sample.jpg',
        ]);
        $this->app->instance(StorageInterface::class, $storage);

        $meta = [
            'canvas' => [
                'layout' => 'strip_2x6',
                'orientation' => 'portrait',
                'width' => 600,
                'height' => 1800,
                'duplicate' => true,
                'mirror' => false,
            ],
            'slots' => [[
                'x' => 0.08,
                'y' => 0.06,
                'w' => 0.84,
                'h' => 0.88,
                'anchor' => 'top-left',
                'rotation' => 0,
                'shape' => 'rect',
                'fit' => 'contain',
                'focal_point' => ['x' => 0.5, 'y' => 0.35],
                'background' => 'sample_edge',
            ]],
        ];

        $this->postJson('/api/admin/assets', [
            'name' => 'Frame Valid',
            'type' => 'FRAME',
            'file' => UploadedFile::fake()->image('frame.png'),
            'meta' => $meta,
        ])->assertCreated()
            ->assertJsonPath('data.meta.canvas.layout', 'strip_2x6')
            ->assertJsonPath('data.meta.slots.0.anchor', 'top-left')
            ->assertJsonPath('data.meta.slots.0.fit', 'contain');

        $meta['slots'][0]['x'] = 1.5;
        $meta['slots'][0]['y'] = 0.95;
        $meta['slots'][0]['anchor'] = 'bogus';
        $response = $this->postJson('/api/admin/assets', [
            'name' => 'Frame Invalid',
            'type' => 'FRAME',
            'file' => UploadedFile::fake()->image('frame.png'),
            'meta' => $meta,
        ]);

        $this->assertValidationError($response, [
            'meta.slots.0',
            'meta.slots.0.x',
            'meta.slots.0.anchor',
        ]);
    }
}
