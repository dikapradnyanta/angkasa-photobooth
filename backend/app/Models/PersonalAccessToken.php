<?php

namespace App\Models;

use Carbon\Carbon;
use Laravel\Sanctum\Contracts\HasAbilities;
use MongoDB\Laravel\Eloquent\Model as MongoModel;

/**
 * Model PersonalAccessToken berbasis MongoDB.
 *
 * Override default Sanctum PersonalAccessToken (yang berbasis SQL)
 * agar token admin disimpan di koleksi `personal_access_tokens` di MongoDB Atlas.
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
class PersonalAccessToken extends MongoModel implements HasAbilities
{
    protected $connection = 'mongodb';

    protected $collection = 'personal_access_tokens';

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
     * Relasi polymorphic ke model yang memiliki token.
     */
    public function tokenable()
    {
        return $this->morphTo('tokenable');
    }

    /**
     * Cek apakah token punya ability tertentu.
     */
    public function can(string $ability): bool
    {
        return in_array('*', $this->abilities)
            || array_key_exists($ability, array_flip($this->abilities))
            || in_array($ability, $this->abilities);
    }

    /**
     * Cek apakah token tidak punya ability tertentu.
     */
    public function cant(string $ability): bool
    {
        return ! $this->can($ability);
    }

    /**
     * Cari token berdasarkan plain text token.
     * Dipanggil Sanctum saat memvalidasi Bearer token.
     */
    public static function findToken(string $token): ?static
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
