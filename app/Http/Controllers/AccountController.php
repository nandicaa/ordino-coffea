<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function edit(Request $r) { return view('account', ['user' => $r->user(), 'card' => app(\App\Services\LoyaltyService::class)->card($r->user())]); }

    public function update(Request $r)
    {
        $u = $r->user();
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email'],
            'wa' => 'nullable|string|max:20',
            'photo' => 'nullable|image|max:10240',
        ], [
            'photo.uploaded' => 'Foto profil gagal diunggah. Pastikan ukurannya di bawah 10 MB.',
            'photo.image' => 'File foto profil harus berupa gambar (JPG, PNG, WebP).',
            'photo.max' => 'Ukuran foto profil maksimal 10 MB.',
        ]);
        $email = strtolower($d['email']);
        if (Customer::emailExists($email, $u)) {
            return back()->withInput()->withErrors(['email' => 'Email ini sudah dipakai akun lain.']);
        }
        $attrs = ['name' => $d['name'], 'email' => $email, 'wa' => $d['wa'] ?? null, 'auto_receipt' => $r->boolean('auto_receipt')];
        if ($r->hasFile('photo')) {
            $attrs['photo'] = Customer::storeAvatar($r->file('photo'), 'customer', $u->photo);
        } elseif ($r->boolean('remove_photo') && $u->photo) {
            Customer::deleteAvatar($u->photo);
            $attrs['photo'] = null;
        }
        $u->update($attrs);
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
