@extends('layouts.app', ['title' => 'Akun saya'])
@section('content')
<div class="head"><h1>Akun saya</h1></div>
<div class="cols2" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr))">
  <form class="panel" method="post" action="{{ route('akun.update') }}" enctype="multipart/form-data">@csrf @method('put')
    <h2 style="margin-bottom:16px">Profil</h2>
    @include('partials.avatar-picker', ['label' => 'Foto profil', 'photoUrl' => $user->photoUrl(), 'initials' => $user->initials(), 'allowRemove' => true, 'id' => 'acc-photo'])
    <div class="field"><label for="name">Nama</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required></div>
    <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required></div>
    <div class="field"><label for="wa">Nomor WhatsApp <span class="mute">(boleh kosong)</span></label><input id="wa" name="wa" value="{{ old('wa', $user->wa) }}"></div>
    <label class="check"><input type="checkbox" name="auto_receipt" value="1" @checked($user->auto_receipt)> Kirim struk ke email otomatis setelah lunas</label>
    <button class="btn" style="margin-top:10px">Simpan profil</button>
  </form>
  <form class="panel" method="post" action="{{ route('akun.password') }}">@csrf @method('put')
    <h2 style="margin-bottom:16px">Ubah kata sandi</h2>
    <div class="field"><label for="current">Kata sandi sekarang</label><input id="current" type="password" name="current" autocomplete="current-password" required></div>
    <div class="field"><label for="password">Kata sandi baru</label><input id="password" type="password" name="password" autocomplete="new-password" required><p class="hint">Minimal 8 karakter.</p></div>
    <div class="field"><label for="password_confirmation">Ulangi kata sandi baru</label><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required></div>
    <button class="ghost">Ganti kata sandi</button>
  </form>
</div>
@endsection
