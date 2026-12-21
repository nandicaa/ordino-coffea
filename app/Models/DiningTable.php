<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiningTable extends Model
{
    protected $table = 'tables';
    protected $fillable = ['number', 'area', 'capacity', 'is_reservable', 'occupied_at', 'occupied_name'];
    protected $casts = ['is_reservable' => 'boolean', 'occupied_at' => 'datetime'];
    public function reservations() { return $this->hasMany(Reservation::class, 'table_id'); }
    public function isOccupied(): bool { return $this->occupied_at !== null; }
}
