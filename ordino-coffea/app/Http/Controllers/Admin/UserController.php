<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Cashier;
use App\Models\Customer;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $r)
    {
        $edit = null;
        if ($ubah = (string) $r->query('ubah')) {
            [$type, $id] = array_pad(explode(':', $ubah, 2), 2, null);
            if ($type === 'admin' && is_numeric($id)) $edit = Admin::find((int) $id);
            elseif ($type === 'cashier' && is_numeric($id)) $edit = Cashier::find((int) $id);
        }

        return view('admin.users', [
            'admins' => Admin::orderBy('name')->get(),
            'cashiers' => Cashier::orderBy('name')->get(),
            'customers' => Customer::latest()->limit(100)->get(),
            'edit' => $edit,
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'password' => 'required|string|min:6|max:100',
            'role' => 'required|in:cashier,admin',
            'shift' => 'nullable|in:Pagi,Sore,Malam',
            'phone' => 'nullable|string|max:30',
            'gender' => 'nullable|in:Laki-laki,Perempuan',
            'birth_date' => 'nullable|date',
            'address' => 'nullable|string|max:255',
            'joined_at' => 'nullable|date',
        ], [
            'name.required' => 'Isi nama staf.',
            'email.required' => 'Isi email staf.',
            'password.required' => 'Isi kata sandi untuk akun staf.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $email = strtolower($d['email']);
        if (Admin::emailExists($email)) {
            return back()->withInput($r->except('password'))->withErrors(['email' => 'Email ini sudah punya akun.']);
        }

        if ($d['role'] === 'admin') {
            $u = Admin::create([
                'name' => $d['name'],
                'email' => $email,
                'phone' => $d['phone'] ?? null,
                'address' => $d['address'] ?? null,
                'password' => $d['password'],
                'must_change_password' => false,
            ]);
        } else {
            $u = Cashier::create([
                'name' => $d['name'],
                'email' => $email,
                'password' => $d['password'],
                'shift' => $d['shift'] ?? 'Pagi',
                'phone' => $d['phone'] ?? null,
                'gender' => $d['gender'] ?? null,
                'birth_date' => $d['birth_date'] ?? null,
                'address' => $d['address'] ?? null,
                'joined_at' => $d['joined_at'] ?? now()->toDateString(),
                'must_change_password' => false,
            ]);
        }

        return redirect()->route('admin.users')->with('flash', "Akun {$u->roleLabel()} {$u->name} ({$u->email}) berhasil dibuat dan langsung bisa dipakai login.");
    }

    public function update(Request $r, string $type, int $id)
    {
        $model = $type === 'admin' ? Admin::class : Cashier::class;
        $u = $model::findOrFail($id);

        $d = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'password' => 'nullable|string|min:6|max:100',
            'shift' => 'nullable|in:Pagi,Sore,Malam',
            'phone' => 'nullable|string|max:30',
            'gender' => 'nullable|in:Laki-laki,Perempuan',
            'birth_date' => 'nullable|date',
            'address' => 'nullable|string|max:255',
            'joined_at' => 'nullable|date',
        ], [
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
        ]);

        $email = strtolower($d['email']);
        if (Admin::emailExists($email, $u)) {
            return back()->withInput($r->except('password'))->withErrors(['email' => 'Email ini sudah dipakai akun lain.']);
        }

        $attrs = [
            'name' => $d['name'],
            'email' => $email,
            'phone' => $d['phone'] ?? null,
            'address' => $d['address'] ?? null,
        ];
        if ($type === 'cashier') {
            $attrs += [
                'shift' => $d['shift'] ?? $u->shift,
                'gender' => $d['gender'] ?? null,
                'birth_date' => $d['birth_date'] ?? null,
                'joined_at' => $d['joined_at'] ?? null,
            ];
        }
        if (! empty($d['password'])) {
            $attrs['password'] = $d['password'];
            $attrs['must_change_password'] = false;
        }

        $u->update($attrs);
        return redirect()->route('admin.users')->with('flash', "Biodata & akun {$u->name} berhasil diperbarui.");
    }

    public function toggle(Request $r, string $type, int $id)
    {
        $model = match ($type) {
            'admin' => Admin::class,
            'cashier' => Cashier::class,
            'customer' => Customer::class,
            default => abort(404),
        };
        $user = $model::findOrFail($id);
        if ($r->user()->roleKey() === $type && $r->user()->id === $user->id) {
            return back()->with('flash', 'Kamu tidak bisa menonaktifkan akunmu sendiri.');
        }
        $user->update(['is_active' => ! $user->is_active]);
        return back()->with('flash', $user->name . ($user->is_active ? ' aktif lagi.' : ' dinonaktifkan. Riwayatnya tetap tersimpan.'));
    }
}
