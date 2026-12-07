<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head')</head>
<body>
<a class="skip" href="#main">Langsung ke isi</a>
@include('partials.ground')
@php($u = auth()->user())
@php($count = $u && ! $u->isStaff() ? $u->cartItems()->sum('quantity') : 0)
<header class="top"><div class="wrap">
  <a class="brand" href="{{ route('home') }}" aria-label="Ordino, beranda">@include('partials.logo')Ordino</a>
  <nav class="nav" aria-label="Navigasi utama">
    <a href="{{ route('menu') }}" @if(request()->routeIs('menu')) aria-current="page" @endif>Menu</a>
    <a href="{{ route('reservasi.index') }}" @if(request()->routeIs('reservasi.*')) aria-current="page" @endif>Reservasi meja</a>
    @if ($u && ! $u->isStaff())
      <a href="{{ route('pesanan.index') }}" @if(request()->routeIs('pesanan.*')) aria-current="page" @endif>Pesanan</a>
      <a href="{{ route('akun') }}" @if(request()->routeIs('akun')) aria-current="page" @endif>Akun saya</a>
    @else
      <a href="{{ route('home') }}#cara-pesan">Cara pesan</a>
    @endif
  </nav>
  <div class="row">
    @if ($u && $u->isStaff())<a class="ghost sm" href="{{ route($u->homeRoute()) }}">Buka panel {{ $u->isAdmin() ? 'admin' : 'kasir' }}</a>@endif
    @if (! $u || ! $u->isStaff())<a class="ghost sm" href="{{ route('menu') }}" aria-label="Keranjang, {{ $count }} item">Keranjang <span class="badge">{{ $count }}</span></a>@endif
    @if ($u)
      <form method="post" action="{{ route('logout') }}" class="inline">@csrf<button class="txt sm">Keluar</button></form>
    @else
      <a class="btn sm" href="{{ route('login') }}">Masuk</a>
    @endif
  </div>
</div></header>
<main class="wrap" id="main">
  @include('partials.flash')
  @yield('content')
</main>
<footer><div class="wrap between" style="flex-wrap:wrap">
  <span>Ordino Coffee. Tidak ada pengantaran: nikmati di kedai atau ambil di kasir.</span>
  <span>{{ \App\Models\Setting::get('hours') }}@if(\App\Models\Setting::get('address')) · {{ \App\Models\Setting::get('address') }}@endif</span>
</div></footer>
<div id="toast" role="status" aria-live="polite"></div>
<script src="{{ asset('js/ordino.js') }}?v=2" defer></script>
@stack('scripts')
</body>
</html>
