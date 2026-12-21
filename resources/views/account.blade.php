@extends('layouts.app', ['title' => 'Akun saya'])
@section('content')
<div class="head"><h1>Akun saya</h1></div>
@if ($card['enabled'])
<section class="panel light stamp-card" id="kartu-stempel" style="margin-bottom:20px">
  <div class="between" style="flex-wrap:wrap;gap:8px">
    <div><span class="small" style="color:#8E4F16;font-weight:700;letter-spacing:.05em;text-transform:uppercase">Kartu stempel</span>
      <h2 style="margin-top:4px">{{ $card['current'] }} dari {{ $card['target'] }} stempel</h2></div>
    <span class="tag car">{{ $card['left'] > 0 ? 'Kurang ' . $card['left'] . ' lagi' : 'Penuh' }}</span>
  </div>
  <div class="stamps" role="img" aria-label="{{ $card['current'] }} dari {{ $card['target'] }} stempel terisi">
    @for ($i = 1; $i <= $card['target']; $i++)
      <span class="stamp{{ $i <= $card['current'] ? ' on' : '' }}{{ $i === $card['target'] ? ' gift' : '' }}">@if($i <= $card['current'])★@elseif($i === $card['target'])🎁@else{{ $i }}@endif</span>
    @endfor
  </div>
  <p class="mute" style="margin:0">Dapat 1 stempel setiap pesanan minimal <b>{{ rp($card['min']) }}</b> yang sudah selesai. Kumpulkan {{ $card['target'] }} stempel untuk <b>{{ $card['reward'] }}</b>.</p>
  @if ($card['vouchers']->isNotEmpty())
    <h3 style="margin:18px 0 8px;font-size:17px">Voucher hadiahmu</h3>
    <div class="vlist">@foreach ($card['vouchers'] as $v)
      <div class="vitem {{ $v->statusKey() }}"><div><b>{{ $v->title() }}</b><div class="mono small">{{ $v->code }}</div></div>
        <div style="text-align:right"><span class="tag {{ ['aktif' => 'ok', 'dipakai' => 'mu', 'kedaluwarsa' => 'err'][$v->statusKey()] }}">{{ $v->statusLabel() }}</span>
          <div class="mute small" style="margin-top:4px">{{ $v->statusKey() === 'dipakai' ? 'Dipakai ' . $v->used_at?->format('j/n/Y') : 'Berlaku sampai ' . $v->expires_at->format('j/n/Y') }}</div></div></div>
    @endforeach</div>
    @if ($card['usable']->isNotEmpty())<p class="mute small" style="margin-top:10px">Pilih voucher di halaman checkout saat memesan.</p>@endif
  @endif
</section>
@endif
<div class="cols2" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr))">
  <form class="panel" method="post" action="{{ route('akun.update') }}" enctype="multipart/form-data">@csrf @method('put')
    <h2 style="margin-bottom:16px">Profil</h2>
    @include('partials.avatar-picker', ['label' => 'Foto profil', 'photoUrl' => $user->photoUrl(), 'initials' => $user->initials(), 'allowRemove' => true, 'id' => 'acc-photo'])
    <div class="field"><label for="name">Nama</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required></div>
    <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required></div>
    <div class="field"><label for="wa">Nomor WhatsApp <span class="mute">(boleh kosong)</span></label><input id="wa" name="wa" value="{{ old('wa', $user->wa) }}"></div>
    <label class="check"><input type="checkbox" name="auto_receipt" value="1" @checked($user->auto_receipt)> Kirim struk ke email otomatis setelah lunas</label>
    <button class="btn" style="margin-top:10px">Simpan profil</button>
  </form>
  <form class="panel" method="post" action="{{ route('akun.password') }}">@csrf @method('put')
    <h2 style="margin-bottom:16px">Ubah kata sandi</h2>
    <div class="field"><label for="current">Kata sandi sekarang</label><input id="current" type="password" name="current" autocomplete="current-password" required></div>
    <div class="field"><label for="password">Kata sandi baru</label><input id="password" type="password" name="password" autocomplete="new-password" required><p class="hint">Minimal 8 karakter.</p></div>
    <div class="field"><label for="password_confirmation">Ulangi kata sandi baru</label><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required></div>
    <button class="ghost">Ganti kata sandi</button>
  </form>
</div>
@endsection
