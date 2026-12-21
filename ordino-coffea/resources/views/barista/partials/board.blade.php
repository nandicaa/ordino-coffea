<div class="board board-three">
@foreach ($cols as $c)
  <section class="col col-{{ $c['key'] }}" aria-label="{{ $c['title'] }}">
    <div class="between"><h2 style="font-size:19px">{{ $c['title'] }}</h2><span class="badge">{{ $c['orders']->count() }}</span></div>
    <p class="mute small">{{ $c['hint'] }}</p>
    @forelse ($c['orders'] as $o)
      @php($since = $o->status_changed_at ?? $o->paid_at)
      <article class="ocard">
        <div class="between"><b class="mono" style="font-size:17px">#{{ $o->order_code }}</b><span class="tag {{ $o->stageTone() }}">{{ $o->stageLabel() }}</span></div>
        <div class="small mute">Menunggu {{ (int) $since->diffInMinutes(now()) }} menit</div>
        <b>{{ $o->customer_name }}</b><span class="mute small">{{ $o->howText() }}</span>
        <ul style="padding-left:18px;margin:0;font-size:15px">@foreach ($o->items as $i)<li><b>{{ $i->quantity }}</b> {{ $i->product_name }}@if($i->options)<div class="mute small">{{ variant_text($i->options) }}</div>@endif @if($i->notes)<div class="small" style="color:var(--car)">{{ $i->notes }}</div>@endif</li>@endforeach</ul>
        @if ($o->note)<p class="small" style="color:var(--car)">Catatan: {{ $o->note }}</p>@endif
        <form method="post" action="{{ route('barista.order.' . ['accept' => 'accept', 'start' => 'start', 'finish' => 'finish'][$c['key']], $o) }}">@csrf<button class="btn sm wide">{{ $c['btn'] }}</button></form>
      </article>
    @empty<p class="mute small" style="padding:16px 0">Kosong.</p>@endforelse
  </section>
@endforeach
</div>