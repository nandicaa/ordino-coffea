@extends('layouts.app', ['title' => 'Kata sandi baru'])
@section('content')
<div class="auth-shell">
  <div class="panel auth-card">
    <div class="auth-brand">@include('partials.logo')<span>Ordino Coffee</span></div>
    <h1 style="margin-bottom:18px">Buat kata sandi baru</h1>
    <form method="post" action="{{ route('password.update') }}" autocomplete="off">@csrf
      <input type="hidden" name="token" value="{{ $token }}">
      <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $email) }}" required></div>
      <div class="field"><label for="password">Kata sandi baru</label><input id="password" type="password" name="password" required autocomplete="new-password"><p class="hint">Minimal 8 karakter.</p></div>
      <div class="field"><label for="password_confirmation">Ulangi kata sandi baru</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"></div>
      <button class="btn wide">Simpan kata sandi</button>
    </form>
  </div>
</div>
@endsection
