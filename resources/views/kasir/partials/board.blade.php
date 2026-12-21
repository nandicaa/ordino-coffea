<p class="mute small" style="margin:-12px 0 14px">{{ $done }} pesanan selesai hari ini · diperbarui {{ now()->format('H.i.s') }}</p>
<div class="board">
@foreach ($cols as $c)
  <section class="col col-{{ $c['key'] }}" aria-label="{{ $c['title'] }}">
    <div class="between"><h2 style="font-size:19px">{{ $c['title'] }}</h2><span class="badge">{{ $c['orders']->count() }}</span></div>
    <p class="mute small">{{ $c['hint'] }}</p>
    @forelse ($c['orders'] as $o)
      @php($since = match ($c['key']) { 'pay' => $o->created_at, 'notify' => $o->barista_done_at ?? $o->status_changed_at, default => $o->status_changed_at ?? $o->paid_at })
      @php($age = (int) $since->diffInMinutes(now()))
      @php($late = $c['key'] === 'notify' && $oldest && $oldest->id === $o->id && $age >= 3)
      @php($left = $o->etaMinutesLeft())
      <article class="ocard{{ $late ? ' late' : '' }}">
        <div><b class="mono ocode" style="font-size:17px">#{{ $o->order_code }}</b>
          <div class="small" style="color:{{ $late ? 'var(--err)' : 'var(--mute)' }};font-weight:{{ $late ? 700 : 400 }}">
            @switch($c['key'])
              @case('pay'){{ $o->arrival_at && $o->arrival_at->isFuture() ? 'Tiba ' . $o->arrival_at->format('H.i') : 'Menunggu ' . $age . ' menit' }}, batas {{ $o->payment_expires_at->format('H.i') }} @break
              @case('prep')Dibayar {{ $o->paid_at?->format('H.i') }} @break
              @case('notify'){{ $late ? 'Paling lama menunggu · ' : '' }}Selesai dibuat {{ $age }} menit lalu @break
              @default Pelanggan dikabari {{ $age }} menit lalu
            @endswitch
          </div></div>
        <b>{{ $o->customer_name }}</b><span class="mute small">{{ $o->howText() }}</span>
        @if ($c['key'] === 'prep')
          <div class="prep-state {{ $o->stage() }}">
            <span class="prep-dot" aria-hidden="true"></span>
            <div><b class="small">{{ $o->prepLabel() }}</b>
              @if ($o->etaAt())<div class="mute small">Estimasi selesai {{ $o->etaAt()->format('H.i') }}{{ $left !== null ? ($left > 0 ? ' · ' . $left . ' menit lagi' : ' · lewat estimasi') : '' }}</div>@endif
            </div>
          </div>
        @endif
        <ul style="padding-left:18px;margin:0;font-size:15px">@foreach ($o->items as $i)<li><b>{{ $i->quantity }}</b> {{ $i->product_name }}@if($i->options)<div class="mute small">{{ variant_text($i->options) }}</div>@endif @if($i->notes)<div class="small" style="color:var(--car)">{{ $i->notes }}</div>@endif</li>@endforeach</ul>
        @if ($o->note)<p class="small" style="color:var(--car)">Catatan: {{ $o->note }}</p>@endif
        @if ($c['key'] === 'notify' && $o->wa)
          @php($waNum = preg_replace('/^0/', '62', preg_replace('/\D/', '', $o->wa)))
          <a class="txt sm" style="padding:0;white-space:normal;justify-content:flex-start;text-align:left;min-height:32px" target="_blank" rel="noopener" href="https://wa.me/{{ $waNum }}?text={{ rawurlencode('Halo ' . $o->customer_name . ', pesanan #' . $o->order_code . ' di Ordino Coffee sudah siap' . ($o->order_type === 'takeaway' ? '. Silakan ambil di kasir.' : '.')) }}">Kirim WhatsApp ke pelanggan</a>
        @endif
        @if ($c['btn'])
        <form method="post" action="{{ route('kasir.order.' . $c['key'], $o) }}" class="grid" style="gap:8px">@csrf
          @if ($c['key'] === 'pay')
            <div class="between"><span class="mute small">Tagihan</span><b class="mono">{{ rp($o->total_price) }}</b></div>
            @if ($o->discount > 0)<p class="small" style="margin:0;color:var(--ok)">Sudah dipotong voucher {{ rp($o->discount) }}</p>@endif
            <div class="seg" role="radiogroup" aria-label="Cara bayar #{{ $o->order_code }}">@foreach (['Tunai', 'QRIS kedai'] as $ch)<label><input type="radio" name="channel" value="{{ $ch }}" @checked($loop->first)>{{ $ch }}</label>@endforeach</div>
          @endif
          @if ($c['key'] === 'notify')
            <p class="mute small" style="margin:0">{{ $o->order_type === 'takeaway' ? 'Pelanggan akan melihat: siap diambil di kasir.' : ($o->table_number ? 'Pelanggan akan melihat: sedang diantar ke meja ' . $o->table_number . '.' : 'Pelanggan akan melihat: siap diambil di kasir.') }}</p>
          @endif
          @php($btn = $c['key'] === 'done' && $o->order_type !== 'takeaway' && $o->table_number ? 'Sudah diantar ke meja ' . $o->table_number : $c['btn'])
          <button class="{{ $c['key'] === 'done' ? 'ghost' : 'btn' }} sm">{{ $btn }}{{ $c['key'] === 'pay' ? ' ' . rp($o->total_price) : '' }}</button>
        </form>
        @endif
      </article>
    @empty
      <p class="mute small" style="padding:16px 0">Kosong.</p>
    @endforelse
  </section>
@endforeach
</div>
