<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'product_id', 'product_name', 'quantity', 'price', 'options', 'notes'];
    protected $casts = ['options' => 'array'];
    public function product() { return $this->belongsTo(Product::class)->withTrashed(); }
}
