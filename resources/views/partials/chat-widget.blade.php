{{-- Floating Live Chat Minimalis dengan tab ruang sesuai peran --}}
@unless (request()->routeIs('chat.*'))
@php
  $chatU = auth()->user();
  $chatRole = $chatU ? ($chatU->isAdmin() ? 'Admin' : ($chatU->isCashier() ? 'Barista' : 'Pelanggan')) : 'Tamu';
  $widgetRooms = \App\Http\Controllers\ChatController::visibleRoomsForRole($chatRole);
@endphp
<div class="chat-fab-wrap" id="ordino-chat-widget"
  data-chat-root="widget"
  data-room="umum"
  data-thread=""
  data-chat-base="{{ url('/chat') }}"
  data-state-url="{{ route('chat.state') }}"
  data-send-url="{{ route('chat.send') }}"
  data-staff-chat-url="{{ route('chat.room', 'barista') }}"
  data-react-base="{{ url('/chat/messages') }}"
  data-typing-url="{{ route('chat.typing') }}"
  data-reconnect-url="{{ route('chat.reconnect') }}"
  data-nick-url="{{ route('chat.nickname') }}"
  data-invite-url="{{ route('chat.group.invite') }}"
  data-remove-base="{{ url('/chat/grup-staf/members') }}"
  data-reactions="{{ json_encode(config('chat.reactions', ['☕','👍','🔥','❤️'])) }}">

  <section class="chat-drawer panel" id="chat-drawer" hidden aria-label="Panel Mini Live Chat Ordino">
    <header class="drawer-head">
      <div class="row" style="gap:7px">
        <span class="c-dot off" data-chat-dot></span>
        <b style="font-size:14.5px">Live Chat</b>
      </div>
      <div class="row" style="gap:6px">
        <a href="{{ route('chat.room', 'umum') }}" class="ghost sm" style="min-height:30px;padding:0 9px;font-size:12px" data-drawer-full-link>Halaman penuh &#8599;</a>
        <button type="button" class="flash-close" data-drawer-close aria-label="Tutup panel Live Chat">&times;</button>
      </div>
    </header>

    {{-- Tab ruang ringkas sesuai peran --}}
    <div class="drawer-rooms" style="grid-template-columns:repeat({{ count($widgetRooms) }},1fr)" role="tablist" aria-label="Pilih ruang obrolan">
      @foreach ($widgetRooms as $rKey => $rVal)
        <button type="button" class="drawer-room-btn" data-switch-room="{{ $rKey }}" aria-pressed="{{ $rKey === 'umum' ? 'true' : 'false' }}">{{ $rVal['label'] }}</button>
      @endforeach
    </div>

    {{-- Header obrolan terpilih + Daftar Nama di Mini Widget --}}
    <div class="inbox-head compact" data-inbox-bar hidden>
      <button type="button" class="ghost sm" style="min-height:28px;padding:0 9px;font-size:12px" data-back-inbox>&larr; Daftar</button>
      <b style="font-size:13.5px" data-active-peer-name></b>
    </div>
    <div class="inbox-view compact" data-inbox-list hidden>
      <div class="inbox-list" data-inbox-rows></div>
    </div>

    {{-- Bar anggota & invite Grup Staf --}}
    <div class="lounge-group-bar compact" data-group-bar hidden></div>

    <div class="lounge-offline-banner compact" data-offline-banner hidden>
      <span class="small">TCP Offline · lokal</span>
      <button type="button" class="ghost sm" style="min-height:26px;padding:0 8px;font-size:11.5px" data-chat-reconnect>Hubungkan</button>
    </div>

    <div class="lounge-feed drawer-feed" data-chat-feed aria-live="polite">
      <p class="mute small" style="text-align:center;padding:24px 0">Memuat obrolan...</p>
    </div>

    <div class="lounge-typing" data-chat-typing hidden></div>

    <div class="lounge-reply-bar" data-reply-bar hidden>
      <div>
        <span class="small" style="color:var(--car);font-weight:700">Balas <span data-reply-nick></span></span>
        <div class="mute small" data-reply-snippet></div>
      </div>
      <button type="button" class="flash-close" data-reply-cancel aria-label="Batalkan balasan">&times;</button>
    </div>

    <form class="lounge-composer compact" data-chat-form>
      <input type="hidden" name="room" value="umum" data-room-input>
      <input type="hidden" name="thread_key" value="" data-thread-input>
      <input type="hidden" name="reply_to_id" value="" data-reply-input>
      <div class="lounge-composer-row">
        <input name="body" maxlength="600" placeholder="Tulis pesan..." aria-label="Tulis pesan" data-chat-input style="min-height:38px;font-size:14px" required>
        <button class="btn sm" type="submit" style="min-height:38px;padding:0 14px" data-chat-submit>Kirim</button>
      </div>
    </form>
  </section>

  <button type="button" class="chat-fab" data-drawer-toggle aria-controls="chat-drawer" aria-expanded="false" aria-label="Buka Live Chat">
    <span class="c-dot off" data-chat-dot></span>
    <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8"/><path d="M8 13h5"/></svg>
    <span>Live Chat</span>
    <span class="badge" data-chat-unread hidden>0</span>
  </button>
</div>
<script src="{{ asset('js/ordino-chat.js') }}?v=20" defer></script>
@endunless
