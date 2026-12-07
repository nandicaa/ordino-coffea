@extends('layouts.app', ['title' => 'Masuk'])
@section('content')
<div style="max-width:480px;margin:40px auto 0" class="panel">
  <div class="seg" style="margin-bottom:20px"><a href="{{ route('login') }}" class="btn sm" aria-current="page">Masuk</a><a href="{{ route('register') }}" class="txt sm" style="text-decoration:none">Daftar</a></div>
  <h1 style="margin-bottom:18px">Masuk</h1>
  <form method="post" action="{{ route('login') }}">@csrf
    <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus></div>
    <div class="field"><label for="password">Kata sandi</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
    <label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini</label>
    <button class="btn wide" style="margin-top:10px">Masuk</button>
  </form>
  <p style="margin-top:14px"><a href="{{ route('password.request') }}">Lupa kata sandi?</a></p>
</div>
@endsection
