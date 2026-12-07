@extends('layouts.app', ['title' => 'Ganti kata sandi'])
@section('content')
<div style="max-width:480px;margin:40px auto 0" class="panel">
  <h1>Buat kata sandi baru</h1>
  <p class="mute" style="margin:10px 0 18px">Akunmu memakai kata sandi sementara. Ganti dulu sebelum mulai bekerja.</p>
  <form method="post" action="{{ route('password.change.save') }}">@csrf
    <div class="field"><label for="password">Kata sandi baru</label><input id="password" type="password" name="password" required autocomplete="new-password"><p class="hint">Minimal 8 karakter.</p></div>
    <div class="field"><label for="password_confirmation">Ulangi kata sandi baru</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"></div>
    <button class="btn wide">Simpan dan lanjut</button>
  </form>
</div>
@endsection
