{{-- Halaman Katalog Menu: filter kategori, pencarian & sortir langsung, pengatur racikan, serta keranjang --}}
@extends('layouts.app', ['title' => 'Menu'])
@section('content')
@php($sel = $selected ? $products->firstWhere('id', $selected) : null)
@php($selActive = $sel && $sel->stock > 0 ? $sel : null)
@php($q = trim((string) request('q')))
@php($cat = request('kategori', 'Semua'))
@php($counts = ['Semua' => $products->count(), 'Panas' => $products->where('category', 'Panas')->count(), 'Dingin' => $products->where('category', 'Dingin')->count(), 'Makanan' => $products->where('category', 'Makanan')->count()])
@php($hasVisible = $products->contains(fn ($p) => ($cat === 'Semua' || $p->category === $cat) && ($q === '' || str_contains(mb_strtolower($p->name . ' ' . $p->description), mb_strtolower($q)))))
<div class="head">
  <div>
    <span class="small" style="color:var(--car);font-weight:700;letter-spacing:.05em;text-transform:uppercase">Katalog Kedai</span>
    <h1 style="margin-top:4px">Menu Ordino</h1>
  </div>
  <form method="get" style="width:min(100%,340px)" role="search">
    <input type="hidden" name="kategori" value="{{ $cat }}">
    <label for="q" class="mute small">Cari menu</label>
    <div class="search-wrap">
      <svg class="ico s-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      <input id="q" type="search" name="q" value="{{ $q }}" placeholder="Cari latte, kopi susu, croissant..." autocomplete="off">
      <button type="button" id="q-clear" class="search-clear" aria-label="Hapus pencarian" @if($q === '') hidden @endif>&times;</button>
    </div>
  </form>
</div>
<section id="mood-matcher" class="panel matcher" data-url="{{ route('menu.match') }}" aria-label="Coffee Mood Matcher">
  @if ($weather)
    {{-- Rekomendasi cuaca otomatis: suhu hari ini langsung menentukan menu, tanpa pengunjung memilih panas / dingin --}}
    <div class="wx-auto wx-{{ $weather['key'] }}" id="cuaca">
      <div class="wx-now">
        <span class="wx-icon" aria-hidden="true">{{ $weather['icon'] }}</span>
        <div>
          <span class="small wx-kicker">Cuaca hari ini &middot; {{ $weather['city'] }}</span>
          <div class="wx-temp"><b>{{ $weather['temp'] }}°C</b> <span>{{ $weather['label'] }}</span></div>
        </div>
        <span class="wx-serve {{ $weather['serve'] === 'dingin' ? 'is-cold' : ($weather['serve'] === 'panas' ? 'is-hot' : '') }}">{{ $weather['serve'] === 'dingin' ? '🧊' : ($weather['serve'] === 'panas' ? '☕' : '🍃') }} {{ $weather['serve_label'] }}</span>
      </div>
      <p class="wx-why">{{ $weather['why'] }} Ini rekomendasi otomatis untukmu:</p>
      @if (count($weatherPicks))
        <div class="match-grid">
          @foreach ($weatherPicks as $idx => $item)
            <article class="mcard">
              <div class="mcard-top">@if ($item['image'])<img class="mcard-img" src="{{ $item['image'] }}" alt="{{ $item['name'] }}">@endif
                <div style="flex:1"><div class="between" style="gap:6px"><span class="match-pct">{{ $idx === 0 ? '★ ' : '' }}{{ $item['match_pct'] }}% Cocok</span><span class="price small">{{ rp($item['price']) }}</span></div><h3 style="margin-top:4px;font-size:17px">{{ $item['name'] }}</h3><span class="mute" style="font-size:12.5px">{{ $item['suggested_text'] ?? $item['category'] }}</span></div></div>
              <p class="mute small" style="line-height:1.45">{{ $item['reason'] }}</p>
              <div class="row" style="gap:6px;font-size:12px"><span class="tag car">{{ $item['nutrition']['caffeine'] }} mg kafein</span><span class="tag mu">{{ $item['nutrition']['sugar'] }}g gula</span><span class="tag mu">{{ $item['nutrition']['calories'] }} kkal</span></div>
              <button type="button" class="{{ $idx === 0 ? 'btn' : 'ghost' }} sm wide" data-apply-match="{{ $item['id'] }}" data-opts="{{ json_encode($item['suggested_options'] ?? (object) []) }}">Langsung racik ini &rarr;</button>
            </article>
          @endforeach
        </div>
      @else
        <p class="mute small">Menu yang cocok untuk cuaca ini sedang habis. Coba pilih suasana hatimu di bawah.</p>
      @endif
    </div>
  @endif
  <div class="between" style="flex-wrap:wrap;margin-top:{{ $weather ? '18px' : '0' }}">
    <div>
      <span class="small" style="color:var(--car);font-weight:700;letter-spacing:.05em;text-transform:uppercase">Asisten Racikan Cerdas</span>
      <h2 style="margin-top:2px">{{ $weather ? 'Mau yang lain? Pilih suasana hatimu' : 'Bingung pilih kopi? Pilih suasana hatimu' }}</h2>
    </div>
    <span class="tag car">Weighted Scoring &middot; Kafein &amp; Nutrisi</span>
  </div>
  <div class="mood-pills" role="group" aria-label="Pilih suasana atau kebutuhan">
    @foreach ($moods as $key => $m)
      <button type="button" class="mood-btn" data-mood="{{ $key }}" aria-pressed="false">
        <b>{{ $m['label'] }}</b>
        <span>{{ $m['desc'] }}</span>
      </button>
    @endforeach
  </div>
  <div class="match-filters">
    @if ($weather)
      <span class="mute small">Suhu sajian otomatis mengikuti cuaca: <b style="color:var(--ink)">{{ $weather['serve_label'] }}</b></span>
    @endif
    <div class="row" style="gap:8px">
      <span class="mute small">Kafein:</span>
      <div class="seg"><label><input type="radio" name="m_caff" value="bebas" checked>Bebas</label><label><input type="radio" name="m_caff" value="ringan">Ringan (&le;90 mg)</label><label><input type="radio" name="m_caff" value="rendah">Sangat rendah (&le;30 mg)</label></div>
    </div>
  </div>
  <div id="mood-results" aria-live="polite" hidden></div>
</section>

<div class="cols2">
  <div>
    <div class="cats-bar">
      <nav class="cats" aria-label="Kategori">@foreach (['Semua', 'Panas', 'Dingin', 'Makanan'] as $c)<a href="{{ route('menu', array_filter(['kategori' => $c === 'Semua' ? null : $c, 'q' => $q ?: null])) }}" data-cat-btn="{{ $c }}" @if($cat === $c) aria-current="true" aria-pressed="true" @else aria-pressed="false" @endif>{{ $c }} <span class="cat-n">{{ $counts[$c] }}</span></a>@endforeach</nav>
      <select id="menu-sort" class="sort-select" aria-label="Urutkan menu">
        <option value="default">Urutan bawaan</option>
        <option value="price-asc">Harga: Terendah</option>
        <option value="price-desc">Harga: Tertinggi</option>
        <option value="name-asc">Nama: A–Z</option>
      </select>
    </div>
    <div id="menu-empty" class="panel" style="text-align:center;padding:36px 20px" @if($hasVisible) hidden @endif>
      <p class="mute" style="margin-bottom:14px">Tidak ada menu yang cocok dengan pencarianmu.</p>
      <button type="button" class="ghost sm" data-reset-filter>Tampilkan semua menu</button>
    </div>
    <div id="menu-grid" class="prods" data-cat="{{ $cat }}">@foreach ($products as $p)
      @php($out = $p->stock <= 0)
      @php($match = ($cat === 'Semua' || $p->category === $cat) && ($q === '' || str_contains(mb_strtolower($p->name . ' ' . $p->description), mb_strtolower($q))))
      <article class="prod{{ $selActive?->id === $p->id ? ' sel' : '' }}{{ $out ? ' out' : '' }}" data-id="{{ $p->id }}" data-order="{{ $loop->index }}" data-price="{{ $p->price }}" data-cat="{{ $p->category }}" data-name="{{ mb_strtolower($p->name) }}" data-desc="{{ mb_strtolower($p->description ?? '') }}" data-product="{{ json_encode($p->glassData()) }}" @unless($match) hidden @endunless>
        <div class="prod-media">
          @if ($p->imageUrl())
            <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" loading="lazy">
          @else
            @include('partials.glass', ['p' => $p, 'w' => 100, 'h' => 130])
          @endif
          <span class="prod-cat">{{ $p->category }}</span>
          <span class="prod-badge tag {{ $out ? 'err' : ($p->isLow() ? 'car' : 'ok') }}">{{ $out ? 'Habis' : ($p->isLow() ? 'Sisa ' . $p->stock : 'Tersedia') }}</span>
        </div>
        <div class="prod-body">
          <h3>{{ $p->name }}</h3>
          <p class="prod-desc">{{ $p->description }}</p>
          <div class="prod-foot">
            <span class="price">{{ rp($p->price) }}</span>
            @if ($out)<button class="btn sm" disabled>Habis</button>@else<a class="btn sm" data-pick href="{{ route('menu', array_filter(['pilih' => $p->id, 'kategori' => $cat === 'Semua' ? null : $cat, 'q' => $q ?: null])) }}#racik">Pilih</a>@endif
          </div>
        </div>
      </article>
    @endforeach</div>
  </div>
  <aside class="grid" style="position:sticky;top:92px">
    <div id="racik-backdrop" class="racik-backdrop" aria-hidden="true"></div>
    <form id="racik" class="panel" method="post" action="{{ route('cart.store') }}" data-cart-ajax data-product="{{ $selActive ? json_encode($selActive->glassData()) : '' }}" aria-label="Atur racikan {{ $selActive?->name }}" @unless($selActive) hidden @endunless>
      @csrf<input type="hidden" name="product_id" value="{{ $selActive?->id }}">
      <div class="between">
        <div class="racik-head">
          <img id="racik-thumb" class="racik-thumb" @if($selActive?->imageUrl()) src="{{ $selActive->imageUrl() }}" @endif alt="{{ $selActive?->name ?? '' }}" @unless($selActive?->imageUrl()) hidden @endunless>
          <div><span class="small" style="color:var(--car);font-weight:700">Atur racikan</span><h2 id="racik-title" style="font-size:21px">{{ $selActive?->name }}</h2></div>
        </div>
        <a id="racik-close" class="txt sm" href="{{ route('menu') }}">Tutup</a>
      </div>
      <div class="row" style="gap:18px;margin:16px 0;align-items:flex-end;padding:12px;border-radius:14px;background:rgba(0,0,0,.2);border:1px solid var(--line)">
        <div id="racik-glass" style="min-height:{{ $selActive?->isFood() ? 90 : 190 }}px;display:flex;align-items:flex-end"></div>
        <div id="racik-legend"></div>
      </div>
      <div id="racik-nutrition" class="nut-box" aria-live="polite"></div>
      <div id="racik-groups">
        @if ($selActive)
          @forelse ($selActive->groups->where('is_active', true) as $g)
            <fieldset class="field" style="border:0;padding:0;margin:0 0 14px"><legend style="font-weight:600;font-size:14px;margin-bottom:6px;color:#E7DDD1">{{ $g->name }}</legend>
              <div class="seg">@foreach ($g->options as $i => $o)<label><input type="radio" name="options[{{ $g->name }}]" value="{{ $o->name }}" @checked($i === 0)>{{ $o->name }}@if($o->extra_price), +{{ rp($o->extra_price) }}@endif</label>@endforeach</div>
            </fieldset>
          @empty
            <p class="mute small" style="margin-bottom:14px">Menu ini tidak punya varian.</p>
          @endforelse
        @endif
      </div>
      <div class="field"><label for="notes">Catatan untuk barista</label><input id="notes" name="notes" maxlength="120" placeholder="Misalnya gula dipisah"></div>
      @auth
        @if (auth()->user()->isStaff())<p class="mute small">Akun staf tidak bisa memesan. Masuk dengan akun pelanggan.</p>
        @else<button class="btn wide">Tambah ke pesanan &middot; <span class="mono" id="racik-price">{{ $selActive ? rp($selActive->price) : '' }}</span></button>@endif
      @else
        <a class="btn wide" href="{{ route('login') }}">Masuk untuk memesan</a><p class="hint">Belum punya akun? <a href="{{ route('register') }}">Daftar</a>, cukup nama, email, dan kata sandi.</p>
      @endauth
    </form>
    <section id="keranjang" class="panel" aria-label="Keranjang"><h2>Pesananmu</h2>
      @if ($cart->isEmpty())
        <p class="mute small" style="margin-top:8px">Belum ada yang dipilih. Ketuk <b>Pilih</b> pada menu untuk mulai meracik.</p>
      @else
        <ul style="list-style:none;padding:0;margin:10px 0 16px">@foreach ($cart as $c)
          <li style="padding:10px 0;border-bottom:1px solid var(--line)"><div class="between"><b>{{ $c->product->name }}</b><span class="mono">{{ rp($c->lineTotal()) }}</span></div>
            <div class="mute small">{{ variant_text($c->options) }}@if($c->notes) &middot; {{ $c->notes }}@endif</div>
            <div class="between" style="margin-top:8px"><div class="qty">
              <form method="post" action="{{ route('cart.update', $c) }}" class="inline" data-cart-ajax>@csrf @method('patch')<input type="hidden" name="delta" value="-1"><button aria-label="Kurangi {{ $c->product->name }}">−</button></form>
              <span class="mono">{{ $c->quantity }}</span>
              <form method="post" action="{{ route('cart.update', $c) }}" class="inline" data-cart-ajax>@csrf @method('patch')<input type="hidden" name="delta" value="1"><button aria-label="Tambah {{ $c->product->name }}">+</button></form></div>
              <form method="post" action="{{ route('cart.destroy', $c) }}" class="inline" data-cart-ajax>@csrf @method('delete')<button class="txt sm danger">Hapus</button></form></div></li>
        @endforeach</ul>
        @php($totalCaff = $cart->sum(fn ($c) => $c->product->estimateNutrition($c->options ?? [])['caffeine'] * $c->quantity))
        @php($caffPct = min(100, (int) round(($totalCaff / 400) * 100)))
        @if ($totalCaff > 0)
          <div class="cart-caff{{ $totalCaff > 400 ? ' warn' : '' }}">
            <div class="between"><span>Total kafein pesanan</span><b class="mono">{{ $totalCaff }} mg ({{ $caffPct }}%)</b></div>
            <div class="caff-bar"><i class="{{ $totalCaff > 300 ? 'high' : '' }}" style="width:{{ $caffPct }}%"></i></div>
            @if ($totalCaff > 400)<span style="color:var(--err);font-size:12px">Melebihi anjuran batas harian 400 mg/hari per orang.</span>@endif
          </div>
        @endif
        <div class="between" style="margin-bottom:16px"><span>Subtotal</span><b class="mono" style="font-size:18px;color:var(--car)">{{ rp($cart->sum(fn ($c) => $c->lineTotal())) }}</b></div>
        <a class="btn wide" href="{{ route('checkout') }}">Lanjut ke checkout</a>
      @endif
    </section>
  </aside>
</div>
@if ($cart->isNotEmpty())<div class="mbar"><span><b>{{ $cart->sum('quantity') }} item</b> &middot; <span class="mono">{{ rp($cart->sum(fn ($c) => $c->lineTotal())) }}</span></span><a class="btn sm" href="{{ route('checkout') }}">Checkout</a></div>@endif
@endsection
