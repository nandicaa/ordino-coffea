@extends('layouts.app', ['title' => 'Buat Kata Sandi Baru'])
@section('content')
<div class="auth-shell">
  <div class="panel auth-card">
    <div class="auth-brand">@include('partials.logo')<span>Ordino Coffee</span></div>
    <h1>Buat Kata Sandi Baru</h1>
    <p class="mute small" style="margin:8px 0 20px">Pastikan kata sandi barumu minimal 8 karakter agar akun tetap aman.</p>
    <form method="post" action="{{ route('password.update') }}" autocomplete="off">@csrf
      <input type="hidden" name="token" value="{{ $token }}">
      <div class="field">
        <label for="email">Email Akun</label>
        <input id="email" type="email" name="email" value="{{ old('email', $email) }}" readonly required>
      </div>
      <div class="field">
        <label for="password">Kata Sandi Baru</label>
        <input id="password" type="password" name="password" placeholder="Minimal 8 karakter" minlength="8" required autocomplete="new-password">
      </div>
      <div class="field">
        <label for="password_confirmation">Ulangi Kata Sandi Baru</label>
        <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Ketik ulang kata sandi baru" minlength="8" required autocomplete="new-password">
      </div>
      <button class="btn wide">Simpan Kata Sandi Baru</button>
    </form>
  </div>
</div>
@endsection
