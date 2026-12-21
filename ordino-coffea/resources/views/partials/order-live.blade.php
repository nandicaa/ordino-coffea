@php($s = $o->stage())
@php($drinkItem = $o->items->first(fn ($i) => $i->product && ! $i->product->isFood()) ?? $o->items->first())
@php($fill = ['menunggu' => .12, 'baru' => .35, 'diracik' => .68, 'siap' => 1, 'selesai' => 1][$s] ?? 0)
@php($idx = array_search($s, ['menunggu', 'baru', 'diterima', 'diracik', 'barista_selesai', 'siap', 'selesai']))
<section class="panel light" style="margin-bottom:16px"><div class="row" style="gap:28px;align-items:flex-start">
  <div style="height:200px;display:flex;align-items:flex-end">@if ($drinkItem?->product)@include('partials.glass', ['p' => $drinkItem->product, 'opts' => $drinkItem->options, 'w' => 130, 'h' => 175, 'fill' => $fill])@endif</div>
  <div style="flex:1 1 300px" class="grid">
    <div class="between" style="flex-wrap:wrap"><h2 class="mono" style="font-family:'JetBrains Mono'">#{{ $o->order_code }}</h2><span class="tag {{ $o->stageTone() }}">@if($s === 'siap')<span class="dot"></span>@endif{{ $o->stageLabel() }}</span></div>
    <p class="mute">{{ $o->howText() }} · atas nama {{ $o->customer_name }}</p>
    <ol class="steps">@foreach (['Menunggu bayar', 'Dibayar', 'Diterima', 'Diracik', 'Dicek kasir', 'Siap', 'Selesai'] as $i => $l)<li class="{{ $i <= $idx ? 'on' : '' }}">{{ $l }}</li>@endforeach</ol>
    <p>@switch($s)
      @case('menunggu') @if($o->payment_method === 'online') Selesaikan pembayaran online dalam <b class="mono" data-deadline="{{ $o->payment_expires_at->toIso8601String() }}" data-reload="1">{{ $o->payment_expires_at->format('H.i') }}</b>. @else Bayar di kasir sebelum <b class="mono">{{ $o->payment_expires_at->format('H.i') }}</b>, atau pesanan batal otomatis. @endif @break
      @case('baru') Sudah lunas. Pesanan menunggu diterima barista. @break
      @case('diterima') Barista sudah menerima pesanan. Proses peracikan akan segera dimulai. @break
      @case('diracik') @break
      @case('barista_selesai') Barista sudah selesai meracik. Kasir sedang memeriksa pesanan sebelum memberi kabar siap. @break
      @case('siap') {{ $o->order_type === 'takeaway' ? 'Pesananmu siap. Ambil di kasir dan sebut nomor pesanan.' : ($o->table_number ? 'Pesananmu siap dan sedang diantar ke meja ' . $o->table_number . '.' : 'Pesananmu siap. Ambil di kasir.') }} @break
    @endswitch</p>
    @if ($s === 'diracik')
      <div class="cook-status" role="status"><span class="cook-emoji" aria-hidden="true">🧑‍🍳</span><div><b>Barista sedang meracik pesananmu</b><div class="small mute">Perkiraan siap sekitar {{ $o->estimated_ready_at?->format('H.i') ?? 'segera' }} <span data-eta="{{ $o->estimated_ready_at?->toIso8601String() }}"></span></div></div></div>
    @endif
    <ul style="padding-left:18px;margin:0">@foreach ($o->items as $i)<li>{{ $i->quantity }} {{ $i->product_name }} <span class="mute small">{{ variant_text($i->options) }}@if($i->notes) · {{ $i->notes }}@endif</span></li>@endforeach</ul>
    <div class="between" style="flex-wrap:wrap"><b class="mono">{{ rp($o->total_price) }}</b><div class="row">
      @if ($s === 'menunggu' && $o->payment_method === 'online')<a class="btn sm" href="{{ route('pesanan.pay', $o) }}">Bayar {{ rp($o->total_price) }}</a>@endif
      @if ($o->isPaid())<a class="ghost sm" style="color:var(--dark);border-color:rgba(36,30,26,.3)" href="{{ route('pesanan.receipt', $o) }}">Unduh struk PDF</a>
        <form method="post" action="{{ route('pesanan.receipt.email', $o) }}" class="inline">@csrf<button class="ghost sm" style="color:var(--dark);border-color:rgba(36,30,26,.3)">Kirim struk ke email</button></form>@endif
    </div></div>
  </div>
</div></section>
