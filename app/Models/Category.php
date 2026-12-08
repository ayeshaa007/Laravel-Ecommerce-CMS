<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Product;

class Category extends Model
{
    use SoftDeletes;

    public function getImageUrlAttribute()
    {
        return $this->image ?: asset('images/placeholder.svg');
    }

    public function products(){
        return $this->hasMany(Product::class);
    }
}
