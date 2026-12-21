@extends('layouts.staff', ['title' => 'Stempel & voucher'])
@section('content')
@php($s = fn ($k) => \App\Models\Setting::get($k))
<div class="head"><div><h1>Stempel &amp; voucher</h1>
  <p class="mute" style="margin-top:6px">Kartu stempel digital. Pelanggan dapat 1 stempel untuk setiap pesanan lunas dan selesai dengan total minimal {{ rp($loyalty->minSpend()) }}. {{ $loyalty->target() }} stempel otomatis jadi voucher {{ $loyalty->rewardLabel() }}.</p></div></div>
@unless ($loyalty->enabled())<p class="panel light" style="margin-bottom:16px"><b>Stempel sedang dimatikan.</b> Pelanggan tidak mendapat stempel baru. Voucher yang sudah terbit tetap bisa dipakai.</p>@endunless
<div class="kpis">
  <div class="panel light kpi"><span class="mute small">Voucher terbit</span><b>{{ $stats['issued'] }}</b></div>
  <div class="panel kpi"><span class="mute small">Sudah dipakai</span><b>{{ $stats['used'] }}</b></div>
  <div class="panel kpi"><span class="mute small">Masih aktif</span><b>{{ $stats['active'] }}</b></div>
  <div class="panel kpi"><span class="mute small">Kedaluwarsa</span><b>{{ $stats['expired'] }}</b></div>
  <div class="panel light kpi"><span class="mute small">Total potongan diberikan</span><b>{{ rp($stats['discount']) }}</b></div>
  <div class="panel kpi"><span class="mute small">Stempel bulan ini</span><b>{{ $stats['stamps_month'] }}</b></div>
</div>
<p class="hint">{{ $stats['members'] }} pelanggan sudah punya stempel. {{ $stats['near'] }} pelanggan tinggal 2 stempel atau kurang menuju hadiah.</p>
<div class="cols2" style="margin-top:16px">
  <div class="grid">
    <form class="panel" method="post" action="{{ route('admin.loyalty.update') }}">@csrf @method('put')
      <h2 style="margin-bottom:14px">Aturan stempel</h2>
      <label class="check"><input type="checkbox" name="stamp_enabled" value="1" @checked(old('stamp_enabled', $s('stamp_enabled')) === '1')> Aktifkan kartu stempel</label>
      <div class="row" style="gap:12px;margin-top:10px">
        <div class="field" style="flex:1 1 160px"><label for="stamp_min_spend">Minimal belanja per pesanan (Rp)</label><input id="stamp_min_spend" name="stamp_min_spend" inputmode="numeric" value="{{ old('stamp_min_spend', $s('stamp_min_spend')) }}" required></div>
        <div class="field" style="flex:1 1 120px"><label for="stamp_target">Stempel untuk 1 hadiah</label><input id="stamp_target" name="stamp_target" inputmode="numeric" value="{{ old('stamp_target', $s('stamp_target')) }}" required></div>
      </div>
      <div class="row" style="gap:12px">
        <div class="field" style="flex:1 1 160px"><label for="stamp_reward">Hadiah</label><select id="stamp_reward" name="stamp_reward">@foreach (\App\Models\Voucher::TYPES as $k => $t)<option value="{{ $k }}" @selected(old('stamp_reward', $s('stamp_reward')) === $k)>{{ $t }}</option>@endforeach</select></div>
        <div class="field" style="flex:1 1 140px"><label for="stamp_reward_value">Nominal potongan (Rp)</label><input id="stamp_reward_value" name="stamp_reward_value" inputmode="numeric" value="{{ old('stamp_reward_value', $s('stamp_reward_value')) }}"></div>
        <div class="field" style="flex:1 1 120px"><label for="stamp_voucher_days">Voucher berlaku (hari)</label><input id="stamp_voucher_days" name="stamp_voucher_days" inputmode="numeric" value="{{ old('stamp_voucher_days', $s('stamp_voucher_days')) }}" required></div>
      </div>
      <p class="hint">Nominal potongan hanya dipakai kalau hadiahnya potongan harga. Gratis 1 minuman memotong harga satu minuman termahal di keranjang. Perubahan berlaku untuk pesanan berikutnya; stempel dan voucher yang sudah ada tidak berubah.</p>
      <button class="btn" style="margin-top:6px">Simpan aturan</button>
    </form>
    <section class="panel light"><h2 style="margin-bottom:10px">Cara kerja</h2>
      <ol class="small" style="padding-left:18px;display:grid;gap:6px;margin:0">
        <li>Checkout menampilkan "Pesanan ini dapat 1 stempel" atau berapa lagi yang perlu ditambah.</li>
        <li>Stempel masuk saat kasir menekan "Sudah diambil" atau "Sudah diantar" untuk pesanan yang lunas. Pesanan batal atau belum dibayar tidak dihitung.</li>
        <li>Satu pesanan hanya bisa memberi satu stempel, walaupun tombolnya ditekan dua kali.</li>
        <li>Saat kartu penuh, voucher sekali pakai dengan kode STAMP-xxxxxx muncul di halaman Akun pelanggan dan bisa dipilih di checkout.</li>
      </ol>
    </section>
  </div>
  <div class="grid">
    <section class="panel"><h2 style="margin-bottom:14px">Pelanggan paling setia</h2>
      @forelse ($top as $t)
        <div class="row" style="justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--line, rgba(0,0,0,.08))"><span>{{ $t->customer?->name ?? 'Pelanggan dihapus' }}</span><b>{{ $t->n }} stempel</b></div>
      @empty<p class="mute">Belum ada stempel yang diberikan.</p>@endforelse
    </section>
    <section class="panel"><h2 style="margin-bottom:14px">Voucher terbaru</h2>
      @forelse ($vouchers as $v)
        <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:10px 0;border-bottom:1px solid var(--line)">
          <div><b class="ocode" style="white-space:nowrap">{{ $v->code }}</b><div class="mute small">{{ $v->customer?->name ?? '-' }} · {{ $v->title() }}</div></div>
          <div style="text-align:right"><span class="tag {{ ['aktif' => 'ok', 'dipakai' => '', 'kedaluwarsa' => 'err'][$v->statusKey()] }}">{{ $v->statusLabel() }}</span>
            <div class="mute small">@if($v->usedOrder)Dipakai di <span class="ocode">#{{ $v->usedOrder->order_code }}</span>@else Berlaku sampai {{ $v->expires_at->format('j/n/Y') }}@endif</div></div>
        </div>
      @empty<p class="mute">Belum ada voucher yang terbit.</p>@endforelse
    </section>
  </div>
</div>
@endsection
