<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head')</head>
<body class="{{ request()->routeIs('home') ? 'home-editorial' : '' }}">
<a class="skip" href="#main">Langsung ke isi</a>
@include('partials.ground')
@php($u = auth()->user())
@php($count = $u && ! $u->isStaff() ? $u->cartItems()->sum('quantity') : 0)
<header class="top"><div class="wrap">
  <a class="brand" href="{{ route('home') }}" aria-label="Ordino, beranda">@include('partials.logo')Ordino</a>
  <nav class="nav" id="main-nav" aria-label="Navigasi utama">
    <a href="{{ route('menu') }}" @if(request()->routeIs('menu')) aria-current="page" @endif>Menu</a>
    <a href="{{ route('reservasi.index') }}" @if(request()->routeIs('reservasi.*')) aria-current="page" @endif>Reservasi</a>
    <a href="{{ route('chat.index') }}" class="nav-chat" @if(request()->routeIs('chat.*')) aria-current="page" @endif>
      <span class="c-dot off" data-chat-dot></span>
      <span>Live Chat</span>
      <span class="badge nav-chat-badge" data-chat-unread hidden>0</span>
    </a>
    @if ($u && ! $u->isStaff())
      <a href="{{ route('pesanan.index') }}" @if(request()->routeIs('pesanan.*')) aria-current="page" @endif>Pesanan</a>
      <a href="{{ route('akun') }}" @if(request()->routeIs('akun')) aria-current="page" @endif>Akun Saya</a>
    @else
      <a href="{{ route('home') }}#cara-pesan">Cara Pesan</a>
    @endif
  </nav>
  <div class="top-actions">
    @if ($u && $u->isStaff())<a class="ghost sm" href="{{ route($u->homeRoute()) }}">Panel {{ mb_strtolower($u->roleLabel()) }}</a>@endif
    @if (! $u || ! $u->isStaff())
      <a class="ghost sm cartbtn" href="{{ route('menu') }}#keranjang" aria-label="Keranjang, {{ $count }} item">
        <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
        <span class="cart-label">Keranjang</span>
        <span class="badge">{{ $count }}</span>
      </a>
    @endif
    @if ($u)
      <a href="{{ $u->isStaff() ? route($u->homeRoute()) : route('akun') }}" class="av-circle xs" title="{{ $u->name }}" aria-label="Profil {{ $u->name }}" style="text-decoration:none">
        @if ($u->photoUrl())<img src="{{ $u->photoUrl() }}" alt="{{ $u->name }}">@else{{ $u->initials() }}@endif
      </a>
      <form method="post" action="{{ route('logout') }}" class="inline">@csrf<button class="txt sm">Keluar</button></form>
    @else
      <a class="btn sm" href="{{ route('login') }}">Masuk</a>
    @endif
    <button type="button" class="menu-toggle" data-nav-toggle aria-controls="main-nav" aria-expanded="false" aria-label="Buka menu navigasi">
      <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
    </button>
  </div>
</div></header>
<main class="wrap" id="main">
  @include('partials.flash')
  @yield('content')
</main>
<footer><div class="wrap">
  <div class="foot-grid">
    <div>
      <a class="brand" href="{{ route('home') }}" style="margin-bottom:10px">@include('partials.logo')Ordino</a>
      <p class="small">Racik sendiri minumanmu, kami yang menyeduh. Tidak ada pengantaran: nikmati langsung di kedai atau ambil di kasir.</p>
    </div>
    <div>
      <div class="foot-title">Tautan cepat</div>
      <ul class="foot-links">
        <li><a href="{{ route('menu') }}">Lihat menu</a></li>
        <li><a href="{{ route('reservasi.index') }}">Reservasi meja</a></li>
        <li><a href="{{ route('chat.index') }}">Barista Lounge (Live Chat)</a></li>
        <li><a href="{{ route('home') }}#cara-pesan">Cara pesan</a></li>
        @if ($u && ! $u->isStaff())
          <li><a href="{{ route('pesanan.index') }}">Pesanan saya</a></li>
        @elseif (! $u)
          <li><a href="{{ route('login') }}">Masuk / Daftar</a></li>
        @endif
      </ul>
    </div>
    <div>
      <div class="foot-title">Kunjungi kedai</div>
      @php($openNow = \App\Models\Setting::isOpenNow())
      <p class="small" style="margin-bottom:6px"><span class="tag {{ $openNow ? 'ok' : 'err' }}">{{ $openNow ? 'Buka sekarang' : 'Tutup sekarang' }}</span></p>
      <p class="small">{{ \App\Models\Setting::get('hours') }}</p>
      @if (\App\Models\Setting::get('address'))
        <p class="small" style="margin-top:6px">{{ \App\Models\Setting::get('address') }}</p>
      @endif
      <p class="small" style="margin-top:6px">Reservasi {{ str_replace(':', '.', \App\Models\Setting::get('res_open')) }}–{{ str_replace(':', '.', \App\Models\Setting::get('res_close')) }}</p>
    </div>
  </div>
  <div class="foot-bottom">
    <span>&copy; {{ now()->year }} Ordino Coffee</span>
    <span>Diseduh segar sesuai pesanan</span>
  </div>
</div></footer>
<button type="button" id="btt" class="btt" aria-label="Kembali ke atas" hidden><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg></button>
@include('partials.chat-widget')
<div id="toast" role="status" aria-live="polite"></div>
<script src="{{ asset('js/ordino.js') }}?v=17" defer></script>
@stack('scripts')
</body>
</html>
