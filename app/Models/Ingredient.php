<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ingredient extends Model
{
    protected $fillable = ['name', 'unit', 'stock', 'low_stock_threshold', 'cost_per_unit'];
    protected $casts = ['stock' => 'decimal:3', 'low_stock_threshold' => 'decimal:3', 'cost_per_unit' => 'integer'];

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_ingredients')->withPivot('amount_per_product')->withTimestamps();
    }

    public function stockLogs()
    {
        return $this->hasMany(IngredientStockLog::class);
    }

    public function isLow(): bool
    {
        return (float) $this->stock <= (float) $this->low_stock_threshold;
    }
}