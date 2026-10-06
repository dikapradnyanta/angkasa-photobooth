<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model as MongoModel;

/**
 * Model AuditLog — jejak aktivitas admin di sistem.
 *
 * Koleksi: `audit_logs`
 * Hanya untuk insert (append-only). Tidak ada update/delete pada dokumen ini.
 *
 * @property string $_id
 * @property string $admin_user_id ID admin yang melakukan aksi
 * @property string $admin_email Email admin (denormalized untuk mudah query)
 * @property string $action Nama aksi (e.g. 'session.cancel', 'preset.create')
 * @property string $resource_type Tipe resource (e.g. 'Session', 'Preset', 'Kiosk')
 * @property string|null $resource_id ID resource yang dikenai aksi
 * @property array $changes Embedded: {before, after} — diff perubahan
 * @property array $meta Extra context {ip, user_agent, request_id}
 * @property Carbon $created_at Waktu aksi (UTC)
 */
class AuditLog extends MongoModel
{
    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $collection = 'audit_logs';

    /**
     * Audit log bersifat append-only — tidak ada updated_at.
     */
    const UPDATED_AT = null;

    protected $fillable = [
        'admin_user_id',
        'admin_email',
        'action',
        'resource_type',
        'resource_id',
        'changes',
        'meta',
    ];

    protected $attributes = [
        'changes' => [],
        'meta' => [],
    ];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'meta' => 'array',
        ];
    }

    /**
     * Helper static untuk mencatat aksi admin.
     *
     * @param  string  $action  e.g. 'session.cancel'
     * @param  string  $resourceType  e.g. 'Session'
     * @param  array  $changes  ['before' => [...], 'after' => [...]]
     * @param  array  $meta  ['ip' => ..., 'user_agent' => ...]
     */
    public static function record(
        AdminUser $admin,
        string $action,
        string $resourceType,
        ?string $resourceId = null,
        array $changes = [],
        array $meta = []
    ): static {
        return static::create([
            'admin_user_id' => (string) $admin->_id,
            'admin_email' => $admin->email,
            'action' => $action,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'changes' => $changes,
            'meta' => $meta,
        ]);
    }

    /** Scope: filter by action */
    public function scopeForAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    /** Scope: filter by resource type */
    public function scopeForResource($query, string $type, ?string $id = null)
    {
        $query = $query->where('resource_type', $type);

        if ($id) {
            $query->where('resource_id', $id);
        }

        return $query;
    }
}
