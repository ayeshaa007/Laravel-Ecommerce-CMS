<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Category;
use App\Models\Cart;
use App\Models\OrderItem;
use App\Models\Concerns\Auditable;

class Product extends Model
{
    use Auditable, SoftDeletes;

    /** Stock quantity has its own ledger (stock_movements); keep it out of the audit diff noise. */
    protected array $auditIgnore = ['quantity'];

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class)->latest('id');
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->quantity <= $this->low_stock_threshold;
    }

    public function scopeLowStock($query)
    {
        return $query->whereColumn('quantity', '<=', 'low_stock_threshold');
    }

    public function getImageUrlAttribute()
    {
        return $this->image ?: asset('images/placeholder.svg');
    }

    public function details()
    {
        return $this->hasOne(ProductDetail::class);
    }

     public function category(){
        return $this->belongsTo(Category::class);
    }

    public function carts()
{
    return $this->hasMany(Cart::class);
}

public function orderItems()
{
    return $this->hasMany(OrderItem::class);
}
}
