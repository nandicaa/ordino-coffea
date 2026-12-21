@extends('layouts.staff', ['title' => 'Ringkasan'])
@section('content')
<div class="head"><div><h1>Ringkasan hari ini</h1><p class="mute row" style="margin-top:6px"><span class="dot"></span>{{ tgl(now()) }}, data sampai {{ now()->format('H.i') }}</p></div><div class="row"><a class="ghost sm" href="{{ route('admin.users') }}">Tambah staf</a><a class="btn sm" href="{{ route('admin.menu.create') }}">Tambah menu</a></div></div>
<div class="kpis">
  <div class="panel light kpi"><span class="mute small">Penjualan hari ini</span><b>{{ rp($today['sales']) }}</b></div>
  <div class="panel kpi"><span class="mute small">Laba kotor (estimasi)</span><b>{{ rp($today['gross_profit']) }}</b></div>
  <div class="panel kpi"><span class="mute small">Pesanan</span><b>{{ $today['count'] }}</b></div>
  <div class="panel kpi"><span class="mute small">Item terjual</span><b>{{ $today['items'] }}</b></div>
  <div class="panel kpi"><span class="mute small">Rata-rata per pesanan</span><b>{{ rp($today['avg']) }}</b></div>
</div>
<div class="cols2" style="margin-top:16px;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr)">
  <section class="panel"><div class="between" style="flex-wrap:wrap"><h2>Penjualan {{ $days }} hari terakhir</h2><div class="seg"><a class="{{ $days === 7 ? 'btn' : 'txt' }} sm" href="?hari=7">7 hari</a><a class="{{ $days === 30 ? 'btn' : 'txt' }} sm" href="?hari=30">30 hari</a></div></div>
    <div class="chart-box"><svg id="chart" data-points="{{ json_encode($chart) }}" style="position:absolute;inset:0;width:100%;height:100%" role="img" aria-label="Grafik penjualan harian"></svg></div>
    <p class="mute small">Total {{ $days }} hari: {{ rp(array_sum(array_column($chart, 'value'))) }}. Arahkan atau ketuk titik untuk melihat angka per hari.</p></section>
  <section class="panel"><h2 style="margin-bottom:14px">Paling laku hari ini</h2>@include('partials.bars', ['rows' => $today['top']])<p class="mute small" style="margin-top:8px">Jumlah item terjual.</p></section>
</div>
<div class="cols2" style="margin-top:16px;grid-template-columns:minmax(0,1fr) minmax(0,1.6fr)">
  <section class="panel"><div class="between"><h2>Stok perlu diisi</h2><a href="{{ route('admin.stok') }}" class="small">Atur stok</a></div>
    <ul style="list-style:none;padding:0;margin:12px 0 0">@forelse ($low as $p)<li class="between" style="padding:8px 0;border-bottom:1px solid var(--line)"><span>{{ $p->name }}</span>@if($p->stock <= 0)<span class="tag err">Habis</span>@else<span class="tag car">Sisa {{ $p->stock }}</span>@endif</li>@empty<li class="mute">Semua stok aman.</li>@endforelse</ul></section>
  <section class="panel scroll"><div class="between"><h2>Pesanan yang sedang berjalan</h2><a href="{{ route('kasir.board') }}" class="small">Lihat semua</a></div>
    <table class="stack" style="margin-top:8px"><thead><tr><th>Nomor</th><th>Pelanggan</th><th class="num">Total</th><th>Status</th></tr></thead><tbody>
    @forelse ($running as $o)<tr><td data-l="Nomor" class="mono ocode">#{{ $o->order_code }}</td><td data-l="Pelanggan">{{ $o->customer_name }}</td><td data-l="Total" class="num mono">{{ rp($o->total_price) }}</td><td data-l="Status"><span class="tag {{ $o->stageTone() }}">{{ $o->stageLabel() }}</span></td></tr>@empty<tr><td colspan="4" class="mute">Tidak ada.</td></tr>@endforelse
    </tbody></table></section>
</div>
@endsection
