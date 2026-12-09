<p class="mute small" style="margin:-12px 0 14px">{{ $done }} pesanan selesai hari ini · diperbarui {{ now()->format('H.i.s') }}</p>
<div class="board">
@foreach ($cols as $c)
  <section class="col col-{{ $c['key'] }}" aria-label="{{ $c['title'] }}">
    <div class="between"><h2 style="font-size:19px">{{ $c['title'] }}</h2><span class="badge">{{ $c['orders']->count() }}</span></div>
    <p class="mute small">{{ $c['hint'] }}</p>
    @forelse ($c['orders'] as $o)
      @php($since = $c['key'] === 'pay' ? $o->created_at : ($o->status_changed_at ?? $o->paid_at))
      @php($age = (int) $since->diffInMinutes(now()))
      @php($late = $c['key'] === 'start' && $oldest && $oldest->id === $o->id && $age >= 5)
      <article class="ocard{{ $late ? ' late' : '' }}">
        <div><b class="mono" style="font-size:17px">#{{ $o->order_code }}</b>
          <div class="small" style="color:{{ $late ? 'var(--err)' : 'var(--mute)' }};font-weight:{{ $late ? 700 : 400 }}">{{ $late ? 'Paling lama menunggu · ' : '' }}@if($c['key'] === 'pay'){{ $o->arrival_at && $o->arrival_at->isFuture() ? 'Tiba ' . $o->arrival_at->format('H.i') : 'Menunggu ' . $age . ' menit' }}, batas {{ $o->payment_expires_at->format('H.i') }}@else{{ ['start' => 'Menunggu ', 'ready' => 'Diracik ', 'done' => 'Siap '][$c['key']] . $age }} menit @endif</div></div>
        <b>{{ $o->customer_name }}</b><span class="mute small">{{ $o->howText() }}</span>
        <ul style="padding-left:18px;margin:0;font-size:15px">@foreach ($o->items as $i)<li><b>{{ $i->quantity }}</b> {{ $i->product_name }}@if($i->options)<div class="mute small">{{ variant_text($i->options) }}</div>@endif @if($i->notes)<div class="small" style="color:var(--car)">{{ $i->notes }}</div>@endif</li>@endforeach</ul>
        @if ($o->note)<p class="small" style="color:var(--car)">Catatan: {{ $o->note }}</p>@endif
        <form method="post" action="{{ route('kasir.order.' . ['pay' => 'pay', 'start' => 'start', 'ready' => 'ready', 'done' => 'done'][$c['key']], $o) }}" class="grid" style="gap:8px">@csrf
          @if ($c['key'] === 'pay')
            <div class="between"><span class="mute small">Tagihan</span><b class="mono">{{ rp($o->total_price) }}</b></div>
            <div class="seg" role="radiogroup" aria-label="Cara bayar #{{ $o->order_code }}">@foreach (['Tunai', 'QRIS kedai'] as $ch)<label><input type="radio" name="channel" value="{{ $ch }}" @checked($loop->first)>{{ $ch }}</label>@endforeach</div>
          @endif
          <button class="{{ in_array($c['key'], ['ready', 'done']) ? 'ghost' : 'btn' }} sm">{{ $c['btn'] }}{{ $c['key'] === 'pay' ? ' ' . rp($o->total_price) : '' }}</button>
        </form>
      </article>
    @empty
      <p class="mute small" style="padding:16px 0">Kosong.</p>
    @endforelse
  </section>
@endforeach
</div>
