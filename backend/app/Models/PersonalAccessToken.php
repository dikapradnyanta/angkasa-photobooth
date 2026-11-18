<?php

namespace App\Models;

use Carbon\Carbon;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;
use MongoDB\Laravel\Eloquent\DocumentModel;

/**
 * Model PersonalAccessToken berbasis MongoDB.
 *
 * Meng-extend model token bawaan Sanctum (agar kompatibel dengan
 * `Laravel\Sanctum\NewAccessToken`) sekaligus memakai trait DocumentModel
 * milik mongodb/laravel-mongodb agar query Eloquent diarahkan ke MongoDB
 * (bukan SQL/PDO).
 *
 * Didaftarkan di AppServiceProvider via Sanctum::usePersonalAccessTokenModel().
 *
 * @property string $_id
 * @property string $tokenable_id
 * @property string $tokenable_type
 * @property string $name
 * @property string $token (SHA-256 hash dari plaintext token)
 * @property array $abilities
 * @property Carbon|null $last_used_at
 * @property Carbon|null $expires_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class PersonalAccessToken extends SanctumPersonalAccessToken
{
    use DocumentModel;

    protected $connection = 'mongodb';

    protected $collection = 'personal_access_tokens';

    protected $primaryKey = '_id';

    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'token',
        'abilities',
        'expires_at',
    ];

    protected $hidden = [
        'token',
    ];

    protected $casts = [
        'abilities' => 'json',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /**
     * Cek apakah token punya ability tertentu.
     */
    public function can($ability): bool
    {
        $abilities = $this->abilities ?? [];

        return in_array('*', $abilities)
            || array_key_exists($ability, array_flip($abilities))
            || in_array($ability, $abilities);
    }

    /**
     * Cek apakah token tidak punya ability tertentu.
     */
    public function cant($ability): bool
    {
        return ! $this->can($ability);
    }

    /**
     * Cari token berdasarkan plain text token.
     * Dipanggil Sanctum saat memvalidasi Bearer token.
     */
    public static function findToken($token)
    {
        if (! str_contains($token, '|')) {
            return static::where('token', hash('sha256', $token))->first();
        }

        [$id, $token] = explode('|', $token, 2);

        $instance = static::find($id);

        if ($instance) {
            return hash_equals($instance->token, hash('sha256', $token)) ? $instance : null;
        }

        return null;
    }
}
