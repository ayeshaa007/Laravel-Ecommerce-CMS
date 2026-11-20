<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\OrderItem;

class Order extends Model
{
    public const PAYMENT_METHODS = [
        'cod' => 'Cash on Delivery',
    ];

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
