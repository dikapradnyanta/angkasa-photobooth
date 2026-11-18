<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * HealthChecker — AB-31.
 *
 * Memeriksa dependensi kritis. Hanya mengembalikan status boolean per komponen
 * (tanpa pesan error) supaya endpoint publik tidak membocorkan detail internal.
 */
class HealthChecker
{
    /**
     * @return array<string, bool>
     */
    public function checks(): array
    {
        return [
            'database' => $this->database(),
            'cache' => $this->cache(),
        ];
    }

    public function database(): bool
    {
        try {
            DB::connection('mongodb')->getMongoDB()->command(['ping' => 1]);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function cache(): bool
    {
        try {
            $key = 'health:'.bin2hex(random_bytes(4));
            Cache::put($key, 'ok', 10);
            $ok = Cache::get($key) === 'ok';
            Cache::forget($key);

            return $ok;
        } catch (Throwable) {
            return false;
        }
    }
}
