/* =====================================================================
   IGHT Webshop – Frontend-JavaScript (ohne Abhängigkeiten)
   Wichtig: JavaScript verbessert nur die Bedienung. Alle Prüfungen (Menge, Preis, Bestand,
   Berechtigung) passieren zusätzlich serverseitig in PHP (A07, A19, A35).
   ===================================================================== */
(() => {
  'use strict';

  const BASE = document.body.dataset.base || '';
  const LOGGED_IN = document.body.dataset.loggedIn === '1';
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

  // ------------------------------------------------------------------ Hilfsfunktionen
  async function api(path, { method = 'GET', data = null, timeout = 10000 } = {}) {
    const ctrl = new AbortController();
    const timer = setTimeout(() => ctrl.abort(), timeout);
    const opts = { method, headers: { Accept: 'application/json', 'X-CSRF-Token': CSRF }, credentials: 'same-origin', signal: ctrl.signal };
    if (data) {
      opts.body = data instanceof FormData ? data : new URLSearchParams(data);
    }
    try {
      const res = await fetch(BASE + path, opts);
      const json = await res.json().catch(() => ({ ok: false, error: 'Unerwartete Antwort vom Server.' }));
      if (res.status === 401 && json.login) {
        window.location.href = json.login + '?next=' + encodeURIComponent(location.pathname + location.search);
      }
      return json;
    } catch (e) {
      return { ok: false, error: 'Keine Verbindung zum Server. Bitte erneut versuchen.' };
    } finally {
      clearTimeout(timer);
    }
  }

  let toastTimer;
  function toast(msg, isError = false) {
    const el = $('.toast');
    if (!el) return;
    el.textContent = msg;
    el.classList.toggle('is-error', isError);
    el.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { el.hidden = true; }, 3500);
  }

  function el(tag, attrs = {}, ...children) {
    const node = document.createElement(tag);
    Object.entries(attrs).forEach(([k, v]) => {
      if (k === 'class') node.className = v;
      else if (k === 'text') node.textContent = v;
      else node.setAttribute(k, v);
    });
    children.forEach((c) => c && node.append(c));
    return node;
  }

  // Warenkorb-Badge ohne Neuladen aktualisieren (A16)
  function updateBadge(count) {
    $$('[data-cart-count]').forEach((b) => {
      b.textContent = count;
      b.classList.toggle('is-empty', !count);
      b.classList.remove('is-bump'); void b.offsetWidth; b.classList.add('is-bump');
    });
    $$('[data-cart-link]').forEach((a) => a.setAttribute('aria-label', `Warenkorb, ${count} Artikel`));
    const t = $('[data-cart-count-text]');
    if (t) t.textContent = `(${count})`;
  }

  // ------------------------------------------------------------------ Warenkorb-Drawer
  const drawer = $('#cart-drawer');
  const backdrop = $('.drawer-backdrop');
  let lastFocus = null;

  function renderDrawer(p) {
    const body = $('[data-drawer-body]');
    if (!body) return;
    body.textContent = '';
    if (!p.lines || !p.lines.length) {
      body.append(el('p', { class: 'muted', text: 'Dein Warenkorb ist leer.' }));
    } else {
      p.lines.forEach((l) => {
        const info = el('div', {},
          el('a', { href: l.url, text: l.name }),
          el('div', { class: 'muted small', text: (l.show_label ? l.label + ' · ' : '') + l.quantity + ' × ' + l.unit }),
          l.discount_percent ? el('div', { class: 'small', text: `−${l.discount_percent} % Mengenrabatt` }) : null);
        body.append(el('div', { class: 'drawer-item' },
          el('img', { src: l.image, alt: '' }), info, el('strong', { text: l.final })));
      });
    }
    const sub = $('[data-drawer-subtotal]');
    if (sub) sub.textContent = p.subtotal || '–';
    updateBadge(p.count || 0);
  }

  function openDrawer(payload) {
    if (!drawer) return;
    if (payload) renderDrawer(payload);
    else api('/api/cart.php').then((p) => p.ok && renderDrawer(p));
    lastFocus = document.activeElement;
    drawer.classList.add('is-open');
    drawer.setAttribute('aria-hidden', 'false');
    backdrop.hidden = false;
    drawer.focus();
  }
  function closeDrawer() {
    if (!drawer || !drawer.classList.contains('is-open')) return;
    drawer.classList.remove('is-open');
    drawer.setAttribute('aria-hidden', 'true');
    backdrop.hidden = true;
    lastFocus?.focus();
  }
  $$('[data-drawer-close]').forEach((b) => b.addEventListener('click', closeDrawer));
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') { closeDrawer(); closeSearch(); closeMenu(); }
  });
  // Klick auf das Warenkorb-Icon öffnet den Drawer (außer auf der Warenkorbseite)
  $$('[data-cart-link]').forEach((a) => a.addEventListener('click', (e) => {
    if (!LOGGED_IN || $('[data-cart-page]') || e.metaKey || e.ctrlKey) return;
    e.preventDefault();
    openDrawer();
  }));

  // ------------------------------------------------------------------ Header: Suche & Mobile-Menü
  const searchBtn = $('.search-toggle');
  const searchBox = $('#search-overlay');
  function closeSearch() { if (searchBox && !searchBox.hidden) { searchBox.hidden = true; searchBtn.setAttribute('aria-expanded', 'false'); } }
  searchBtn?.addEventListener('click', () => {
    const open = searchBox.hidden;
    searchBox.hidden = !open;
    searchBtn.setAttribute('aria-expanded', String(open));
    if (open) $('#search-q')?.focus();
  });
  const menuBtn = $('.menu-toggle');
  const mobileNav = $('#mobile-nav');
  function closeMenu() { if (mobileNav && !mobileNav.hidden) { mobileNav.hidden = true; menuBtn.setAttribute('aria-expanded', 'false'); backdrop.hidden = !drawer?.classList.contains('is-open'); } }
  menuBtn?.addEventListener('click', () => {
    const open = mobileNav.hidden;
    mobileNav.hidden = !open;
    menuBtn.setAttribute('aria-expanded', String(open));
    backdrop.hidden = !open;
    if (open) mobileNav.querySelector('a')?.focus();
  });
  backdrop?.addEventListener('click', closeMenu);

  // ------------------------------------------------------------------ Hero-Slider
  const slides = $$('.hero__slide');
  const dots = $$('.hero__dot');
  let current = 0;
  let paused = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  function show(i) {
    current = (i + slides.length) % slides.length;
    slides.forEach((s, idx) => s.classList.toggle('is-active', idx === current));
    dots.forEach((d, idx) => { d.classList.toggle('is-active', idx === current); d.toggleAttribute('aria-current', idx === current); });
  }
  dots.forEach((d) => d.addEventListener('click', () => show(Number(d.dataset.slide))));
  const pauseBtn = $('[data-hero-pause]');
  pauseBtn?.addEventListener('click', () => {
    paused = !paused;
    pauseBtn.textContent = paused ? '▶' : '❚❚';
    pauseBtn.setAttribute('aria-label', paused ? 'Automatischen Wechsel starten' : 'Automatischen Wechsel pausieren');
  });
  if (slides.length > 1) setInterval(() => { if (!paused && !document.hidden) show(current + 1); }, 6000);

  // ------------------------------------------------------------------ Produkt-Karussells mit "1 / n"-Pager
  $$('.carousel').forEach((c) => {
    const pager = $(`[data-pager-for="${c.id}"]`);
    const update = () => {
      if (!pager) return;
      const pages = Math.max(1, Math.round(c.scrollWidth / c.clientWidth));
      const page = Math.min(pages, Math.round(c.scrollLeft / c.clientWidth) + 1);
      pager.textContent = `${page} / ${pages}`;
    };
    c.addEventListener('scroll', () => requestAnimationFrame(update), { passive: true });
    window.addEventListener('resize', update);
    update();
  });
  $$('[data-scroll]').forEach((b) => b.addEventListener('click', () => {
    const c = document.getElementById(b.dataset.scroll);
    c?.scrollBy({ left: c.clientWidth * Number(b.dataset.dir), behavior: 'smooth' });
  }));

  // ------------------------------------------------------------------ Produktseite: Variante & Menge
  const buyForm = $('[data-add-to-cart]');
  if (buyForm) {
    const qtyInput = $('[data-qty-input]', buyForm);
    const errorBox = $('[data-form-error]', buyForm);
    const showError = (msg) => { if (errorBox) { errorBox.textContent = msg; errorBox.hidden = !msg; } qtyInput?.classList.toggle('is-invalid', !!msg); };

    $$('input[name="variant_id"]', buyForm).forEach((r) => r.addEventListener('change', () => {
      $('[data-variant-price]').textContent = r.dataset.price;
      $('[data-variant-sku]').textContent = r.dataset.sku;
      $('[data-variant-label]').textContent = r.dataset.label;
      $('[data-availability-text]').textContent = r.dataset.availability;
      const stock = Number(r.dataset.stock);
      const av = $('[data-availability]');
      av.classList.toggle('is-low', stock > 0 && stock <= 5);
      av.classList.toggle('is-out', stock === 0);
      if (qtyInput) {
        qtyInput.max = String(Math.min(99, stock));
        if (Number(qtyInput.value) > stock) qtyInput.value = String(Math.max(1, stock));
      }
      showError('');
    }));

    $$('[data-qty-step]', buyForm).forEach((b) => b.addEventListener('click', () => {
      const max = Number(qtyInput.max) || 99;
      const v = Math.min(max, Math.max(1, (parseInt(qtyInput.value, 10) || 1) + Number(b.dataset.qtyStep)));
      qtyInput.value = String(v);
      showError('');
    }));

    buyForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      // Frontend-Validierung (zusätzlich prüft PHP)
      const raw = qtyInput.value.trim();
      const max = Number(qtyInput.max) || 99;
      if (!/^\d+$/.test(raw) || Number(raw) < 1 || Number(raw) > 99) {
        showError('Bitte eine ganze Zahl von 1 bis 99 eingeben.'); qtyInput.focus(); return;
      }
      if (Number(raw) > max) {
        showError(`Nur noch ${max} Stück verfügbar.`); qtyInput.focus(); return;
      }
      const btn = $('[data-submit]', buyForm);
      btn?.classList.add('is-loading'); btn && (btn.disabled = true);
      const res = await api('/api/cart.php', { method: 'POST', data: new FormData(buyForm) });
      btn?.classList.remove('is-loading'); btn && (btn.disabled = false);
      if (res.ok) {
        showError('');
        openDrawer(res);
        toast(res.message || 'Hinzugefügt.');
      } else {
        showError(res.error || 'Konnte nicht hinzugefügt werden.');
        if (typeof res.count === 'number') updateBadge(res.count);
      }
    });
  }

  // ------------------------------------------------------------------ Warenkorbseite: Mengen live ändern
  const cartPage = $('[data-cart-page]');
  if (cartPage) {
    const cartError = $('[data-cart-error]', cartPage);
    const applyPayload = (p) => {
      updateBadge(p.count || 0);
      if (!p.lines?.length) { window.location.reload(); return; }
      p.lines.forEach((l) => {
        const row = $(`[data-line="${l.variant_id}"]`, cartPage);
        if (!row) return;
        $('[data-f="line_total"]', row).textContent = l.line_total;
        $('[data-f="discount"]', row).textContent = l.discount_percent ? `${l.discount_percent} % (−${l.discount})` : '–';
        $('[data-f="final"]', row).innerHTML = '';
        $('[data-f="final"]', row).append(el('strong', { text: l.final }));
        const input = $('.qty-input', row);
        if (input && document.activeElement !== input) input.value = l.quantity;
        row.classList.toggle('is-problem', !l.orderable);
      });
      $$('[data-line]', cartPage).forEach((row) => {
        if (!p.lines.some((l) => String(l.variant_id) === row.dataset.line)) row.remove();
      });
      $('[data-sum="goods"]').textContent = p.goods;
      $('[data-sum="item_discount"]').textContent = '−' + p.item_discount;
      $('[data-sum="subtotal"]').textContent = p.subtotal;
      const issues = $('[data-cart-issues]');
      if (issues) {
        issues.textContent = '';
        (p.issues || []).forEach((i) => issues.append(el('p', { text: i })));
        issues.hidden = !(p.issues || []).length;
      }
    };
    const send = async (form) => {
      const res = await api('/api/cart.php', { method: 'POST', data: new FormData(form) });
      cartError.hidden = !!res.ok;
      cartError.textContent = res.ok ? '' : (res.error || 'Fehler');
      applyPayload(res);
      if (res.ok) toast(res.message || 'Aktualisiert.');
    };
    $$('[data-cart-update]', cartPage).forEach((f) => {
      f.addEventListener('submit', (e) => { e.preventDefault(); send(f); });
      $('.qty-input', f)?.addEventListener('change', () => send(f));
    });
    $$('[data-cart-remove]', cartPage).forEach((f) => f.addEventListener('submit', (e) => { e.preventDefault(); send(f); }));
  }

  // ------------------------------------------------------------------ Kasse: Versand wechseln, Doppelklick-Schutz
  $$('[data-shipping]').forEach((r) => r.addEventListener('change', async () => {
    const q = await api('/api/quote.php?versand=' + encodeURIComponent(r.value));
    if (!q.ok) { toast(q.error || 'Fehler bei der Berechnung', true); return; }
    ['goods', 'item_discount', 'subtotal', 'coupon_discount', 'shipping', 'shipping_label', 'total'].forEach((k) => {
      $$(`[data-q="${k}"]`).forEach((n) => { n.textContent = q[k]; });
    });
  }));
  const checkoutForm = $('[data-checkout-form]');
  checkoutForm?.addEventListener('submit', (e) => {
    if (!validateForm(checkoutForm)) { e.preventDefault(); return; }
    if (checkoutForm.dataset.sent === '1') { e.preventDefault(); return; } // nur UX – Server ist idempotent (A25)
    checkoutForm.dataset.sent = '1';
    const btn = $('[data-submit]', checkoutForm);
    if (btn) { btn.classList.add('is-loading'); btn.setAttribute('aria-busy', 'true'); }
  });

  // ------------------------------------------------------------------ Formularvalidierung im Frontend (A07, A37)
  function messageFor(input) {
    const v = input.validity;
    if (v.valueMissing) return 'Dieses Feld ist erforderlich.';
    if (v.typeMismatch && input.type === 'email') return 'Bitte eine gültige E-Mail-Adresse eingeben.';
    if (v.patternMismatch && input.name === 'totp') return 'Der Code besteht aus genau 6 Ziffern.';
    if (v.patternMismatch && input.name === 'zip') return 'Bitte eine 5-stellige Postleitzahl eingeben.';
    if (v.tooShort) return `Mindestens ${input.minLength} Zeichen.`;
    if (v.patternMismatch) return 'Bitte das Format prüfen.';
    return input.validationMessage;
  }
  function validateForm(form) {
    let first = null;
    $$('input, select, textarea', form).forEach((input) => {
      if (input.type === 'hidden' || input.disabled) return;
      const id = 'js-err-' + (input.id || input.name);
      document.getElementById(id)?.remove();
      input.removeAttribute('aria-invalid');
      if (!input.checkValidity()) {
        input.setAttribute('aria-invalid', 'true');
        const msg = el('p', { class: 'field-error', id, role: 'alert', text: messageFor(input) });
        input.setAttribute('aria-describedby', id);
        (input.closest('.field, .check') || input).after(msg);
        first ??= input;
      }
    });
    if (first) first.focus();
    return !first;
  }
  $$('form[data-validate]').forEach((f) => f.addEventListener('submit', (e) => { if (!validateForm(f)) e.preventDefault(); }));
  $$('form[data-confirm]').forEach((f) => f.addEventListener('submit', (e) => { if (!window.confirm(f.dataset.confirm)) e.preventDefault(); }));
  // Authenticator-Code: nur Ziffern zulassen
  $$('input[name="totp"]').forEach((i) => i.addEventListener('input', () => { i.value = i.value.replace(/\D/g, '').slice(0, 6); }));

  // ------------------------------------------------------------------ Merkliste (Bonus)
  $$('[data-wish]').forEach((b) => b.addEventListener('click', async (e) => {
    e.preventDefault();
    if (!LOGGED_IN) {
      window.location.href = BASE + '/login.php?next=' + encodeURIComponent(location.pathname + location.search);
      return;
    }
    const res = await api('/api/wishlist.php', { method: 'POST', data: { product_id: b.dataset.wish } });
    if (!res.ok) { toast(res.error || 'Fehler', true); return; }
    $$(`[data-wish="${b.dataset.wish}"]`).forEach((x) => { x.classList.toggle('is-active', res.active); x.setAttribute('aria-pressed', String(res.active)); });
    toast(res.message);
  }));

  // ------------------------------------------------------------------ Online-Anzeige (Bonus): asynchron mit Timeout
  const online = $('[data-online]');
  if (online) {
    const poll = async () => {
      if (document.hidden) return;
      const res = await api('/api/online.php', { timeout: 5000 });
      if (res.ok) { $('[data-online-count]', online).textContent = res.online; online.hidden = false; }
      else { online.hidden = true; }
    };
    poll();
    setInterval(poll, 30000);
  }
})();
