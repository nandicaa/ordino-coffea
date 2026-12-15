<?php

namespace App\Models;

use App\Models\Concerns\OrdinoAccount;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Admin extends Authenticatable
{
    use Notifiable, OrdinoAccount;

    protected $table = 'admins';
    protected $fillable = ['name', 'email', 'photo', 'phone', 'address', 'password', 'is_active', 'must_change_password'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'must_change_password' => 'boolean'];
    }
}
