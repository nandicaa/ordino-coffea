@extends('layouts.app', ['title' => 'Reservasi meja'])
@section('content')
<div class="head"><div><h1>Reservasi meja</h1><p class="mute" style="margin-top:8px">Meja ditahan {{ \App\Models\Setting::get('hold_minutes') }} menit dari jam tiba. Lewat dari itu reservasi batal otomatis.</p></div></div>
<div class="cols2">
  <form class="panel" method="post" action="{{ route('reservasi.store') }}">@csrf
    <h2 style="margin-bottom:16px">Cari meja</h2>
    @include('partials.res-picker', ['prefix' => 'rs', 'names' => ['date' => 'date', 'party' => 'party', 'area' => 'area', 'time' => 'time']])
    <div style="margin-top:20px">
      @auth
        @if (auth()->user()->isStaff())<p class="mute">Akun staf tidak bisa membuat reservasi. Isi meja tamu dari panel kasir.</p>
        @else<button class="btn" data-r-submit="strict" disabled>Reservasi meja</button>@endif
      @else
        <a class="btn" href="{{ route('login') }}">Masuk untuk reservasi</a>
      @endauth
    </div>
  </form>
  <aside class="grid"><h2>Reservasi aktif</h2>
    @forelse ($active as $r) @include('partials.res-card', ['r' => $r, 'light' => true]) @empty <p class="mute">Belum ada reservasi aktif.</p> @endforelse
    @if ($past->isNotEmpty())<h3 style="margin-top:10px">Sebelumnya</h3>@foreach ($past as $r) @include('partials.res-card', ['r' => $r]) @endforeach @endif
  </aside>
</div>
@endsection
