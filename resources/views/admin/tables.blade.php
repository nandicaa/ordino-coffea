@extends('layouts.staff', ['title' => 'Meja'])
@section('content')
@php($s = fn ($k) => \App\Models\Setting::get($k))
<div class="head"><div><h1>Meja</h1><p class="mute" style="margin-top:6px">Satu kode QR untuk semua meja. Pelanggan memindainya, memesan, lalu menulis nomor meja di checkout.</p></div></div>
<div class="cols2">
  <div class="grid">
    <div class="panel scroll"><table class="stack"><thead><tr><th>Nomor</th><th>Area</th><th class="num">Kapasitas</th><th>Bisa direservasi</th><th>Status</th><th></th></tr></thead><tbody>
    @foreach ($tables as $t)<tr><td data-l="Nomor" class="mono"><b>{{ $t->number }}</b></td><td data-l="Area">{{ $t->area }}</td><td data-l="Kapasitas" class="num">{{ $t->capacity }} orang</td><td data-l="Reservasi">{{ $t->is_reservable ? 'Ya' : 'Tidak' }}</td><td data-l="Status">@if($t->isOccupied())<span class="tag err">Terisi</span>@else<span class="tag ok">Kosong</span>@endif</td>
      <td data-l="Aksi"><div class="row" style="flex-wrap:nowrap;gap:2px"><a class="txt sm" href="?ubah={{ $t->id }}#form-meja">Ubah</a><a class="txt sm" href="{{ route('admin.meja.qr.table', $t) }}" download="qr-meja-{{ $t->number }}.svg">QR</a><form method="post" action="{{ route('admin.meja.destroy', $t) }}" class="inline" data-confirm="Hapus meja {{ $t->number }}?">@csrf @method('delete')<button class="txt sm danger">Hapus</button></form></div></td></tr>@endforeach
    </tbody></table></div>
    <form class="panel" id="form-meja" method="post" action="{{ $edit ? route('admin.meja.update', $edit) : route('admin.meja.store') }}">@csrf @if($edit) @method('put') @endif
      <h2 style="margin-bottom:14px">{{ $edit ? 'Ubah meja ' . $edit->number : 'Tambah meja' }}</h2>
      <div class="row" style="gap:12px"><div class="field" style="flex:1 1 100px"><label for="number">Nomor</label><input id="number" name="number" inputmode="numeric" value="{{ old('number', $edit?->number ?? ($tables->max('number') + 1)) }}" required></div>
        <div class="field" style="flex:1 1 120px"><label for="area">Area</label><select id="area" name="area">@foreach (['Dalam', 'Teras'] as $a)<option @selected(old('area', $edit?->area) === $a)>{{ $a }}</option>@endforeach</select></div>
        <div class="field" style="flex:1 1 100px"><label for="capacity">Kapasitas</label><input id="capacity" name="capacity" inputmode="numeric" value="{{ old('capacity', $edit?->capacity ?? 4) }}" required></div></div>
      <label class="check"><input type="checkbox" name="is_reservable" value="1" @checked(old('is_reservable', $edit?->is_reservable ?? true))> Bisa direservasi</label>
      <div class="row" style="margin-top:10px"><button class="btn">Simpan meja</button>@if($edit)<a class="txt" href="{{ route('admin.meja') }}">Batal</a>@endif</div>
    </form>
  </div>
  <div class="grid">
    <form class="panel" method="post" action="{{ route('admin.settings') }}">@csrf @method('put')
      <h2 style="margin-bottom:14px">Aturan reservasi dan info kedai</h2>
      <div class="row" style="gap:12px"><div class="field" style="flex:1 1 110px"><label for="hold_minutes">Lama tahan meja (menit)</label><input id="hold_minutes" name="hold_minutes" inputmode="numeric" value="{{ old('hold_minutes', $s('hold_minutes')) }}"></div>
        <div class="field" style="flex:1 1 110px"><label for="res_open">Reservasi dari jam</label><input id="res_open" name="res_open" type="time" value="{{ old('res_open', $s('res_open')) }}"></div>
        <div class="field" style="flex:1 1 110px"><label for="res_close">Sampai jam</label><input id="res_close" name="res_close" type="time" value="{{ old('res_close', $s('res_close')) }}"></div></div>
      <div class="field"><label for="hours">Jam buka</label><input id="hours" name="hours" value="{{ old('hours', $s('hours')) }}"></div>
      <div class="field"><label for="address">Alamat kedai</label><input id="address" name="address" value="{{ old('address', $s('address')) }}" placeholder="Tampil di beranda dan struk"></div>
      <div class="field"><label for="site_url">Alamat website untuk kode QR</label><input id="site_url" name="site_url" type="url" value="{{ old('site_url', $s('site_url')) }}" placeholder="{{ url('/') }}"><p class="hint">Kosongkan untuk memakai alamat website ini.</p></div>
      <button class="btn">Simpan aturan</button>
    </form>
    <form class="panel" method="post" action="{{ route('admin.settings.weather') }}">@csrf @method('put')
      <h2 style="margin-bottom:6px">Cuaca untuk rekomendasi menu</h2>
      <p class="mute small" style="margin-bottom:12px">Beranda menampilkan menu yang cocok dengan cuaca di lokasi kafe (data Open-Meteo, gratis). Kalau cuaca tidak bisa diambil, beranda tetap tampil dengan rekomendasi biasa.</p>
      <label class="check"><input type="checkbox" name="weather_enabled" value="1" @checked(old('weather_enabled', $s('weather_enabled')) === '1')> Tampilkan rekomendasi cuaca</label>
      <div class="field" style="margin-top:10px"><label for="weather_city">Kota lokasi kafe</label><input id="weather_city" name="weather_city" value="{{ old('weather_city', $s('weather_city')) }}" required><p class="hint">Ganti nama kota lalu simpan; lintang dan bujur dicari otomatis.</p></div>
      <div class="row" style="gap:12px"><div class="field" style="flex:1 1 120px"><label for="weather_lat">Lintang</label><input id="weather_lat" name="weather_lat" inputmode="decimal" value="{{ old('weather_lat', $s('weather_lat')) }}"></div>
        <div class="field" style="flex:1 1 120px"><label for="weather_lon">Bujur</label><input id="weather_lon" name="weather_lon" inputmode="decimal" value="{{ old('weather_lon', $s('weather_lon')) }}"></div></div>
      <div class="row" style="gap:12px"><div class="field" style="flex:1 1 120px"><label for="weather_hot">Panas mulai (°C)</label><input id="weather_hot" name="weather_hot" inputmode="numeric" value="{{ old('weather_hot', $s('weather_hot')) }}"></div>
        <div class="field" style="flex:1 1 120px"><label for="weather_cold">Dingin di bawah (°C)</label><input id="weather_cold" name="weather_cold" inputmode="numeric" value="{{ old('weather_cold', $s('weather_cold')) }}"></div></div>
      <button class="btn">Simpan lokasi cuaca</button>
    </form>
    <section class="panel light"><h2>Kode QR meja</h2>
      <img src="{{ route('admin.meja.qr') }}" alt="Kode QR ke {{ $siteUrl }}" width="200" height="200" style="background:#fff;padding:10px;border-radius:12px;margin:14px 0;display:block">
      <p class="mute small">Membuka {{ $siteUrl }}. Cetak dan tempel di setiap meja bersama nomor mejanya.</p>
      <a class="btn sm" href="{{ route('admin.meja.qr') }}" download="qr-meja-ordino.svg" style="margin-top:10px">Unduh kode QR</a>
    </section>
  </div>
</div>
@endsection
