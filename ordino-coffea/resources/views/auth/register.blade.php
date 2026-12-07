@extends('layouts.app', ['title' => 'Daftar'])
@section('content')
<div style="max-width:480px;margin:40px auto 0" class="panel">
  <div class="seg" style="margin-bottom:20px"><a href="{{ route('login') }}" class="txt sm" style="text-decoration:none">Masuk</a><a href="{{ route('register') }}" class="btn sm" aria-current="page">Daftar</a></div>
  <h1 style="margin-bottom:18px">Buat akun</h1>
  <form method="post" action="{{ route('register') }}">@csrf
    <div class="field"><label for="name">Nama</label><input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required></div>
    <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required></div>
    <div class="field"><label for="wa">Nomor WhatsApp <span class="mute">(boleh kosong)</span></label><input id="wa" name="wa" inputmode="tel" value="{{ old('wa') }}"></div>
    <div class="field"><label for="password">Kata sandi</label><input id="password" name="password" type="password" autocomplete="new-password" required minlength="8"><p class="hint">Minimal 8 karakter.</p></div>
    <button class="btn wide">Daftar dan masuk</button>
  </form>
</div>
@endsection
