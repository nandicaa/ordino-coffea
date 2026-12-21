@extends('layouts.app', ['title' => 'Pesanan'])
@section('content')
<div class="head" data-status-poll="{{ route('pesanan.status') }}"><div><h1>Pesanan</h1><p class="mute row" style="margin-top:8px"><span class="dot"></span>Status diperbarui otomatis</p></div><a class="ghost" href="{{ route('menu') }}">Pesan lagi</a></div>
@forelse ($active as $o) @include('partials.order-live', ['o' => $o]) @empty <div class="panel"><p>Tidak ada pesanan yang sedang berjalan.</p></div> @endforelse
<h2 style="margin:36px 0 14px">Riwayat</h2>
@if ($history->isEmpty())<p class="mute">Belum ada riwayat pesanan.</p>
@else
<div class="panel scroll"><table class="stack"><thead><tr><th>Nomor</th><th>Tanggal</th><th>Item</th><th class="num">Total</th><th>Status</th><th></th></tr></thead><tbody>
@foreach ($history as $o)<tr><td data-l="Nomor" class="mono ocode">#{{ $o->order_code }}</td><td data-l="Tanggal">{{ $o->created_at->format('j/n H.i') }}</td><td data-l="Item">{{ $o->items->map(fn ($i) => $i->quantity . ' ' . $i->product_name)->implode(', ') }}</td><td data-l="Total" class="num mono">{{ rp($o->total_price) }}</td><td data-l="Status"><span class="tag {{ $o->stageTone() }}">{{ $o->stageLabel() }}</span></td><td data-l="Struk">@if($o->isPaid())<a class="txt sm" href="{{ route('pesanan.receipt', $o) }}">Struk PDF</a>@endif</td></tr>@endforeach
</tbody></table></div>
@endif
@endsection
