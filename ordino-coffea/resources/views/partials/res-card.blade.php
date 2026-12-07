<div class="{{ !empty($light) ? 'panel light' : 'card' }}">
  <div class="between"><b class="mono">#{{ $r->code }}</b><span class="tag {{ $r->statusTone() }}">{{ $r->statusLabel() }}</span></div>
  <p style="margin:8px 0">Meja <b>{{ $r->table->number }}</b>, {{ mb_strtolower($r->table->area) }}, {{ $r->party_size }} orang</p>
  <p class="mute small">{{ tgl($r->arrival_at) }}, tiba <span class="mono">{{ $r->arrival_at->format('H.i') }}</span>. Meja ditahan sampai <span class="mono">{{ $r->holdUntil()->format('H.i') }}</span>.</p>
  @if ($r->status === 'aktif' && $r->arrival_at->isFuture())
    <div class="row" style="margin-top:12px"><a class="{{ !empty($light) ? 'btn' : 'ghost' }} sm" href="{{ route('menu') }}">Pesan menu sekarang</a>
      <form method="post" action="{{ route('reservasi.cancel', $r) }}" class="inline" data-confirm="Batalkan reservasi #{{ $r->code }}? Meja langsung dilepas untuk tamu lain.">@csrf @method('delete')<button class="ghost sm danger">Batalkan reservasi</button></form></div>
  @endif
</div>
