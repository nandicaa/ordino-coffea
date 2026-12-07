<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductOption extends Model
{
    protected $fillable = ['group_id', 'name', 'extra_price', 'sort'];
    protected $casts = ['extra_price' => 'integer'];
}
