@extends('layouts.staff', ['title' => 'Meja & reservasi'])
@section('content')
<div class="head"><div><h1>Meja dan reservasi</h1><p class="mute" style="margin-top:6px">Meja yang direservasi dalam dua jam ke depan tidak diberikan ke tamu tanpa reservasi.</p></div></div>
<div class="row small" style="margin-bottom:14px;gap:14px"><span class="tag ok">Kosong</span><span class="tag car">Direservasi</span><span class="tag err">Terisi</span></div>
<div class="tables">
@foreach ($tables as $t)
  @php($r = $soon->get($t->id))
  <div class="tbl {{ $t->isOccupied() ? 'occ' : ($r ? 'res' : '') }}">
    <div class="between"><b style="font:700 22px 'JetBrains Mono'">{{ $t->number }}</b>
      @if ($t->isOccupied())<span class="tag err">Terisi</span>@elseif ($r)<span class="tag car">Direservasi</span>@else<span class="tag ok">Kosong</span>@endif</div>
    <span class="mute small">{{ $t->area }}, {{ $t->capacity }} orang</span>
    @if ($t->isOccupied())
      <span class="small">{{ $t->occupied_name }} · sejak {{ $t->occupied_at->format('H.i') }}</span>
      <form method="post" action="{{ route('kasir.meja.free', $t) }}">@csrf<button class="ghost sm wide">Kosongkan meja</button></form>
    @elseif ($r)
      <span class="small">#{{ $r->code }} {{ $r->name }}, tiba <span class="mono">{{ $r->arrival_at->format('H.i') }}</span></span>
      <form method="post" action="{{ route('kasir.meja.arrive', $r) }}">@csrf<button class="btn sm wide">Tamu sudah datang</button></form>
    @else
      <form method="post" action="{{ route('kasir.meja.walkin', $t) }}" class="grid" style="gap:6px">@csrf<label class="sr" for="wn{{ $t->id }}" style="font-size:13px;margin:0">Atas nama</label><input id="wn{{ $t->id }}" name="name" placeholder="Tamu" style="min-height:40px"><button class="ghost sm wide" style="white-space:normal;line-height:1.25;padding:8px 10px;text-align:center">Isi tanpa reservasi</button></form>
    @endif
  </div>
@endforeach
</div>
<h2 style="margin:32px 0 12px">Reservasi hari ini</h2>
<div class="panel scroll">
@if ($today->isEmpty())<p class="mute">Belum ada reservasi hari ini.</p>
@else
<table class="stack"><thead><tr><th>Nomor</th><th>Atas nama</th><th>Meja</th><th class="num">Orang</th><th>Tiba</th><th>Ditahan sampai</th><th>Status</th></tr></thead><tbody>
@foreach ($today as $r)<tr><td data-l="Nomor" class="mono">#{{ $r->code }}</td><td data-l="Atas nama">{{ $r->name }}</td><td data-l="Meja">{{ $r->table->number }}</td><td data-l="Orang" class="num">{{ $r->party_size }}</td><td data-l="Tiba" class="mono">{{ $r->arrival_at->format('H.i') }}</td><td data-l="Ditahan" class="mono">{{ $r->holdUntil()->format('H.i') }}</td><td data-l="Status"><span class="tag {{ $r->statusTone() }}">{{ $r->statusLabel() }}</span></td></tr>@endforeach
</tbody></table>
@endif
</div>
@endsection
