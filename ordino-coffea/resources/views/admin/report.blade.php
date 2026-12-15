@extends('layouts.staff', ['title' => 'Laporan penjualan'])
@section('content')
@php($qs = request()->only(['rentang', 'dari', 'sampai', 'kasir']))
<div class="head"><div><h1>Laporan penjualan</h1><p class="mute" style="margin-top:6px">{{ tgl($from) }} sampai {{ tgl($to->copy()->subDay()) }}</p></div>
  <div class="row"><a class="ghost sm" href="{{ route('admin.laporan.excel', $qs) }}">Unduh Excel</a><a class="ghost sm" href="{{ route('admin.laporan.pdf', $qs) }}">Unduh PDF</a></div></div>
<form class="panel row" method="get" style="gap:16px;align-items:flex-end;margin-bottom:16px">
  <fieldset style="border:0;padding:0;margin:0"><legend style="font-weight:600;font-size:15px;margin-bottom:6px">Rentang</legend><div class="seg">@foreach (['1' => 'Harian', '7' => 'Mingguan', '30' => 'Bulanan', 'custom' => 'Tanggal bebas'] as $v => $t)<label><input type="radio" name="rentang" value="{{ $v }}" @checked($range === (string) $v) onchange="this.form.submit()">{{ $t }}</label>@endforeach</div></fieldset>
  @if ($range === 'custom')
    <div class="field" style="margin:0"><label for="dari">Dari</label><input type="date" id="dari" name="dari" value="{{ request('dari', $from->toDateString()) }}"></div>
    <div class="field" style="margin:0"><label for="sampai">Sampai</label><input type="date" id="sampai" name="sampai" value="{{ request('sampai', $to->copy()->subDay()->toDateString()) }}"></div>
  @endif
  <div class="field" style="margin:0;min-width:180px"><label for="kasir">Kasir</label><select id="kasir" name="kasir"><option value="">Semua kasir</option>@foreach ($cashiers as $c)<option value="{{ $c->id }}" @selected($cashier === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
  <button class="btn sm">Terapkan</button>
</form>
<div class="kpis">
  <div class="panel light kpi"><span class="mute small">Omzet</span><b>{{ rp($s['sales']) }}</b></div>
  <div class="panel kpi"><span class="mute small">HPP bahan (estimasi)</span><b>{{ rp($s['ingredient_cost']) }}</b></div>
  <div class="panel light kpi"><span class="mute small">Laba kotor (estimasi)</span><b>{{ rp($s['gross_profit']) }}</b></div>
  <div class="panel kpi"><span class="mute small">Pesanan lunas</span><b>{{ $s['count'] }}</b></div>
  <div class="panel kpi"><span class="mute small">Rata-rata per pesanan</span><b>{{ rp($s['avg']) }}</b></div>
  <div class="panel kpi"><span class="mute small">Reservasi, tidak datang</span><b>{{ $s['reservations'] }}, {{ $s['noshow'] }}</b></div>
</div>
<p class="hint">Laba kotor = omzet dikurangi biaya bahan dari resep. Belum termasuk biaya operasional. {{ $s['unpriced_items'] }} item tidak memiliki snapshot HPP, biasanya karena transaksi lama atau resep belum diatur.</p>
<div class="cols2" style="margin-top:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr))">
  <section class="panel"><h2 style="margin-bottom:14px">Cara bayar</h2>@include('partials.bars', ['rows' => $s['pay'], 'money' => true])</section>
  <section class="panel"><h2 style="margin-bottom:14px">Menu terlaris</h2>@include('partials.bars', ['rows' => $s['top'], 'unit' => ' item'])</section>
  <section class="panel"><h2 style="margin-bottom:14px">Jam ramai</h2>@include('partials.bars', ['rows' => $s['hours'], 'unit' => ' pesanan'])</section>
</div>
@endsection
