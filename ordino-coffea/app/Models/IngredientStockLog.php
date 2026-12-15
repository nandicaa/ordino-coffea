<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class IngredientStockLog extends Model
{
    protected $fillable = ['ingredient_id', 'actor_type', 'actor_id', 'change', 'reason'];
    protected $casts = ['change' => 'decimal:3'];

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function actor(): MorphTo
    {
        return $this->morphTo();
    }
}