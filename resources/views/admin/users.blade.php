@extends('layouts.staff', ['title' => 'Pengguna & staf'])
@section('content')
@php($row = function ($u) { return view('admin.partials.user-row', ['u' => $u])->render(); })
@php($editing = $edit ?? null)
@php($editType = $editing?->roleKey())
<div class="head"><div><h1>Pengguna dan staf</h1><p class="mute" style="margin-top:6px">Admin, kasir, dan pelanggan tersimpan di tabel terpisah. Admin dapat mengatur kata sandi dan biodata staf langsung di sini.</p></div></div>
<div class="cols2" style="grid-template-columns:minmax(0,1fr)">
  <div class="grid">
    <section class="panel scroll"><h2 style="margin-bottom:10px">Admin</h2><table class="stack"><thead><tr><th>Nama &amp; Biodata</th><th>Email</th><th>Shift</th><th>Status</th><th></th></tr></thead><tbody>@forelse ($admins as $u){!! $row($u) !!}@empty<tr><td colspan="5" class="mute">Belum ada admin.</td></tr>@endforelse</tbody></table></section>
    <section class="panel scroll"><h2 style="margin-bottom:10px">Kasir / Barista</h2><table class="stack"><thead><tr><th>Nama &amp; Biodata</th><th>Email</th><th>Posisi &amp; shift</th><th>Status</th><th></th></tr></thead><tbody>@forelse ($cashiers as $u){!! $row($u) !!}@empty<tr><td colspan="5" class="mute">Belum ada kasir atau barista.</td></tr>@endforelse</tbody></table></section>
    <section class="panel scroll"><h2 style="margin-bottom:10px">Pelanggan</h2><table class="stack"><thead><tr><th>Nama &amp; Biodata</th><th>Email</th><th>Shift</th><th>Status</th><th></th></tr></thead><tbody>@forelse ($customers as $u){!! $row($u) !!}@empty<tr><td colspan="5" class="mute">Belum ada pelanggan.</td></tr>@endforelse</tbody></table></section>
  </div>
  <form id="form-staf" class="panel" method="post" enctype="multipart/form-data" action="{{ $editing ? route('admin.users.update', ['type' => $editType, 'id' => $editing->id]) : route('admin.users.store') }}" autocomplete="off" style="align-self:start">
    @csrf
    @if ($editing) @method('put') @endif
    <div class="between" style="margin-bottom:14px">
      <h2>{{ $editing ? 'Ubah staf: ' . $editing->name : 'Buat akun staf' }}</h2>
      @if ($editing)<a class="txt sm" href="{{ route('admin.users') }}">Batal</a>@endif
    </div>
    @include('partials.avatar-picker', ['label' => 'Foto profil staf', 'photoUrl' => $editing?->photoUrl(), 'initials' => $editing ? $editing->initials() : 'ST', 'allowRemove' => (bool) $editing, 'id' => 'staff-photo'])
    <div class="field"><label for="name">Nama lengkap</label><input id="name" name="name" value="{{ old('name', $editing?->name) }}" placeholder="Contoh: Aira Putri" required></div>
    <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $editing?->email) }}" placeholder="aira@gmail.com" required></div>
    <div class="field">
      <label for="password">{{ $editing ? 'Kata sandi baru' : 'Kata sandi' }} @if($editing)<span class="mute">(kosongkan jika tidak diubah)</span>@endif</label>
      <input id="password" name="password" type="password" autocomplete="new-password" placeholder="{{ $editing ? 'Isi untuk mengganti kata sandi' : 'Minimal 6 karakter' }}" @unless($editing) required minlength="6" @endunless>
      <p class="hint">{{ $editing ? 'Jika diisi, kata sandi staf langsung diperbarui.' : 'Kata sandi langsung aktif untuk login.' }}</p>
    </div>
    <div class="row" style="gap:12px">
      @unless ($editing)
      <div class="field" style="flex:1 1 130px"><label for="role">Peran</label><select id="role" name="role"><option value="cashier" @selected(old('role', 'cashier') === 'cashier')>Kasir</option><option value="barista" @selected(old('role') === 'barista')>Barista</option><option value="admin" @selected(old('role') === 'admin')>Admin</option></select><p class="hint">Kasir dan barista masuk ke panel yang berbeda.</p></div>
      @endunless
      @if ($editing && $editType === 'cashier')
      <div class="field" style="flex:1 1 130px"><label for="position">Posisi</label><select id="position" name="position">@foreach (\App\Models\Cashier::POSITIONS as $val => $lbl)<option value="{{ $val }}" @selected(old('position', $editing->position ?? 'kasir') === $val)>{{ $lbl }}</option>@endforeach</select><p class="hint">Mengubah posisi memindahkan staf ke panel kasir atau panel barista.</p></div>
      @endif
      @if (! $editing || $editType === 'cashier')
      <div class="field" style="flex:1 1 130px"><label for="shift">Shift</label><select id="shift" name="shift">@foreach (['Pagi', 'Sore', 'Malam'] as $sh)<option @selected(old('shift', $editing?->shift ?? 'Pagi') === $sh)>{{ $sh }}</option>@endforeach</select></div>
      @endif
    </div>
    <hr style="border:0;border-top:1px solid var(--line);margin:4px 0 16px">
    <p class="small" style="color:var(--car);font-weight:700;letter-spacing:.04em;text-transform:uppercase;margin-bottom:12px">Biodata Staf</p>
    <div class="row" style="gap:12px">
      <div class="field" style="flex:1 1 140px"><label for="phone">No. HP / WhatsApp</label><input id="phone" name="phone" inputmode="tel" value="{{ old('phone', $editing?->phone) }}" placeholder="08xxxxxxxxxx"></div>
      @if (! $editing || $editType === 'cashier')
      <div class="field" style="flex:1 1 130px"><label for="gender">Jenis kelamin</label><select id="gender" name="gender"><option value="">Pilih</option><option value="Laki-laki" @selected(old('gender', $editing?->gender) === 'Laki-laki')>Laki-laki</option><option value="Perempuan" @selected(old('gender', $editing?->gender) === 'Perempuan')>Perempuan</option></select></div>
      @endif
    </div>
    @if (! $editing || $editType === 'cashier')
    <div class="row" style="gap:12px">
      <div class="field" style="flex:1 1 140px"><label for="birth_date">Tanggal lahir</label><input id="birth_date" name="birth_date" type="date" value="{{ old('birth_date', $editing?->birth_date?->format('Y-m-d')) }}"></div>
      <div class="field" style="flex:1 1 140px"><label for="joined_at">Tanggal bergabung</label><input id="joined_at" name="joined_at" type="date" value="{{ old('joined_at', $editing?->joined_at?->format('Y-m-d') ?? now()->toDateString()) }}"></div>
    </div>
    @endif
    <div class="field"><label for="address">Alamat</label><textarea id="address" name="address" rows="2" placeholder="Alamat tempat tinggal staf">{{ old('address', $editing?->address) }}</textarea></div>
    <button class="btn wide" style="margin-top:6px">{{ $editing ? 'Simpan perubahan' : 'Buat akun staf' }}</button>
  </form>
</div>
@endsection
