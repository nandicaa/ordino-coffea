@extends('layouts.app', ['title' => 'Daftar'])
@section('content')
<div class="auth-shell">
  <div class="panel auth-card">
    <div class="auth-brand">@include('partials.logo')<span>Ordino Coffee</span></div>
    <div class="seg auth-seg"><a href="{{ route('login') }}" class="txt sm" style="text-decoration:none">Masuk</a><a href="{{ route('register') }}" class="btn sm" aria-current="page">Daftar</a></div>
    <h1>Buat akun baru</h1>
    <p class="mute small" style="margin:6px 0 22px">Daftar cepat untuk memesan kopi racikanmu dan reservasi meja.</p>
    <form method="post" action="{{ route('register') }}" enctype="multipart/form-data" autocomplete="off">@csrf
      @include('partials.avatar-picker', ['label' => 'Foto profil', 'initials' => '?', 'id' => 'reg-photo'])
      <div class="field"><label for="name">Nama lengkap</label><input id="name" name="name" value="{{ old('name') }}" autocomplete="off" placeholder="Nama panggilanmu" required></div>
      <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="off" placeholder="nama@email.com" required></div>
      <div class="field"><label for="wa">Nomor WhatsApp <span class="mute">(opsional)</span></label><input id="wa" name="wa" inputmode="tel" value="{{ old('wa') }}" autocomplete="off" placeholder="08xxxxxxxxxx"></div>
      <div class="field"><label for="password">Kata sandi</label><input id="password" name="password" type="password" autocomplete="new-password" placeholder="Minimal 8 karakter" required minlength="8"><p class="hint">Minimal 8 karakter.</p></div>
      <button class="btn wide" style="margin-top:8px">Daftar dan masuk</button>
    </form>
  </div>
</div>
@endsection
