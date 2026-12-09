<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function edit(Request $r) { return view('account', ['user' => $r->user()]); }

    public function update(Request $r)
    {
        $u = $r->user();
        $d = $r->validate(['name' => 'required|string|max:100', 'email' => ['required', 'email'], 'wa' => 'nullable|string|max:20']);
        $email = strtolower($d['email']);
        if (Customer::emailExists($email, $u)) {
            return back()->withInput()->withErrors(['email' => 'Email ini sudah dipakai akun lain.']);
        }
        $u->update(['name' => $d['name'], 'email' => $email, 'wa' => $d['wa'] ?? null, 'auto_receipt' => $r->boolean('auto_receipt')]);
        return back()->with('flash', 'Profil disimpan.');
    }

    public function password(Request $r)
    {
        $r->validate(['current' => 'required', 'password' => 'required|min:8|confirmed'], ['password.min' => 'Kata sandi baru terlalu pendek. Pakai minimal 8 karakter.', 'password.confirmed' => 'Kedua kata sandi baru belum sama.']);
        if (! Hash::check($r->current, $r->user()->password)) return back()->withErrors(['current' => 'Kata sandi sekarang salah.']);
        $r->user()->update(['password' => $r->password]);
        return back()->with('flash', 'Kata sandi diganti.');
    }
}
