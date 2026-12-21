<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

class ApiDocsTest extends TestCase
{
    #[Test]
    public function spec_mencakup_semua_route_api(): void
    {
        $file = base_path('../docs/api/openapi.yaml');

        if (! is_file($file)) {
            $this->markTestSkipped('Dokumentasi API tidak ada pada checkout ini.');
        }

        $documented = array_keys(Yaml::parseFile($file)['paths']);

        $missing = [];

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();

            if (! str_starts_with($uri, 'api/')) {
                continue;
            }

            $path = '/'.ltrim(substr($uri, 4), '/');

            if (! in_array($path, $documented, true)) {
                $missing[] = $uri;
            }
        }

        $this->assertSame(
            [],
            $missing,
            'Route API belum terdokumentasi di docs/api/openapi.yaml — jalankan `php artisan api:docs`.'
        );
    }
}
