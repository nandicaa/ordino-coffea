{{-- Pemilih reservasi: tanggal, jumlah orang, area, jam tiba. Ketersediaan diambil dari server. --}}
<div data-res data-url="{{ route('reservasi.availability') }}">
  <div class="row" style="gap:16px;align-items:flex-end">
    <div class="field" style="flex:1 1 160px"><label for="{{ $prefix }}-date">Tanggal</label><input type="date" id="{{ $prefix }}-date" name="{{ $names['date'] }}" data-r="date" value="{{ old($names['date'], today()->toDateString()) }}" min="{{ today()->toDateString() }}"></div>
    <div class="field"><span style="display:block;font-weight:600;font-size:15px;margin-bottom:6px">Jumlah orang</span><div class="qty"><button type="button" data-step="-1" aria-label="Kurangi orang">−</button><span class="mono" data-r="party-label">{{ old($names['party'], 2) }}</span><button type="button" data-step="1" aria-label="Tambah orang">+</button></div><input type="hidden" name="{{ $names['party'] }}" data-r="party" value="{{ old($names['party'], 2) }}" data-keep="1"></div>
    <fieldset class="field" style="border:0;padding:0;margin:0 0 16px"><legend style="font-weight:600;font-size:15px;margin-bottom:6px">Area</legend><div class="seg">@foreach (['Dalam', 'Teras'] as $a)<label><input type="radio" name="{{ $names['area'] }}" value="{{ $a }}" data-r="area" @checked(old($names['area'], 'Dalam') === $a)>{{ $a }}</label>@endforeach</div></fieldset>
  </div>
  <span style="display:block;font-weight:600;font-size:15px;margin-bottom:6px">Jam tiba</span>
  <input type="hidden" name="{{ $names['time'] }}" data-r="time" value="{{ old($names['time']) }}">
  <div class="slots" role="group" aria-label="Jam tiba" data-r="slots"><p class="mute small">Memuat jam yang tersedia…</p></div>
  <p class="hint">Jam yang dicoret sudah penuh atau sudah lewat.</p>
  <div data-r="msg" aria-live="polite"></div>
</div>
