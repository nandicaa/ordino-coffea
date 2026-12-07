/* Ordino Coffee: gelas racikan, pengatur racikan, ketersediaan reservasi, polling, grafik. Tanpa build step. */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const rp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* ---------- gelas racikan ---------- */
  const C = { espresso: '#3A2114', crema: '#B07A45', water: '#5C3620', milk: '#CDAA82', milkpale: '#E3CDAE', foam: '#F2E6D3', aren: '#7A3E12', caramel: '#A8641F', matcha: '#7E9B58', syrup: '#C69A5B', choco: '#4A2A1C' };
  const N = { espresso: 'Espresso', crema: 'Crema', water: 'Air', milk: 'Susu', milkpale: 'Susu segar', foam: 'Busa susu', aren: 'Gula aren', caramel: 'Saus karamel', matcha: 'Matcha', syrup: 'Gula', choco: 'Cokelat' };
  const SUGAR = { Normal: 9, Sedikit: 5, Tanpa: 0 }, ICE = { Normal: 4, Sedikit: 2, Tanpa: 0 };
  const CUBES = [[22, 30, -12], [50, 46, 18], [34, 62, -6], [58, 22, 30]];
  function layers(p, opts) {
    const ls = [[p.sugarKind || 'syrup', SUGAR[opts.Gula || 'Normal'] ?? 9]].concat(p.layers || []).filter((l) => l[1] > 0 && C[l[0]]);
    const total = ls.reduce((a, l) => a + +l[1], 0), scale = total > 92 ? 92 / total : 1;
    return { ls: ls.map((l) => [l[0], l[1] * scale]), liquid: total * scale };
  }
  function food(kind, w) {
    const h = Math.round(w * 0.75);
    if (kind === 'wrap') return `<svg width="${w}" height="${h}" viewBox="0 0 120 90" aria-hidden="true"><ellipse cx="60" cy="80" rx="54" ry="6" fill="rgba(0,0,0,.3)"/><rect x="14" y="34" width="92" height="38" rx="19" fill="#E8D3A8" stroke="#F2ECE4" stroke-width="1.6"/><path d="M26 40 q 8 -10 16 0 q 8 -10 16 0 q 8 -10 16 0 q 8 -10 16 0" stroke="#7E9B58" stroke-width="5" fill="none" stroke-linecap="round"/><circle cx="98" cy="53" r="12" fill="#B5652E"/></svg>`;
    return `<svg width="${w}" height="${h}" viewBox="0 0 120 90" aria-hidden="true"><ellipse cx="60" cy="80" rx="54" ry="6" fill="rgba(0,0,0,.3)"/><path d="M12 62 C 20 30, 100 30, 108 62 C 96 74, 24 74, 12 62Z" fill="#C98A3D" stroke="#F2ECE4" stroke-width="1.6"/><path d="M40 40 C 44 52, 44 64, 40 72 M60 34 C 62 48, 62 62, 60 74 M80 40 C 76 52, 76 64, 80 72" stroke="#7A4A1A" stroke-width="2" fill="none"/></svg>`;
  }
  function glass(p, o) {
    const opts = o.opts || {}, w = o.w || 120;
    const h = Math.round((o.h || 160) * (opts.Ukuran === 'Large' && o.grow ? 1.18 : 1));
    if (p.image) return `<img class="photo" src="${esc(p.image)}" alt="" style="width:${w}px;height:${Math.round(w * 1.2)}px">`;
    if (p.food) return food(p.food, w);
    const fill = o.fill ?? 1, { ls, liquid } = layers(p, opts), nIce = p.iced ? ICE[opts.Es || 'Normal'] ?? 4 : 0;
    const cubes = CUBES.map((c, i) => `<span class="cube" style="left:${c[0]}%;top:${c[1]}%;transform:rotate(${c[2]}deg);opacity:${i < nIce && fill > 0.3 ? 1 : 0}"></span>`).join('');
    return `<div class="gl glbox${o.anim ? ' fill' : ''}" aria-hidden="true" style="width:${w}px;height:${h}px"><div class="in"><div class="stack">${ls.map((l) => `<div style="height:${(l[1] * fill).toFixed(1)}%;background:${C[l[0]]}"></div>`).join('')}<div style="position:absolute;left:0;right:0;bottom:0;height:${(liquid * fill).toFixed(1)}%">${cubes}</div></div></div><svg class="rim" viewBox="0 0 100 100" preserveAspectRatio="none"><polygon points="3,0 97,0 85,100 15,100" fill="none" stroke="#F2ECE4" stroke-width="1.6" vector-effect="non-scaling-stroke" stroke-linejoin="round"/></svg></div>`;
  }
  function legend(p, opts) {
    if (p.food || p.image) return '';
    const rows = layers(p, opts).ls.slice().reverse().map((l) => `<li class="row" style="gap:8px"><span style="width:14px;height:14px;border-radius:4px;background:${C[l[0]]};border:1px solid var(--line)"></span>${N[l[0]]}</li>`);
    if (p.iced && (opts.Es || 'Normal') !== 'Tanpa') rows.push('<li class="row" style="gap:8px"><span style="width:14px;height:14px;border-radius:4px;border:1.5px solid rgba(255,255,255,.75);background:rgba(255,255,255,.22)"></span>Es batu</li>');
    return `<ul style="list-style:none;padding:0;margin:0;display:grid;gap:4px;font-size:14px">${rows.join('')}</ul>`;
  }
  function renderGlasses(root = document) {
    $$('[data-glass]', root).forEach((el) => {
      try {
        const p = JSON.parse(el.dataset.glass), opts = el.dataset.opts ? JSON.parse(el.dataset.opts) : {};
        el.innerHTML = glass(p, { opts, w: +el.dataset.w || 120, h: +el.dataset.h || 160, fill: el.dataset.fill ? +el.dataset.fill : 1, anim: 'anim' in el.dataset, grow: 'grow' in el.dataset });
      } catch (e) { /* data gelas rusak: biarkan kosong */ }
    });
  }
  window.OrdinoGlass = { glass, legend, renderGlasses };

  /* ---------- pengatur racikan di menu ---------- */
  function initRacik() {
    const f = $('#racik'); if (!f) return;
    const p = JSON.parse(f.dataset.product);
    const update = () => {
      const opts = {}; let price = p.price;
      p.groups.forEach((g) => { const c = f.querySelector(`input[name="options[${CSS.escape(g.name)}]"]:checked`); if (c) { opts[g.name] = c.value; const o = g.options.find((x) => x.name === c.value); if (o) price += +o.extra; } });
      $('#racik-glass').innerHTML = glass(p, { opts, w: 140, h: 180, grow: true });
      $('#racik-legend').innerHTML = legend(p, opts);
      $('#racik-price').textContent = rp(price);
    };
    f.addEventListener('change', update); update();
    if (window.innerWidth < 900) f.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  /* ---------- ketersediaan reservasi ---------- */
  function initRes(box) {
    const url = box.dataset.url, q = (n) => box.querySelector(`[data-r="${n}"]`);
    const date = q('date'), party = q('party'), time = q('time'), slots = q('slots'), msg = q('msg'), submit = box.closest('form')?.querySelector('[data-r-submit]');
    const area = () => (box.querySelector('[data-r="area"]:checked') || {}).value || 'Dalam';
    let timer;
    const load = async () => {
      const u = new URL(url, location.href);
      u.search = new URLSearchParams({ date: date.value, area: area(), party: party.value, time: time.value || '' });
      slots.setAttribute('aria-busy', 'true');
      try {
        const r = await fetch(u, { headers: { Accept: 'application/json' } }); const d = await r.json();
        slots.innerHTML = (d.slots || []).map((s) => `<button type="button" data-t="${s.time}" aria-pressed="${s.time === time.value}" ${s.past || s.full ? 'disabled' : ''} aria-label="${s.label}${s.full ? ', penuh' : s.past ? ', sudah lewat' : ''}">${s.label}</button>`).join('') || '<p class="mute">Tidak ada jam reservasi di tanggal ini.</p>';
        if (d.available === true) msg.innerHTML = `<p class="tag ok" style="margin-top:12px">${esc(d.message)}</p>`;
        else if (d.available === false) msg.innerHTML = `<div class="demo" style="margin-top:12px;border-color:var(--err)"><b>${esc(d.message)}</b>${d.other_area ? ` Di ${esc(d.other_area.toLowerCase())} masih ada meja. <button type="button" class="txt sm" data-area="${esc(d.other_area)}">Pindah ke ${esc(d.other_area.toLowerCase())}</button>` : ''}${d.nearest ? ` Jam terdekat yang masih ada mejanya: <button type="button" class="txt sm" data-t="${esc(d.nearest)}">${esc(d.nearest.replace(':', '.'))}</button>` : ''}</div>`;
        else msg.innerHTML = '';
        if (submit && submit.dataset.rSubmit === 'strict') { submit.disabled = d.available !== true; }
      } catch (e) { msg.innerHTML = '<p class="err">Ketersediaan meja gagal dimuat. Periksa koneksi lalu coba lagi.</p>'; }
      slots.removeAttribute('aria-busy');
    };
    box.addEventListener('click', (e) => {
      const t = e.target.closest('[data-t]'); if (t) { time.value = t.dataset.t; load(); return; }
      const a = e.target.closest('[data-area]'); if (a) { const r = box.querySelector(`[data-r="area"][value="${a.dataset.area}"]`); if (r) r.checked = true; load(); return; }
      const s = e.target.closest('[data-step]'); if (s) { party.value = Math.max(1, Math.min(100, +party.value + +s.dataset.step)); q('party-label').textContent = party.value; time.value = time.value; load(); }
    });
    box.addEventListener('change', (e) => { if (e.target === date) time.value = ''; clearTimeout(timer); timer = setTimeout(load, 150); });
    load();
  }

  /* ---------- tampil/sembunyi bagian checkout ---------- */
  function initShowWhen() {
    const els = $$('[data-show-when]'); if (!els.length) return;
    const sync = () => els.forEach((el) => {
      const [name, val] = el.dataset.showWhen.split('='); const c = document.querySelector(`input[name="${name}"]:checked`);
      const on = c && val.split('|').includes(c.value); el.hidden = !on;
      el.querySelectorAll('input,select,textarea,button').forEach((i) => { if (!i.dataset.keep) i.disabled = !on; });
    });
    document.addEventListener('change', (e) => { if (e.target.matches('input[type=radio]')) sync(); });
    sync();
    const pay = $('#pay-btn'); if (pay) { const t = () => { const c = $('input[name=pay]:checked'); pay.textContent = c && c.value === 'cashier' ? pay.dataset.cashier : pay.dataset.online; }; document.addEventListener('change', t); t(); }
  }

  /* ---------- polling ---------- */
  function initPolling() {
    const box = $('[data-poll]');
    if (box) setInterval(async () => {
      if (document.hidden || box.contains(document.activeElement) && document.activeElement.matches('input,select,textarea')) return;
      try { const r = await fetch(box.dataset.poll, { headers: { 'X-Requested-With': 'fetch' } }); if (r.ok) { const html = await r.text(); if (html !== box.dataset.last) { box.innerHTML = html; box.dataset.last = html; renderGlasses(box); } } } catch (e) { }
    }, 4000);
    const st = $('[data-status-poll]');
    if (st) {
      let sig = null;
      setInterval(async () => {
        if (document.hidden) return;
        try {
          const r = await fetch(st.dataset.statusPoll, { headers: { Accept: 'application/json' } }); const d = await r.json();
          const s = JSON.stringify(d);
          if (sig && s !== sig) {
            const prev = JSON.parse(sig);
            const ready = d.find((o) => o.stage === 'siap' && (prev.find((p) => p.id === o.id) || {}).stage !== 'siap');
            if (ready) sessionStorage.setItem('ordino-ready', ready.code);
            location.reload();
          }
          sig = s;
        } catch (e) { }
      }, 5000);
      const ready = sessionStorage.getItem('ordino-ready');
      if (ready) { sessionStorage.removeItem('ordino-ready'); toast('Pesanan #' + ready + ' siap!'); try { navigator.vibrate && navigator.vibrate(200); } catch (e) { } }
    }
  }
  function toast(msg) { const t = $('#toast'); if (!t) return; t.innerHTML = `<div class="toast">${esc(msg)}</div>`; setTimeout(() => (t.innerHTML = ''), 4000); }

  /* ---------- grafik penjualan ---------- */
  function initChart() {
    const s = $('#chart'); if (!s) return;
    const days = JSON.parse(s.dataset.points), n = days.length;
    let drawn = false;
    const draw = () => {
      const W = s.clientWidth, H = s.clientHeight; if (!W) return;
      const L = W < 520 ? 8 : 64, R = 14, T = 16, B = 30, max = Math.max(1, ...days.map((d) => d.value)) * 1.1;
      const x = (i) => L + (W - L - R) * (n === 1 ? 0.5 : i / (n - 1)), y = (v) => T + (H - T - B) * (1 - v / max);
      const ticks = W < 520 ? '' : [0, 0.5, 1].map((f) => { const v = max / 1.1 * f; return `<line x1="${L}" x2="${W - R}" y1="${y(v)}" y2="${y(v)}" stroke="rgba(242,236,228,.12)"/><text x="${L - 8}" y="${y(v) + 4}" fill="#C9BFB3" font-size="12" text-anchor="end" font-family="JetBrains Mono">${Math.round(v / 1000)}rb</text>`; }).join('');
      const step = n > 7 ? Math.ceil(n / (W < 520 ? 4 : 8)) : 1;
      const labels = days.map((d, i) => (i % step === 0 || i === n - 1) ? `<text x="${x(i)}" y="${H - 8}" fill="#C9BFB3" font-size="12" text-anchor="${i === n - 1 ? 'end' : 'middle'}">${esc(d.label)}</text>` : '').join('');
      s.innerHTML = `${ticks}<polyline points="${days.map((d, i) => x(i).toFixed(1) + ',' + y(d.value).toFixed(1)).join(' ')}" fill="none" stroke="#E0A56A" stroke-width="2.5" stroke-linejoin="round" pathLength="1" style="stroke-dasharray:1;stroke-dashoffset:${drawn ? 0 : 1};transition:stroke-dashoffset 1.2s ease"/>${days.map((d, i) => `<circle cx="${x(i)}" cy="${y(d.value)}" r="${n > 7 ? 2.5 : 4}" fill="#F2ECE4"><title>${esc(d.date)}: ${rp(d.value)}</title></circle>`).join('')}${labels}`;
      if (!drawn) requestAnimationFrame(() => { const p = s.querySelector('polyline'); if (p) p.style.strokeDashoffset = 0; drawn = true; });
    };
    const chartObserver = new ResizeObserver(draw); chartObserver.observe(s);
  }

  /* ---------- form menu admin: baris lapisan dan varian ---------- */
  function initMenuForm() {
    const f = $('#menu-form'); if (!f) return;
    const reindex = () => {
      $$('[data-layer-row]', f).forEach((row, i) => row.querySelectorAll('[data-n]').forEach((el) => (el.name = `layers[${i}][${el.dataset.n}]`)));
      $$('[data-group]', f).forEach((g, gi) => {
        g.querySelectorAll(':scope > .row [data-gn]').forEach((el) => (el.name = `groups[${gi}][${el.dataset.gn}]`));
        g.querySelectorAll('[data-opt-row]').forEach((o, oi) => o.querySelectorAll('[data-on]').forEach((el) => (el.name = `groups[${gi}][options][${oi}][${el.dataset.on}]`)));
      });
    };
    const preview = () => {
      const cat = f.category.value, isFood = cat === 'Makanan';
      $$('[data-drink-only]', f).forEach((el) => (el.hidden = isFood));
      $$('[data-food-only]', f).forEach((el) => (el.hidden = !isFood));
      const p = { food: isFood ? (f.food_kind?.value || 'croissant') : '', image: f.dataset.image || '', iced: f.iced?.checked, sugarKind: f.sugar_kind?.value, layers: $$('[data-layer-row]', f).map((r) => [r.querySelector('select').value, +r.querySelector('input').value || 0]) };
      $('#menu-preview').innerHTML = glass(p, { w: 90, h: 120 });
    };
    f.addEventListener('click', (e) => {
      const b = e.target.closest('[data-add],[data-remove]'); if (!b) return;
      e.preventDefault();
      if (b.dataset.remove) b.closest(b.dataset.remove).remove();
      else { const tpl = $('#' + b.dataset.add); const target = b.dataset.into ? b.closest('[data-group]').querySelector(b.dataset.into) : $(b.dataset.target); target.insertAdjacentHTML('beforeend', tpl.innerHTML); }
      reindex(); preview();
    });
    f.addEventListener('input', preview); f.addEventListener('change', preview);
    reindex(); preview();
  }

  /* ---------- konfirmasi aksi ---------- */
  document.addEventListener('submit', (e) => { const m = e.target.dataset.confirm; if (m && !confirm(m)) e.preventDefault(); });

  /* ---------- selisih tutup shift ---------- */
  function initShiftDiff() {
    const i = $('#counted'); if (!i) return;
    const exp = +i.dataset.expected, out = $('#diff');
    const t = () => { if (i.value === '') return (out.innerHTML = ''); const d = +i.value - exp; out.innerHTML = d === 0 ? '<span class="tag ok">Pas, tidak ada selisih</span>' : `<span class="tag err">Selisih ${d > 0 ? '+' : ''}${rp(d)}</span>`; };
    i.addEventListener('input', t); t();
  }

  /* ---------- hitung mundur bayar ---------- */
  function initCountdown() {
    $$('[data-deadline]').forEach((el) => {
      const end = new Date(el.dataset.deadline).getTime();
      const tick = () => { const l = Math.max(0, end - Date.now()); el.textContent = Math.floor(l / 60000) + ':' + String(Math.floor(l / 1000) % 60).padStart(2, '0'); if (l === 0 && el.dataset.reload) setTimeout(() => location.reload(), 3000); else if (l > 0) setTimeout(tick, 1000); };
      tick();
    });
  }

  /* ---------- animasi gulir ---------- */
  function initReveal() {
    const main = $('main.wrap');
    if (!main || !('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const els = $$(':scope > section, :scope > .panel, .hero > *, .how > *, .prods > *, .cols2 > *, .panel', main)
      .filter((el, i, a) => a.indexOf(el) === i && !el.closest('[data-poll]') && !el.parentElement.closest('.rv-skip'));
    const io = new IntersectionObserver((ents) => ents.forEach((e) => {
      if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
    }), { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    els.forEach((el) => {
      const i = Array.from(el.parentElement.children).indexOf(el);
      el.style.setProperty('--d', Math.min(i, 6) * 0.08 + 's');
      el.classList.add('rv'); io.observe(el);
    });
  }

  renderGlasses(); initRacik(); $$('[data-res]').forEach(initRes); initShowWhen(); initPolling(); initChart(); initMenuForm(); initShiftDiff(); initCountdown(); initReveal();
})();
