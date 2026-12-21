<?php

namespace App\Models;

use App\Models\Concerns\OrdinoAccount;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Customer extends Authenticatable
{
    use Notifiable, OrdinoAccount;

    protected $table = 'customers';
    protected $fillable = ['name', 'email', 'photo', 'wa', 'password', 'is_active', 'auto_receipt'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'auto_receipt' => 'boolean'];
    }

    public function cartItems() { return $this->hasMany(Cart::class, 'customer_id'); }
    public function orders() { return $this->hasMany(Order::class, 'customer_id'); }
    public function reservations() { return $this->hasMany(Reservation::class, 'customer_id'); }
    public function stamps() { return $this->hasMany(Stamp::class, 'customer_id'); }
    public function vouchers() { return $this->hasMany(Voucher::class, 'customer_id'); }
}
