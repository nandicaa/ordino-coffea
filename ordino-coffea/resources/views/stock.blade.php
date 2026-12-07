@extends('layouts.staff', ['title' => 'Stok menu'])
@section('content')
<div class="head"><div><h1>Stok menu</h1><p class="mute" style="margin-top:6px">Stok berkurang otomatis saat pesanan lunas. Menu dengan stok 0 tidak bisa dipesan.</p></div></div>
<div class="panel scroll"><table class="stack"><thead><tr><th>Menu</th><th>Kategori</th><th class="num">Stok</th><th>Status</th>@if($isAdmin)<th>Batas menipis</th>@endif<th>Tambah stok</th><th></th></tr></thead><tbody>
@foreach ($products as $p)
<tr><td><b>{{ $p->name }}</b>@unless($p->is_visible) <span class="tag mu">Disembunyikan</span>@endunless</td><td>{{ $p->category }}</td><td class="num mono">{{ $p->stock }}</td>
  <td>@if($p->stock <= 0)<span class="tag err">Habis</span>@elseif($p->isLow())<span class="tag car">Menipis</span>@else<span class="tag ok">Aman</span>@endif</td>
  @if($isAdmin)<td><form method="post" action="{{ route('admin.stok.threshold', $p) }}" class="row" style="flex-wrap:nowrap;gap:6px">@csrf<input aria-label="Batas menipis {{ $p->name }}" name="low" style="width:80px" inputmode="numeric" value="{{ $p->low_stock_threshold }}"><button class="txt sm">Simpan</button></form></td>@endif
  <td><form method="post" action="{{ route('kasir.stok.add', $p) }}" class="row" style="flex-wrap:nowrap;gap:6px">@csrf<input aria-label="Jumlah tambah {{ $p->name }}" style="width:80px" inputmode="numeric" name="n" placeholder="0"><button class="ghost sm">Tambah</button></form></td>
  <td><a class="txt sm" href="?menu={{ $p->id }}#riwayat">Riwayat</a></td></tr>
@endforeach
</tbody></table></div>
<div class="between" style="margin:32px 0 12px" id="riwayat"><h2>Riwayat perubahan{{ $filter ? ': ' . $filter->name : '' }}</h2>@if($filter)<a class="txt sm" href="?#riwayat">Tampilkan semua</a>@endif</div>
<div class="panel scroll"><table class="stack"><thead><tr><th>Waktu</th><th>Menu</th><th class="num">Perubahan</th><th>Alasan</th><th>Oleh</th></tr></thead><tbody>
@foreach ($logs as $l)<tr><td class="mono">{{ $l->created_at->format('j/n H.i') }}</td><td>{{ $l->product?->name }}</td><td class="num mono" style="color:{{ $l->change < 0 ? 'var(--err)' : 'var(--ok)' }}">{{ $l->change > 0 ? '+' : '' }}{{ $l->change }}</td><td>{{ $l->reason }}</td><td>{{ $l->user?->name ?? 'Sistem' }}</td></tr>@endforeach
</tbody></table></div>
@endsection
