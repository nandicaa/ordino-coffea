<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockLog extends Model
{
    protected $fillable = ['product_id', 'actor_type', 'actor_id', 'change', 'reason'];
    public function product() { return $this->belongsTo(Product::class)->withTrashed(); }
    public function actor() { return $this->morphTo(); }
}
