<?php

namespace App\Services;

use App\Contracts\StorageInterface;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class CloudinaryStorageService implements StorageInterface
{
    private string $cloudName;

    private string $apiKey;

    private string $apiSecret;

    private bool $secure;

    public function __construct()
    {
        $config = config('services.cloudinary', []);

        $this->cloudName = (string) ($config['cloud_name'] ?? '');
        $this->apiKey = (string) ($config['api_key'] ?? '');
        $this->apiSecret = (string) ($config['api_secret'] ?? '');
        $this->secure = (bool) ($config['secure'] ?? true);
    }

    /**
     * Validasi dilakukan saat dipakai (bukan di constructor) agar container
     * tetap bisa me-resolve service ini saat boot (mis. package:discover di CI
     * ketika .env belum ada).
     */
    private function ensureConfigured(): void
    {
        if ($this->cloudName === '' || $this->apiKey === '' || $this->apiSecret === '') {
            throw new RuntimeException('Konfigurasi Cloudinary belum lengkap.');
        }
    }

    public function upload(UploadedFile $file, array $options = []): array
    {
        $this->ensureConfigured();

        [$endpoint, $multipart, $resourceType] = $this->uploadRequestParts($options);

        $response = Http::asMultipart()
            ->attach('file', fopen($file->getRealPath(), 'r'), $file->getClientOriginalName())
            ->post($endpoint, $multipart);

        return $this->parseUploadResponse($response, $resourceType);
    }

    public function uploadMany(array $files, array $options = []): array
    {
        if ($files === []) {
            return [];
        }

        $this->ensureConfigured();

        [$endpoint, $multipart, $resourceType] = $this->uploadRequestParts($options);
        $keys = [];

        foreach (array_keys($files) as $key) {
            $keys['file-'.$key] = $key;
        }

        $responses = [];
        $streams = [];

        try {
            $responses = Http::pool(function (Pool $pool) use ($files, $endpoint, $multipart, &$streams) {
                foreach ($files as $key => $file) {
                    $stream = fopen($file->getRealPath(), 'r');
                    if ($stream === false) {
                        throw new RuntimeException('Gagal membuka berkas sementara foto.');
                    }

                    $streams[$key] = $stream;

                    $pool->as('file-'.$key)
                        ->asMultipart()
                        ->attach('file', $stream, $file->getClientOriginalName())
                        ->post($endpoint, $multipart);
                }
            });
        } finally {
            foreach ($streams as $stream) {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }

        $results = [];
        $error = null;

        foreach ($keys as $poolKey => $key) {
            $response = $responses[$poolKey] ?? null;

            try {
                if ($response instanceof Throwable) {
                    throw new RuntimeException('Gagal upload ke Cloudinary: '.$response->getMessage());
                }

                if (! $response instanceof Response) {
                    throw new RuntimeException('Respons upload Cloudinary tidak valid.');
                }

                $results[$key] = $this->parseUploadResponse($response, $resourceType);
            } catch (Throwable $e) {
                $error ??= $e;
            }
        }

        if ($error !== null) {
            foreach ($results as $result) {
                if (! empty($result['public_id'])) {
                    try {
                        $this->delete($result['public_id'], ['invalidate' => true]);
                    } catch (Throwable) {
                        // Biarkan foto yatim dihapus retensi manual; error utama tetap dilaporkan.
                    }
                }
            }

            throw $error;
        }

        return $results;
    }

    public function delete(string $publicId, array $options = []): bool
    {
        $this->ensureConfigured();

        $resourceType = $options['resource_type'] ?? 'image';
        $endpoint = sprintf(
            'https://api.cloudinary.com/v1_1/%s/%s/destroy',
            $this->cloudName,
            $resourceType
        );

        $params = [
            'public_id' => $publicId,
            'timestamp' => time(),
        ];

        if (isset($options['invalidate'])) {
            $params['invalidate'] = $options['invalidate'] ? 'true' : 'false';
        }

        $params['signature'] = $this->sign($params);
        $params['api_key'] = $this->apiKey;

        $response = Http::asForm()->post($endpoint, $params);

        if (! $response->successful()) {
            return false;
        }

        return ($response->json('result') ?? '') === 'ok';
    }

    /**
     * @return array{0: string, 1: array<int, array{name: string, contents: string}>, 2: string}
     */
    private function uploadRequestParts(array $options): array
    {
        $resourceType = $options['resource_type'] ?? 'image';
        $endpoint = sprintf(
            'https://api.cloudinary.com/v1_1/%s/%s/upload',
            $this->cloudName,
            $resourceType
        );

        $params = array_filter([
            'folder' => $options['folder'] ?? null,
            'public_id' => $options['public_id'] ?? null,
            'overwrite' => isset($options['overwrite']) ? ($options['overwrite'] ? 'true' : 'false') : null,
            'invalidate' => isset($options['invalidate']) ? ($options['invalidate'] ? 'true' : 'false') : null,
        ], fn ($value) => $value !== null);

        $params['timestamp'] = time();
        $params['signature'] = $this->sign($params);

        $multipart = [
            ['name' => 'api_key', 'contents' => $this->apiKey],
        ];

        foreach ($params as $key => $value) {
            $multipart[] = ['name' => $key, 'contents' => (string) $value];
        }

        return [$endpoint, $multipart, $resourceType];
    }

    private function parseUploadResponse(Response $response, string $resourceType): array
    {
        if (! $response->successful()) {
            throw new RuntimeException(
                'Gagal upload ke Cloudinary: '.($response->json('error.message') ?? $response->body())
            );
        }

        $data = $response->json();
        $secureUrl = $data['secure_url'] ?? ($data['url'] ?? null);
        $url = $this->secure ? ($secureUrl ?? $data['url'] ?? null) : ($data['url'] ?? $secureUrl);

        return [
            'public_id' => $data['public_id'] ?? null,
            'url' => $url,
            'secure_url' => $secureUrl,
            'thumbnail_url' => $data['thumbnail_url'] ?? $secureUrl ?? $url,
            'format' => $data['format'] ?? null,
            'width' => isset($data['width']) ? (int) $data['width'] : null,
            'height' => isset($data['height']) ? (int) $data['height'] : null,
            'bytes' => isset($data['bytes']) ? (int) $data['bytes'] : null,
            'resource_type' => $data['resource_type'] ?? $resourceType,
            'raw' => $data,
        ];
    }

    /**
     * @param  array<string, scalar|null>  $params
     */
    private function sign(array $params): string
    {
        $filtered = array_filter($params, fn ($value) => $value !== null && $value !== '');
        ksort($filtered);

        $pairs = [];
        foreach ($filtered as $key => $value) {
            if ($key === 'file' || $key === 'api_key' || $key === 'signature') {
                continue;
            }
            $pairs[] = $key.'='.$value;
        }

        return sha1(implode('&', $pairs).$this->apiSecret);
    }
}
