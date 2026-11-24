<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Collection;
use MongoDB\Laravel\Eloquent\Model as MongoModel;

/**
 * Model Asset — file media yang dipakai di booth (frame, stiker, filter, musik).
 *
 * Koleksi: `assets`
 * File fisik disimpan di Cloudinary; model ini hanya menyimpan metadata.
 *
 * @property string $_id
 * @property string $name Nama display asset
 * @property string $type FRAME | STICKER | FILTER | MUSIC | BACKGROUND
 * @property string $cloudinary_id Public ID di Cloudinary
 * @property string $url URL CDN Cloudinary (secure_url)
 * @property string|null $thumbnail_url Thumbnail (untuk stiker/frame)
 * @property string $admin_user_id Admin pemilik asset
 * @property array $tags Array tag untuk kategorisasi
 * @property array $meta Embedded: {width, height, format, size_bytes, canvas, slots}
 * @property string $layout single (1 strip 2x6in) | sheet (1 lembar 4x6in)
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Asset extends MongoModel
{
    /** @use HasFactory<AssetFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $collection = 'assets';

    protected $fillable = [
        'name',
        'admin_user_id',
        'type',
        'cloudinary_id',
        'url',
        'thumbnail_url',
        'tags',
        'meta',
        'layout',
        'is_active',
        'sort_order',
    ];

    protected $attributes = [
        'is_active' => true,
        'sort_order' => 0,
        'tags' => [],
        'meta' => [],
        'layout' => 'single',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'meta' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** Tipe asset yang valid */
    const TYPES = ['FRAME', 'STICKER', 'FILTER', 'MUSIC', 'BACKGROUND'];

    /** Layout cetak frame yang valid */
    const FRAME_LAYOUTS = ['single', 'sheet'];

    private const FRAME_TEMPLATES = [
        3 => [
            'columns' => [0.0436, 0.5419],
            'rows' => [0.0905, 0.3245, 0.5585],
            'w' => 0.4136,
            'h' => 0.2145,
        ],
        4 => [
            'columns' => [0.0434, 0.5434],
            'rows' => [0.0265, 0.2354, 0.4443, 0.6532],
            'w' => 0.4133,
            'h' => 0.1839,
        ],
    ];

    public function framePhotoCount(): ?int
    {
        $slots = is_array($this->meta) ? ($this->meta['slots'] ?? null) : null;

        if (! is_array($slots) || count($slots) < 2 || count($slots) % 2 !== 0) {
            return null;
        }

        return intdiv(count($slots), 2);
    }

    /**
     * @return array<string, mixed>
     */
    public function frameGeometry(int $photoCount = 1): array
    {
        $meta = is_array($this->meta) ? $this->meta : [];
        $canvas = $meta['canvas'] ?? null;

        if (! is_array($canvas)) {
            $layout = $this->layout === 'sheet' ? 'full_4r' : 'strip_2x6';
            $width = (int) ($meta['width'] ?? ($layout === 'strip_2x6' ? 600 : 1200));
            $height = (int) ($meta['height'] ?? 1800);

            $canvas = [
                'layout' => $layout,
                'orientation' => $layout === 'full_4r' && $width > $height ? 'landscape' : 'portrait',
                'width' => $width,
                'height' => $height,
                'duplicate' => true,
                'mirror' => false,
                'frame_layer' => 'background',
            ];
        }

        $canvas['duplicate'] = true;
        $frameLayer = $canvas['frame_layer'] ?? 'background';
        $canvas['frame_layer'] = in_array($frameLayer, ['background', 'foreground'], true) ? $frameLayer : 'background';

        $storedSlots = $meta['slots'] ?? null;
        $slots = is_array($storedSlots) && $storedSlots !== []
            ? array_values(array_filter($storedSlots, fn ($slot): bool => is_array($slot)))
            : self::defaultFrameSlots($photoCount, (string) ($canvas['layout'] ?? 'strip_2x6'));

        return [
            'asset_id' => (string) $this->_id,
            'url' => $this->thumbnail_url ?? $this->url ?? null,
            'layout' => $this->layout,
            'canvas' => $canvas,
            'slots' => array_values($slots),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function defaultFrameSlots(int $photoCount, string $layout): array
    {
        $photos = $photoCount === 3 ? 3 : 4;
        $template = self::FRAME_TEMPLATES[$photos];
        $slots = [];

        foreach ($template['rows'] as $y) {
            foreach ($template['columns'] as $x) {
                $slots[] = [
                    'x' => $x,
                    'y' => $y,
                    'w' => $template['w'],
                    'h' => $template['h'],
                    'anchor' => 'top',
                    'rotation' => 0,
                    'shape' => 'rect',
                    'fit' => 'cover',
                    'focal_point' => ['x' => 0.5, 'y' => 0.5],
                    'background' => 'transparent',
                ];
            }
        }

        return $slots;
    }

    /**
     * @return array{id: string, name: string, src: string|null}
     */
    public function toStickerPayload(): array
    {
        return [
            'id' => (string) $this->_id,
            'name' => (string) $this->name,
            'src' => $this->thumbnail_url ?? $this->url ?? null,
        ];
    }

    /**
     * @param  Collection<int, Asset>  $stickers
     * @return array<int, array{id: string, name: string, src: string|null}>
     */
    public static function resolveStickerAssets(Collection $stickers, ?Preset $preset = null): array
    {
        $layout = $preset?->layout ?? [];
        $activeIds = array_values(array_map('strval', (array) ($layout['active_sticker_ids'] ?? [])));

        return $stickers
            ->unique(fn (Asset $sticker): string => (string) $sticker->_id)
            ->sortBy(function (Asset $sticker) use ($activeIds): int {
                $position = array_search((string) $sticker->_id, $activeIds, true);

                return $position === false ? PHP_INT_MAX : $position;
            })
            ->values()
            ->map(fn (Asset $sticker): array => $sticker->toStickerPayload())
            ->all();
    }

    /** Scope: asset aktif berdasarkan tipe */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', strtoupper($type))->where('is_active', true)->orderBy('sort_order');
    }

    /** Scope: aset berdasarkan tag */
    public function scopeWithTag($query, string $tag)
    {
        return $query->where('tags', $tag);
    }
}
