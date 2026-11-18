<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\AdminUserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Model AdminUser — pengguna yang bisa login ke sistem admin AngkasaBooth.
 *
 * Disimpan di koleksi `admin_users` di MongoDB Atlas.
 * Auth menggunakan Sanctum token (bukan session).
 *
 * @property string $_id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string $role Values: 'admin' | 'superadmin'
 * @property bool $is_active
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class AdminUser extends Authenticatable
{
    /** @use HasFactory<AdminUserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Koleksi MongoDB (bukan tabel SQL).
     */
    protected $connection = 'mongodb';

    protected $collection = 'admin_users';

    /**
     * Field yang boleh di-mass-assign.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    /**
     * Field yang disembunyikan di serialisasi JSON.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Default attribute values.
     */
    protected $attributes = [
        'role' => 'admin',
        'is_active' => true,
    ];

    /**
     * Cast ke tipe yang tepat.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Scope: hanya admin yang aktif.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Cek apakah user punya role tertentu.
     */
    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Cek apakah user adalah superadmin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }
}
