<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin() { return view('auth.login'); }
    public function showRegister() { return view('auth.register'); }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required'], ['email.email' => 'Email belum benar. Contoh: nama@email.com']);
        if (! Auth::attempt(['email' => strtolower($data['email']), 'password' => $data['password']], $r->boolean('remember'))) {
            return back()->withInput($r->only('email'))->withErrors(['email' => 'Email atau kata sandi salah. Periksa lagi, atau atur ulang lewat Lupa kata sandi.']);
        }
        if (! Auth::user()->is_active) {
            Auth::logout();
            return back()->withErrors(['email' => 'Akun ini sudah dinonaktifkan. Hubungi admin kedai.']);
        }
        $r->session()->regenerate();
        $u = Auth::user();
        return redirect()->intended(route($u->homeRoute()))->with('flash', 'Halo, ' . Str::before($u->name, ' ') . '.');
    }

    public function register(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|string|max:100', 'email' => 'required|email|max:150|unique:users,email',
            'wa' => 'nullable|string|max:20', 'password' => 'required|string|min:8',
        ], ['email.unique' => 'Email ini sudah terdaftar. Masuk, atau pakai Lupa kata sandi.', 'password.min' => 'Kata sandi terlalu pendek. Pakai minimal 8 karakter.']);
        $u = User::create(['name' => $data['name'], 'email' => strtolower($data['email']), 'wa' => $data['wa'] ?? null, 'password' => $data['password'], 'role' => 'customer']);
        Auth::login($u);
        $r->session()->regenerate();
        return redirect()->route('menu')->with('flash', 'Akun dibuat. Selamat memesan.');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('home')->with('flash', 'Kamu sudah keluar.');
    }

    public function showForgot() { return view('auth.forgot'); }

    public function sendReset(Request $r)
    {
        $r->validate(['email' => 'required|email']);
        Password::sendResetLink(['email' => strtolower($r->email)]);
        // Pesan sama untuk email terdaftar atau tidak, supaya daftar akun tidak bocor.
        return back()->with('status', 'Kalau ' . $r->email . ' terdaftar, tautan atur ulang sudah dikirim. Cek kotak masuk dan folder spam.');
    }

    public function showReset(Request $r, string $token) { return view('auth.reset', ['token' => $token, 'email' => $r->query('email')]); }

    public function reset(Request $r)
    {
        $r->validate(['token' => 'required', 'email' => 'required|email', 'password' => 'required|min:8|confirmed'], ['password.confirmed' => 'Kedua kata sandi belum sama.', 'password.min' => 'Pakai minimal 8 karakter.']);
        $status = Password::reset($r->only('email', 'password', 'password_confirmation', 'token'), function (User $u, string $pw) {
            $u->forceFill(['password' => $pw, 'must_change_password' => false, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($u));
        });
        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('flash', 'Kata sandi baru disimpan. Silakan masuk.')
            : back()->withErrors(['email' => 'Tautan sudah tidak berlaku. Minta tautan baru dari halaman Lupa kata sandi.']);
    }

    public function showChange() { return view('auth.change'); }

    public function change(Request $r)
    {
        $r->validate(['password' => 'required|min:8|confirmed'], ['password.confirmed' => 'Kedua kata sandi belum sama. Ketik ulang.', 'password.min' => 'Kata sandi terlalu pendek. Pakai minimal 8 karakter.']);
        $u = $r->user();
        if (Hash::check($r->password, $u->password)) return back()->withErrors(['password' => 'Pakai kata sandi yang berbeda dari kata sandi sementara.']);
        $u->update(['password' => $r->password, 'must_change_password' => false]);
        return redirect()->route($u->homeRoute())->with('flash', 'Kata sandi diganti.');
    }
}
