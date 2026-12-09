@extends('layouts.app', ['title' => 'Lupa kata sandi'])
@section('content')
<div class="auth-shell">
  <div class="panel auth-card">
    <div class="auth-brand">@include('partials.logo')<span>Ordino Coffee</span></div>
    <h1>Lupa kata sandi</h1>
    <p class="mute small" style="margin:8px 0 20px">Masukkan email akunmu. Kami akan mengirimkan tautan untuk membuat kata sandi baru.</p>
    @if (session('status'))<div class="flash flash-ok" style="margin:0 0 18px"><div class="flash-body"><div class="flash-text">{{ session('status') }}</div></div></div>@endif
    <form method="post" action="{{ route('password.email') }}" autocomplete="off">@csrf
      <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="" autocomplete="off" placeholder="nama@email.com" required></div>
      <button class="btn wide">Kirim tautan atur ulang</button>
    </form>
    <p class="small" style="margin-top:16px;text-align:center"><a href="{{ route('login') }}" class="mute">&larr; Kembali ke halaman masuk</a></p>
  </div>
</div>
@endsection
