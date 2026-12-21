<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    protected $fillable = ['customer_id', 'product_id', 'quantity', 'options', 'notes'];
    protected $casts = ['options' => 'array', 'quantity' => 'integer'];
    public function customer() { return $this->belongsTo(Customer::class, 'customer_id'); }
    public function product() { return $this->belongsTo(Product::class)->withTrashed(); }
    public function lineTotal(): int { return $this->product->unitPrice($this->options ?? []) * $this->quantity; }
}
