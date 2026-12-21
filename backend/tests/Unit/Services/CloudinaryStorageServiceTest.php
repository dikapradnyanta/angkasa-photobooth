<?php

namespace Tests\Unit\Services;

use App\Services\CloudinaryStorageService;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CloudinaryStorageServiceTest extends TestCase
{
    #[Test]
    public function upload_many_sends_files_in_one_pool_and_preserves_keys(): void
    {
        config([
            'services.cloudinary' => [
                'cloud_name' => 'demo',
                'api_key' => 'key',
                'api_secret' => 'secret',
                'secure' => true,
            ],
        ]);

        Http::fake([
            'api.cloudinary.com/*' => Http::response([
                'public_id' => 'angkasabooth/sessions/s1/pose',
                'secure_url' => 'https://res.cloudinary.com/demo/image/upload/pose.jpg',
                'url' => 'http://res.cloudinary.com/demo/image/upload/pose.jpg',
                'thumbnail_url' => 'https://res.cloudinary.com/demo/image/upload/pose-thumb.jpg',
                'format' => 'jpg',
                'width' => 587,
                'height' => 800,
                'bytes' => 31768,
                'resource_type' => 'image',
            ], 200),
        ]);

        $service = new CloudinaryStorageService;
        $files = [
            'a' => UploadedFile::fake()->create('pose-1.jpg', 1, 'image/jpeg'),
            'b' => UploadedFile::fake()->create('pose-2.jpg', 1, 'image/jpeg'),
        ];

        $results = $service->uploadMany($files, ['folder' => 'angkasabooth/sessions/s1']);

        $this->assertSame(['a', 'b'], array_keys($results));
        $this->assertSame('angkasabooth/sessions/s1/pose', $results['a']['public_id']);
        $this->assertSame('https://res.cloudinary.com/demo/image/upload/pose.jpg', $results['b']['secure_url']);
        $this->assertSame('https://res.cloudinary.com/demo/image/upload/pose-thumb.jpg', $results['b']['thumbnail_url']);
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/v1_1/demo/image/upload')
            && $request->hasHeader('Content-Type')
            && str_contains($request->header('Content-Type')[0] ?? '', 'multipart/form-data'));
    }
}
