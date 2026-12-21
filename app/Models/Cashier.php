<?php

namespace App\Models;

use App\Models\Concerns\OrdinoAccount;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Cashier extends Authenticatable
{
    use Notifiable, OrdinoAccount;

    protected $table = 'cashiers';
    protected $fillable = ['name', 'email', 'photo', 'password', 'shift', 'position', 'phone', 'gender', 'birth_date', 'address', 'joined_at', 'is_active', 'must_change_password'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'must_change_password' => 'boolean', 'birth_date' => 'date', 'joined_at' => 'date'];
    }

    public const POSITIONS = ['kasir' => 'Kasir', 'barista' => 'Barista'];

    public function isBarista(): bool { return $this->position === 'barista'; }
    public function positionLabel(): string { return self::POSITIONS[$this->position] ?? 'Kasir'; }
    public function baristaOrders() { return $this->hasMany(Order::class, 'barista_id'); }

    public function shifts() { return $this->hasMany(Shift::class, 'cashier_id'); }
    public function orders() { return $this->hasMany(Order::class, 'cashier_id'); }
    public function openShift(): ?Shift { return $this->shifts()->whereNull('closed_at')->latest('opened_at')->first(); }
}
