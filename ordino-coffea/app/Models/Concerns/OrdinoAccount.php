<?php

namespace App\Models\Concerns;

use App\Models\Admin;
use App\Models\Cashier;
use App\Models\Customer;
use App\Models\Shift;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Auth\User as Authenticatable;

trait OrdinoAccount
{
    public function isAdmin(): bool { return $this instanceof Admin; }
    public function isCashier(): bool { return $this instanceof Cashier; }
    public function isCustomer(): bool { return $this instanceof Customer; }
    public function isStaff(): bool { return $this->isAdmin() || $this->isCashier(); }

    public function roleKey(): string
    {
        return $this->isAdmin() ? 'admin' : ($this->isCashier() ? 'cashier' : 'customer');
    }

    public function roleLabel(): string
    {
        return match ($this->roleKey()) {
            'admin' => 'Admin',
            'cashier' => 'Kasir/Barista',
            default => 'Pelanggan',
        };
    }

    public function homeRoute(): string
    {
        return match ($this->roleKey()) {
            'admin' => 'admin.dashboard',
            'cashier' => 'kasir.board',
            default => 'menu',
        };
    }

    public function openShift(): ?Shift
    {
        return null;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /** Cek apakah email sudah dipakai di salah satu dari 3 tabel (admins, cashiers, customers). */
    public static function emailExists(string $email, ?Authenticatable $ignore = null): bool
    {
        $email = strtolower(trim($email));
        foreach ([Admin::class, Cashier::class, Customer::class] as $model) {
            $q = $model::where('email', $email);
            if ($ignore && $ignore instanceof $model) {
                $q->where('id', '!=', $ignore->getKey());
            }
            if ($q->exists()) return true;
        }
        return false;
    }

    /** Cari akun berdasarkan email di 3 tabel dan kembalikan [guard/broker, model] atau null. */
    public static function findByEmailAcrossTables(string $email): ?array
    {
        $email = strtolower(trim($email));
        foreach (['admins' => Admin::class, 'cashiers' => Cashier::class, 'customers' => Customer::class] as $broker => $model) {
            if ($acc = $model::where('email', $email)->first()) {
                return [$broker, $acc];
            }
        }
        return null;
    }
}
