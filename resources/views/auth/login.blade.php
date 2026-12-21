@extends('layouts.app', ['title' => 'Masuk'])
@section('content')
<div class="auth-shell">
  <div class="panel auth-card">
    <div class="auth-brand">@include('partials.logo')<span>Ordino Coffee</span></div>
    <div class="seg auth-seg"><a href="{{ route('login') }}" class="btn sm" aria-current="page">Masuk</a><a href="{{ route('register') }}" class="txt sm" style="text-decoration:none">Daftar</a></div>
    <h1>Masuk ke Akun</h1>
    <p class="mute small" style="margin:6px 0 22px">Masukkan email dan kata sandi akun Ordino Coffee milikmu untuk melanjutkan.</p>
    <form method="post" action="{{ route('login') }}" autocomplete="off" data-blank-auth>@csrf
      <div class="field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="" autocomplete="off" readonly data-unlock-input placeholder="nama@email.com" required>
      </div>
      <div class="field">
        <label for="password">Kata sandi</label>
        <input id="password" name="password" type="password" value="" autocomplete="new-password" readonly data-unlock-input placeholder="Masukkan kata sandi" required>
      </div>
      <label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini</label>
      <button class="btn wide" style="margin-top:14px">Masuk</button>
    </form>
    <p class="small" style="margin-top:16px;text-align:center"><a href="{{ route('password.request') }}" class="mute">Lupa kata sandi?</a></p>
  </div>
</div>
@endsection
