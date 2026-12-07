@extends('layouts.app', ['title' => 'Lupa kata sandi'])
@section('content')
<div style="max-width:480px;margin:40px auto 0" class="panel">
  <h1>Atur ulang kata sandi</h1>
  <p class="mute" style="margin:10px 0 18px">Tulis email akunmu. Kami kirim tautan untuk membuat kata sandi baru.</p>
  @if (session('status'))<div class="demo" role="status" style="margin-bottom:16px">{{ session('status') }}</div>@endif
  <form method="post" action="{{ route('password.email') }}">@csrf
    <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></div>
    <button class="btn wide">Kirim tautan atur ulang</button>
  </form>
  <p style="margin-top:14px"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
</div>
@endsection
