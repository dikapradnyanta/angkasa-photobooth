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
 * Mendukung dua metode login:
 *   1. Email + password (AdminLoginController)
 *   2. Google OAuth (GoogleAuthController) — password nullable
 *
 * @property string $_id
 * @property string $name
 * @property string $email
 * @property string|null $password
 * @property string|null $google_id Google OAuth sub-ID
 * @property string|null $avatar URL foto profil Google
 * @property string $role 'admin' | 'superadmin'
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
        'google_id',
        'avatar',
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

    /**
     * Apakah admin ini login via Google (tidak punya password lokal).
     */
    public function isGoogleUser(): bool
    {
        return ! empty($this->google_id);
    }

    /**
     * Format profil untuk response GET /api/auth/me.
     */
    public function toProfileArray(): array
    {
        return [
            'id' => (string) $this->_id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'avatar' => $this->avatar,
            'is_active' => $this->is_active,
            'auth_type' => $this->isGoogleUser() ? 'google' : 'password',
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
