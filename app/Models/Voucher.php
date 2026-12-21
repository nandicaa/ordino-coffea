<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $fillable = ['customer_id', 'code', 'type', 'value', 'status', 'expires_at', 'used_order_id', 'used_at'];
    protected $casts = ['expires_at' => 'datetime', 'used_at' => 'datetime', 'value' => 'integer'];

    public const TYPES = ['free_drink' => 'Gratis 1 minuman', 'discount' => 'Potongan harga'];

    public function customer() { return $this->belongsTo(Customer::class); }
    public function usedOrder() { return $this->belongsTo(Order::class, 'used_order_id'); }

    /** Voucher yang masih bisa dipakai: aktif dan belum lewat masa berlaku. */
    public function scopeUsable(Builder $q): Builder
    {
        return $q->where('status', 'aktif')->where('expires_at', '>', now());
    }

    public function isUsable(): bool { return $this->status === 'aktif' && $this->expires_at->isFuture(); }

    public function statusKey(): string
    {
        if ($this->status === 'dipakai') return 'dipakai';
        return $this->expires_at->isPast() ? 'kedaluwarsa' : 'aktif';
    }

    public function statusLabel(): string
    {
        return ['aktif' => 'Bisa dipakai', 'dipakai' => 'Sudah dipakai', 'kedaluwarsa' => 'Kedaluwarsa'][$this->statusKey()];
    }

    public function title(): string
    {
        return $this->type === 'discount' ? 'Potongan ' . rp($this->value) : 'Gratis 1 minuman';
    }
}
