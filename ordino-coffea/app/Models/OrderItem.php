<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'product_id', 'product_name', 'quantity', 'price', 'options', 'notes', 'ingredient_cost', 'ingredient_usage'];
    protected $casts = ['options' => 'array', 'ingredient_usage' => 'array', 'ingredient_cost' => 'integer'];
    public function product() { return $this->belongsTo(Product::class)->withTrashed(); }
}
