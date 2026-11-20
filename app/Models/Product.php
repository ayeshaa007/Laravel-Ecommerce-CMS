<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Category;
use App\Models\Cart;
use App\Models\OrderItem;

class Product extends Model
{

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
