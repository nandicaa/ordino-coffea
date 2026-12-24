{{-- Halaman Beranda Ordino Coffee: Hero, menu favorit, keunggulan sangrai, cara pesan, dan info reservasi --}}
@extends('layouts.app', ['title' => 'Beranda'])
@section('content')
@php($openNow = \App\Models\Setting::isOpenNow())
<section class="ed-hero">
  <div class="ed-meta-bar">
    <span class="ed-meta-item"><span class="ed-dot {{ $openNow ? 'is-open' : 'is-closed' }}"></span>{{ $openNow ? 'LIVE' : 'TUTUP' }} &middot; ORDINO COFFEE</span>
    <span class="ed-meta-item ed-meta-mid">100% ARABIKA &middot; FRESH ROAST &middot; {{ \App\Models\Setting::get('hours') }}</span>
    <span class="ed-meta-item">06.2°S &middot; 106.8°E &middot; {{ \App\Models\Setting::get('weather_city') ? strtoupper(\App\Models\Setting::get('weather_city')) : 'JKT' }}</span>
  </div>

  <div class="ed-stage">
    {{-- Globe SVG 3D Tipis ala Editorial --}}
    <div class="ed-globe" aria-hidden="true">
      <svg viewBox="0 0 600 600" fill="none">
        <defs>
          <radialGradient id="edGlobeGrad" cx="46%" cy="38%" r="58%">
            <stop offset="0%" stop-color="#FFFDF9" stop-opacity=".95"/>
            <stop offset="68%" stop-color="#EFE6D8" stop-opacity=".82"/>
            <stop offset="100%" stop-color="#E1D4BF" stop-opacity=".68"/>
          </radialGradient>
        </defs>
        <circle cx="300" cy="300" r="286" fill="url(#edGlobeGrad)" stroke="#C7B69D" stroke-width="1.2"/>
        <g stroke="#C7B69D" stroke-width=".9" opacity=".65">
          <ellipse cx="300" cy="300" rx="286" ry="70"/>
          <ellipse cx="300" cy="300" rx="286" ry="155"/>
          <ellipse cx="300" cy="300" rx="286" ry="228"/>
          <ellipse cx="300" cy="300" rx="210" ry="286"/>
          <ellipse cx="300" cy="300" rx="125" ry="286"/>
          <ellipse cx="300" cy="300" rx="46" ry="286"/>
          <line x1="14" y1="300" x2="586" y2="300"/>
          <line x1="300" y1="14" x2="300" y2="586"/>
        </g>
        {{-- Jalur biji kopi Nusantara (garis putus-putus + titik burgundy) --}}
        <path class="ed-arc" d="M128 242 Q 210 190 295 232 T 468 254" stroke="#6E1D33" stroke-width="1.3" stroke-dasharray="4 6" opacity=".55"/>
        <path class="ed-arc" d="M162 356 Q 290 400 432 332" stroke="#6E1D33" stroke-width="1.2" stroke-dasharray="4 6" opacity=".45"/>
        <circle class="ed-node" cx="128" cy="242" r="4.5" fill="#6E1D33"/>
        <circle class="ed-node n2" cx="295" cy="232" r="5" fill="#6E1D33"/>
        <circle class="ed-node n3" cx="468" cy="254" r="4.5" fill="#6E1D33"/>
        <circle class="ed-node n2" cx="162" cy="356" r="4" fill="#6E1D33"/>
        <circle class="ed-node" cx="432" cy="332" r="4.5" fill="#6E1D33"/>
        <circle cx="295" cy="232" r="11" stroke="#6E1D33" stroke-width=".9" opacity=".35"/>
        <circle cx="432" cy="332" r="10" stroke="#6E1D33" stroke-width=".9" opacity=".35"/>
      </svg>
    </div>

    {{-- Callout asal kopi Nusantara di kiri & kanan --}}
    <div class="ed-callout ed-c-l1" aria-hidden="true"><span>ACEH</span> GAYO<i></i></div>
    <div class="ed-callout ed-c-l2" aria-hidden="true"><span>SUL</span> TORAJA<i></i></div>
    <div class="ed-callout ed-c-l3" aria-hidden="true"><span>SUM</span> MANDAILING<i></i></div>
    <div class="ed-callout ed-c-r1" aria-hidden="true"><i></i><span>BLI</span> KINTAMANI</div>
    <div class="ed-callout ed-c-r2" aria-hidden="true"><i></i><span>FLR</span> BAJAWA</div>
    <div class="ed-callout ed-c-r3" aria-hidden="true"><i></i><span>JVA</span> PRIANGAN</div>

    <div class="ed-content">
      <p class="ed-kicker"><span class="ed-dot is-open"></span>MEMPERKENALKAN ORDINO ROASTERY</p>
      <h1 class="ed-title hero-drop" aria-label="Racik Sendiri. Kami yang Menyeduh.">
        <span class="drop-line">
          <span class="drop-w" style="--i:0">Racik</span>
          <span class="drop-w" style="--i:1">Sendiri.</span>
        </span>
        <span class="drop-line ed-italic">
          <span class="drop-w ed-burgundy" style="--i:2">Kami</span>
          <span class="drop-w ed-burgundy" style="--i:3">yang</span>
          <span class="drop-w ed-burgundy" style="--i:4">Menyeduh.</span>
        </span>
      </h1>
      <p class="ed-lead">Setiap gelas punya cerita. Atur ukuran gelas, kadar gula, dan tingkat es langsung dari perangkatmu—pesananmu langsung masuk ke meja barista dan diracik segar persis sesuai pilihanmu.</p>
      <div class="ed-actions">
        <a class="ed-btn-dark" href="{{ route('menu') }}">JELAJAHI MENU <span aria-hidden="true">&rarr;</span></a>
        <a class="ed-btn-line" href="{{ route('reservasi.index') }}">RESERVASI MEJA</a>
      </div>
      <div class="ed-sub-link">
        <a href="{{ route('menu') }}#mood-matcher">Cari kopi sesuai suasana hatimu &rarr;</a>
      </div>
    </div>
  </div>

  @if ($hero)
  <div class="ed-featured-wrap">
    <figure class="hero-stage ed-featured-stage" style="margin:0">
      <a href="{{ route('menu', ['pilih' => $hero->id]) }}" class="ed-featured-card hero-card tilt-3d" style="display:flex;text-decoration:none">
        <div class="ed-featured-img">
          @if ($hero->imageUrl())
            <img src="{{ $hero->imageUrl() }}" alt="{{ $hero->name }}">
          @else
            <div style="aspect-ratio:4/3;display:grid;place-items:center;padding:24px">@include('partials.glass', ['p' => $hero, 'w' => 150, 'h' => 195, 'anim' => true])</div>
          @endif
        </div>
        <div class="ed-featured-info">
          <span class="ed-featured-tag">Andalan Kedai</span>
          <h3>{{ $hero->name }}</h3>
          <p class="mute small">{{ $hero->description ?: 'Double espresso pilihan, susu segar, dan racikan custom sesuai seleramu.' }}</p>
          <div class="ed-featured-foot">
            <span class="ed-featured-price">{{ rp($hero->price) }}</span>
            <span class="ed-featured-cta">Racik Sekarang &rarr;</span>
          </div>
        </div>
      </a>
    </figure>
  </div>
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
      <p class="mute small">Mendukung pembayaran QRIS (Midtrans) hingga bayar di kasir, lengkap dengan pelacakan status langsung dan struk PDF otomatis.</p>
    </div>
  </div>
</section>

<section id="cara-pesan" style="margin-bottom:56px">
  <div class="head" style="margin-top:0"><div><span class="small" style="color:var(--car);font-weight:700;letter-spacing:.05em;text-transform:uppercase">Cepat &amp; Tanpa Antre</span><h2 style="margin-top:4px">Cara Pesan di Ordino</h2></div></div>
  <div class="how">
    <div><b>01</b><h3 style="margin:12px 0 6px">Pilih &amp; Racik</h3><p class="mute small">Saring menu panas, dingin, atau makanan. Atur ukuran, gula, dan es dengan pratinjau gelas langsung.</p></div>
    <div><b>02</b><h3 style="margin:12px 0 6px">Dine-in atau Takeaway</h3><p class="mute small">Sudah duduk di kedai? Pindai kode QR di meja, lalu tulis nomor meja dan namamu saat checkout.</p></div>
    <div><b>03</b><h3 style="margin:12px 0 6px">Bayar Praktis</h3><p class="mute small">Mendukung pembayaran online via QRIS (Midtrans), atau bayar langsung di kasir.</p></div>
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
