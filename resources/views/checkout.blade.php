@extends('layouts.app', ['title' => 'Checkout'])
@section('content')
@php($rc = fn ($name, $v, $title, $desc, $default = null) => '<label class="rcard"><input type="radio" name="' . $name . '" value="' . $v . '" ' . (old($name, $default) === $v ? 'checked' : '') . '><span><b>' . e($title) . '</b><span>' . e($desc) . '</span></span></label>')
<div class="head"><div><a href="{{ route('menu') }}" class="small">Kembali ke menu</a><h1 style="margin-top:6px">Checkout</h1></div></div>
<form method="post" action="{{ route('checkout.store') }}" class="cols2">@csrf
  <div class="grid" style="gap:20px">
    <section class="panel"><h2>Mau dinikmati di mana?</h2>
      <div class="radios" style="margin-top:12px">{!! $rc('mode', 'dine', 'Makan di tempat', 'Reservasi, datang langsung, atau sudah di meja.', 'dine') !!}{!! $rc('mode', 'take', 'Bawa pulang', 'Diambil di kasir saat siap.', 'dine') !!}</div>
      <div data-show-when="mode=dine">
        <div class="radios" style="margin-top:12px">
          {!! $rc('dine', 'new', 'Reservasi meja', 'Pesan meja sekaligus menu.', $tableNumber ? 'seated' : 'new') !!}
          @if ($myReservations->isNotEmpty()){!! $rc('dine', 'existing', 'Pakai reservasi saya', $myReservations->count() . ' reservasi aktif.', $tableNumber ? 'seated' : 'new') !!}@endif
          {!! $rc('dine', 'walkin', 'Datang tanpa reservasi', 'Pilih meja kosong saat sampai.', $tableNumber ? 'seated' : 'new') !!}
          {!! $rc('dine', 'seated', 'Sudah di meja', 'Kamu sedang duduk di kedai.', $tableNumber ? 'seated' : 'new') !!}
        </div>
        <div style="margin-top:18px" data-show-when="dine=new">@include('partials.res-picker', ['prefix' => 'cr', 'names' => ['date' => 'res_date', 'party' => 'res_party', 'area' => 'res_area', 'time' => 'res_time']])</div>
        <div style="margin-top:18px" data-show-when="dine=existing">@foreach ($myReservations as $r)<label class="rcard" style="margin-bottom:8px"><input type="radio" name="reservation_id" value="{{ $r->id }}" @checked((int) old('reservation_id', $loop->first ? $r->id : 0) === $r->id)><span><b class="mono">#{{ $r->code }}</b><span>Meja {{ $r->table->number }}, {{ $r->party_size }} orang, {{ tgl($r->arrival_at) }} tiba {{ $r->arrival_at->format('H.i') }}</span></span></label>@endforeach</div>
        <div style="margin-top:18px" data-show-when="dine=walkin"><fieldset style="border:0;padding:0;margin:0"><legend style="font-weight:600;font-size:15px;margin-bottom:6px">Kira-kira kapan kamu sampai?</legend>
          <div class="seg">@foreach ([15, 30, 45, 60] as $m)<label><input type="radio" name="eta" value="{{ $m }}" @checked((int) old('eta', 30) === $m)>{{ $m }} menit <span class="mono small" style="margin-left:4px">({{ now()->addMinutes($m)->format('H.i') }})</span></label>@endforeach</div></fieldset>
          <p class="hint">Pilih meja yang kosong saat kamu sampai, lalu sebut nomor pesananmu di kasir. Meja yang sedang direservasi tidak bisa dipakai.</p></div>
        <div style="margin-top:18px" data-show-when="dine=seated"><div class="field" style="max-width:220px"><label for="table_number">Nomor meja</label><input id="table_number" name="table_number" inputmode="numeric" value="{{ old('table_number', $tableNumber) }}" placeholder="Misalnya 7"></div><p class="hint">Isi juga nama di bagian Atas nama. Barista mengantar pesanan ke meja ini dan memanggil nama itu.</p></div>
      </div>
      <p class="mute" style="margin-top:12px" data-show-when="mode=take">Ambil pesananmu di kasir saat statusnya siap. Kami tidak melayani pengantaran.</p>
    </section>
    <section class="panel"><h2>Bayar dengan</h2>
      <div class="radios" style="margin-top:12px">{!! $rc('pay', 'online', 'Bayar online', 'QRIS, virtual account, e-wallet, atau kartu lewat Midtrans.', 'online') !!}{!! $rc('pay', 'cashier', 'Bayar di kasir', 'Tunai atau QRIS kedai.', 'online') !!}</div>
      <p class="hint" style="margin-top:10px">Pesanan yang belum dibayar dalam 15 menit otomatis dibatalkan. Untuk bayar di kasir dengan jam tiba, 15 menit dihitung dari jam tiba.</p>
    </section>
    <section class="panel"><h2>Atas nama</h2>
      <div class="row" style="gap:14px;margin-top:12px;align-items:flex-start"><div class="field" style="flex:1 1 200px"><label for="name">Nama</label><input id="name" name="name" value="{{ old('name', auth()->user()->name) }}" autocomplete="name" required></div><div class="field" style="flex:1 1 200px"><label for="wa">Nomor WhatsApp <span class="mute">(boleh kosong)</span></label><input id="wa" name="wa" inputmode="tel" value="{{ old('wa', auth()->user()->wa) }}"></div></div>
      <div class="field"><label for="note">Catatan untuk kasir</label><input id="note" name="note" maxlength="140" value="{{ old('note') }}"></div>
    </section>
  </div>
  <aside class="panel light" style="position:sticky;top:90px"><h2>Ringkasan</h2>
    <ul style="list-style:none;padding:0;margin:12px 0">@foreach ($cart as $c)<li style="padding:8px 0;border-bottom:1px solid rgba(36,30,26,.15)"><div class="between"><b>{{ $c->quantity }} {{ $c->product->name }}</b><span class="mono">{{ rp($c->lineTotal()) }}</span></div><div class="mute small">{{ variant_text($c->product->normalizeOptions($c->options ?? [])) }}@if($c->notes) · {{ $c->notes }}@endif</div></li>@endforeach</ul>
    @if ($voucherOptions->isNotEmpty())
      <fieldset class="voucher-pick" style="border:0;padding:0;margin:0 0 12px"><legend style="font-weight:700;margin-bottom:8px">Pakai voucher stempel</legend>
        <label class="vopt"><input type="radio" name="voucher_id" value="" data-discount="0" @checked(! old('voucher_id'))><span>Tidak pakai voucher</span></label>
        @foreach ($voucherOptions as $vo)
          <label class="vopt"><input type="radio" name="voucher_id" value="{{ $vo['voucher']->id }}" data-discount="{{ $vo['discount'] }}" @checked((int) old('voucher_id') === $vo['voucher']->id)><span><b>{{ $vo['voucher']->title() }}</b> · hemat <span class="mono">{{ rp($vo['discount']) }}</span><br><span class="mute small">{{ $vo['voucher']->code }} · berlaku sampai {{ $vo['voucher']->expires_at->format('j/n/Y') }}</span></span></label>
        @endforeach
      </fieldset>
    @endif
    <div class="between" data-discount-row hidden style="margin-bottom:6px"><span>Potongan voucher</span><b class="mono" data-discount-text>- Rp 0</b></div>
    <div class="between" style="font-size:19px;margin-bottom:12px"><b>Total</b><b class="mono" data-total-text>{{ rp($total) }}</b></div>
    @if ($card['enabled'])
      <div class="stamp-hint" data-stamp-hint data-min="{{ $card['min'] }}" data-subtotal="{{ $total }}" data-left="{{ $card['left'] }}" data-reward="{{ $card['reward'] }}">
        <span class="stamp-ico" aria-hidden="true">★</span><span data-stamp-text>{{ $total >= $card['min'] ? 'Pesanan ini dapat 1 stempel setelah selesai.' : 'Tambah ' . rp($card['min'] - $total) . ' lagi untuk dapat 1 stempel.' }}</span>
        <div class="mute small" style="margin-top:2px">Kartu stempelmu: {{ $card['current'] }}/{{ $card['target'] }}. Penuh = {{ $card['reward'] }}.</div>
      </div>
    @endif
    <button class="btn wide" id="pay-btn" data-total="{{ $total }}" data-online="Bayar {{ rp($total) }}" data-cashier="Pesan, bayar {{ rp($total) }} di kasir">Bayar {{ rp($total) }}</button>
    <p class="mute small" style="margin-top:10px">Pesanan mulai dibuat barista setelah lunas. Status dan estimasi waktunya bisa dipantau di halaman Pesanan. Setelah dibayar, pesanan tidak bisa dibatalkan.</p>
  </aside>
</form>
@endsection
