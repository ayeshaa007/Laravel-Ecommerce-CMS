<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\OrderItem;
use App\Models\Concerns\Auditable;

class Order extends Model
{
    use Auditable;

    public const PAYMENT_METHODS = [
        'cod' => 'Cash on Delivery',
    ];

    public const STATUSES = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
        ];
    }

    public function scopeActive($query)
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived($query)
    {
        return $query->whereNotNull('archived_at');
    }

    /**
     * Orders that represent a completed, revenue-recognised sale.
     * COD revenue is recognised on delivery; archived delivered orders
     * remain eligible for historical financial reporting.
     */
    public function scopeRevenueEligible($query)
    {
        return $query->where('status', 'delivered');
    }

    public function getIsArchivedAttribute(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * Archived orders are historical records. Their status must never change
     * after archiving, otherwise stock and revenue reporting can diverge.
     */
    protected static function booted(): void
    {
        static::updating(function (Order $order) {
            if ($order->getOriginal('archived_at') !== null && $order->isDirty('status')) {
                throw new \DomainException('Archived orders are read-only.');
            }
        });
    }

    /**
     * Allowed status transitions. A cancelled order can only be reopened
     * (back to pending); it can never jump straight to shipped/delivered.
     */
    public const TRANSITIONS = [
        'pending'    => ['processing', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped'    => ['delivered', 'cancelled'],
        'delivered'  => [],
        'cancelled'  => ['pending'],
    ];

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getHasDeliveryDetailsAttribute()
    {
        return filled($this->address);
    }

    public function getContactNameAttribute()
    {
        return $this->customer_name ?: $this->user?->name;
    }

    public function getContactEmailAttribute()
    {
        return $this->customer_email ?: $this->user?->email;
    }

    public function getPaymentMethodLabelAttribute()
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? null;
    }
}
