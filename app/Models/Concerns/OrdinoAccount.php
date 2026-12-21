<?php

namespace App\Models\Concerns;

use App\Models\Admin;
use App\Models\Cashier;
use App\Models\Customer;
use App\Models\Shift;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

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

    /** Peran untuk hak akses panel: admin, cashier (kasir), barista, atau customer. Kasir dan barista sama-sama disimpan di tabel cashiers. */
    public function accessRole(): string
    {
        if ($this->isCashier()) return $this->position === 'barista' ? 'barista' : 'cashier';
        return $this->roleKey();
    }

    public function isBaristaStaff(): bool { return $this->accessRole() === 'barista'; }
    public function isKasirStaff(): bool { return $this->accessRole() === 'cashier'; }

    public function roleLabel(): string
    {
        return match ($this->accessRole()) {
            'admin' => 'Admin',
            'cashier' => 'Kasir',
            'barista' => 'Barista',
            default => 'Pelanggan',
        };
    }

    public function homeRoute(): string
    {
        return match ($this->accessRole()) {
            'admin' => 'admin.dashboard',
            'cashier' => 'kasir.board',
            'barista' => 'barista.board',
            default => 'menu',
        };
    }

    public function openShift(): ?Shift
    {
        return null;
    }

    public function photoUrl(): ?string
    {
        return ! empty($this->photo) ? asset($this->photo) : null;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $letters = array_map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)), array_slice(array_filter($parts), 0, 2));
        return implode('', $letters) ?: '?';
    }

    /** Simpan foto profil ke public/uploads/avatars dan hapus foto lama bila ada. */
    public static function storeAvatar(UploadedFile $file, string $prefix, ?string $oldPath = null): string
    {
        $dir = public_path('uploads/avatars');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
        if ($ext === 'jfif' || ! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            $ext = 'jpg';
        }
        $filename = $prefix . '_' . now()->format('YmdHis') . '_' . Str::lower(Str::random(6)) . '.' . $ext;
        $file->move($dir, $filename);

        if ($oldPath) {
            self::deleteAvatar($oldPath);
        }

        return 'uploads/avatars/' . $filename;
    }

    public static function deleteAvatar(?string $path): void
    {
        if (! $path || ! str_starts_with($path, 'uploads/avatars/')) {
            return;
        }
        $full = public_path($path);
        if (is_file($full)) {
            @unlink($full);
        }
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
