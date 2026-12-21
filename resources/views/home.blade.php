{{-- Halaman Beranda Ordino Coffee: Hero, menu favorit, keunggulan sangrai, cara pesan, dan info reservasi --}}
@extends('layouts.app', ['title' => 'Beranda'])
@section('content')
<section class="hero">
  <div class="grid" style="gap:22px">
    @php($openNow = \App\Models\Setting::isOpenNow())
    <span class="eyebrow"><span class="dot" style="background:{{ $openNow ? 'var(--ok)' : 'var(--err)' }}"></span>{{ $openNow ? 'Sedang Buka' : 'Sedang Tutup' }} &middot; Specialty Coffee Diseduh Segar</span>
    <h1>Racik Sendiri.<br>Kami yang Menyeduh.</h1>
    <p class="hero-lead">Atur ukuran gelas, kadar gula, dan tingkat es langsung dari perangkatmu. Pesananmu langsung masuk ke meja barista dan diracik segar persis sesuai pilihanmu.</p>
    <div class="row" style="gap:12px">
      <a class="btn" href="{{ route('menu') }}" style="min-height:54px;padding:0 28px;font-size:16px">Jelajahi Menu</a>
      <a class="ghost" href="{{ route('menu') }}#mood-matcher" style="min-height:54px">Cari Sesuai Mood</a>
      <a class="ghost" href="{{ route('reservasi.index') }}" style="min-height:54px">Reservasi Meja</a>
    </div>
    <div class="hero-meta">
      <span><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>{{ \App\Models\Setting::get('hours') }}</span>
      <span><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/></svg>100% diseduh saat lunas</span>
      @if(\App\Models\Setting::get('address'))
        <span><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>{{ \App\Models\Setting::get('address') }}</span>
      @endif
    </div>
  </div>
  @if ($hero)
  <figure style="margin:0">
    <a href="{{ route('menu', ['pilih' => $hero->id]) }}" class="hero-card" style="display:block;text-decoration:none">
      @if ($hero->imageUrl())
        <img src="{{ $hero->imageUrl() }}" alt="{{ $hero->name }}">
      @else
        <div style="aspect-ratio:4/3;display:grid;place-items:center;padding:24px">@include('partials.glass', ['p' => $hero, 'w' => 180, 'h' => 235, 'anim' => true])</div>
      @endif
      <div class="hero-overlay">
        <div>
          <span class="small" style="color:var(--car);font-weight:700;letter-spacing:.04em;text-transform:uppercase">Andalan Kedai</span>
          <h3 style="font-size:22px;margin-top:2px;color:var(--ink)">{{ $hero->name }}</h3>
          <div class="hero-chips">
            <span class="chip">Double Espresso</span>
            <span class="chip">Gula Aren Asli</span>
            <span class="chip">Racik Custom</span>
          </div>
        </div>
        <span class="price" style="font-size:20px">{{ rp($hero->price) }}</span>
      </div>
    </a>
  </figure>
  @endif
</section>

@if ($weather && count($weatherPicks))
<section class="weather-card" style="margin-bottom:56px" aria-label="Rekomendasi sesuai cuaca">
  <div class="head" style="margin-top:0">
    <div><span class="small" style="color:var(--car);font-weight:700;letter-spacing:.05em;text-transform:uppercase">Rekomendasi Cuaca Hari Ini</span>
      <h2 style="margin-top:4px"><span aria-hidden="true">{{ $weather['icon'] }}</span> {{ $weather['label'] }} di {{ $weather['city'] }}, {{ $weather['temp'] }}°C</h2>
      <p class="mute" style="margin-top:4px">{{ $weather['why'] }} <span class="wx-serve {{ $weather['serve'] === 'dingin' ? 'is-cold' : ($weather['serve'] === 'panas' ? 'is-hot' : '') }}" style="margin-left:4px">{{ $weather['serve_label'] }}</span></p></div>
    <a href="{{ route('menu') }}#cuaca" class="ghost sm">Cari juga sesuai mood &rarr;</a>
  </div>
  <div class="prods">
    @foreach ($weatherPicks as $w)
      @php($p = $w['p'])
      <a href="{{ route('menu', ['pilih' => $p->id]) }}" class="prod" style="text-decoration:none">
        <div class="prod-media">
          @if ($p->imageUrl())
            <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" loading="lazy">
          @else
            @include('partials.glass', ['p' => $p, 'w' => 100, 'h' => 130])
          @endif
          <span class="prod-cat">{{ $p->category }}</span>
        </div>
        <div class="prod-body">
          <h3>{{ $p->name }}</h3>
          <p class="prod-desc">{{ $w['r']['reason'] }}</p>
          <div class="prod-foot">
            <span class="price">{{ rp($p->price) }}</span>
            <span class="small" style="color:var(--car);font-weight:600">Racik &rarr;</span>
          </div>
        </div>
      </a>
    @endforeach
  </div>
</section>
@endif

<section style="margin-bottom:56px">
  <div class="head" style="margin-top:0">
    <div><span class="small" style="color:var(--car);font-weight:700;letter-spacing:.05em;text-transform:uppercase">Pilihan Barista</span><h2 style="margin-top:4px">Menu Favorit Pelanggan</h2></div>
    <a href="{{ route('menu') }}" class="ghost sm">Lihat Semua Menu &rarr;</a>
  </div>
  <div class="prods">
    @foreach ($favorites as $p)
      <a href="{{ route('menu', ['pilih' => $p->id]) }}" class="prod" style="text-decoration:none">
        <div class="prod-media">
          @if ($p->imageUrl())
            <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" loading="lazy">
          @else
            @include('partials.glass', ['p' => $p, 'w' => 100, 'h' => 130])
          @endif
          <span class="prod-cat">{{ $p->category }}</span>
        </div>
        <div class="prod-body">
          <h3>{{ $p->name }}</h3>
          <p class="prod-desc">{{ $p->description }}</p>
          <div class="prod-foot">
            <span class="price">{{ rp($p->price) }}</span>
            <span class="small" style="color:var(--car);font-weight:600">Racik &rarr;</span>
          </div>
        </div>
      </a>
    @endforeach
  </div>
</section>

<section style="margin-bottom:56px">
  <div class="head" style="margin-top:0">
    <div><span class="small" style="color:var(--car);font-weight:700;letter-spacing:.05em;text-transform:uppercase">Standar Seduhan Kami</span><h2 style="margin-top:4px">Kenapa Ordino Coffee?</h2></div>
  </div>
  <div class="pillars">
    <div class="pillar">
      <span class="pillar-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2C7 5 5 10 8 16c2 4 6 6 8 6 4-4 5-10 2-15-1-2-3-4-6-5Z"/><path d="M12 2c-1 6 1 12 4 20"/></svg></span>
      <h3>100% Arabika Pilihan</h3>
      <p class="mute small">Biji kopi disangrai dalam batch kecil tiap minggu agar aroma cokelat, karamel, dan keseimbangan rasanya selalu segar.</p>
    </div>
    <div class="pillar">
      <span class="pillar-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><line x1="6" y1="2" x2="6" y2="4"/><line x1="10" y1="2" x2="10" y2="4"/><line x1="14" y1="2" x2="14" y2="4"/></svg></span>
      <h3>Racikan Presisi Barista</h3>
      <p class="mute small">Setiap pesanan punya pratinjau gelas dan catatan khusus yang langsung tampil di layar barista—tanpa salah takaran gula atau es.</p>
    </div>
    <div class="pillar">
      <span class="pillar-ico"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18"/><path d="M7 15h4"/></svg></span>
      <h3>Bayar Cepat &amp; Transparan</h3>
      <p class="mute small">Mendukung QRIS, GoPay, Virtual Account, hingga bayar di kasir, lengkap dengan pelacakan status langsung dan struk PDF otomatis.</p>
    </div>
  </div>
</section>

<section id="cara-pesan" style="margin-bottom:56px">
  <div class="head" style="margin-top:0"><div><span class="small" style="color:var(--car);font-weight:700;letter-spacing:.05em;text-transform:uppercase">Cepat &amp; Tanpa Antre</span><h2 style="margin-top:4px">Cara Pesan di Ordino</h2></div></div>
  <div class="how">
    <div><b>01</b><h3 style="margin:12px 0 6px">Pilih &amp; Racik</h3><p class="mute small">Saring menu panas, dingin, atau makanan. Atur ukuran, gula, dan es dengan pratinjau gelas langsung.</p></div>
    <div><b>02</b><h3 style="margin:12px 0 6px">Dine-in atau Takeaway</h3><p class="mute small">Sudah duduk di kedai? Pindai kode QR di meja, lalu tulis nomor meja dan namamu saat checkout.</p></div>
    <div><b>03</b><h3 style="margin:12px 0 6px">Bayar Praktis</h3><p class="mute small">Mendukung pembayaran online via QRIS, Virtual Account, e-wallet, atau bayar langsung di kasir.</p></div>
    <div><b>04</b><h3 style="margin:12px 0 6px">Pantau Langsung</h3><p class="mute small">Barista mulai membuat setelah lunas. Pantau status dan estimasi waktunya; kasir mengabari begitu pesanan siap.</p></div>
  </div>
</section>

<section class="cols2" style="margin-bottom:24px;grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr))">
  <div class="panel light">
    <span class="small" style="color:#8E4F16;font-weight:700;letter-spacing:.05em;text-transform:uppercase">Reservasi Meja</span>
    <h2 style="margin-top:6px">Amankan mejamu sebelum datang</h2>
    <p class="mute" style="margin:10px 0 20px">Pilih tanggal, jumlah orang, area dalam atau teras, dan jam tiba. Meja ditahan {{ \App\Models\Setting::get('hold_minutes') }} menit dari jam tiba (jam {{ str_replace(':', '.', \App\Models\Setting::get('res_open')) }}–{{ str_replace(':', '.', \App\Models\Setting::get('res_close')) }}).</p>
    <a class="btn" href="{{ route('reservasi.index') }}">Cek ketersediaan meja</a>
  </div>
  <div class="panel">
    <span class="small" style="color:var(--car);font-weight:700;letter-spacing:.05em;text-transform:uppercase">Info Layanan</span>
    <h2 style="margin-top:6px">Pembayaran &amp; penyajian</h2>
    <p class="mute" style="margin:10px 0 12px">Pesanan mulai dibuat barista setelah pembayaran lunas, dan pesanan yang sudah dibayar tidak bisa dibatalkan. Selesaikan pembayaran dalam 15 menit agar tidak batal otomatis.</p>
    <p class="mute small">Kami fokus pada kualitas seduhan di kedai — saat ini tidak melayani pengantaran.</p>
  </div>
</section>
@endsection
