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
 * @property array $meta Embedded: {width, height, format, size_bytes}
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
