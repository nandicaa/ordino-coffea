<!DOCTYPE html>
<html lang="id">
<head>@include('partials.head')</head>
<body>
<a class="skip" href="#main">Langsung ke isi</a>
@include('partials.ground')
@php($u = auth()->user())
@php($pending = \App\Models\Order::whereNotIn('order_status', ['selesai', 'dibatalkan'])->count())
@php($baristaQueue = \App\Models\Order::where('payment_status', 'lunas')->whereIn('order_status', ['baru', 'diterima', 'diracik'])->count())
@php($isBarista = $u->isBaristaStaff())
@php($boardRoute = $isBarista ? 'barista.board' : 'kasir.board')
@php($boardCount = $isBarista ? $baristaQueue : $pending)
@php($resToday = \App\Models\Reservation::where('status', 'aktif')->whereDate('arrival_at', today())->count())
@php($shift = $u->openShift())
@php($icons = [
  'dashboard' => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>',
  'menu' => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><line x1="6" y1="2" x2="6" y2="4"/><line x1="10" y1="2" x2="10" y2="4"/><line x1="14" y1="2" x2="14" y2="4"/></svg>',
  'stock' => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>',
  'table' => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="4" rx="1"/><path d="M6 9v10M18 9v10M3 14h18"/></svg>',
  'users' => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
  'gift' => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5C10 3 12 8 12 8s2-5 4.5-5a2.5 2.5 0 0 1 0 5"/></svg>',
  'report' => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>',
  'board' => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>',
  'shift' => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
  'chat' => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8"/><path d="M8 13h5"/></svg>',
])
@php($link = fn ($route, $label, $icon, $badge = null) => '<a href="' . route($route) . '"' . (request()->routeIs($route) ? ' aria-current="page"' : '') . '><span class="nav-l">' . ($icons[$icon] ?? '') . '<span>' . e($label) . '</span></span>' . ($badge ? '<span class="badge">' . $badge . '</span>' : '') . '</a>')
<div class="staff-bar">
  <a class="brand" href="{{ route($u->homeRoute()) }}">@include('partials.logo')Ordino</a>
  <div class="row" style="gap:8px">
    @if ($boardCount > 0)<a class="ghost sm" href="{{ route($boardRoute) }}" aria-label="{{ $boardCount }} pesanan aktif">Pesanan <span class="badge">{{ $boardCount }}</span></a>@endif
    <button type="button" class="menu-toggle" data-side-toggle aria-controls="staff-side" aria-expanded="false" aria-label="Buka menu panel">
      <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
    </button>
  </div>
</div>
<div class="side-backdrop" aria-hidden="true"></div>
<div class="staff">
  <nav class="side" id="staff-side" aria-label="Menu panel">
    <a class="brand" href="{{ route($u->homeRoute()) }}" style="margin-bottom:6px">@include('partials.logo')Ordino</a>
    @if ($u->isAdmin())
      <p class="side-group">Admin</p>
      {!! $link('admin.dashboard', 'Ringkasan', 'dashboard') !!}
      {!! $link('admin.menu.index', 'Menu & varian', 'menu') !!}
      {!! $link('admin.ingredients', 'Bahan baku & resep', 'stock') !!}
      {!! $link('admin.stok', 'Stok menu', 'stock') !!}
      {!! $link('admin.meja', 'Meja', 'table') !!}
      {!! $link('admin.users', 'Pengguna & staf', 'users') !!}
      {!! $link('admin.laporan', 'Laporan penjualan', 'report') !!}
      {!! $link('admin.loyalty', 'Stempel & voucher', 'gift') !!}
      <p class="side-group">Panel kasir</p>
      {!! $link('kasir.board', 'Pesanan & pembayaran', 'board', $pending) !!}
      {!! $link('kasir.meja', 'Meja & reservasi', 'table', $resToday) !!}
      {!! $link('kasir.shift', 'Shift & laporan', 'shift') !!}
      <p class="side-group">Panel barista</p>
      {!! $link('barista.board', 'Antrean pembuatan', 'menu', $baristaQueue) !!}
      <a href="{{ route('chat.index') }}"><span class="nav-l">{!! $icons['chat'] !!}<span>Live Chat</span></span><span class="row" style="gap:6px"><span class="c-dot off" data-chat-dot></span><span class="badge" data-chat-unread hidden>0</span></span></a>
    @elseif ($isBarista)
      <p class="side-group">Barista</p>
      {!! $link('barista.board', 'Antrean pembuatan', 'menu', $baristaQueue) !!}
      <a href="{{ route('chat.index') }}"><span class="nav-l">{!! $icons['chat'] !!}<span>Live Chat</span></span><span class="row" style="gap:6px"><span class="c-dot off" data-chat-dot></span><span class="badge" data-chat-unread hidden>0</span></span></a>
    @else
      <p class="side-group">Kasir</p>
      {!! $link('kasir.board', 'Pesanan & pembayaran', 'board', $pending) !!}
      {!! $link('kasir.meja', 'Meja & reservasi', 'table', $resToday) !!}
      {!! $link('kasir.stok', 'Stok menu', 'stock') !!}
      {!! $link('kasir.shift', 'Shift & laporan', 'shift') !!}
      <a href="{{ route('chat.index') }}"><span class="nav-l">{!! $icons['chat'] !!}<span>Live Chat</span></span><span class="row" style="gap:6px"><span class="c-dot off" data-chat-dot></span><span class="badge" data-chat-unread hidden>0</span></span></a>
    @endif
    <div class="who">
      <div class="row" style="gap:10px;flex-wrap:nowrap">
        <span class="av-circle sm" aria-hidden="true">
          @if ($u->photoUrl())<img src="{{ $u->photoUrl() }}" alt="{{ $u->name }}">@else{{ $u->initials() }}@endif
        </span>
        <div style="min-width:0">
          <b style="display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $u->name }}</b>
          <div class="mute small">{{ $u->isAdmin() ? 'Pemilik kedai' : ($isBarista ? 'Barista' . ($u->shift ? ' · shift ' . mb_strtolower($u->shift) : '') : ($shift ? 'Kasir · shift dibuka ' . $shift->opened_at->format('H.i') : 'Kasir · shift belum dibuka')) }}</div>
        </div>
      </div>
      <div class="row" style="margin-top:8px"><a class="txt sm" href="{{ route('home') }}" style="padding:0;min-height:32px">Lihat website</a>
      <form method="post" action="{{ route('logout') }}" class="inline">@csrf<button class="txt sm" style="min-height:32px">Keluar</button></form></div>
    </div>
  </nav>
  <main class="smain" id="main">
    @include('partials.flash')
    @yield('content')
  </main>
</div>
@include('partials.chat-widget')
<div id="toast" role="status" aria-live="polite"></div>
<script src="{{ asset('js/ordino.js') }}?v=17" defer></script>
@stack('scripts')
</body>
</html>
