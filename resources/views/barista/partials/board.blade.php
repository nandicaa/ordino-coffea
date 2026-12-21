<p class="mute small" style="margin:-12px 0 14px">{{ $doneToday }} pesanan selesai dibuat hari ini · diperbarui {{ now()->format('H.i.s') }}</p>
<div class="board board-3">
@foreach ($cols as $c)
  <section class="col col-b-{{ $c['key'] }}" aria-label="{{ $c['title'] }}">
    <div class="between"><h2 style="font-size:19px">{{ $c['title'] }}</h2><span class="badge">{{ $c['orders']->count() }}</span></div>
    <p class="mute small">{{ $c['hint'] }}</p>
    @forelse ($c['orders'] as $o)
      @php($since = match ($c['key']) { 'accept' => $o->paid_at, 'start' => $o->accepted_at ?? $o->status_changed_at, default => $o->prep_started_at ?? $o->status_changed_at })
      @php($age = (int) ($since ?? now())->diffInMinutes(now()))
      @php($left = $o->etaMinutesLeft())
      @php($later = $o->arrival_at && $o->arrival_at->gt(now()->addMinutes(15)))
      @php($late = ($c['key'] === 'accept' && $loop->first && ! $later && $age >= 3) || ($c['key'] === 'finish' && $left !== null && $left < 0))
      <article class="ocard{{ $late ? ' late' : '' }}">
        <div class="between" style="align-items:flex-start">
          <div><b class="mono ocode" style="font-size:17px">#{{ $o->order_code }}</b>
            <div class="small" style="color:{{ $late ? 'var(--err)' : 'var(--mute)' }};font-weight:{{ $late ? 700 : 400 }}">
              @switch($c['key'])
                @case('accept')Masuk {{ $age }} menit lalu{{ $o->arrival_at && $o->arrival_at->gt(now()->addMinutes(15)) ? ' · buat mendekati jam tiba' : '' }} @break
                @case('start')Diterima {{ $age }} menit lalu · estimasi {{ $o->prep_minutes }} menit @break
                @default {{ $left === null ? 'Diproses ' . $age . ' menit' : ($left >= 0 ? 'Sisa ' . $left . ' menit' : 'Lewat ' . abs($left) . ' menit dari estimasi') }}
              @endswitch
            </div></div>
          @if ($c['key'] === 'finish' && $o->etaAt())<span class="tag {{ $late ? 'err' : 'car' }}">Target {{ $o->etaAt()->format('H.i') }}</span>@endif
          @if ($c['key'] !== 'finish' && $o->arrival_at && $o->arrival_at->gt(now()->addMinutes(15)))<span class="tag mu" title="Pelanggan baru tiba nanti">Untuk {{ $o->arrival_at->format('H.i') }}</span>@endif
        </div>
        <b>{{ $o->customer_name }}</b><span class="mute small">{{ $o->howText() }}</span>
        <ul style="padding-left:18px;margin:0;font-size:15px">@foreach ($o->items as $i)<li><b>{{ $i->quantity }}</b> {{ $i->product_name }}@if($i->options)<div class="mute small">{{ variant_text($i->options) }}</div>@endif @if($i->notes)<div class="small" style="color:var(--car)">{{ $i->notes }}</div>@endif</li>@endforeach</ul>
        @if ($o->note)<p class="small" style="color:var(--car)">Catatan: {{ $o->note }}</p>@endif
        @if ($c['key'] === 'finish' && $o->etaAt())
          @php($total = max(1, $o->prep_minutes * 60))
          @php($pct = min(100, max(4, round(($o->prep_started_at ?? $o->accepted_at)->diffInSeconds(now()) / $total * 100))))
          <div class="eta-bar{{ $late ? ' over' : '' }}" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres estimasi"><span style="width:{{ $pct }}%"></span></div>
        @endif
        <form method="post" action="{{ route('barista.order.' . $c['key'], $o) }}" class="grid" style="gap:8px">@csrf
          @if ($c['key'] === 'accept')
            @php($est = $estimates[$o->id] ?? 5)
            <label class="mute small" for="min-{{ $o->id }}">Estimasi waktu pembuatan</label>
            <select id="min-{{ $o->id }}" name="minutes">@foreach (array_unique([$est, 3, 5, 8, 10, 15, 20, 30]) as $m)<option value="{{ $m }}" @selected($m === $est)>{{ $m }} menit{{ $m === $est ? ' (saran)' : '' }}</option>@endforeach</select>
          @endif
          <button class="{{ $c['key'] === 'finish' ? 'btn ok' : 'btn' }} sm">{{ $c['btn'] }}</button>
        </form>
        @if ($c['key'] === 'finish')
          <form method="post" action="{{ route('barista.order.extend', $o) }}">@csrf<button class="txt sm" style="padding:0">+5 menit estimasi</button></form>
        @endif
      </article>
    @empty
      <p class="mute small" style="padding:16px 0">Kosong.</p>
    @endforelse
  </section>
@endforeach
</div>
<section class="panel" style="margin-top:18px">
  <div class="between"><h2 style="font-size:19px">Diserahkan ke kasir hari ini</h2><span class="badge">{{ $handover->count() }}</span></div>
  <p class="mute small" style="margin:4px 0 10px">Kasir yang mengabari pelanggan setelah pesanan selesai dibuat.</p>
  @if ($handover->isEmpty())<p class="mute small">Belum ada.</p>@else
  <div class="handover">@foreach ($handover as $o)
    <div class="hcard"><b class="mono ocode">#{{ $o->order_code }}</b> <span class="small">{{ $o->customer_name }}</span>
      <div class="mute small">Selesai {{ $o->barista_done_at->format('H.i') }} · <span class="tag {{ $o->stage() === 'siap' ? 'ok' : 'car' }}" style="padding:1px 8px">{{ $o->stage() === 'siap' ? 'Pelanggan dikabari' : 'Menunggu kasir' }}</span></div></div>
  @endforeach</div>@endif
</section>
