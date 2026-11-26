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
    public function booth_presets_expose_all_active_frames_for_preset(): void
    {
        $first = $this->makeAsset($this->admin, ['name' => 'Frame Satu', 'layout' => 'single']);
        $second = $this->makeAsset($this->admin, ['name' => 'Frame Dua', 'layout' => 'sheet']);

        Preset::factory()->create([
            'is_active' => true,
            'layout' => ['active_frame_ids' => [(string) $first->_id, (string) $second->_id]],
        ]);

        auth()->forgetGuards();
        Sanctum::actingAs($this->admin, ['booth']);
        $response = $this->getJson('/api/booth/presets')
            ->assertOk()
            ->assertJsonPath('data.0.frames.0.name', 'Frame Satu')
            ->assertJsonPath('data.0.frames.1.name', 'Frame Dua')
            ->assertJsonPath('data.0.frame_geometry.name', 'Frame Satu');

        $this->assertCount(2, $response->json('data.0.frames'));
    }

    #[Test]
    public function booth_presets_hide_frames_with_different_photo_count(): void
    {
        $threePose = $this->makeAsset($this->admin, [
            'name' => 'Frame 3 Pose',
            'layout' => 'single',
            'meta' => ['slots' => Asset::defaultFrameSlots(3, 'strip_2x6')],
        ]);
        $fourPose = $this->makeAsset($this->admin, [
            'name' => 'Frame 4 Pose',
            'layout' => 'single',
            'meta' => ['slots' => Asset::defaultFrameSlots(4, 'strip_2x6')],
        ]);

        Preset::factory()->create([
            'is_active' => true,
            'photo_count' => 3,
            'layout' => ['active_frame_ids' => [(string) $threePose->_id, (string) $fourPose->_id]],
        ]);

        auth()->forgetGuards();
        Sanctum::actingAs($this->admin, ['booth']);

        $this->getJson('/api/booth/presets')
            ->assertOk()
            ->assertJsonCount(1, 'data.0.frames')
            ->assertJsonPath('data.0.frames.0.asset_id', (string) $threePose->_id)
            ->assertJsonMissing(['name' => 'Frame 4 Pose']);
    }

    #[Test]
    public function booth_presets_resolve_exclusive_stickers_with_preset_ids_first(): void
    {
        $presetSticker = $this->makeAsset($this->admin, [
            'type' => 'STICKER',
            'name' => 'Stiker Preset',
            'sort_order' => 10,
        ]);
        $accountSticker = $this->makeAsset($this->admin, [
            'type' => 'STICKER',
            'name' => 'Stiker Akun',
            'sort_order' => 1,
        ]);
        $this->makeAsset($this->other, [
            'type' => 'STICKER',
            'name' => 'Stiker Admin Lain',
        ]);
        Preset::factory()->create([
            'is_active' => true,
            'layout' => ['active_sticker_ids' => [(string) $presetSticker->_id]],
        ]);

        Sanctum::actingAs($this->admin, ['booth']);
        $this->getJson('/api/booth/presets')
            ->assertOk()
            ->assertJsonCount(2, 'data.0.stickers')
            ->assertJsonPath('data.0.stickers.0.id', (string) $presetSticker->_id)
            ->assertJsonPath('data.0.stickers.0.name', 'Stiker Preset')
            ->assertJsonPath('data.0.stickers.1.id', (string) $accountSticker->_id)
            ->assertJsonMissing(['name' => 'Stiker Admin Lain']);
    }

    #[Test]
    public function store_validates_and_persists_normalized_frame_slots(): void
    {
        $storage = Mockery::mock(StorageInterface::class);
        $storage->shouldReceive('upload')->once()->andReturn([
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
                'frame_layer' => 'foreground',
            ],
            'slots' => [[
                'x' => 0.0434,
                'y' => 0.0265,
                'w' => 0.4133,
                'h' => 0.1839,
                'anchor' => 'top',
                'rotation' => 0,
                'shape' => 'rect',
                'fit' => 'contain',
                'focal_point' => ['x' => 0.5, 'y' => 0.5],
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
            ->assertJsonPath('data.meta.canvas.frame_layer', 'foreground')
            ->assertJsonPath('data.meta.slots.0.anchor', 'top')
            ->assertJsonPath('data.meta.slots.0.fit', 'contain');

        $meta['canvas']['frame_layer'] = 'bogus';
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
            'meta.canvas.frame_layer',
            'meta.slots.0',
            'meta.slots.0.x',
            'meta.slots.0.anchor',
        ]);
    }
}
