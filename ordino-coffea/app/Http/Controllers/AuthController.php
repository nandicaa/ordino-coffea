<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ResolveActiveGuard;
use App\Models\Customer;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\User as Authenticatable;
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
        $email = strtolower($data['email']);
        $remember = $r->boolean('remember');

        foreach (ResolveActiveGuard::GUARDS as $g) Auth::guard($g)->logout();

        $matchedGuard = null;
        foreach (ResolveActiveGuard::GUARDS as $guard) {
            if (Auth::guard($guard)->attempt(['email' => $email, 'password' => $data['password']], $remember)) {
                $matchedGuard = $guard;
                break;
            }
        }

        if (! $matchedGuard) {
            return back()->withInput($r->only('email'))->withErrors(['email' => 'Email atau kata sandi salah. Periksa lagi, atau atur ulang lewat Lupa kata sandi.']);
        }

        Auth::shouldUse($matchedGuard);
        $u = Auth::guard($matchedGuard)->user();
        if (! $u->is_active) {
            Auth::guard($matchedGuard)->logout();
            return back()->withErrors(['email' => 'Akun ini sudah dinonaktifkan. Hubungi admin kedai.']);
        }

        $r->session()->regenerate();
        return redirect()->intended(route($u->homeRoute()))->with('flash', 'Halo, ' . Str::before($u->name, ' ') . '.');
    }

    public function register(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|string|max:100', 'email' => 'required|email|max:150',
            'wa' => 'nullable|string|max:20', 'password' => 'required|string|min:8',
            'photo' => 'nullable|image|max:10240',
        ], [
            'password.min' => 'Kata sandi terlalu pendek. Pakai minimal 8 karakter.',
            'photo.uploaded' => 'Foto profil gagal diunggah. Pastikan ukurannya di bawah 10 MB.',
            'photo.image' => 'File foto profil harus berupa gambar (JPG, PNG, WebP).',
            'photo.max' => 'Ukuran foto profil maksimal 10 MB.',
        ]);

        $email = strtolower($data['email']);
        if (Customer::emailExists($email)) {
            return back()->withInput($r->except('password'))->withErrors(['email' => 'Email ini sudah terdaftar. Masuk, atau pakai Lupa kata sandi.']);
        }

        $photoPath = $r->hasFile('photo') ? Customer::storeAvatar($r->file('photo'), 'customer') : null;

        foreach (ResolveActiveGuard::GUARDS as $g) Auth::guard($g)->logout();
        $u = Customer::create([
            'name' => $data['name'],
            'email' => $email,
            'photo' => $photoPath,
            'wa' => $data['wa'] ?? null,
            'password' => $data['password'],
        ]);
        Auth::guard('customer')->login($u);
        Auth::shouldUse('customer');
        $r->session()->regenerate();
        return redirect()->route('menu')->with('flash', 'Akun dibuat. Selamat memesan.');
    }

    public function logout(Request $r)
    {
        foreach (ResolveActiveGuard::GUARDS as $g) Auth::guard($g)->logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('home')->with('flash', 'Kamu sudah keluar.');
    }

    public function showForgot() { return view('auth.forgot'); }

    public function sendReset(Request $r)
    {
        $r->validate(['email' => 'required|email'], ['email.email' => 'Format email belum benar. Contoh: nama@email.com']);
        $email = strtolower(trim($r->email));
        $found = Customer::findByEmailAcrossTables($email);
        if (! $found) {
            return back()->withInput()->withErrors(['email' => 'Email tersebut belum terdaftar di Ordino Coffee.']);
        }

        [$broker, $acc] = $found;
        $mailer = (string) config('mail.default', 'log');

        // Di mode lokal (MAIL_MAILER=log/array), langsung arahkan ke halaman atur ulang dengan token resmi Laravel
        if (in_array($mailer, ['log', 'array'], true)) {
            $token = Password::broker($broker)->createToken($acc);
            return redirect()
                ->route('password.reset', ['token' => $token, 'email' => $email])
                ->with('flash', 'Akun ditemukan. Silakan buat kata sandi baru kamu di bawah ini.');
        }

        Password::broker($broker)->sendResetLink(['email' => $email]);
        return back()->with('status', 'Tautan atur ulang kata sandi sudah dikirim ke ' . $email . '. Cek kotak masuk atau folder spam.');
    }

    public function showReset(Request $r, string $token) { return view('auth.reset', ['token' => $token, 'email' => $r->query('email')]); }

    public function reset(Request $r)
    {
        $r->validate(
            ['token' => 'required', 'email' => 'required|email', 'password' => 'required|min:8|confirmed'],
            ['password.confirmed' => 'Kedua kata sandi belum sama.', 'password.min' => 'Kata sandi minimal 8 karakter.']
        );
        $email = strtolower(trim($r->email));
        $found = Customer::findByEmailAcrossTables($email);
        $broker = $found ? $found[0] : 'customers';
        $status = Password::broker($broker)->reset(
            ['email' => $email, 'password' => $r->password, 'password_confirmation' => $r->password_confirmation, 'token' => $r->token],
            function (Authenticatable $u, string $pw) {
                $attrs = ['password' => $pw, 'remember_token' => Str::random(60)];
                if (array_key_exists('must_change_password', $u->getAttributes())) $attrs['must_change_password'] = false;
                $u->forceFill($attrs)->save();
                event(new PasswordReset($u));
            }
        );
        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('flash', 'Kata sandi baru berhasil disimpan. Silakan masuk dengan kata sandi baru kamu.')
            : back()->withErrors(['email' => 'Tautan atur ulang sudah tidak berlaku. Silakan ajukan ulang dari halaman Lupa Kata Sandi.']);
    }

    public function showChange() { return view('auth.change'); }

    public function change(Request $r)
    {
        $r->validate(['password' => 'required|min:8|confirmed'], ['password.confirmed' => 'Kedua kata sandi belum sama. Ketik ulang.', 'password.min' => 'Kata sandi terlalu pendek. Pakai minimal 8 karakter.']);
        $u = $r->user();
        if (Hash::check($r->password, $u->password)) return back()->withErrors(['password' => 'Pakai kata sandi yang berbeda dari kata sandi sementara.']);
        $attrs = ['password' => $r->password];
        if (array_key_exists('must_change_password', $u->getAttributes())) $attrs['must_change_password'] = false;
        $u->update($attrs);
        return redirect()->route($u->homeRoute())->with('flash', 'Kata sandi diganti.');
    }
}
