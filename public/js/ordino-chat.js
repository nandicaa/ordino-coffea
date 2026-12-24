/* Ordino Barista Lounge — Minimalist Multi-Role Live Chat (Publik, Inbox Daftar Nama, Privat Kasir, & Grup Staf) */
(function () {
  'use strict';
  if (window.__ordinoChatLoaded) return;
  window.__ordinoChatLoaded = true;

  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const initials = (name) => String(name || '?').trim().split(/\s+/).slice(0, 2).map((w) => w[0] || '').join('').toUpperCase() || '?';
  const csrf = () => $('meta[name="csrf-token"]')?.content || '';
  const SEEN_KEY = 'ordino_chat_last_seen_id';

  const root = $('[data-chat-root]');
  if (!root) return;

  const isFullPage = root.dataset.chatRoot === 'page';
  const drawer = $('#chat-drawer');
  const feed = $('[data-chat-feed]', root);
  const form = $('[data-chat-form]', root);
  const input = $('[data-chat-input]', root);
  const roomInput = $('[data-room-input]', root);
  const threadInput = $('[data-thread-input]', root);
  const threadCountEl = $('[data-thread-count]', root);
  const inboxBar = $('[data-inbox-bar]', root);
  const peerAvEl = $('[data-active-peer-av]', root);
  const peerNameEl = $('[data-active-peer-name]', root);
  const peerRoleEl = $('[data-active-peer-role]', root);
  const inboxListWrap = $('[data-inbox-list]', root);
  const inboxRowsEl = $('[data-inbox-rows]', root);
  const inboxFilterEl = $('[data-inbox-filter]', root);
  const groupBar = $('[data-group-bar]', root);
  const groupCountEl = $('[data-group-count]', root);
  let promptsBar = $('[data-prompts-bar]', root);
  const exportLink = $('[data-export-link]', root);
  const replyBar = $('[data-reply-bar]', root);
  const replyInput = $('[data-reply-input]', root);
  const replyNick = $('[data-reply-nick]', root);
  const replySnippet = $('[data-reply-snippet]', root);
  const typingEl = $('[data-chat-typing]', root);
  const usersInlineEl = $('[data-lounge-users-inline]', root);
  const onlineCountEl = $('[data-lounge-online-count]', root);
  const searchPanel = $('[data-search-panel]', root);
  const searchInput = $('[data-chat-search]', root);
  const searchClear = $('[data-chat-search-clear]', root);
  const searchNav = $('[data-search-nav]', root);
  const searchCount = $('[data-search-count]', root);
  const reactions = (() => { try { return JSON.parse(root.dataset.reactions || '[]'); } catch (e) { return ['☕', '👍', '🔥', '❤️']; } })();

  let activeRoom = root.dataset.room || 'umum';
  let activeThread = root.dataset.thread || '';
  let isPrivate = activeRoom !== 'umum';
  let isHandler = root.dataset.handler === '1';
  let isGroup = root.dataset.group === '1';
  let canAccess = root.dataset.access !== '0';
  let canManageGroup = false;
  let storageRoom = activeRoom;
  let threads = [];
  let inboxFilter = '';
  let groupData = null;
  let messages = [];
  let lastRenderSig = '';
  let lastInboxSig = '';
  let lastGroupSig = '';
  let editingMsgId = null;
  let searchTerm = '';
  let searchHits = [];
  let searchIdx = -1;
  let typingTimer = null;
  let isTypingSent = false;
  // Tab Kasir / Barista untuk pelanggan: 'bot' (dijawab Ordino Bot) atau 'staff' (tersambung ke kasir/barista)
  let chatMode = root.dataset.mode || null;
  let lastPromptSig = '';
  let modeBar = null;
  const basePlaceholder = input ? input.getAttribute('placeholder') : '';

  function ensureModeBar() {
    if (modeBar || !feed) return modeBar;
    modeBar = document.createElement('div');
    modeBar.className = 'lounge-mode-bar';
    modeBar.setAttribute('data-mode-bar', '');
    modeBar.setAttribute('role', 'status');
    modeBar.style.cssText = 'display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:8px 14px;border-bottom:1px solid var(--line,rgba(0,0,0,.08));font-size:13px';
    feed.parentNode.insertBefore(modeBar, feed);
    return modeBar;
  }

  function renderModeBar() {
    const show = !!chatMode && activeRoom === 'barista' && canAccess;
    if (!show) { if (modeBar) modeBar.hidden = true; if (input) input.placeholder = basePlaceholder; return; }
    const bar = ensureModeBar();
    if (!bar) return;
    bar.hidden = false;
    const isBotMode = chatMode === 'bot';
    const sig = chatMode;
    if (bar.dataset.sig !== sig) {
      bar.dataset.sig = sig;
      bar.style.background = isBotMode ? 'rgba(143,179,224,.10)' : 'rgba(76,175,80,.10)';
      bar.innerHTML = isBotMode
        ? `<span><b>🤖 Dilayani Ordino Bot</b> <span class="mute">&middot; balasan otomatis, staf belum melihat chat ini</span></span>`
          + `<button type="button" class="btn sm" style="min-height:30px;padding:0 12px;font-size:12.5px" data-desk-action="handoff">Hubungkan ke staf</button>`
        : `<span><b>🟢 Tersambung ke Kasir / Barista</b> <span class="mute">&middot; bot berhenti membalas, staf yang menjawab</span></span>`
          + `<button type="button" class="ghost sm" style="min-height:30px;padding:0 12px;font-size:12.5px" data-desk-action="bot">Kembali ke bot</button>`;
    }
    if (input) input.placeholder = isBotMode ? 'Tanya Ordino Bot... (Enter untuk kirim)' : 'Tulis pesan ke Kasir / Barista... (Enter untuk kirim)';
  }

  function renderPrompts(list) {
    list = Array.isArray(list) ? list : [];
    // Di widget mini, chip hanya muncul saat dilayani bot supaya panel tetap ringkas.
    if (!isFullPage && !chatMode) list = [];
    if (!promptsBar) {
      if (!list.length || !form) return;
      promptsBar = document.createElement('div');
      promptsBar.className = 'lounge-prompts';
      promptsBar.setAttribute('data-prompts-bar', '');
      promptsBar.setAttribute('aria-label', 'Pesan cepat');
      form.parentNode.insertBefore(promptsBar, replyBar || form);
    }
    const sig = JSON.stringify(list);
    if (sig !== lastPromptSig) {
      lastPromptSig = sig;
      promptsBar.innerHTML = list.map((qp) => `<button type="button" class="qprompt" data-quick-prompt="${esc(qp)}">${esc(qp)}</button>`).join('');
    }
    if (!list.length) promptsBar.hidden = true;
  }

  async function deskAction(action, btn) {
    if (btn) btn.disabled = true;
    try {
      const r = await fetch(root.dataset.sendUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
        body: JSON.stringify({ room: 'barista', action }),
      });
      if (r.ok) { const d = await r.json(); chatMode = d.chat_mode || chatMode; }
      lastRenderSig = '';
      await fetchState(true);
    } finally { if (btn) btn.disabled = false; }
  }

  const isVisibleRoom = () => isFullPage || (drawer && !drawer.hidden);
  const isInboxDirectory = () => isPrivate && isHandler && !isGroup && !activeThread;

  function syncUrlThread() {
    if (!isFullPage) return;
    try {
      const u = new URL(location.href);
      if (activeThread && isHandler && !isGroup) u.searchParams.set('thread', activeThread);
      else u.searchParams.delete('thread');
      history.replaceState(null, '', u.pathname + u.search);
    } catch (e) { }
  }

  function markSeen(latestId) {
    if (!latestId) return;
    const prev = +(localStorage.getItem(SEEN_KEY) || 0);
    if (latestId > prev) localStorage.setItem(SEEN_KEY, String(latestId));
    updateUnreadBadges(0);
  }

  function updateUnreadBadges(count) {
    $$('[data-chat-unread]').forEach((el) => {
      el.textContent = count > 99 ? '99+' : String(count);
      el.hidden = count <= 0;
    });
  }

  function updateStatusUI(tcp) {
    if (!tcp) return;
    const on = !!tcp.online;
    $$('[data-chat-dot]').forEach((d) => {
      d.classList.toggle('on', on);
      d.classList.toggle('off', !on);
    });
    const pill = $('[data-lounge-status-pill]', root);
    if (pill) {
      pill.classList.toggle('on', on);
      pill.classList.toggle('off', !on);
      pill.title = tcp.mode_label || '';
    }
    const stText = $('[data-lounge-status-text]', root);
    if (stText) stText.textContent = on ? (tcp.mode === 'web_mode' ? 'Online' : 'TCP Online') : 'TCP Offline';
    const offBanner = $('[data-offline-banner]', root);
    if (offBanner) offBanner.hidden = on || isPrivate;
  }

  function updateExportHref() {
    if (!exportLink || !root.dataset.exportUrl) return;
    const u = new URL(root.dataset.exportUrl, location.href);
    u.searchParams.set('room', activeRoom);
    u.searchParams.set('format', 'txt');
    if (isPrivate && !isGroup && activeThread) u.searchParams.set('thread', activeThread);
    exportLink.href = u.toString();
  }

  function renderInboxUI() {
    if (threadCountEl) threadCountEl.textContent = String(threads.length);

    const showDir = isInboxDirectory();
    const showActivePeer = isPrivate && isHandler && !isGroup && !!activeThread;

    if (inboxListWrap) inboxListWrap.hidden = !showDir;
    if (inboxBar) inboxBar.hidden = !showActivePeer;
    if (feed) feed.hidden = showDir;
    if (form) form.hidden = showDir || !canAccess;
    if (promptsBar) promptsBar.hidden = showDir || !canAccess || !promptsBar.children.length;

    if (showActivePeer) {
      const peer = threads.find((t) => t.thread_key === activeThread);
      if (peerAvEl) {
        const pname = peer ? peer.nickname : activeThread;
        peerAvEl.innerHTML = peer && peer.avatar ? `<img src="${esc(peer.avatar)}" alt="${esc(pname)}">` : esc(initials(pname));
      }
      if (peerNameEl) peerNameEl.textContent = peer ? peer.nickname : activeThread;
      if (peerRoleEl) {
        peerRoleEl.textContent = peer ? (peer.role_label || '') : '';
        peerRoleEl.hidden = !peer || !peer.role_label;
      }
    }

    if (!showDir || !inboxRowsEl) {
      lastInboxSig = '';
      return;
    }

    const q = inboxFilter.toLowerCase();
    const filtered = q
      ? threads.filter((t) => (t.nickname || '').toLowerCase().includes(q) || (t.last_body || '').toLowerCase().includes(q) || (t.role_label || '').toLowerCase().includes(q))
      : threads;

    const sig = storageRoom + '|' + q + '|' + JSON.stringify(filtered);
    if (sig === lastInboxSig) return;
    lastInboxSig = sig;

    if (!filtered.length) {
      const emptyTitle = q
        ? 'Nama tidak ditemukan.'
        : (storageRoom === 'staff_dm' ? 'Belum ada akun kasir terdaftar.' : 'Belum ada pesan masuk dari pelanggan.');
      const emptySub = q
        ? 'Coba kata kunci lain.'
        : (storageRoom === 'staff_dm' ? 'Tambahkan kasir di Panel Admin agar muncul di daftar ini.' : 'Jika ada pelanggan mengirim pesan privat, namanya akan muncul di sini.');
      inboxRowsEl.innerHTML = `<div style="text-align:center;padding:42px 16px"><p class="mute">${emptyTitle}</p><p class="mute small" style="margin-top:4px">${emptySub}</p></div>`;
      return;
    }

    inboxRowsEl.innerHTML = filtered.map((t) => {
      const countBadge = t.count > 0
        ? `<span class="inbox-cnt">${t.count} pesan</span>`
        : `<span class="mute small">Mulai &rarr;</span>`;
      const timeHtml = t.last_time ? `<span class="mono small mute">${esc(t.last_time)}</span>` : '';
      const waitHtml = t.waiting ? `<span class="inbox-cnt" style="background:#E8A33D;color:#fff" title="Ordino Bot menyambungkan pelanggan ini, belum dibalas staf">Minta staf</span>` : '';
      const avInner = t.avatar ? `<img src="${esc(t.avatar)}" alt="${esc(t.nickname)}">` : esc(initials(t.nickname));
      return `<button type="button" class="inbox-row" data-select-thread="${esc(t.thread_key)}">`
        + `<span class="inbox-av" aria-hidden="true">${avInner}</span>`
        + `<span class="inbox-main">`
        + `<span class="inbox-top"><b style="font-size:14.5px">${esc(t.nickname)}</b><span class="lounge-role">${esc(t.role_label || 'Pengguna')}</span></span>`
        + `<span class="inbox-preview">${esc(t.last_body || 'Klik untuk membuka percakapan privat')}</span>`
        + `</span>`
        + `<span class="inbox-meta">${timeHtml}${waitHtml}${countBadge}</span>`
        + `</button>`;
    }).join('');
  }

  function renderGroupBar() {
    if (groupCountEl) groupCountEl.textContent = String(groupData?.members?.length || 0);
    if (!groupBar) return;
    if (!isGroup || !canAccess || !groupData) {
      groupBar.hidden = true;
      groupBar.innerHTML = '';
      lastGroupSig = '';
      return;
    }
    const sig = JSON.stringify({ canManageGroup, groupData });
    if (sig === lastGroupSig) { groupBar.hidden = false; return; }
    lastGroupSig = sig;
    groupBar.hidden = false;

    const membersHtml = (groupData.members || []).map((m) => {
      const rmBtn = (canManageGroup && m.removable)
        ? `<button type="button" class="member-rm" data-remove-cashier="${m.id}" title="Keluarkan ${esc(m.name)} dari grup" aria-label="Keluarkan ${esc(m.name)}">&times;</button>`
        : '';
      const mav = m.avatar ? `<img class="member-av" src="${esc(m.avatar)}" alt="${esc(m.name)}">` : '';
      return `<span class="member-pill${m.role === 'Admin' ? ' is-adm' : ''}">${mav}${esc(m.name)}${rmBtn}</span>`;
    }).join('');

    let inviteHtml = '';
    if (canManageGroup) {
      const inv = groupData.invitable || [];
      if (inv.length) {
        inviteHtml = `<div class="group-row"><span class="mute small" style="flex:none">Invite Kasir:</span>`
          + inv.map((c) => `<button type="button" class="invite-pill" data-invite-cashier="${c.id}">+ ${esc(c.name)} <span class="mute">(${esc(c.shift)})</span></button>`).join('')
          + `</div>`;
      } else {
        inviteHtml = `<div class="group-row"><span class="mute small">Semua kasir sudah tergabung di Grup Staf.</span></div>`;
      }
    }

    groupBar.innerHTML = `<div class="group-row"><span class="mute small" style="flex:none">Anggota:</span>${membersHtml}</div>${inviteHtml}`;
  }

  function highlightText(text, term) {
    const safe = esc(text);
    if (!term) return safe;
    const re = new RegExp('(' + term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
    return safe.replace(re, '<mark>$1</mark>');
  }

  // Label jenis pengirim di atas bubble: dibedakan juga lewat warna & sisi (kamu kanan, lainnya kiri).
  function senderKind(m) {
    if (m.is_bot) return 'bot';
    if (m.mine) return 'mine';
    if (m.role_label === 'Admin' || m.role_label === 'Barista' || m.role_label === 'Kasir') return 'staff';
    return m.source === 'tcp_client' ? 'tcp' : 'customer';
  }

  function renderNote(m, idx = 0, list = []) {
    const prev = idx > 0 ? list[idx - 1] : null;
    const dayHtml = (!prev || prev.date !== m.date) && m.date
      ? `<div class="lounge-day"><span>${esc(m.date === todayStr() ? 'Hari ini' : m.date)}</span></div>`
      : '';
    if (m.source === 'system') {
      return dayHtml + `<div class="lounge-sys" data-msg-id="${m.id}">${esc(m.body)} &middot; <span class="mono">${esc(m.time)}</span></div>`;
    }
    // Pesan beruntun dari pengirim yang sama digabung: avatar & nama cukup sekali.
    const cont = !dayHtml && prev && prev.source !== 'system' && prev.sender_key === m.sender_key && !!prev.is_bot === !!m.is_bot;
    return dayHtml + renderBubble(m, cont);
  }

  function todayStr() {
    const d = new Date();
    return String(d.getDate()).padStart(2, '0') + '/' + String(d.getMonth() + 1).padStart(2, '0') + '/' + d.getFullYear();
  }

  function renderBubble(m, cont) {
    const isStaff = m.role_label === 'Admin' || m.role_label === 'Barista' || m.role_label === 'Kasir';
    const isTcp = m.source === 'tcp_client';
    const isBot = !!m.is_bot;
    const kind = senderKind(m);
    const roleCls = 'role-' + kind;
    const badgeCls = isBot ? 'is-bot' : (isStaff ? 'is-staff' : (isTcp ? 'is-tcp' : ''));
    const onlyMeHtml = m.only_me
      ? (m.room === 'barista'
        ? `<span class="lounge-onlyme" title="Tanya-jawab dengan bot belum terlihat oleh staf">Belum terlihat staf</span>`
        : `<span class="lounge-onlyme" title="Pesan ini hanya terlihat olehmu">Hanya kamu yang melihat</span>`)
      : '';
    let botActs = '';
    if (isBot && m.room === 'umum' && root.dataset.staffChatUrl && (m.body || '').indexOf('Sudah kuteruskan ke staf') === 0) {
      botActs = `<div class="lounge-bot-acts"><a class="btn sm" href="${esc(root.dataset.staffChatUrl)}">Buka chat Kasir / Barista</a></div>`;
    } else if (isBot && m.room === 'umum') {
      botActs = `<div class="lounge-bot-acts"><button type="button" class="ghost sm" data-bot-ask="@bot hubungkan ke staf">Hubungkan ke staf</button></div>`;
    } else if (isBot && m.room === 'barista' && chatMode === 'bot') {
      botActs = `<div class="lounge-bot-acts"><button type="button" class="ghost sm" data-desk-action="handoff">Hubungkan ke staf</button></div>`;
    }
    const statusHtml = m.delivery_status === 'delivered'
      ? `<span class="lounge-status" title="Terkirim">&#10003;&#10003;</span>`
      : `<span class="lounge-status sent" title="Tersimpan lokal">&#10003;</span>`;
    const quoteHtml = m.reply_to
      ? `<div class="lounge-quote" data-jump-msg="${m.reply_to.id}"><b>${esc(m.reply_to.nickname)}</b> <span>${esc(m.reply_to.body)}</span></div>`
      : '';
    const reactHtml = reactions.map((em) => {
      const info = m.reactions && m.reactions[em];
      const cnt = info ? info.count : 0;
      const mine = info && info.mine;
      return `<button type="button" class="lounge-act-btn${mine ? ' on' : ''}" data-react-msg="${m.id}" data-emoji="${esc(em)}" aria-label="Reaksi ${esc(em)}">${em}${cnt ? ` <span class="mono">${cnt}</span>` : ''}</button>`;
    }).join('');

    const avInner = m.avatar ? `<img src="${esc(m.avatar)}" alt="${esc(m.nickname)}">` : esc(initials(m.nickname));
    const editedHtml = m.edited ? `<span class="lounge-edited">(diedit)</span>` : '';
    const isEditing = editingMsgId === m.id;
    const bodyHtml = isEditing
      ? `<form class="lounge-edit-form" data-edit-form="${m.id}"><textarea class="lounge-edit-input" rows="2" maxlength="600" data-edit-input required>${esc(m.body)}</textarea><div class="row" style="gap:6px"><button type="submit" class="btn sm" style="min-height:30px;padding:0 12px;font-size:12.5px">Simpan</button><button type="button" class="ghost sm" style="min-height:30px;padding:0 10px;font-size:12.5px" data-edit-cancel>Batal</button></div></form>`
      : `<div class="lounge-body">${highlightText(m.body, searchTerm)}</div>`;
    const editBtn = m.can_edit
      ? `<button type="button" class="lounge-act-btn" data-edit-msg="${m.id}">&#9998; Edit</button>`
      : '';
    const delBtn = m.can_delete
      ? `<button type="button" class="lounge-act-btn danger" data-delete-msg="${m.id}">&#128465; Hapus</button>`
      : '';

    const avHtml = isBot ? '🤖' : avInner;
    const nameHtml = m.mine ? 'Kamu' : esc(m.nickname);
    return `<article class="lounge-note ${roleCls}${cont ? ' cont' : ''}" data-msg-id="${m.id}">`
      + `<span class="chat-msg-av note-av" aria-hidden="true">${cont ? '' : avHtml}</span>`
      + `<div class="note-col">`
      + (cont ? '' : `<div class="lounge-author"><b>${nameHtml}</b><span class="lounge-role ${badgeCls}">${esc(isBot ? 'Bot' : m.role_label)}</span>${onlyMeHtml}</div>`)
      + `<div class="note-bubble">`
      + (isBot ? '' : quoteHtml)
      + bodyHtml
      + `<div class="lounge-meta">${editedHtml}<span class="mono">${esc(m.time)}</span>${m.mine ? statusHtml : ''}</div>`
      + `</div>`
      + botActs
      + (isBot ? '' : `<div class="lounge-actions">`
      + `<button type="button" class="lounge-act-btn" data-reply-msg="${m.id}" data-reply-nick="${esc(m.nickname)}" data-reply-text="${esc(m.body)}">&#8617; Balas</button>`
      + `<span class="lounge-react-picker">${reactHtml}</span>`
      + editBtn
      + delBtn
      + `</div>`)
      + `</div>`
      + `</article>`;
  }

  function renderMessages(forceScroll = false) {
    if (!feed || isInboxDirectory()) return;

    if (!canAccess) {
      feed.innerHTML = '<div style="text-align:center;padding:44px 18px"><p style="font-weight:700;color:var(--car)">Belum Tergabung di Grup Staf</p><p class="mute small" style="margin-top:6px">Minta Admin untuk mengundang akun kasir kamu lewat tombol <b>+ Invite</b> di halaman Grup Staf.</p></div>';
      return;
    }

    const atBottom = forceScroll || (feed.scrollHeight - feed.scrollTop - feed.clientHeight < 90);
    if (!messages.length) {
      const emptyTitle = isGroup
        ? 'Grup Staf siap digunakan.'
        : (isPrivate
          ? (storageRoom === 'staff_dm' && isHandler ? 'Belum ada chat privat dengan kasir ini.' : 'Obrolan privat masih kosong.')
          : 'Belum ada pesan di ruang ini.');
      const emptySub = isGroup
        ? 'Undang kasir dari bar di atas, lalu mulai koordinasi tim internal di sini.'
        : (isPrivate
          ? 'Pesan di sini bersifat privat dan tidak tampil di ruang lain.'
          : 'Mulai obrolan dengan mengetik pesan di bawah.');
      feed.innerHTML = `<div style="text-align:center;padding:40px 16px"><p class="mute">${emptyTitle}</p><p class="mute small" style="margin-top:4px">${emptySub}</p></div>`;
    } else {
      feed.innerHTML = messages.map(renderNote).join('');
    }
    applySearchHighlights(false);
    if (atBottom && !searchTerm) feed.scrollTop = feed.scrollHeight;
  }

  function applySearchHighlights(jumpToFirst = false) {
    if (!feed) return;
    searchHits = [];
    $$('.lounge-note', feed).forEach((el) => {
      el.classList.remove('search-hit', 'search-cur');
      if (searchTerm && el.querySelector('.lounge-body mark')) {
        el.classList.add('search-hit');
        searchHits.push(el);
      }
    });
    if (searchNav) searchNav.hidden = !searchTerm;
    if (searchCount) searchCount.textContent = searchHits.length ? `${Math.max(1, searchIdx + 1)}/${searchHits.length}` : '0/0';
    if (jumpToFirst && searchHits.length) { searchIdx = 0; focusSearchHit(); }
  }

  function focusSearchHit() {
    if (!searchHits.length) return;
    searchIdx = (searchIdx + searchHits.length) % searchHits.length;
    searchHits.forEach((el, i) => el.classList.toggle('search-cur', i === searchIdx));
    searchHits[searchIdx].scrollIntoView({ behavior: 'smooth', block: 'center' });
    if (searchCount) searchCount.textContent = `${searchIdx + 1}/${searchHits.length}`;
  }

  function renderUsers(list) {
    if (onlineCountEl) onlineCountEl.textContent = String((list || []).length);
    if (!usersInlineEl) return;
    if (!list || !list.length) { usersInlineEl.textContent = '-'; return; }
    usersInlineEl.textContent = list.map((u) => u.nickname + (u.mine ? ' (Kamu)' : '')).join(', ');
  }

  function renderTyping(list) {
    if (!typingEl) return;
    if (isPrivate || !list || !list.length) { typingEl.hidden = true; typingEl.textContent = ''; return; }
    typingEl.hidden = false;
    typingEl.textContent = list.join(', ') + ' sedang mengetik...';
  }

  async function fetchState(forceRender = false) {
    try {
      const u = new URL(root.dataset.stateUrl, location.href);
      u.searchParams.set('active', isVisibleRoom() ? '1' : '0');
      u.searchParams.set('room', activeRoom);
      if (activeThread) u.searchParams.set('thread', activeThread);
      u.searchParams.set('limit', isFullPage ? '120' : '50');
      const r = await fetch(u, { headers: { Accept: 'application/json' } });
      if (!r.ok) { showLoadError(r.status); return; }
      const d = await r.json();
      loadErrorShown = false;

      storageRoom = d.storage_room || activeRoom;
      isPrivate = !!d.is_private;
      isHandler = !!d.is_handler;
      isGroup = !!d.is_group;
      canAccess = d.can_access !== false;
      canManageGroup = !!d.can_manage_group;
      threads = d.threads || [];
      groupData = d.group || null;
      chatMode = d.chat_mode || null;

      // Untuk Admin/Barista di Inbox, biarkan activeThread tetap kosong (tampilan Daftar Nama) sampai mereka mengklik nama
      if (!isHandler || isGroup) {
        activeThread = d.active_thread || '';
      } else if (activeThread && !threads.some((t) => t.thread_key === activeThread)) {
        activeThread = '';
      }
      if (threadInput) threadInput.value = activeThread;

      updateStatusUI(d.tcp);
      updateExportHref();
      renderModeBar();
      renderPrompts(d.prompts);
      renderInboxUI();
      renderGroupBar();
      renderUsers(d.online_users);
      renderTyping(d.typing_users);

      if (!isInboxDirectory() && editingMsgId === null) {
        const sig = activeRoom + '|' + activeThread + '|' + (canAccess ? '1' : '0') + '|' + (chatMode || '') + '|' + JSON.stringify(d.messages);
        if (forceRender || sig !== lastRenderSig) {
          const firstLoad = lastRenderSig === '';
          lastRenderSig = sig;
          messages = d.messages || [];
          if (isVisibleRoom()) {
            renderMessages(firstLoad || forceRender);
            markSeen(d.latest_id);
          }
        }
      }

      if (isVisibleRoom()) {
        markSeen(d.latest_id);
      } else {
        const seen = +(localStorage.getItem(SEEN_KEY) || 0);
        updateUnreadBadges(d.latest_id > seen ? 1 : 0);
      }
    } catch (e) { showLoadError(0); }
  }

  // Tampilkan pesan jelas (bukan "Memuat obrolan..." selamanya) bila server mengembalikan error.
  let loadErrorShown = false;
  function showLoadError(status) {
    if (loadErrorShown || lastRenderSig !== '' || !feed) return;
    loadErrorShown = true;
    const hint = status === 500
      ? 'Server error (500). Biasanya database belum diperbarui: jalankan <code>php artisan migrate</code>, lalu cek <code>storage/logs/laravel.log</code>.'
      : status === 419 || status === 401
        ? 'Sesi kedaluwarsa. Muat ulang halaman lalu masuk lagi.'
        : status === 0
          ? 'Tidak bisa terhubung ke server atau ada error JavaScript. Pastikan <code>php artisan serve</code> masih berjalan, lalu cek tab Console (F12).'
          : 'Server menjawab dengan kode ' + status + '. Cek <code>storage/logs/laravel.log</code>.';
    feed.innerHTML = '<p class="mute small" style="text-align:center;padding:36px 12px">Obrolan gagal dimuat. ' + hint + '</p>';
  }

  async function sendTyping(state) {
    if (isPrivate || isTypingSent === state) return;
    isTypingSent = state;
    try {
      await fetch(root.dataset.typingUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
        body: JSON.stringify({ typing: state }),
      });
    } catch (e) { }
  }

  function setReply(id, nick, text) {
    if (!replyBar || !replyInput) return;
    replyInput.value = String(id);
    if (replyNick) replyNick.textContent = nick;
    if (replySnippet) replySnippet.textContent = text.length > 85 ? text.slice(0, 85) + '…' : text;
    replyBar.hidden = false;
    input?.focus();
  }

  function clearReply() {
    if (!replyBar || !replyInput) return;
    replyInput.value = '';
    replyBar.hidden = true;
  }

  if (form) {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!canAccess || isInboxDirectory()) return;
      const body = (input?.value || '').trim();
      if (!body) return;
      const submitBtn = $('[data-chat-submit]', form);
      if (submitBtn) submitBtn.disabled = true;
      try {
        const payload = {
          body,
          room: roomInput ? roomInput.value : activeRoom,
          reply_to_id: replyInput && replyInput.value ? +replyInput.value : null,
        };
        if (isPrivate && !isGroup && (threadInput?.value || activeThread)) {
          payload.thread_key = threadInput?.value || activeThread;
        }
        const r = await fetch(root.dataset.sendUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
          body: JSON.stringify(payload),
        });
        if (r.ok) {
          const d = await r.json();
          if (input) input.value = '';
          clearReply();
          sendTyping(false);
          updateStatusUI(d.tcp);
          if (d.active_thread) {
            activeThread = d.active_thread;
            if (threadInput) threadInput.value = activeThread;
          }
          if (d.chat_mode) chatMode = d.chat_mode;
          if (d.refresh) {
            lastRenderSig = '';
            await fetchState(true);
          } else if (d.message) {
            messages.push(d.message);
            if (d.bot_message) messages.push(d.bot_message);
            lastRenderSig = activeRoom + '|' + activeThread + '|' + (canAccess ? '1' : '0') + '|' + JSON.stringify(messages);
            renderMessages(true);
            markSeen(d.bot_message ? d.bot_message.id : d.message.id);
          }
        } else {
          let msg = 'Pesan gagal dikirim (kode ' + r.status + ').';
          try { const e = await r.json(); if (e.error) msg = e.error; else if (e.message && r.status !== 500) msg = e.message; } catch (_) { }
          if (r.status === 500) msg += ' Kemungkinan database belum diperbarui: jalankan php artisan migrate.';
          if (r.status === 419) msg = 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.';
          alert(msg);
        }
      } finally {
        if (submitBtn) submitBtn.disabled = false;
        input?.focus();
      }
    });
  }

  if (input) {
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && !e.shiftKey && input.tagName === 'TEXTAREA') {
        e.preventDefault();
        form?.requestSubmit();
      }
    });
    input.addEventListener('input', () => {
      sendTyping(input.value.trim().length > 0);
      clearTimeout(typingTimer);
      typingTimer = setTimeout(() => sendTyping(false), 3500);
    });
  }

  if (inboxFilterEl) {
    inboxFilterEl.addEventListener('input', () => {
      inboxFilter = inboxFilterEl.value.trim();
      renderInboxUI();
    });
  }

  root.addEventListener('click', async (e) => {
    const sw = e.target.closest('[data-switch-room]');
    if (sw) {
      activeRoom = sw.dataset.switchRoom;
      activeThread = '';
      if (roomInput) roomInput.value = activeRoom;
      if (threadInput) threadInput.value = '';
      $$('[data-switch-room]', root).forEach((b) => b.setAttribute('aria-pressed', b === sw ? 'true' : 'false'));
      const fullLink = $('[data-drawer-full-link]', root);
      if (fullLink && root.dataset.chatBase) fullLink.href = `${root.dataset.chatBase}/${activeRoom}`;
      clearReply();
      lastRenderSig = '';
      lastInboxSig = '';
      fetchState(true);
      return;
    }
    const selThread = e.target.closest('[data-select-thread]');
    if (selThread) {
      activeThread = selThread.dataset.selectThread || '';
      if (threadInput) threadInput.value = activeThread;
      syncUrlThread();
      clearReply();
      lastRenderSig = '';
      renderInboxUI();
      await fetchState(true);
      input?.focus();
      return;
    }
    if (e.target.closest('[data-back-inbox]')) {
      activeThread = '';
      if (threadInput) threadInput.value = '';
      syncUrlThread();
      clearReply();
      lastRenderSig = '';
      lastInboxSig = '';
      renderInboxUI();
      fetchState(false);
      return;
    }
    const invBtn = e.target.closest('[data-invite-cashier]');
    if (invBtn && root.dataset.inviteUrl) {
      invBtn.disabled = true;
      try {
        const r = await fetch(root.dataset.inviteUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
          body: JSON.stringify({ cashier_id: +invBtn.dataset.inviteCashier }),
        });
        if (r.ok) { lastGroupSig = ''; fetchState(true); }
      } finally { invBtn.disabled = false; }
      return;
    }
    const rmBtn = e.target.closest('[data-remove-cashier]');
    if (rmBtn && root.dataset.removeBase) {
      rmBtn.disabled = true;
      try {
        const r = await fetch(`${root.dataset.removeBase}/${rmBtn.dataset.removeCashier}`, {
          method: 'DELETE',
          headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
        });
        if (r.ok) { lastGroupSig = ''; fetchState(true); }
      } finally { rmBtn.disabled = false; }
      return;
    }
    const togSearch = e.target.closest('[data-toggle-search]');
    if (togSearch && searchPanel) {
      const open = searchPanel.hidden;
      searchPanel.hidden = !open;
      togSearch.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) searchInput?.focus();
      else if (searchInput) { searchInput.value = ''; searchTerm = ''; renderMessages(false); }
      return;
    }
    const rep = e.target.closest('[data-reply-msg]');
    if (rep) { setReply(rep.dataset.replyMsg, rep.dataset.replyNick, rep.dataset.replyText); return; }
    if (e.target.closest('[data-reply-cancel]')) { clearReply(); return; }
    const editBtn = e.target.closest('[data-edit-msg]');
    if (editBtn) {
      editingMsgId = +editBtn.dataset.editMsg;
      renderMessages(false);
      const ta = $('[data-edit-input]', feed);
      if (ta) { ta.focus(); ta.setSelectionRange(ta.value.length, ta.value.length); }
      return;
    }
    if (e.target.closest('[data-edit-cancel]')) {
      editingMsgId = null;
      renderMessages(false);
      return;
    }
    const delBtn = e.target.closest('[data-delete-msg]');
    if (delBtn) {
      if (!delBtn.classList.contains('confirming')) {
        delBtn.classList.add('confirming');
        delBtn.textContent = 'Yakin hapus?';
        clearTimeout(delBtn._t);
        delBtn._t = setTimeout(() => {
          delBtn.classList.remove('confirming');
          delBtn.innerHTML = '&#128465; Hapus';
        }, 3500);
        return;
      }
      const msgId = +delBtn.dataset.deleteMsg;
      delBtn.disabled = true;
      try {
        const r = await fetch(`${root.dataset.reactBase}/${msgId}`, {
          method: 'DELETE',
          headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
        });
        if (r.ok) {
          if (editingMsgId === msgId) editingMsgId = null;
          messages = messages.filter((m) => m.id !== msgId);
          lastRenderSig = activeRoom + '|' + activeThread + '|' + (canAccess ? '1' : '0') + '|' + JSON.stringify(messages);
          renderMessages(false);
        }
      } finally { delBtn.disabled = false; }
      return;
    }
    const jump = e.target.closest('[data-jump-msg]');
    if (jump && feed) {
      const target = $(`[data-msg-id="${jump.dataset.jumpMsg}"]`, feed);
      if (target) {
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        target.classList.add('flash-jump');
        setTimeout(() => target.classList.remove('flash-jump'), 1400);
      }
      return;
    }
    const reactBtn = e.target.closest('[data-react-msg]');
    if (reactBtn) {
      try {
        const r = await fetch(`${root.dataset.reactBase}/${reactBtn.dataset.reactMsg}/react`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
          body: JSON.stringify({ emoji: reactBtn.dataset.emoji }),
        });
        if (r.ok) {
          const d = await r.json();
          const idx = messages.findIndex((m) => m.id === d.message.id);
          if (idx >= 0) { messages[idx] = d.message; lastRenderSig = activeRoom + '|' + activeThread + '|' + (canAccess ? '1' : '0') + '|' + JSON.stringify(messages); renderMessages(false); }
        }
      } catch (err) { }
      return;
    }
    const da = e.target.closest('[data-desk-action]');
    if (da) { deskAction(da.dataset.deskAction, da); return; }
    const ba = e.target.closest('[data-bot-ask]');
    if (ba && input) { input.value = ba.dataset.botAsk; const f = input.closest('form'); if (f) f.requestSubmit(); return; }
    const qp = e.target.closest('[data-quick-prompt]');
    if (qp && input) {
      input.value = qp.dataset.quickPrompt;
      // Saat dilayani bot, chip langsung terkirim (seperti tombol saran di chat penjual).
      if (chatMode === 'bot' && activeRoom === 'barista') { const f = input.closest('form'); if (f) f.requestSubmit(); return; }
      input.focus();
      return;
    }
    const rec = e.target.closest('[data-chat-reconnect]');
    if (rec) {
      rec.disabled = true;
      const orig = rec.textContent;
      rec.textContent = 'Menghubungkan...';
      try {
        const r = await fetch(root.dataset.reconnectUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' } });
        if (r.ok) { const d = await r.json(); updateStatusUI(d.tcp); fetchState(true); }
      } finally { rec.disabled = false; rec.textContent = orig; }
      return;
    }
  });

  if (feed) {
    feed.addEventListener('submit', async (e) => {
      const ef = e.target.closest('[data-edit-form]');
      if (!ef) return;
      e.preventDefault();
      const msgId = +ef.dataset.editForm;
      const ta = $('[data-edit-input]', ef);
      const body = (ta?.value || '').trim();
      if (!body) return;
      const saveBtn = $('button[type="submit"]', ef);
      if (saveBtn) saveBtn.disabled = true;
      try {
        const r = await fetch(`${root.dataset.reactBase}/${msgId}`, {
          method: 'PATCH',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
          body: JSON.stringify({ body }),
        });
        if (r.ok) {
          const d = await r.json();
          editingMsgId = null;
          const idx = messages.findIndex((m) => m.id === msgId);
          if (idx >= 0 && d.message) messages[idx] = d.message;
          lastRenderSig = activeRoom + '|' + activeThread + '|' + (canAccess ? '1' : '0') + '|' + JSON.stringify(messages);
          renderMessages(false);
        }
      } finally { if (saveBtn) saveBtn.disabled = false; }
    });
    feed.addEventListener('keydown', (e) => {
      const ta = e.target.closest('[data-edit-input]');
      if (!ta) return;
      if (e.key === 'Escape') { editingMsgId = null; renderMessages(false); }
      else if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); ta.closest('form')?.requestSubmit(); }
    });
  }

  if (searchInput) {
    searchInput.addEventListener('input', () => {
      searchTerm = searchInput.value.trim();
      if (searchClear) searchClear.hidden = searchTerm === '';
      searchIdx = -1;
      renderMessages(false);
      applySearchHighlights(true);
    });
  }
  if (searchClear) {
    searchClear.addEventListener('click', () => {
      searchInput.value = ''; searchTerm = ''; searchClear.hidden = true; searchIdx = -1; renderMessages(false);
    });
  }
  $('[data-search-prev]', root)?.addEventListener('click', () => { searchIdx -= 1; focusSearchHit(); });
  $('[data-search-next]', root)?.addEventListener('click', () => { searchIdx += 1; focusSearchHit(); });

  const nickForm = $('[data-nick-form]', root);
  if (nickForm) {
    nickForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const nick = ($('input[name="nickname"]', nickForm)?.value || '').trim();
      if (!nick) return;
      const r = await fetch(root.dataset.nickUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
        body: JSON.stringify({ nickname: nick }),
      });
      if (r.ok) fetchState(true);
    });
  }

  const toggleBtn = $('[data-drawer-toggle]', root);
  const closeBtn = $('[data-drawer-close]', root);
  if (toggleBtn && drawer) {
    const setDrawer = (open) => {
      drawer.hidden = !open;
      toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) { fetchState(true); setTimeout(() => input?.focus(), 60); }
      else sendTyping(false);
    };
    toggleBtn.addEventListener('click', () => setDrawer(drawer.hidden));
    closeBtn?.addEventListener('click', () => setDrawer(false));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !drawer.hidden) setDrawer(false); });
  }

  fetchState(true);
  setInterval(() => { if (!document.hidden) fetchState(false); }, isFullPage ? 2200 : 4000);
})();
