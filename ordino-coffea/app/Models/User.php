<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Notifications\ResetPasswordNotification;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'wa', 'password', 'role', 'is_active', 'shift', 'must_change_password', 'auto_receipt'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'must_change_password' => 'boolean', 'auto_receipt' => 'boolean'];
    }

    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isCashier(): bool { return $this->role === 'cashier'; }
    public function isStaff(): bool { return in_array($this->role, ['cashier', 'admin'], true); }
    public function roleLabel(): string { return ['customer' => 'Pelanggan', 'cashier' => 'Kasir/Barista', 'admin' => 'Admin'][$this->role] ?? $this->role; }
    public function homeRoute(): string { return $this->isAdmin() ? 'admin.dashboard' : ($this->isCashier() ? 'kasir.board' : 'menu'); }

    public function cartItems() { return $this->hasMany(Cart::class); }
    public function orders() { return $this->hasMany(Order::class); }
    public function reservations() { return $this->hasMany(Reservation::class); }
    public function shifts() { return $this->hasMany(Shift::class, 'cashier_id'); }
    public function openShift(): ?Shift { return $this->shifts()->whereNull('closed_at')->latest('opened_at')->first(); }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
