<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head')</head>
<body>
<a class="skip" href="#main">Langsung ke isi</a>
@include('partials.ground')
@php($u = auth()->user())
@php($pending = \App\Models\Order::whereNotIn('order_status', ['selesai', 'dibatalkan'])->count())
@php($resToday = \App\Models\Reservation::where('status', 'aktif')->whereDate('arrival_at', today())->count())
@php($shift = $u->openShift())
@php($link = fn ($route, $label, $badge = null) => '<a href="' . route($route) . '"' . (request()->routeIs($route) ? ' aria-current="page"' : '') . '><span>' . e($label) . '</span>' . ($badge ? '<span class="badge">' . $badge . '</span>' : '') . '</a>')
<div class="staff">
  <nav class="side" aria-label="Menu panel">
    <a class="brand" href="{{ route($u->homeRoute()) }}" style="margin-bottom:6px">@include('partials.logo')Ordino</a>
    @if ($u->isAdmin())
      <p class="mute small" style="padding:0 12px;width:100%">Admin</p>
      {!! $link('admin.dashboard', 'Ringkasan') !!}{!! $link('admin.menu.index', 'Menu & varian') !!}{!! $link('admin.stok', 'Stok menu') !!}{!! $link('admin.meja', 'Meja') !!}{!! $link('admin.users', 'Pengguna & staf') !!}{!! $link('admin.laporan', 'Laporan penjualan') !!}
      <p class="mute small" style="padding:10px 12px 0;width:100%">Panel kasir</p>
      {!! $link('kasir.board', 'Pesanan masuk', $pending) !!}{!! $link('kasir.meja', 'Meja & reservasi', $resToday) !!}{!! $link('kasir.shift', 'Shift & laporan') !!}
    @else
      <p class="mute small" style="padding:0 12px;width:100%">Kasir dan barista</p>
      {!! $link('kasir.board', 'Pesanan masuk', $pending) !!}{!! $link('kasir.meja', 'Meja & reservasi', $resToday) !!}{!! $link('kasir.stok', 'Stok menu') !!}{!! $link('kasir.shift', 'Shift & laporan') !!}
    @endif
    <div class="who"><b>{{ $u->name }}</b>
      <div class="mute small">{{ $u->isAdmin() ? 'Pemilik kedai' : ($shift ? 'Shift dibuka ' . $shift->opened_at->format('H.i') : 'Shift belum dibuka') }}</div>
      <div class="row" style="margin-top:6px"><a class="txt sm" href="{{ route('home') }}" style="padding:0">Lihat website</a>
      <form method="post" action="{{ route('logout') }}" class="inline">@csrf<button class="txt sm">Keluar</button></form></div>
    </div>
  </nav>
  <main class="smain" id="main">
    @include('partials.flash')
    @yield('content')
  </main>
</div>
<div id="toast" role="status" aria-live="polite"></div>
<script src="{{ asset('js/ordino.js') }}?v=2" defer></script>
@stack('scripts')
</body>
</html>
