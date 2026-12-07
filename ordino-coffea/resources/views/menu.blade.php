@extends('layouts.app', ['title' => 'Menu'])
@section('content')
@php($sel = $selected ? $products->firstWhere('id', $selected) : null)
@php($q = trim((string) request('q')))
@php($cat = request('kategori', 'Semua'))
@php($list = $products->filter(fn ($p) => ($cat === 'Semua' || $p->category === $cat) && ($q === '' || str_contains(mb_strtolower($p->name), mb_strtolower($q)))))
<div class="head"><h1>Menu</h1>
  <form method="get" style="width:min(100%,320px)" role="search"><input type="hidden" name="kategori" value="{{ $cat }}"><label for="q" class="mute small">Cari menu</label><input id="q" type="search" name="q" value="{{ $q }}" placeholder="Misalnya latte"></form>
</div>
<div class="cols2">
  <div>
    <nav class="cats" aria-label="Kategori">@foreach (['Semua', 'Panas', 'Dingin', 'Makanan'] as $c)<a href="{{ route('menu', array_filter(['kategori' => $c === 'Semua' ? null : $c, 'q' => $q ?: null])) }}" style="text-decoration:none;min-height:46px;display:inline-flex;align-items:center;padding:0 4px;border-bottom:3px solid {{ $cat === $c ? 'var(--ink)' : 'transparent' }};font-weight:{{ $cat === $c ? 700 : 500 }}" @if($cat === $c) aria-current="true" @endif>{{ $c }}</a>@endforeach</nav>
    @if ($list->isEmpty())
      <p class="mute" style="padding:30px 0">Tidak ada menu dengan nama itu. Coba kata lain, atau pilih kategori Semua.</p>
    @else
      <div class="prods">@foreach ($list as $p)
        @php($out = $p->stock <= 0)
        <article class="prod{{ $sel?->id === $p->id ? ' sel' : '' }}{{ $out ? ' out' : '' }}">
          <div class="pic">@include('partials.glass', ['p' => $p])</div><h3>{{ $p->name }}</h3><p class="mute small">{{ $p->description }}</p>
          <div class="between" style="margin-top:auto"><span class="price">{{ rp($p->price) }}</span>
            @if ($out)<span class="tag err">Habis hari ini</span>@elseif ($p->isLow())<span class="tag car">Sisa {{ $p->stock }}</span>@else<span class="tag ok">Tersedia</span>@endif</div>
          @if ($out)<button class="btn sm" disabled>Habis</button>@else<a class="btn sm" href="{{ route('menu', array_filter(['pilih' => $p->id, 'kategori' => $cat === 'Semua' ? null : $cat, 'q' => $q ?: null])) }}#racik">Pilih {{ $p->name }}</a>@endif
        </article>
      @endforeach</div>
    @endif
  </div>
  <aside class="grid" style="position:sticky;top:90px">
    @if ($sel && $sel->stock > 0)
      <form id="racik" class="panel" method="post" action="{{ route('cart.store') }}" data-product="{{ json_encode($sel->glassData()) }}" aria-label="Atur racikan {{ $sel->name }}">
        @csrf<input type="hidden" name="product_id" value="{{ $sel->id }}">
        <div class="between"><h2>{{ $sel->name }}</h2><a class="txt sm" href="{{ route('menu') }}">Tutup</a></div>
        <div class="row" style="gap:20px;margin:14px 0;align-items:flex-end"><div id="racik-glass" style="min-height:{{ $sel->isFood() ? 90 : 220 }}px;display:flex;align-items:flex-end"></div><div id="racik-legend"></div></div>
        @forelse ($sel->groups->where('is_active', true) as $g)
          <fieldset class="field" style="border:0;padding:0;margin:0 0 16px"><legend style="font-weight:600;font-size:15px;margin-bottom:6px">{{ $g->name }}</legend>
            <div class="seg">@foreach ($g->options as $i => $o)<label><input type="radio" name="options[{{ $g->name }}]" value="{{ $o->name }}" @checked($i === 0)>{{ $o->name }}@if($o->extra_price), +{{ rp($o->extra_price) }}@endif</label>@endforeach</div>
          </fieldset>
        @empty
          <p class="mute small" style="margin-bottom:14px">Menu ini tidak punya varian.</p>
        @endforelse
        <div class="field"><label for="notes">Catatan untuk barista</label><input id="notes" name="notes" maxlength="120" placeholder="Misalnya gula dipisah"></div>
        @auth
          @if (auth()->user()->isStaff())<p class="mute small">Akun staf tidak bisa memesan. Masuk dengan akun pelanggan.</p>
          @else<button class="btn wide">Tambah ke pesanan · <span class="mono" id="racik-price">{{ rp($sel->price) }}</span></button>@endif
        @else
          <a class="btn wide" href="{{ route('login') }}">Masuk untuk memesan</a><p class="hint">Belum punya akun? <a href="{{ route('register') }}">Daftar</a>, cukup nama, email, dan kata sandi.</p>
        @endauth
      </form>
    @endif
    <section class="panel" aria-label="Keranjang"><h2>Pesananmu</h2>
      @if ($cart->isEmpty())
        <p class="mute" style="margin-top:8px">Belum ada yang dipilih. Ketuk Pilih pada menu untuk mulai.</p>
      @else
        <ul style="list-style:none;padding:0;margin:8px 0 14px">@foreach ($cart as $c)
          <li style="padding:10px 0;border-bottom:1px solid var(--line)"><div class="between"><b>{{ $c->product->name }}</b><span class="mono">{{ rp($c->lineTotal()) }}</span></div>
            <div class="mute small">{{ variant_text($c->options) }}@if($c->notes) · {{ $c->notes }}@endif</div>
            <div class="between" style="margin-top:6px"><div class="qty">
              <form method="post" action="{{ route('cart.update', $c) }}" class="inline">@csrf @method('patch')<input type="hidden" name="delta" value="-1"><button aria-label="Kurangi {{ $c->product->name }}">−</button></form>
              <span class="mono">{{ $c->quantity }}</span>
              <form method="post" action="{{ route('cart.update', $c) }}" class="inline">@csrf @method('patch')<input type="hidden" name="delta" value="1"><button aria-label="Tambah {{ $c->product->name }}">+</button></form></div>
              <form method="post" action="{{ route('cart.destroy', $c) }}" class="inline">@csrf @method('delete')<button class="txt sm danger">Hapus</button></form></div></li>
        @endforeach</ul>
        <div class="between" style="margin-bottom:14px"><span>Subtotal</span><b class="mono">{{ rp($cart->sum(fn ($c) => $c->lineTotal())) }}</b></div>
        <a class="btn wide" href="{{ route('checkout') }}">Lanjut ke checkout</a>
      @endif
    </section>
  </aside>
</div>
@if ($cart->isNotEmpty())<div class="mbar"><span><b>{{ $cart->sum('quantity') }} item</b> · <span class="mono">{{ rp($cart->sum(fn ($c) => $c->lineTotal())) }}</span></span><a class="btn sm" href="{{ route('checkout') }}">Checkout</a></div>@endif
@endsection
