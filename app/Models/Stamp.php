<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Stamp extends Model
{
    protected $fillable = ['customer_id', 'order_id', 'voucher_id'];

    public function customer() { return $this->belongsTo(Customer::class); }
    public function order() { return $this->belongsTo(Order::class); }
    public function voucher() { return $this->belongsTo(Voucher::class); }
}
