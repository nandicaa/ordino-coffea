@extends('layouts.app', ['title' => 'Beranda'])
@section('content')
<section class="hero">
  <div class="grid" style="gap:26px">
    <h1>Racik sendiri. Kami yang menyeduh.</h1>
    <p class="mute" style="font-size:20px;max-width:34ch">Atur ukuran, gula, dan es dari HP. Pesananmu langsung sampai ke barista, persis seperti yang kamu pilih.</p>
    <div class="row"><a class="btn" href="{{ route('menu') }}" style="min-height:56px;padding:0 28px;font-size:17px">Lihat menu</a><a class="ghost" href="{{ route('reservasi.index') }}" style="min-height:56px">Reservasi meja</a></div>
    <p class="mute small">{{ \App\Models\Setting::get('hours') }}@if(\App\Models\Setting::get('address')) di {{ \App\Models\Setting::get('address') }}@endif</p>
  </div>
  @if ($hero)
  <figure style="margin:0"><div class="herofig" style="position:relative;width:460px;height:340px">
    @include('partials.glass', ['p' => $hero, 'w' => 250, 'h' => 330, 'anim' => true])
    @if (! $hero->image && $hero->name === 'Es Kopi Susu')
      @foreach ([[68, 'Espresso, dua shot', 1.4], [42, 'Susu segar', 1.6], [28, 'Es batu', 2.1], [7, 'Gula aren cair', 1.9]] as [$b, $t, $d])
        <div class="lbl" style="left:236px;bottom:{{ $b }}%;animation-delay:{{ $d }}s"><i></i>{{ $t }}</div>
      @endforeach
    @endif
  </div><figcaption class="mute small" style="margin-top:14px">{{ $hero->name }}, racikan paling sering dipesan.</figcaption></figure>
  @endif
</section>
<section class="panel" style="margin-bottom:40px">
  <div class="head" style="margin-top:0"><h2>Yang paling sering dipesan</h2><a href="{{ route('menu') }}">Lihat semua menu</a></div>
  <div class="prods">
    @foreach ($favorites as $p)
      <a href="{{ route('menu', ['pilih' => $p->id]) }}" class="prod" style="text-decoration:none;border-color:transparent"><div class="pic">@include('partials.glass', ['p' => $p])</div><h3>{{ $p->name }}</h3><span class="mute small">{{ $p->description }}</span><span class="price">{{ rp($p->price) }}</span></a>
    @endforeach
  </div>
</section>
<section id="cara-pesan" style="margin-bottom:40px"><h2 style="margin-bottom:18px">Cara pesan</h2><div class="how">
  <div><b>1</b><h3 style="margin:6px 0">Pilih dan racik</h3><p class="mute">Saring panas, dingin, atau makanan. Atur ukuran, gula, dan es. Gelasnya berubah sesuai pilihanmu.</p></div>
  <div><b>2</b><h3 style="margin:6px 0">Makan di sini atau bawa pulang</h3><p class="mute">Sudah duduk di kedai? Pindai kode QR di meja, lalu tulis nomor meja dan namamu.</p></div>
  <div><b>3</b><h3 style="margin:6px 0">Bayar</h3><p class="mute">Online lewat QRIS, virtual account, e-wallet, atau kartu. Bisa juga bayar di kasir.</p></div>
  <div><b>4</b><h3 style="margin:6px 0">Pantau sampai siap</h3><p class="mute">Diracik setelah lunas. Kami kabari saat pesanan siap diambil atau diantar ke mejamu.</p></div>
</div></section>
<section class="cols2" style="margin-bottom:24px">
  <div class="panel"><h2>Reservasi meja</h2><p class="mute" style="margin:10px 0 16px">Pilih tanggal, jumlah orang, area dalam atau teras, dan jam tiba. Meja ditahan {{ \App\Models\Setting::get('hold_minutes') }} menit dari jam tiba. Reservasi jam {{ str_replace(':', '.', \App\Models\Setting::get('res_open')) }} sampai {{ str_replace(':', '.', \App\Models\Setting::get('res_close')) }}.</p><a class="ghost" href="{{ route('reservasi.index') }}">Cek meja kosong</a></div>
  <div class="panel"><h2>Pembayaran</h2><p class="mute" style="margin:10px 0">Pesanan mulai diracik setelah lunas, dan setelah dibayar tidak bisa dibatalkan. Selesaikan pembayaran dalam 15 menit, atau pesanan batal otomatis.</p><p class="mute">Kami tidak melayani pengantaran.</p></div>
</section>
@endsection
