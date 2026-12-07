<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentNotification extends Model
{
    protected $fillable = ['order_id', 'transaction_id', 'transaction_status', 'payload'];
    protected $casts = ['payload' => 'array'];
}
