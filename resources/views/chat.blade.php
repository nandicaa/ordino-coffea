{{-- Halaman Live Chat Minimalis "Ordino Barista Lounge" — Publik, Privat, Privat Kasir, & Grup Staf --}}
@extends('layouts.app', ['title' => 'Live Chat · ' . $roomInfo['label']])
@section('content')
<section class="lounge-wrap" id="barista-lounge"
  data-chat-root="page"
  data-room="{{ $activeRoom }}"
  data-thread="{{ $initialThread ?? '' }}"
  data-private="{{ $ctx['is_private'] ? '1' : '0' }}"
  data-handler="{{ $ctx['is_handler'] ? '1' : '0' }}"
  data-group="{{ $ctx['is_group'] ? '1' : '0' }}"
  data-access="{{ $ctx['can_access'] ? '1' : '0' }}"
  data-mode="{{ $ctx['chat_mode'] ?? '' }}"
  data-state-url="{{ route('chat.state') }}"
  data-send-url="{{ route('chat.send') }}"
  data-staff-chat-url="{{ route('chat.room', 'barista') }}"
  data-react-base="{{ url('/chat/messages') }}"
  data-typing-url="{{ route('chat.typing') }}"
  data-reconnect-url="{{ route('chat.reconnect') }}"
  data-nick-url="{{ route('chat.nickname') }}"
  data-export-url="{{ route('chat.export') }}"
  data-invite-url="{{ route('chat.group.invite') }}"
  data-remove-base="{{ url('/chat/grup-staf/members') }}"
  data-reactions="{{ json_encode($reactions) }}">

  {{-- Bar Atas: Tab Ruang Sesuai Peran + Status TCP Ringkas --}}
  <div class="lounge-top">
    <nav class="room-tabs" aria-label="Pilih ruang obrolan">
      @foreach ($rooms as $rKey => $rVal)
        <a href="{{ route('chat.room', $rKey) }}" class="room-tab" @if($activeRoom === $rKey) aria-current="page" @endif>
          {{ $rVal['label'] }}@if(! empty($rVal['private']))<span class="room-priv-dot" title="Privat / Internal"></span>@endif
        </a>
      @endforeach
    </nav>
    <div class="row" style="gap:8px">
      <span class="lounge-pill {{ $tcp['online'] ? 'on' : 'off' }}" data-lounge-status-pill title="{{ $tcp['mode_label'] }}">
        <span class="c-dot {{ $tcp['online'] ? 'on' : 'off' }}" data-chat-dot></span>
        <span data-lounge-status-text>{{ $tcp['online'] ? 'TCP Online' : 'TCP Offline' }}</span>
      </span>
      <button type="button" class="ghost sm" style="min-height:36px;padding:0 12px;font-size:13px" data-toggle-search aria-expanded="false">Cari</button>
      @if ($ctx['can_access'])
        <a class="ghost sm" style="min-height:36px;padding:0 12px;font-size:13px" data-export-link href="{{ route('chat.export', ['room' => $activeRoom, 'thread' => $ctx['active_thread'], 'format' => 'txt']) }}">Simpan .TXT</a>
      @endif
    </div>
  </div>

  {{-- Kotak Obrolan Minimalis --}}
  <div class="panel lounge-box">
    {{-- Info ruang & status privasi / peserta --}}
    <div class="lounge-subbar">
      <div class="row" style="gap:8px">
        <b style="font-size:15px">{{ $ctx['is_group'] ? $roomInfo['label'] : 'Ruang ' . $roomInfo['label'] }}</b>
        @if ($ctx['is_group'])
          <span class="lounge-priv-tag">Grup Internal</span>
        @elseif ($ctx['is_private'])
          <span class="lounge-priv-tag">Privat</span>
        @endif
        <span class="mute small">&middot; {{ $roomInfo['desc'] }}</span>
      </div>
      <div class="lounge-sub-right">
        @if (! $ctx['is_private'])
          <span class="mute small">Aktif (<span data-lounge-online-count>1</span>): <span data-lounge-users-inline style="color:var(--ink)">{{ $me['nickname'] }}</span></span>
        @elseif ($ctx['is_group'])
          <span class="mute small">Anggota: <b data-group-count>{{ $ctx['group'] ? count($ctx['group']['members']) : 0 }}</b></span>
        @elseif ($ctx['is_handler'])
          <span class="mute small">{{ $ctx['thread_label'] }} (<span data-thread-count>{{ count($ctx['threads']) }}</span>)</span>
        @else
          <span class="mute small">Privat 1-on-1</span>
        @endif
        @if ($me['is_guest'])
          <form class="row" style="gap:4px;flex-wrap:nowrap" data-nick-form>
            <input name="nickname" value="{{ $me['nickname'] }}" maxlength="30" aria-label="Nama panggilan tamu" style="min-height:30px;height:30px;width:130px;padding:2px 8px;font-size:13px">
            <button class="ghost sm" style="min-height:30px;padding:0 9px;font-size:12px">Ubah</button>
          </form>
        @endif
      </div>
    </div>

    {{-- Keterangan warna bubble supaya jelas siapa yang bicara --}}
    @if ($ctx['can_access'])
      <div class="lounge-legend" aria-label="Keterangan warna pesan">
        <span><i class="lg-mine"></i>Kamu (kanan)</span>
        <span><i class="lg-bot"></i>Ordino Bot</span>
        <span><i class="lg-staff"></i>Kasir / Barista</span>
        <span><i class="lg-cust"></i>Pelanggan / Tamu</span>
      </div>
    @endif

    {{-- Header obrolan privat terpilih (tombol Kembali ke Daftar + nama pelanggan/kasir) --}}
    <div class="inbox-head" data-inbox-bar hidden>
      <button type="button" class="ghost sm" style="min-height:32px;padding:0 11px;font-size:12.5px" data-back-inbox>&larr; Daftar</button>
      <div class="row" style="gap:8px">
        <span class="chat-msg-av" style="width:28px;height:28px;font-size:11px" data-active-peer-av aria-hidden="true"></span>
        <b style="font-size:14.5px" data-active-peer-name></b>
        <span class="lounge-role" data-active-peer-role></span>
      </div>
    </div>

    {{-- Daftar Nama Pelanggan / Kasir (tampil duluan sebelum membuka chat khusus satu orang) --}}
    <div class="inbox-view" data-inbox-list @if(! ($ctx['is_private'] && $ctx['is_handler'] && ! $ctx['is_group'] && ($initialThread ?? '') === '')) hidden @endif>
      <div class="inbox-filter">
        <input type="search" data-inbox-filter placeholder="Cari nama..." aria-label="Cari nama di daftar obrolan" style="min-height:36px;font-size:13.5px">
      </div>
      <div class="inbox-list" data-inbox-rows>
        <p class="mute small" style="text-align:center;padding:32px 0">Memuat daftar percakapan...</p>
      </div>
    </div>

    {{-- Bar Anggota & Invite Kasir Baru (khusus Grup Staf) --}}
    <div class="lounge-group-bar" data-group-bar @if(! ($ctx['is_group'] && $ctx['can_access'])) hidden @endif></div>

    {{-- Pencarian riwayat (muncul hanya saat tombol Cari ditekan) --}}
    <div class="lounge-searchbar" data-search-panel hidden>
      <div class="search-wrap" style="flex:1">
        <svg class="ico s-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <input type="search" data-chat-search placeholder="Cari kata kunci di {{ $roomInfo['label'] }}..." aria-label="Cari riwayat obrolan" style="min-height:38px;font-size:14px">
        <button type="button" class="search-clear" data-chat-search-clear aria-label="Hapus pencarian" hidden>&times;</button>
      </div>
      <div class="row" style="gap:4px;flex-wrap:nowrap" data-search-nav hidden>
        <span class="mono small mute" data-search-count>0/0</span>
        <button type="button" class="ghost sm" style="min-height:34px;padding:0 9px" data-search-prev aria-label="Hasil sebelumnya">&uarr;</button>
        <button type="button" class="ghost sm" style="min-height:34px;padding:0 9px" data-search-next aria-label="Hasil berikutnya">&darr;</button>
      </div>
    </div>

    {{-- Banner TCP Offline (hanya relevan untuk ruang publik Umum) --}}
    <div class="lounge-offline-banner" data-offline-banner @if($tcp['online'] || $ctx['is_private']) hidden @endif>
      <span class="small"><b>TCP Offline ({{ $tcp['host'] }}:{{ $tcp['port'] }})</b> &middot; Pesan tetap tersimpan lokal. Jalankan <code>php artisan ordino:tcp-server</code>.</span>
      <button type="button" class="ghost sm" style="min-height:32px;padding:0 12px;font-size:13px" data-chat-reconnect>Hubungkan ulang</button>
    </div>

    {{-- Alur Pesan Editorial Meja Barista --}}
    <div class="lounge-feed" data-chat-feed aria-live="polite" aria-label="Daftar pesan {{ $roomInfo['label'] }}" @if($ctx['is_private'] && $ctx['is_handler'] && ! $ctx['is_group'] && ($initialThread ?? '') === '') hidden @endif>
      <p class="mute small" style="text-align:center;padding:36px 0">Memuat obrolan...</p>
    </div>

    <div class="lounge-typing" data-chat-typing hidden></div>

    {{-- Quick Prompts ringkas (di tab Kasir / Barista isinya berganti: saran tanya bot atau saran pesan ke staf) --}}
    @if ((! empty($prompts) || ! empty($ctx['chat_mode'])) && $ctx['can_access'])
      <div class="lounge-prompts" data-prompts-bar aria-label="Pesan cepat">
        @foreach ($prompts as $qp)
          <button type="button" class="qprompt" data-quick-prompt="{{ $qp }}">{{ $qp }}</button>
        @endforeach
      </div>
    @endif

    {{-- Bar pratinjau balasan --}}
    <div class="lounge-reply-bar" data-reply-bar hidden>
      <div>
        <span class="small" style="color:var(--car);font-weight:700">Membalas <span data-reply-nick></span></span>
        <div class="mute small" data-reply-snippet></div>
      </div>
      <button type="button" class="flash-close" data-reply-cancel aria-label="Batalkan balasan">&times;</button>
    </div>

    {{-- Composer Ramping --}}
    <form class="lounge-composer" data-chat-form @if(! $ctx['can_access'] || ($ctx['is_private'] && $ctx['is_handler'] && ! $ctx['is_group'] && ($initialThread ?? '') === '')) hidden @endif>
      <input type="hidden" name="room" value="{{ $activeRoom }}" data-room-input>
      <input type="hidden" name="thread_key" value="{{ $initialThread ?? '' }}" data-thread-input>
      <input type="hidden" name="reply_to_id" value="" data-reply-input>
      <div class="lounge-composer-row">
        <textarea name="body" rows="1" maxlength="600" placeholder="{{ $ctx['is_group'] ? 'Tulis pesan ke Grup Staf... (Enter untuk kirim)' : ($ctx['is_private'] ? ($ctx['is_handler'] ? 'Tulis pesan privat... (Enter untuk kirim)' : 'Tulis pesan privat ke ' . $roomInfo['label'] . '... (Enter untuk kirim)') : 'Tulis pesan di ruang Umum, atau panggil @bot...') }}" aria-label="Tulis pesan" data-chat-input required></textarea>
        <button class="btn sm" type="submit" data-chat-submit>Kirim</button>
      </div>
    </form>
  </div>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/ordino-chat.js') }}?v=20" defer></script>
@endpush
