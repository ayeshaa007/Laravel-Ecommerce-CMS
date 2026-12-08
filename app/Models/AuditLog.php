<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'admin_id',
        'action',
        'model_type',
        'model_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * A model without $timestamps must set created_at explicitly;
     * this model intentionally has no updated_at column.
     */
    public $timestamps = false;

    protected static function booted(): void
    {
        static::creating(function (AuditLog $log) {
            $log->created_at = $log->created_at ?? now();
        });
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * Record an audit entry. Silently skips unless the acting user is staff
     * (users.role = 'admin'), so customer activity is never logged.
     */
    public static function record(
        string $action,
        ?Model $model = null,
        array $old = [],
        array $new = []
    ): ?self {
        $user = auth()->user();

        if (!$user || $user->role !== 'admin') {
            return null;
        }

        $staffId = $user->id;

        return static::create([
            'admin_id'   => $staffId,
            'action'     => $action,
            'model_type' => $model ? $model::class : null,
            'model_id'   => $model?->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => request()?->ip(),
            'user_agent' => (string) request()?->userAgent(),
        ]);
    }

    /**
     * Record an audit entry for a CLI/system action where there may be no
     * authenticated user. The actor id is optional and may be null.
     */
    public static function recordSystem(
        string $action,
        ?Model $model = null,
        array $old = [],
        array $new = [],
        ?int $adminId = null
    ): ?self {
        return static::create([
            'admin_id'   => $adminId,
            'action'     => $action,
            'model_type' => $model ? $model::class : null,
            'model_id'   => $model?->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => request()?->ip(),
            'user_agent' => (string) request()?->userAgent(),
        ]);
    }
}
