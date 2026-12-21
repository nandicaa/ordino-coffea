@extends('layouts.staff', ['title' => 'Shift & laporan'])
@section('content')
<div class="head"><h1>Shift dan laporan</h1></div>
@if ($shift)
<div class="cols2">
  <section class="panel light"><h2>Shift berjalan</h2><p class="mute" style="margin:6px 0 16px">Dibuka {{ $shift->opened_at->format('H.i') }} oleh {{ auth()->user()->name }}</p>
    <div class="kpis" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr))">
      <div class="kpi"><span class="mute small">Pesanan lunas</span><b>{{ $sum['count'] }}</b></div><div class="kpi"><span class="mute small">Online</span><b>{{ rp($sum['online']) }}</b></div>
      <div class="kpi"><span class="mute small">QRIS kedai</span><b>{{ rp($sum['qris']) }}</b></div><div class="kpi"><span class="mute small">Tunai</span><b>{{ rp($sum['cash']) }}</b></div></div>
    <div class="between" style="margin-top:18px;padding-top:14px;border-top:1px solid rgba(36,30,26,.15);flex-wrap:wrap"><span>Modal awal {{ rp($shift->opening_cash) }} + tunai</span><b class="mono" style="font-size:20px">Seharusnya di laci {{ rp($sum['expected']) }}</b></div>
  </section>
  <form class="panel" method="post" action="{{ route('kasir.shift.close') }}">@csrf
    <h2 style="margin-bottom:14px">Tutup shift</h2>
    <div class="field"><label for="counted">Uang yang dihitung di laci</label><input id="counted" name="counted" inputmode="numeric" pattern="[0-9]*" data-expected="{{ $sum['expected'] }}" placeholder="{{ $sum['expected'] }}" value="{{ old('counted') }}" required></div>
    <div id="diff" class="hint" aria-live="polite"></div>
    <div class="field" style="margin-top:12px"><label for="note">Alasan selisih <span class="mute">(wajib kalau ada selisih)</span></label><textarea id="note" name="note">{{ old('note') }}</textarea></div>
    <button class="btn wide">Tutup shift dan keluar</button>
  </form>
</div>
@elseif (auth()->user()->isAdmin())
<p class="mute">Admin tidak memakai shift. Di bawah ini laporan shift semua kasir.</p>
@else
<div class="panel"><p>Shift belum dibuka.</p><a class="btn" href="{{ route('kasir.board') }}" style="margin-top:14px">Buka shift</a></div>
@endif
<h2 style="margin:32px 0 12px">Shift sebelumnya</h2>
<div class="panel scroll"><table class="stack"><thead><tr><th>Tanggal</th><th>Kasir</th><th>Jam</th><th class="num">Pesanan</th><th class="num">Total</th><th class="num">Selisih</th><th></th></tr></thead><tbody>
@forelse ($past as $s)
  @php($x = $s->summary())
  @php($d = ($s->counted_cash ?? $x['expected']) - $x['expected'])
  <tr><td data-l="Tanggal">{{ $s->opened_at->format('j/n/Y') }}</td><td data-l="Kasir">{{ $s->cashier->name }}</td><td data-l="Jam" class="mono">{{ $s->opened_at->format('H.i') }}–{{ $s->closed_at->format('H.i') }}</td><td data-l="Pesanan" class="num mono">{{ $x['count'] }}</td><td data-l="Total" class="num mono">{{ rp($x['total']) }}</td><td data-l="Selisih" class="num mono" style="color:{{ $d ? 'var(--err)' : 'var(--ok)' }}">{{ rp($d) }}</td><td data-l="Laporan"><a class="txt sm" href="{{ route('kasir.shift.pdf', $s) }}">Unduh PDF</a></td></tr>
@empty
  <tr><td colspan="7" class="mute">Belum ada shift yang ditutup.</td></tr>
@endforelse
</tbody></table></div>
@endsection
