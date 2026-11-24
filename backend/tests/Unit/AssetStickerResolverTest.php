<?php

namespace Tests\Unit;

use App\Models\Asset;
use App\Models\Preset;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AssetStickerResolverTest extends TestCase
{
    #[Test]
    public function resolve_sticker_assets_orders_preset_ids_first_and_deduplicates(): void
    {
        $presetSticker = new Asset([
            'name' => 'Stiker Preset',
            'url' => 'https://res.cloudinary.com/demo/image/upload/preset.png',
        ]);
        $presetSticker->_id = 'sticker-preset';

        $accountSticker = new Asset([
            'name' => 'Stiker Akun',
            'url' => 'https://res.cloudinary.com/demo/image/upload/account.png',
            'thumbnail_url' => 'https://res.cloudinary.com/demo/image/upload/w_200/account.png',
        ]);
        $accountSticker->_id = 'sticker-account';

        $preset = new Preset([
            'layout' => ['active_sticker_ids' => ['sticker-account']],
        ]);

        $resolved = Asset::resolveStickerAssets(
            collect([$presetSticker, $accountSticker, $presetSticker]),
            $preset
        );

        $this->assertSame(['sticker-account', 'sticker-preset'], array_column($resolved, 'id'));
        $this->assertSame('Stiker Akun', $resolved[0]['name']);
        $this->assertSame('https://res.cloudinary.com/demo/image/upload/w_200/account.png', $resolved[0]['src']);
        $this->assertSame('https://res.cloudinary.com/demo/image/upload/preset.png', $resolved[1]['src']);
    }
}
