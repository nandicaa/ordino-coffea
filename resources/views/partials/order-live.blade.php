@php($s = $o->customerStage())
@php($drinkItem = $o->items->first(fn ($i) => $i->product && ! $i->product->isFood()) ?? $o->items->first())
@php($fill = ['menunggu' => .12, 'baru' => .3, 'diterima' => .45, 'diracik' => .7, 'siap' => 1, 'selesai' => 1][$s] ?? 0)
@php($idx = array_search($s, ['menunggu', 'baru', 'diterima', 'diracik', 'siap', 'selesai']))
@php($making = in_array($s, ['baru', 'diterima', 'diracik'], true))
@php($eta = $o->etaAt())
<section class="panel light" style="margin-bottom:16px"><div class="row" style="gap:28px;align-items:flex-start">
  @if ($making)
    <div class="chef-wrap">@include('partials.chef', ['mode' => ['baru' => 'wait', 'diterima' => 'prep', 'diracik' => 'cook'][$s]])</div>
  @else
    <div style="height:200px;display:flex;align-items:flex-end">@if ($drinkItem?->product)@include('partials.glass', ['p' => $drinkItem->product, 'opts' => $drinkItem->options, 'w' => 130, 'h' => 175, 'fill' => $fill])@endif</div>
  @endif
  <div style="flex:1 1 300px" class="grid">
    <div class="between" style="flex-wrap:wrap"><h2 class="mono ocode">#{{ $o->order_code }}</h2><span class="tag {{ $o->customerStageTone() }}">@if(in_array($s, ['siap', 'diracik'], true))<span class="dot"></span>@endif{{ $o->customerStageLabel() }}</span></div>
    <p class="mute">{{ $o->howText() }} · atas nama {{ $o->customer_name }}</p>
    <ol class="steps">@foreach (['Menunggu bayar', 'Dibayar', 'Diterima', 'Sedang dibuat', 'Siap', 'Selesai'] as $i => $l)<li class="{{ $i <= $idx ? 'on' : '' }}{{ $i === $idx && $making ? ' now' : '' }}">{{ $l }}</li>@endforeach</ol>
    <p>@switch($s)
      @case('menunggu') @if($o->payment_method === 'online') Selesaikan pembayaran online dalam <b class="mono" data-deadline="{{ $o->payment_expires_at->toIso8601String() }}" data-reload="1">{{ $o->payment_expires_at->format('H.i') }}</b>. @else Bayar di kasir sebelum <b class="mono">{{ $o->payment_expires_at->format('H.i') }}</b>, atau pesanan batal otomatis. @endif @break
      @case('baru') Sudah lunas. Pesananmu sedang menunggu diterima barista. @break
      @case('diterima') Barista sudah menerima pesananmu dan menyiapkan bahan. @break
      @case('diracik') Barista sedang membuat pesananmu. Kasir akan mengabari begitu pesanan siap. @break
      @case('siap') {{ $o->order_type === 'takeaway' ? 'Pesananmu siap. Ambil di kasir dan sebut nomor pesanan.' : ($o->table_number ? 'Pesananmu siap dan sedang diantar ke meja ' . $o->table_number . '.' : 'Pesananmu siap. Ambil di kasir.') }} @break
    @endswitch</p>
    @if ($making && $eta)
      <div class="eta" data-eta="{{ $eta->toIso8601String() }}" data-eta-start="{{ ($o->prep_started_at ?? $o->accepted_at)->toIso8601String() }}">
        <div class="between" style="gap:10px;flex-wrap:wrap">
          <span><span class="mute small">Estimasi selesai</span><br><b class="eta-left" style="font-size:20px">± {{ max(1, $o->etaMinutesLeft()) }} menit lagi</b></span>
          <span class="mono eta-clock">pukul {{ $eta->format('H.i') }}</span>
        </div>
        <div class="eta-bar" role="progressbar" aria-label="Progres pembuatan"><span style="width:{{ $fill * 100 }}%"></span></div>
      </div>
    @elseif ($s === 'baru')
      <div class="eta"><span class="mute small">Estimasi waktu muncul setelah barista menerima pesananmu.</span></div>
    @endif
    <ul style="padding-left:18px;margin:0">@foreach ($o->items as $i)<li>{{ $i->quantity }} {{ $i->product_name }} <span class="mute small">{{ variant_text($i->options) }}@if($i->notes) · {{ $i->notes }}@endif</span></li>@endforeach</ul>
    @if ($o->discount > 0)<p class="small" style="margin:0;color:#266335">Voucher {{ $o->voucher?->code }} dipakai: hemat <span class="mono">{{ rp($o->discount) }}</span></p>@endif
    <div class="between" style="flex-wrap:wrap"><b class="mono">{{ rp($o->total_price) }}</b><div class="row">
      @if ($s === 'menunggu' && $o->payment_method === 'online')<a class="btn sm" href="{{ route('pesanan.pay', $o) }}">Bayar {{ rp($o->total_price) }}</a>@endif
      @if ($o->isPaid())<a class="ghost sm" style="color:var(--dark);border-color:rgba(36,30,26,.3)" href="{{ route('pesanan.receipt', $o) }}">Unduh struk PDF</a>
        <form method="post" action="{{ route('pesanan.receipt.email', $o) }}" class="inline">@csrf<button class="ghost sm" style="color:var(--dark);border-color:rgba(36,30,26,.3)">Kirim struk ke email</button></form>@endif
    </div></div>
  </div>
</div></section>
