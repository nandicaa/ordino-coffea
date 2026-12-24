/* Ordino Coffee: gelas racikan, menu & keranjang interaktif, ketersediaan reservasi, polling, grafik. Tanpa build step. */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const rp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* ---------- gelas racikan & makanan ---------- */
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
    if (kind === 'cake') return `<svg width="${w}" height="${h}" viewBox="0 0 120 90" aria-hidden="true"><ellipse cx="60" cy="80" rx="52" ry="6" fill="rgba(0,0,0,.3)"/><polygon points="18,42 98,26 104,42 18,42" fill="#F2E6D3" stroke="#F2ECE4" stroke-width="1.4"/><rect x="18" y="42" width="86" height="30" rx="3" fill="#5A3320" stroke="#F2ECE4" stroke-width="1.5"/><rect x="18" y="54" width="86" height="6" fill="#E0A56A"/><circle cx="84" cy="24" r="6" fill="#D95D4E" stroke="#F2ECE4" stroke-width="1.2"/></svg>`;
    if (kind === 'cookie') return `<svg width="${w}" height="${h}" viewBox="0 0 120 90" aria-hidden="true"><ellipse cx="60" cy="80" rx="46" ry="6" fill="rgba(0,0,0,.3)"/><circle cx="60" cy="48" r="28" fill="#C98A3D" stroke="#F2ECE4" stroke-width="1.6"/><circle cx="48" cy="40" r="4" fill="#3A2114"/><circle cx="68" cy="36" r="3.5" fill="#3A2114"/><circle cx="56" cy="56" r="4.2" fill="#3A2114"/><circle cx="74" cy="54" r="3.8" fill="#3A2114"/><circle cx="44" cy="54" r="3" fill="#3A2114"/></svg>`;
    if (kind === 'toast') return `<svg width="${w}" height="${h}" viewBox="0 0 120 90" aria-hidden="true"><ellipse cx="60" cy="80" rx="50" ry="6" fill="rgba(0,0,0,.3)"/><path d="M26 32 C 26 18, 94 18, 94 32 L 90 72 C 90 75, 87 76, 84 76 L 36 76 C 33 76, 30 75, 30 72 Z" fill="#D9A76A" stroke="#F2ECE4" stroke-width="1.6"/><path d="M34 36 C 34 26, 86 26, 86 36 L 83 68 L 37 68 Z" fill="#F2E1C4"/><rect x="48" y="44" width="24" height="14" rx="4" fill="#E0A56A" stroke="#C98A3D" stroke-width="1.2"/></svg>`;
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

  /* ---------- halaman menu: filter langsung, racik instan, keranjang tanpa reload ---------- */
  function initMenu() {
    const grid = $('#menu-grid');
    const racik = $('#racik');
    const backdrop = $('#racik-backdrop');
    if (!grid && !racik) return;

    // 1. Live filter kategori, pencarian & sortir harga/nama
    const qInput = $('#q');
    const qClear = $('#q-clear');
    const sortSel = $('#menu-sort');
    const emptyMsg = $('#menu-empty');
    const catBtns = $$('[data-cat-btn]');
    let activeCat = grid?.dataset.cat || 'Semua';

    const applySort = () => {
      if (!grid || !sortSel) return;
      const mode = sortSel.value;
      const cards = $$('.prod[data-id]', grid);
      cards.sort((a, b) => {
        if (mode === 'price-asc') return (+a.dataset.price || 0) - (+b.dataset.price || 0);
        if (mode === 'price-desc') return (+b.dataset.price || 0) - (+a.dataset.price || 0);
        if (mode === 'name-asc') return (a.dataset.name || '').localeCompare(b.dataset.name || '');
        return (+a.dataset.order || 0) - (+b.dataset.order || 0);
      });
      cards.forEach((c) => grid.appendChild(c));
    };

    const applyFilter = (syncUrl = true) => {
      if (!grid) return;
      const q = (qInput?.value || '').trim().toLowerCase();
      if (qClear) qClear.hidden = q === '';
      let visible = 0;
      $$('.prod[data-cat]', grid).forEach((card) => {
        const matchCat = activeCat === 'Semua' || card.dataset.cat === activeCat;
        const matchQ = q === '' || (card.dataset.name || '').includes(q) || (card.dataset.desc || '').includes(q);
        const show = matchCat && matchQ;
        card.hidden = !show;
        if (show) visible++;
      });
      if (emptyMsg) emptyMsg.hidden = visible > 0;
      catBtns.forEach((b) => {
        const on = b.dataset.catBtn === activeCat;
        b.setAttribute('aria-current', on ? 'true' : 'false');
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
      if (syncUrl && history.replaceState) {
        const u = new URL(location.href);
        if (activeCat === 'Semua') u.searchParams.delete('kategori'); else u.searchParams.set('kategori', activeCat);
        if (q === '') u.searchParams.delete('q'); else u.searchParams.set('q', qInput.value.trim());
        history.replaceState(null, '', u);
      }
    };

    if (qInput) {
      qInput.closest('form')?.addEventListener('submit', (e) => { e.preventDefault(); applyFilter(); });
      qInput.addEventListener('input', () => applyFilter());
    }
    if (qClear) qClear.addEventListener('click', () => { qInput.value = ''; applyFilter(); qInput.focus(); });
    if (sortSel) sortSel.addEventListener('change', applySort);
    catBtns.forEach((b) => b.addEventListener('click', (e) => {
      e.preventDefault();
      activeCat = b.dataset.catBtn;
      applyFilter();
    }));
    if (emptyMsg) {
      emptyMsg.querySelector('[data-reset-filter]')?.addEventListener('click', () => {
        activeCat = 'Semua';
        if (qInput) qInput.value = '';
        applyFilter();
      });
    }
    if (grid) applyFilter(false);

    // 2. Pengatur racikan instan + Kalkulator Kafein, Gula & Kalori Live
    const calcNutrition = (p, opts) => {
      const n = p.nutrition || { caffeine: 0, calories: 0, sugar: 0, bitter: 2, sweet: 2, creamy: 2 };
      if (p.food) return { caffeine: n.caffeine, calories: n.calories, sugar: n.sugar, bitter: n.bitter, sweet: n.sweet, creamy: n.creamy };
      const large = opts.Ukuran === 'Large';
      const gula = opts.Gula || 'Normal';
      const es = opts.Es || 'Normal';
      const baseSugar = Math.round(n.sugar * (large ? 1.2 : 1));
      const adjSugar = gula === 'Sedikit' ? Math.round(baseSugar * 0.5) : (gula === 'Tanpa' ? (n.creamy >= 4 ? Math.min(4, Math.round(baseSugar * 0.15)) : 0) : baseSugar);
      const savedSugar = Math.max(0, baseSugar - adjSugar);
      const iceBonus = (p.iced && n.creamy >= 3) ? (es === 'Tanpa' ? 28 : (es === 'Sedikit' ? 14 : 0)) : 0;
      return {
        caffeine: Math.round(n.caffeine * (large ? 1.35 : 1)),
        calories: Math.max(5, Math.round(n.calories * (large ? 1.3 : 1)) - savedSugar * 4 + iceBonus),
        sugar: adjSugar,
        bitter: n.bitter,
        sweet: gula === 'Tanpa' ? Math.max(1, n.sweet - 2) : (gula === 'Sedikit' ? Math.max(1, n.sweet - 1) : n.sweet),
        creamy: n.creamy,
      };
    };

    const renderNutrition = (p, opts) => {
      const box = $('#racik-nutrition', racik);
      if (!box) return;
      const nut = calcNutrition(p, opts);
      const pct = Math.min(100, Math.round((nut.caffeine / 400) * 100));
      const caffNote = nut.caffeine === 0 ? 'Bebas kafein' : (nut.caffeine <= 80 ? 'Ringan · ramah sore/malam' : (nut.caffeine <= 150 ? 'Sedang · pas untuk fokus' : 'Kuat · cocok untuk lembur'));
      const dots = (val) => Array.from({ length: 5 }, (_, i) => `<i class="${i < val ? 'on' : ''}"></i>`).join('');
      box.innerHTML = `<div class="nut-grid"><div class="nut-stat caff"><span>Kafein</span><b>${nut.caffeine} mg</b></div><div class="nut-stat"><span>Gula</span><b>${nut.sugar} g</b></div><div class="nut-stat"><span>Kalori</span><b>${nut.calories} kkal</b></div></div>`
        + `<div class="caff-meter"><div class="between small"><span class="mute">Batas kafein harian (400 mg)</span><b class="mono" style="color:${pct >= 45 ? 'var(--car)' : 'var(--ok)'}">${pct}%</b></div><div class="caff-bar"><i class="${pct >= 45 ? 'high' : ''}" style="width:${pct}%"></i></div><span class="mute" style="font-size:12px">${caffNote}</span></div>`
        + `<div class="taste-bars"><div class="tbar"><span>Pahit ${nut.bitter}/5</span><div class="dots">${dots(nut.bitter)}</div></div><div class="tbar"><span>Manis ${nut.sweet}/5</span><div class="dots">${dots(nut.sweet)}</div></div><div class="tbar"><span>Creamy ${nut.creamy}/5</span><div class="dots">${dots(nut.creamy)}</div></div></div>`;
    };

    let currentProduct = null;
    const updateRacik = () => {
      if (!racik || !currentProduct) return;
      const p = currentProduct, opts = {}; let price = p.price;
      (p.groups || []).forEach((g) => {
        const c = racik.querySelector(`input[name="options[${CSS.escape(g.name)}]"]:checked`);
        if (c) {
          opts[g.name] = c.value;
          const o = g.options.find((x) => x.name === c.value);
          if (o) price += +o.extra;
        }
      });
      const gBox = $('#racik-glass', racik);
      if (gBox) {
        gBox.style.minHeight = p.food ? '90px' : '190px';
        const sim = Object.assign({}, p, { image: null });
        gBox.innerHTML = glass(sim, { opts, w: 120, h: 160, grow: true });
      }
      const lBox = $('#racik-legend', racik);
      if (lBox) lBox.innerHTML = legend(Object.assign({}, p, { image: null }), opts);
      const thumb = $('#racik-thumb', racik);
      if (thumb) {
        if (p.image) { thumb.src = p.image; thumb.alt = p.name; thumb.hidden = false; }
        else { thumb.hidden = true; }
      }
      renderNutrition(p, opts);
      const pr = $('#racik-price', racik);
      if (pr) pr.textContent = rp(price);
    };

    const closeRacik = () => {
      if (!racik) return;
      racik.hidden = true;
      racik.classList.remove('sheet-open');
      if (backdrop) backdrop.classList.remove('open');
      $$('.prod.sel').forEach((c) => c.classList.remove('sel'));
      if (history.replaceState) {
        const u = new URL(location.href);
        u.searchParams.delete('pilih');
        history.replaceState(null, '', u);
      }
    };

    const openRacik = (p, autoSheet = true, presetOpts = null) => {
      if (!racik || !p) return;
      currentProduct = p;
      racik.hidden = false;
      racik.setAttribute('aria-label', 'Atur racikan ' + p.name);
      const pid = $('input[name="product_id"]', racik);
      if (pid) pid.value = p.id;
      const title = $('#racik-title', racik);
      if (title) title.textContent = p.name;
      const notes = $('#notes', racik);
      if (notes) notes.value = '';
      const groupsEl = $('#racik-groups', racik);
      if (groupsEl) {
        if (p.groups && p.groups.length) {
          groupsEl.innerHTML = p.groups.map((g) => {
            const want = presetOpts && presetOpts[g.name];
            const hasWant = want && g.options.some((x) => x.name === want);
            return `<fieldset class="field" style="border:0;padding:0;margin:0 0 14px"><legend style="font-weight:600;font-size:14px;margin-bottom:6px;color:#E7DDD1">${esc(g.name)}</legend><div class="seg">${g.options.map((o, i) => `<label><input type="radio" name="options[${esc(g.name)}]" value="${esc(o.name)}"${(hasWant ? o.name === want : i === 0) ? ' checked' : ''}>${esc(o.name)}${o.extra ? ', +' + rp(o.extra) : ''}</label>`).join('')}</div></fieldset>`;
          }).join('');
        } else {
          groupsEl.innerHTML = '<p class="mute small" style="margin-bottom:14px">Menu ini tidak punya varian.</p>';
        }
      }
      $$('.prod').forEach((c) => c.classList.toggle('sel', +c.dataset.id === +p.id));
      updateRacik();
      if (autoSheet && window.innerWidth <= 900) {
        racik.classList.add('sheet-open');
        if (backdrop) backdrop.classList.add('open');
      } else if (autoSheet) {
        racik.classList.remove('sheet-open');
        if (backdrop) backdrop.classList.remove('open');
        if (presetOpts) racik.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
    };

    // 2b. Coffee Mood Matcher (Weighted Scoring API)
    const matcher = $('#mood-matcher');
    if (matcher && grid) {
      const mOut = $('#mood-results', matcher);
      const url = matcher.dataset.url;
      let activeMood = '';
      const loadMatch = async () => {
        if (!activeMood || !mOut) return;
        const caff = ($('[name="m_caff"]:checked', matcher) || {}).value || 'bebas';
        mOut.hidden = false;
        mOut.innerHTML = '<p class="mute small" style="padding:12px 0">Menghitung kecocokan rasa &amp; nutrisi...</p>';
        try {
          const u = new URL(url, location.href);
          u.search = new URLSearchParams({ mood: activeMood, caffeine: caff });
          const r = await fetch(u, { headers: { Accept: 'application/json' } });
          const d = await r.json();
          const list = d.results || [];
          if (!list.length) {
            mOut.innerHTML = '<p class="mute small" style="padding:12px 0">Belum ada menu tersedia untuk filter ini.</p>';
            return;
          }
          mOut.innerHTML = '<div class="match-grid">' + list.map((item, idx) => `<article class="mcard">`
            + `<div class="mcard-top">${item.image ? `<img class="mcard-img" src="${esc(item.image)}" alt="${esc(item.name)}">` : ''}`
            + `<div style="flex:1"><div class="between" style="gap:6px"><span class="match-pct">${idx === 0 ? '★ ' : ''}${item.match_pct}% Cocok</span><span class="price small">${rp(item.price)}</span></div><h3 style="margin-top:4px;font-size:17px">${esc(item.name)}</h3><span class="mute" style="font-size:12.5px">${esc(item.suggested_text || item.category)}</span></div></div>`
            + `<p class="mute small" style="line-height:1.45">${esc(item.reason)}</p>`
            + `<div class="row" style="gap:6px;font-size:12px"><span class="tag car">${item.nutrition.caffeine} mg kafein</span><span class="tag mu">${item.nutrition.sugar}g gula</span><span class="tag mu">${item.nutrition.calories} kkal</span></div>`
            + `<button type="button" class="${idx === 0 ? 'btn' : 'ghost'} sm wide" data-apply-match="${item.id}" data-opts="${esc(JSON.stringify(item.suggested_options || {}))}">Langsung racik ini &rarr;</button>`
            + `</article>`).join('') + '</div>';
        } catch (err) {
          mOut.innerHTML = '<p class="err">Gagal memuat rekomendasi. Coba lagi.</p>';
        }
      };
      matcher.addEventListener('click', (e) => {
        const mb = e.target.closest('[data-mood]');
        if (mb) {
          activeMood = mb.dataset.mood;
          $$('[data-mood]', matcher).forEach((b) => b.setAttribute('aria-pressed', b === mb ? 'true' : 'false'));
          loadMatch();
          return;
        }
        const ap = e.target.closest('[data-apply-match]');
        if (ap) {
          const card = $(`.prod[data-id="${ap.dataset.applyMatch}"]`, grid);
          if (card && card.dataset.product) {
            try {
              const p = JSON.parse(card.dataset.product);
              const preset = JSON.parse(ap.dataset.opts || '{}');
              openRacik(p, true, preset);
              toast('Racikan ' + p.name + (ap.closest('.wx-auto') ? ' diterapkan sesuai cuaca!' : ' diterapkan sesuai mood!'));
            } catch (err) { }
          }
        }
      });
      matcher.addEventListener('change', (e) => { if (e.target.matches('input[name="m_caff"]') && activeMood) loadMatch(); });
      if (location.hash === '#cuaca') { const wb = $('#cuaca', matcher); if (wb) wb.scrollIntoView({ block: 'start' }); }
    }

    if (racik) {
      racik.addEventListener('change', updateRacik);
      $('#racik-close', racik)?.addEventListener('click', (e) => { e.preventDefault(); closeRacik(); });
      if (backdrop) backdrop.addEventListener('click', closeRacik);
      document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && racik.classList.contains('sheet-open')) closeRacik(); });
      if (!racik.hidden && racik.dataset.product) {
        try {
          currentProduct = JSON.parse(racik.dataset.product);
          updateRacik();
        } catch (e) { }
      }
    }

    if (grid) {
      grid.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-pick]');
        if (!btn) return;
        const card = btn.closest('.prod');
        if (!card || !card.dataset.product) return;
        e.preventDefault();
        try {
          const p = JSON.parse(card.dataset.product);
          openRacik(p, true);
          if (history.replaceState) {
            const u = new URL(location.href);
            u.searchParams.set('pilih', p.id);
            history.replaceState(null, '', u);
          }
        } catch (err) { location.href = btn.href; }
      });
    }

    // 3. AJAX submit untuk racik & keranjang agar tidak reload penuh
    document.addEventListener('submit', async (e) => {
      const form = e.target.closest('form[data-cart-ajax]');
      if (!form) return;
      e.preventDefault();
      const btn = form.querySelector('button[type="submit"], button:not([type])');
      if (btn) btn.disabled = true;
      try {
        const res = await fetch(form.action, {
          method: 'POST',
          body: new FormData(form),
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          redirect: 'follow',
        });
        if (res.redirected && !res.url.includes('/menu')) {
          location.href = res.url;
          return;
        }
        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const newCart = doc.querySelector('#keranjang');
        const curCart = $('#keranjang');
        if (newCart && curCart) curCart.innerHTML = newCart.innerHTML;
        const newBadge = doc.querySelector('.cartbtn .badge');
        const curBadge = $('.cartbtn .badge');
        if (newBadge && curBadge) curBadge.textContent = newBadge.textContent;
        const newMbar = doc.querySelector('.mbar');
        const curMbar = $('.mbar');
        if (newMbar && curMbar) curMbar.replaceWith(newMbar);
        else if (newMbar && !curMbar) $('main.wrap')?.appendChild(newMbar);
        else if (!newMbar && curMbar) curMbar.remove();
        const fl = doc.querySelector('.flash-text');
        if (fl && fl.textContent.trim()) toast(fl.textContent.trim());
        if (form.id === 'racik' && racik.classList.contains('sheet-open')) closeRacik();
      } catch (err) {
        form.removeAttribute('data-cart-ajax');
        form.submit();
      } finally {
        if (btn) btn.disabled = false;
      }
    });

    // Klik tombol Keranjang di header saat sudah di /menu -> gulir halus ke #keranjang
    $('.cartbtn')?.addEventListener('click', (e) => {
      const k = $('#keranjang');
      if (!k) return;
      e.preventDefault();
      if (racik?.classList.contains('sheet-open')) closeRacik();
      k.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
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
      const s = e.target.closest('[data-step]'); if (s) { party.value = Math.max(1, Math.min(100, +party.value + +s.dataset.step)); q('party-label').textContent = party.value; load(); }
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
    const pay = $('#pay-btn'); if (pay) {
      const t = () => {
        const base = +pay.dataset.total || 0, v = $('input[name=voucher_id]:checked'), disc = Math.min(base, v ? +v.dataset.discount || 0 : 0), tot = base - disc;
        const row = $('[data-discount-row]'); if (row) { row.hidden = disc <= 0; $('[data-discount-text]').textContent = '- ' + rp(disc); }
        const tt = $('[data-total-text]'); if (tt) tt.textContent = rp(tot);
        const hint = $('[data-stamp-hint]'); if (hint) { const min = +hint.dataset.min; $('[data-stamp-text]', hint).textContent = tot >= min ? 'Pesanan ini dapat 1 stempel setelah selesai.' : 'Tambah ' + rp(min - tot) + ' lagi untuk dapat 1 stempel.'; hint.classList.toggle('ok', tot >= min); }
        const c = $('input[name=pay]:checked');
        pay.textContent = tot === 0 ? 'Pesan, lunas dengan voucher' : (c && c.value === 'cashier' ? 'Pesan, bayar ' + rp(tot) + ' di kasir' : 'Bayar ' + rp(tot));
      };
      document.addEventListener('change', t); t();
    }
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
  function toast(msg) { const t = $('#toast'); if (!t) return; t.innerHTML = `<div class="toast">${esc(msg)}</div>`; clearTimeout(t._tm); t._tm = setTimeout(() => (t.innerHTML = ''), 3800); }

  /* ---------- grafik penjualan interaktif ---------- */
  function initChart() {
    const s = $('#chart'); if (!s) return;
    const days = JSON.parse(s.dataset.points), n = days.length;
    const wrap = s.parentElement;
    let tip = wrap.querySelector('.chart-tip');
    if (!tip) {
      tip = document.createElement('div');
      tip.className = 'chart-tip';
      tip.hidden = true;
      wrap.appendChild(tip);
    }
    let drawn = false;
    const draw = () => {
      const W = s.clientWidth, H = s.clientHeight; if (!W) return;
      const L = W < 520 ? 14 : 64, R = 16, T = 18, B = 32, max = Math.max(1, ...days.map((d) => d.value)) * 1.12;
      const x = (i) => L + (W - L - R) * (n === 1 ? 0.5 : i / (n - 1)), y = (v) => T + (H - T - B) * (1 - v / max);
      const baseY = H - B;
      const pts = days.map((d, i) => [x(i), y(d.value)]);
      const linePts = pts.map((p) => p[0].toFixed(1) + ',' + p[1].toFixed(1)).join(' ');
      const areaPath = pts.length ? `M ${pts[0][0].toFixed(1)},${baseY} L ${pts.map((p) => p[0].toFixed(1) + ',' + p[1].toFixed(1)).join(' L ')} L ${pts[pts.length - 1][0].toFixed(1)},${baseY} Z` : '';
      const ticks = W < 520 ? '' : [0, 0.5, 1].map((f) => { const v = max / 1.12 * f; return `<line x1="${L}" x2="${W - R}" y1="${y(v)}" y2="${y(v)}" stroke="rgba(242,236,228,.12)"/><text x="${L - 8}" y="${y(v) + 4}" fill="#C9BFB3" font-size="12" text-anchor="end" font-family="JetBrains Mono">${Math.round(v / 1000)}rb</text>`; }).join('');
      const step = n > 7 ? Math.ceil(n / (W < 520 ? 4 : 8)) : 1;
      const labels = days.map((d, i) => (i % step === 0 || i === n - 1) ? `<text x="${x(i)}" y="${H - 8}" fill="#C9BFB3" font-size="12" text-anchor="${i === n - 1 ? 'end' : 'middle'}">${esc(d.label)}</text>` : '').join('');
      const dots = days.map((d, i) => `<g data-pt="${i}" style="cursor:pointer"><circle cx="${x(i)}" cy="${y(d.value)}" r="14" fill="transparent"/><circle class="pt-dot" cx="${x(i)}" cy="${y(d.value)}" r="${n > 7 ? 3 : 4.5}" fill="#F2ECE4" stroke="#241E1A" stroke-width="1.5"/></g>`).join('');
      s.innerHTML = `<defs><linearGradient id="ordArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#E0A56A" stop-opacity=".34"/><stop offset="100%" stop-color="#E0A56A" stop-opacity="0"/></linearGradient></defs>${ticks}<path d="${areaPath}" fill="url(#ordArea)"/><polyline points="${linePts}" fill="none" stroke="#E0A56A" stroke-width="2.5" stroke-linejoin="round" pathLength="1" style="stroke-dasharray:1;stroke-dashoffset:${drawn ? 0 : 1};transition:stroke-dashoffset 1s ease"/>${dots}${labels}`;
      if (!drawn) requestAnimationFrame(() => { const p = s.querySelector('polyline'); if (p) p.style.strokeDashoffset = 0; drawn = true; });

      const showTip = (i) => {
        const d = days[i]; if (!d) return;
        const px = x(i), py = y(d.value);
        tip.innerHTML = `<span class="mute">${esc(d.date)}</span><b>${rp(d.value)}</b>`;
        tip.style.left = Math.max(58, Math.min(W - 58, px)) + 'px';
        tip.style.top = Math.max(46, py) + 'px';
        tip.hidden = false;
        $$('.pt-dot', s).forEach((c, idx) => c.setAttribute('fill', idx === i ? '#E0A56A' : '#F2ECE4'));
      };
      s.onpointermove = (e) => {
        const g = e.target.closest('[data-pt]');
        if (g) showTip(+g.dataset.pt);
      };
      s.onclick = (e) => {
        const g = e.target.closest('[data-pt]');
        if (g) showTip(+g.dataset.pt);
      };
      s.onpointerleave = () => { tip.hidden = true; $$('.pt-dot', s).forEach((c) => c.setAttribute('fill', '#F2ECE4')); };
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

  /* ---------- navigasi mobile & drawer staf ---------- */
  function initNavDrawers() {
    const navBtn = $('[data-nav-toggle]');
    const nav = $('.top .nav');
    if (navBtn && nav) {
      navBtn.addEventListener('click', () => {
        const open = nav.classList.toggle('open');
        navBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }
    const sideBtn = $('[data-side-toggle]');
    const side = $('.side');
    const back = $('.side-backdrop');
    if (sideBtn && side) {
      const setOpen = (open) => {
        side.classList.toggle('open', open);
        if (back) back.classList.toggle('open', open);
        sideBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      };
      sideBtn.addEventListener('click', () => setOpen(!side.classList.contains('open')));
      if (back) back.addEventListener('click', () => setOpen(false));
      document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && side.classList.contains('open')) setOpen(false); });
    }
  }

  /* ---------- tutup flash notifikasi ---------- */
  function initFlash() {
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-dismiss]');
      if (btn) btn.closest('.flash')?.remove();
    });
  }

  /* ---------- tombol tampil/sembunyikan kata sandi ---------- */
  function initPasswordToggles() {
    const eye = '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
    const eyeOff = '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.7 5.1A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a18.5 18.5 0 0 1-3.2 4.3M6.6 6.6A18.2 18.2 0 0 0 2 12s3.5 7 10 7a10.4 10.4 0 0 0 5.4-1.5"/><line x1="2" y1="2" x2="22" y2="22"/></svg>';
    $$('input[type="password"]').forEach((input) => {
      if (input.closest('.pw-wrap')) return;
      const wrap = document.createElement('div');
      wrap.className = 'pw-wrap';
      input.parentNode.insertBefore(wrap, input);
      wrap.appendChild(input);
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'pw-toggle';
      btn.setAttribute('aria-label', 'Tampilkan kata sandi');
      btn.innerHTML = eye;
      btn.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.innerHTML = show ? eyeOff : eye;
        btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
      });
      wrap.appendChild(btn);
    });
  }

  /* ---------- pastikan form login selalu kosong (cegah autofill browser) ---------- */
  function initBlankAuth() {
    const f = $('[data-blank-auth]');
    if (!f) return;
    const inputs = $$('[data-unlock-input]', f);
    inputs.forEach((inp) => {
      inp.value = '';
      const unlock = () => inp.removeAttribute('readonly');
      inp.addEventListener('focus', unlock, { once: true });
      inp.addEventListener('pointerdown', unlock, { once: true });
      inp.addEventListener('keydown', unlock, { once: true });
    });
    setTimeout(() => { inputs.forEach((inp) => { if (document.activeElement !== inp && inp.hasAttribute('readonly')) inp.value = ''; }); }, 150);
  }

  /* ---------- tombol kembali ke atas ---------- */
  function initBackToTop() {
    const btn = $('#btt');
    if (!btn) return;
    const sync = () => { btn.hidden = window.scrollY < 320; };
    window.addEventListener('scroll', sync, { passive: true });
    btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    sync();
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

  /* ---------- estimasi waktu pesanan (animasi koki) ---------- */
  function initEta() {
    $$('[data-eta]').forEach((el) => {
      const end = new Date(el.dataset.eta).getTime(), start = new Date(el.dataset.etaStart || el.dataset.eta).getTime();
      const left = $('.eta-left', el), bar = $('.eta-bar span', el), total = Math.max(60000, end - start);
      const tick = () => {
        const now = Date.now(), ms = end - now;
        if (left) left.textContent = ms > 60000 ? '± ' + Math.ceil(ms / 60000) + ' menit lagi' : (ms > 0 ? 'Kurang dari 1 menit lagi' : 'Sebentar lagi, sedang disiapkan');
        if (bar) bar.style.width = Math.min(96, Math.max(6, ((now - start) / total) * 100)) + '%';
      };
      tick(); setInterval(tick, 1000);
    });
  }

  /* ---------- animasi gulir ---------- */
  function initReveal() {
    const main = $('main.wrap');
    if (!main || !('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const els = $$(':scope > section, :scope > .panel, .hero > *, .how > *, .prods > *, .cols2 > *, .panel', main)
      .filter((el, i, a) => a.indexOf(el) === i && !el.closest('[data-poll]') && !el.closest('#racik') && !el.parentElement.closest('.rv-skip'));
    const io = new IntersectionObserver((ents) => ents.forEach((e) => {
      if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
    }), { threshold: 0.08, rootMargin: '0px 0px -20px 0px' });
    els.forEach((el) => {
      const i = Array.from(el.parentElement.children).indexOf(el);
      el.style.setProperty('--d', Math.min(i, 6) * 0.06 + 's');
      el.classList.add('rv'); io.observe(el);
    });
  }

  /* ---------- pratinjau foto profil ---------- */
  function initAvatarUpload() {
    $$('[data-av-upload]').forEach((wrap) => {
      const inp = $('[data-av-input]', wrap);
      const prev = $('[data-av-preview]', wrap);
      if (!inp || !prev) return;
      inp.addEventListener('change', () => {
        const file = inp.files && inp.files[0];
        if (!file || !file.type.startsWith('image/')) return;
        const url = URL.createObjectURL(file);
        prev.innerHTML = `<img src="${url}" alt="Pratinjau foto profil">`;
      });
    });
  }

  /* ---------- interaksi 3D tilt kuat + scroll progress bar ---------- */
  function init3DTilt() {
    // Scroll progress bar di bagian paling atas
    if (!document.querySelector('.scroll-progress')) {
      const bar = document.createElement('div');
      bar.className = 'scroll-progress';
      document.body.appendChild(bar);
      const upd = () => {
        const h = document.documentElement.scrollHeight - window.innerHeight;
        bar.style.width = h > 0 ? Math.min(100, (window.scrollY / h) * 100) + '%' : '0%';
      };
      window.addEventListener('scroll', upd, { passive: true });
      upd();
    }

    if (!matchMedia('(hover: hover) and (pointer: fine)').matches || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const items = $$('.hero-card, .prod, .pillar, .how > div');
    items.forEach((el) => {
      const isHero = el.classList.contains('hero-card');
      const max = isHero ? 14 : 9;
      let raf = 0;
      el.addEventListener('pointermove', (e) => {
        if (el.classList.contains('out')) return;
        const r = el.getBoundingClientRect();
        const px = (e.clientX - r.left) / r.width;
        const py = (e.clientY - r.top) / r.height;
        if (raf) cancelAnimationFrame(raf);
        raf = requestAnimationFrame(() => {
          const rx = (0.5 - py) * max * 2;
          const ry = (px - 0.5) * max * 2;
          el.style.setProperty('--mx', (px * 100).toFixed(1) + '%');
          el.style.setProperty('--my', (py * 100).toFixed(1) + '%');
          el.style.transform = `perspective(1000px) rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg) translateY(-10px) scale(${isHero ? 1.035 : 1.03})`;
        });
      });
      el.addEventListener('pointerleave', () => {
        if (raf) cancelAnimationFrame(raf);
        el.style.transform = '';
      });
    });
  }

  /* ---------- paralaks mouse lembut pada Globe Editorial ---------- */
  function initEditorialParallax() {
    const stage = $('.ed-stage');
    if (!stage || !matchMedia('(hover: hover) and (pointer: fine)').matches || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const globe = $('.ed-globe', stage);
    const callouts = $$('.ed-callout', stage);
    let raf = 0;
    stage.addEventListener('pointermove', (e) => {
      const r = stage.getBoundingClientRect();
      const dx = (e.clientX - r.left) / r.width - 0.5;
      const dy = (e.clientY - r.top) / r.height - 0.5;
      if (raf) cancelAnimationFrame(raf);
      raf = requestAnimationFrame(() => {
        if (globe) globe.style.transform = `translate(calc(-50% + ${(dx * -26).toFixed(1)}px), calc(-50% + ${(dy * -22).toFixed(1)}px))`;
        callouts.forEach((c, i) => {
          const depth = (i % 2 === 0 ? 1 : -1) * 14;
          c.style.marginLeft = (dx * depth).toFixed(1) + 'px';
          c.style.marginTop = (dy * depth * 0.7).toFixed(1) + 'px';
        });
      });
    });
    stage.addEventListener('pointerleave', () => {
      if (raf) cancelAnimationFrame(raf);
      if (globe) globe.style.transform = '';
      callouts.forEach((c) => { c.style.marginLeft = ''; c.style.marginTop = ''; });
    });
  }

  renderGlasses(); initMenu(); $$('[data-res]').forEach(initRes); initShowWhen(); initPolling(); initChart(); initMenuForm(); initNavDrawers(); initFlash(); initPasswordToggles(); initBlankAuth(); initBackToTop(); initShiftDiff(); initCountdown(); initEta(); initReveal(); initAvatarUpload(); init3DTilt(); initEditorialParallax();
})();
