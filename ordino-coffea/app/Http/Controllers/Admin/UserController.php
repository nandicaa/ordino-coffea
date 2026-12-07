<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\TemporaryPasswordMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index()
    {
        return view('admin.users', ['staff' => User::where('role', '!=', 'customer')->orderBy('name')->get(), 'customers' => User::where('role', 'customer')->latest()->limit(100)->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:100', 'email' => 'required|email|unique:users,email', 'role' => 'required|in:cashier,admin', 'shift' => 'nullable|in:Pagi,Sore,Malam'], ['email.unique' => 'Email ini sudah punya akun.']);
        $pass = Str::password(10, symbols: false);
        $u = User::create(['name' => $d['name'], 'email' => strtolower($d['email']), 'role' => $d['role'], 'shift' => $d['shift'] ?? null, 'password' => $pass, 'must_change_password' => true, 'auto_receipt' => false]);
        try {
            Mail::to($u->email)->send(new TemporaryPasswordMail($u, $pass));
            return back()->with('flash', "Akun {$u->email} dibuat. Kata sandi sementara dikirim ke emailnya.");
        } catch (\Throwable $e) {
            Log::warning('Gagal kirim sandi sementara', ['user' => $u->email, 'error' => $e->getMessage()]);
            return back()->with('flash', "Akun dibuat, tapi email gagal terkirim. Sampaikan kata sandi sementara ini secara langsung: {$pass}");
        }
    }

    public function toggle(Request $r, User $user)
    {
        if ($user->id === $r->user()->id) return back()->with('flash', 'Kamu tidak bisa menonaktifkan akunmu sendiri.');
        $user->update(['is_active' => ! $user->is_active]);
        return back()->with('flash', $user->name . ($user->is_active ? ' aktif lagi.' : ' dinonaktifkan. Riwayatnya tetap tersimpan.'));
    }
}
