<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    public const REASONS = [
        'restock',
        'order_placed',
        'order_cancelled',
        'order_archived',
        'manual_adjustment',
        'reservation',
        'reservation_released',
    ];

    protected $fillable = [
        'product_id',
        'quantity_delta',
        'quantity_after',
        'reason',
        'note',
        'reference_id',
        'reference_type',
        'user_id',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function reference()
    {
        return $this->morphTo();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
