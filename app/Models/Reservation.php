<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $fillable = ['code', 'customer_id', 'name', 'table_id', 'party_size', 'arrival_at', 'status'];
    protected $casts = ['arrival_at' => 'datetime'];
    public function table() { return $this->belongsTo(DiningTable::class, 'table_id'); }
    public function customer() { return $this->belongsTo(Customer::class, 'customer_id'); }
    public function user() { return $this->belongsTo(Customer::class, 'customer_id'); }
    public function holdUntil() { return $this->arrival_at->copy()->addMinutes(Setting::int('hold_minutes', 15)); }
    public function statusLabel(): string { return ['aktif' => 'Aktif', 'datang' => 'Sudah datang', 'batal' => 'Dibatalkan', 'tidak_datang' => 'Batal, tidak datang'][$this->status]; }
    public function statusTone(): string { return ['aktif' => 'ok', 'datang' => 'mu', 'batal' => 'err', 'tidak_datang' => 'err'][$this->status]; }
}
