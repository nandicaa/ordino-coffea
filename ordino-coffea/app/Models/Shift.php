<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    protected $fillable = ['cashier_id', 'opened_at', 'closed_at', 'opening_cash', 'counted_cash', 'note'];
    protected $casts = ['opened_at' => 'datetime', 'closed_at' => 'datetime', 'opening_cash' => 'integer', 'counted_cash' => 'integer'];
    public function cashier() { return $this->belongsTo(Cashier::class, 'cashier_id'); }
    public function orders() { return $this->hasMany(Order::class); }

    /** Rekap: pesanan lunas, online, tunai, QRIS kedai, dan uang yang seharusnya di laci. */
    public function summary(): array
    {
        $paid = $this->orders()->where('payment_status', 'lunas')->get(['payment_method', 'payment_channel', 'total_price']);
        $cash = (int) $paid->where('payment_channel', 'Tunai')->sum('total_price');
        $online = (int) $paid->where('payment_method', 'online')->sum('total_price');
        $qris = (int) $paid->where('payment_channel', 'QRIS kedai')->sum('total_price');
        return ['count' => $paid->count(), 'cash' => $cash, 'online' => $online, 'qris' => $qris, 'total' => $cash + $online + $qris, 'expected' => $this->opening_cash + $cash];
    }
}
