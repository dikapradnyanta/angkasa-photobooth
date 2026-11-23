<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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
                'duplicate' => $layout === 'strip_2x6',
                'mirror' => false,
            ];
        }

        $slots = $meta['slots'] ?? [];
        if (! is_array($slots) || $slots === []) {
            $slots = self::defaultFrameSlots($photoCount, (string) ($canvas['layout'] ?? 'strip_2x6'));
        }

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
        $count = max(1, min(20, $photoCount));
        $columns = $layout === 'full_4r' ? (int) ceil(sqrt($count)) : 1;
        $rows = (int) ceil($count / $columns);
        $gap = 0.02;
        $padding = ['top' => 0.06, 'right' => 0.08, 'bottom' => 0.10, 'left' => 0.08];
        $width = (1 - $padding['left'] - $padding['right'] - ($columns - 1) * $gap) / $columns;
        $height = (1 - $padding['top'] - $padding['bottom'] - ($rows - 1) * $gap) / $rows;

        $slots = [];
        for ($index = 0; $index < $count; $index++) {
            $slots[] = [
                'x' => round($padding['left'] + ($index % $columns) * ($width + $gap), 4),
                'y' => round($padding['top'] + floor($index / $columns) * ($height + $gap), 4),
                'w' => round($width, 4),
                'h' => round($height, 4),
                'anchor' => 'top-left',
                'rotation' => 0,
                'shape' => 'rect',
                'fit' => 'cover',
                'focal_point' => ['x' => 0.5, 'y' => 0.35],
                'background' => 'transparent',
            ];
        }

        return $slots;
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
