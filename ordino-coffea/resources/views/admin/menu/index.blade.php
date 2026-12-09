@extends('layouts.staff', ['title' => 'Menu & varian'])
@section('content')
<div class="head"><div><h1>Menu dan varian</h1><p class="mute" style="margin-top:6px">Menu yang dihapus hanya disembunyikan dari katalog, supaya pesanan dan struk lama tetap utuh.</p></div><a class="btn" href="{{ route('admin.menu.create') }}">Tambah menu</a></div>
<div class="panel scroll"><table class="stack"><thead><tr><th>Foto</th><th>Menu</th><th>Kategori</th><th class="num">Harga</th><th>Varian</th><th>Tampil</th><th></th></tr></thead><tbody>
@foreach ($products as $p)
<tr>
  <td data-l="Foto" style="width:72px">
    @if ($p->imageUrl())
      <img class="thumb" src="{{ $p->imageUrl() }}" alt="{{ $p->name }}">
    @else
      @include('partials.glass', ['p' => $p, 'w' => 40, 'h' => 54])
    @endif
  </td>
  <td data-l="Menu"><b>{{ $p->name }}</b><div class="mute small">{{ $p->description }}</div></td>
  <td data-l="Kategori">{{ $p->category }}</td>
  <td data-l="Harga" class="num mono">{{ rp($p->price) }}</td>
  <td data-l="Varian" class="small">{{ $p->groups->where('is_active', true)->pluck('name')->implode(', ') ?: 'Tanpa varian' }}</td>
  <td data-l="Status">@if($p->is_visible)<span class="tag ok">Tampil</span>@else<span class="tag mu">Disembunyikan</span>@endif</td>
  <td data-l="Aksi"><div class="row" style="flex-wrap:nowrap;gap:2px"><a class="txt sm" href="{{ route('admin.menu.edit', $p) }}">Ubah</a>
    <form method="post" action="{{ route('admin.menu.toggle', $p) }}" class="inline">@csrf<button class="txt sm">{{ $p->is_visible ? 'Sembunyikan' : 'Tampilkan' }}</button></form>
    <form method="post" action="{{ route('admin.menu.destroy', $p) }}" class="inline" data-confirm="Hapus {{ $p->name }}? Menu hilang dari katalog. Pesanan dan struk lama tetap utuh.">@csrf @method('delete')<button class="txt sm danger">Hapus</button></form></div></td>
</tr>
@endforeach
</tbody></table></div>
@endsection
