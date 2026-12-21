<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductOptionGroup extends Model
{
    protected $fillable = ['product_id', 'name', 'is_active', 'sort'];
    protected $casts = ['is_active' => 'boolean'];
    public function options() { return $this->hasMany(ProductOption::class, 'group_id')->orderBy('sort'); }
    public function product() { return $this->belongsTo(Product::class); }
}
