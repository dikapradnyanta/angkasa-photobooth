<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Symfony\Component\Yaml\Yaml;

/**
 * Membuat spesifikasi OpenAPI API AngkasaBooth langsung dari kode
 * (route + controller) memakai Scramble, lalu menulisnya sebagai YAML.
 */
class GenerateApiDocs extends Command
{
    protected $signature = 'api:docs
        {--output= : Path file YAML hasil (default: docs/api/openapi.yaml)}';

    protected $description = 'Generate dokumentasi API OpenAPI dari kode ke docs/api/openapi.yaml';

    public function handle(): int
    {
        $output = $this->option('output') ?: base_path('../docs/api/openapi.yaml');
        $scratch = storage_path('app/scramble-spec.json');

        File::ensureDirectoryExists(dirname($scratch));
        Artisan::call('scramble:export', ['--path' => $scratch], $this->getOutput());

        $spec = json_decode(File::get($scratch), true, flags: JSON_THROW_ON_ERROR);
        File::delete($scratch);

        $yaml = "# Generated otomatis oleh `php artisan api:docs` — jangan diedit manual.\n"
            .Yaml::dump($spec, 32, 2); // shortcut: symfony/yaml dipakai sebagai dependency transitif (laravel/boost → laravel/roster), Declarekan di require-dev bila boost dihapus.

        File::ensureDirectoryExists(dirname($output));
        File::put($output, $yaml);

        $this->info('Spesifikasi API ditulis ke '.$output);

        return self::SUCCESS;
    }
}
