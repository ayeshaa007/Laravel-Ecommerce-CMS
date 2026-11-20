<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductDetail extends Model
{
    protected $fillable = [
        'product_id',
        'brand',
        'colors',
        'full_description',
    ];

    protected $casts = [
        'colors' => 'array',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
