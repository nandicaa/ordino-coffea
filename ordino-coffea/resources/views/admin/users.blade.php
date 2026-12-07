@extends('layouts.staff', ['title' => 'Pengguna & staf'])
@section('content')
@php($row = function ($u) { return view('admin.partials.user-row', ['u' => $u])->render(); })
<div class="head"><div><h1>Pengguna dan staf</h1><p class="mute" style="margin-top:6px">Akun kasir hanya dibuat oleh admin. Menonaktifkan akun tidak menghapus riwayat transaksinya.</p></div></div>
<div class="cols2">
  <div class="grid">
    <section class="panel scroll"><h2 style="margin-bottom:10px">Staf</h2><table class="stack"><thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Shift</th><th>Status</th><th></th></tr></thead><tbody>@foreach ($staff as $u){!! $row($u) !!}@endforeach</tbody></table></section>
    <section class="panel scroll"><h2 style="margin-bottom:10px">Pelanggan</h2><table class="stack"><thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Shift</th><th>Status</th><th></th></tr></thead><tbody>@forelse ($customers as $u){!! $row($u) !!}@empty<tr><td colspan="6" class="mute">Belum ada pelanggan.</td></tr>@endforelse</tbody></table></section>
  </div>
  <form class="panel" method="post" action="{{ route('admin.users.store') }}" style="align-self:start">@csrf
    <h2 style="margin-bottom:14px">Buat akun kasir</h2>
    <div class="field"><label for="name">Nama</label><input id="name" name="name" value="{{ old('name') }}" required></div>
    <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required></div>
    <div class="row" style="gap:12px"><div class="field" style="flex:1 1 130px"><label for="role">Peran</label><select id="role" name="role"><option value="cashier">Kasir/Barista</option><option value="admin">Admin</option></select></div>
      <div class="field" style="flex:1 1 130px"><label for="shift">Shift</label><select id="shift" name="shift"><option>Pagi</option><option>Sore</option><option>Malam</option></select></div></div>
    <p class="hint">Kata sandi sementara dikirim ke email dan wajib diganti saat masuk pertama.</p>
    <button class="btn wide" style="margin-top:8px">Buat akun</button>
  </form>
</div>
@endsection
