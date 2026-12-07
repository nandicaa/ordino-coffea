@php($max = max(1, ...array_values($rows ?: [0])))
<div class="grid" style="gap:10px">
@forelse ($rows as $k => $v)
  <div><div class="between small"><span>{{ $k }}</span><span class="mono">{{ isset($money) ? rp($v) : $v . ($unit ?? '') }}</span></div><div class="bar"><i style="width:{{ round($v / $max * 100, 1) }}%"></i></div></div>
@empty
  <p class="mute">Belum ada data.</p>
@endforelse
</div>
