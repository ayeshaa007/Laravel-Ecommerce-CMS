<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Attach to any model whose create/update/delete by STAFF should be audited.
 * AuditLog::record() ignores non-staff actors, so storefront activity is never logged.
 *
 * Models may define `protected array $auditIgnore = ['quantity']` to skip
 * attributes that are tracked elsewhere (e.g. stock, which has its own ledger).
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $m) {
            AuditLog::record(static::auditAction('created'), $m, [], $m->getAttributes());
        });

        static::updated(function (Model $m) {
            $ignore = array_merge(['updated_at'], property_exists($m, 'auditIgnore') ? $m->auditIgnore : []);
            $changes = collect($m->getChanges())->except($ignore)->all();

            // Nothing meaningful changed (e.g. only stock quantity) -> no noise.
            if (empty($changes)) {
                return;
            }

            $old = collect($m->getOriginal())->only(array_keys($changes))->all();

            AuditLog::record(static::auditAction('updated'), $m, $old, $changes);
        });

        static::deleted(function (Model $m) {
            AuditLog::record(static::auditAction('deleted'), $m, $m->getAttributes(), []);
        });
    }

    protected static function auditAction(string $event): string
    {
        return strtolower(class_basename(static::class)).'.'.$event;
    }
}
