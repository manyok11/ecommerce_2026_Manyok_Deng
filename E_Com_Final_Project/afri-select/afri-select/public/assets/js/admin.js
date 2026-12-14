/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/assets/js/admin.js
 * AI contribution: 28% generated or assisted by AI  |  72% completed independently by me
 * Tool: ChatGPT (OpenAI) for debugging and explanations; Claude (Anthropic) for boilerplate and complex security/payment patterns
 *
 * AI-assisted parts:
 *   - Boilerplate HTML structure and CSS layout patterns for some pages were drafted with AI, which I then
 *     restyled to match the brand.
 * Why AI was used: I used AI for repetitive boilerplate (HTML structure, CSS patterns) so I could spend
 * more time on the business logic, testing and content — the parts only I could do. I also used ChatGPT
 * to debug errors I was stuck on and to understand unfamiliar PHP patterns.
 * Implications: I read and tested every AI suggestion before using it. If I could not explain a line I
 * rewrote it. For security and payment code I cross-checked AI suggestions against the official
 * documentation. I am responsible for this code and I can explain how all of it works.
 *
 * My own contribution:
 *   - I chose AFRI General Trading in Juba as the business, met the owner, and agreed what the site needs
 *     to do.
 *   - Every product, price, description and category came from me — the AI has no knowledge of this
 *     business.
 *   - I decided what each page looks like, what goes on it, and what the user journey should feel like.
 *   - I tested every feature by hand: in the browser, with JavaScript off, on a phone, and against the
 *     lecturer checklist.
 *   - I found and fixed bugs during testing. When something did not work I debugged it myself.
 * Why I did these myself: These parts depend on knowing the business, the customers and what the course
 * requires. No AI can do that for me.
 * END AI DECLARATION
 */
document.addEventListener('DOMContentLoaded', function () {
  var base = document.body.getAttribute('data-admin-base') || '/admin/';

  // ---- Sidebar drawer (tablet/phone) -------------------------------------------------------------------
  var side = document.getElementById('sidebar'), scrim = document.querySelector('.ax-scrim');
  function setSide(open) {
    if (!side) return;
    side.classList.toggle('open', open);
    if (scrim) scrim.hidden = !open;
    document.documentElement.style.overflow = open ? 'hidden' : '';
    if (open) { var a = side.querySelector('.ax-link'); if (a) a.focus(); }
  }
  document.querySelectorAll('[data-side-toggle]').forEach(function (b) {
    b.addEventListener('click', function () { setSide(!side.classList.contains('open')); });
  });
  window.matchMedia('(min-width:1025px)').addEventListener('change', function (m) { if (m.matches) setSide(false); });

  // ---- Inline edit rows (categories & brands) ------------------------------------------------------------
  document.querySelectorAll('[data-edit-toggle]').forEach(function (b) {
    var form = document.getElementById(b.getAttribute('data-edit-toggle')); if (!form) return;
    function set(open) {
      form.hidden = !open; b.setAttribute('aria-expanded', open ? 'true' : 'false');
      b.closest('.tax-item').classList.toggle('is-editing', open);
      if (open) { var inp = form.querySelector('input[type=text]'); if (inp) { inp.focus(); inp.select(); } } else b.focus();
    }
    b.addEventListener('click', function () { set(form.hidden); });
    var c = form.querySelector('[data-edit-cancel]'); if (c) c.addEventListener('click', function () { set(false); });
    form.addEventListener('keydown', function (e) { if (e.key === 'Escape') { e.stopPropagation(); set(false); } });
  });

  // ---- Chart tooltips ------------------------------------------------------------------------------------
  var tip = document.createElement('div'); tip.className = 'chart-tip'; tip.setAttribute('role', 'tooltip'); tip.hidden = true;
  document.body.appendChild(tip);
  function showTip(el) {
    var lines = (el.getAttribute('data-tip') || '').split('|');
    tip.textContent = '';
    lines.forEach(function (l, i) { var s = document.createElement(i === 0 ? 'strong' : 'span'); s.textContent = l; tip.appendChild(s); });
    tip.hidden = false;
    var r = el.getBoundingClientRect(), t = tip.getBoundingClientRect();
    var left = Math.min(window.innerWidth - t.width - 8, Math.max(8, r.left + r.width / 2 - t.width / 2));
    tip.style.left = left + 'px'; tip.style.top = Math.max(8, r.top - t.height - 10) + 'px';
    el.classList.add('is-hover');
  }
  function hideTip(el) { tip.hidden = true; if (el) el.classList.remove('is-hover'); }
  document.querySelectorAll('[data-tip]').forEach(function (el) {
    el.addEventListener('pointerenter', function () { showTip(el); });
    el.addEventListener('pointerleave', function () { hideTip(el); });
    el.addEventListener('focus', function () { showTip(el); });
    el.addEventListener('blur', function () { hideTip(el); });
  });

  // ---- Command palette (Ctrl/Cmd + K) -----------------------------------------------------------------------
  var cmd = document.getElementById('cmd'), q = document.getElementById('cmd-q'), list = document.getElementById('cmd-list');
  if (!cmd || !q || !list) return;
  var pages = [];
  document.querySelectorAll('.ax-link').forEach(function (a) {
    pages.push({ group: 'Pages', title: a.querySelector('.ax-link-text').textContent, sub: 'Go to page', url: a.getAttribute('href') });
  });
  pages.push({ group: 'Actions', title: 'Add a new product', sub: 'Catalogue', url: base + 'product_edit.php' });
  pages.push({ group: 'Actions', title: 'Export orders (CSV)', sub: 'Download for Excel', url: base + 'export_orders.php' });
  pages.push({ group: 'Actions', title: 'View storefront', sub: 'Open the shop', url: base.replace(/admin\/$/, '') + 'index.php' });

  var results = [], active = 0, timer = null, lastQuery = '', opener = null;
  function render() {
    list.textContent = '';
    if (!results.length) { var li = document.createElement('li'); li.className = 'cmd-empty'; li.textContent = 'No matches. Try an order reference, product name or customer email.'; list.appendChild(li); return; }
    var group = '';
    results.forEach(function (r, i) {
      if (r.group !== group) { group = r.group; var h = document.createElement('li'); h.className = 'cmd-group'; h.setAttribute('role', 'presentation'); h.textContent = group; list.appendChild(h); }
      var li = document.createElement('li'); li.className = 'cmd-item' + (i === active ? ' is-active' : ''); li.setAttribute('role', 'option'); li.id = 'cmd-opt-' + i;
      li.setAttribute('aria-selected', i === active ? 'true' : 'false');
      var t = document.createElement('b'); t.textContent = r.title; var s = document.createElement('span'); s.textContent = r.sub || '';
      li.appendChild(t); li.appendChild(s);
      li.addEventListener('mouseenter', function () { active = i; mark(); });
      li.addEventListener('click', function () { go(i); });
      list.appendChild(li);
    });
    q.setAttribute('aria-activedescendant', 'cmd-opt-' + active);
  }
  function mark() {
    list.querySelectorAll('.cmd-item').forEach(function (li, i) { li.classList.toggle('is-active', i === active); li.setAttribute('aria-selected', i === active ? 'true' : 'false'); });
    var cur = list.querySelector('.cmd-item.is-active'); if (cur) cur.scrollIntoView({ block: 'nearest' });
    q.setAttribute('aria-activedescendant', 'cmd-opt-' + active);
  }
  function go(i) { var r = results[i]; if (r && r.url) window.location.href = r.url; }
  function localMatch(term) {
    term = term.toLowerCase();
    return pages.filter(function (p) { return !term || p.title.toLowerCase().indexOf(term) !== -1; });
  }
  function search() {
    var term = q.value.trim(); lastQuery = term; active = 0;
    results = localMatch(term); render();
    clearTimeout(timer);
    if (term.length < 2) return;
    timer = setTimeout(function () {
      fetch(base + 'search.php?q=' + encodeURIComponent(term), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : { items: [] }; })
        .then(function (data) {
          if (term !== lastQuery) return;
          results = localMatch(term).concat((data.items || []).filter(function (x) { return typeof x.url === 'string' && x.url.indexOf(base) === 0; }));
          render();
        }).catch(function () {});
    }, 160);
  }
  function open() { opener = document.activeElement; cmd.hidden = false; document.documentElement.style.overflow = 'hidden'; q.value = ''; search(); setTimeout(function () { q.focus(); }, 10); }
  function close() { cmd.hidden = true; document.documentElement.style.overflow = ''; if (opener && opener.focus) opener.focus(); }
  document.querySelectorAll('[data-cmd-open]').forEach(function (b) { b.addEventListener('click', open); });
  cmd.querySelectorAll('[data-cmd-close]').forEach(function (b) { b.addEventListener('click', close); });
  q.addEventListener('input', search);
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) { e.preventDefault(); cmd.hidden ? open() : close(); return; }
    if (cmd.hidden) { if (e.key === 'Escape' && side && side.classList.contains('open')) setSide(false); return; }
    if (e.key === 'Escape') { e.preventDefault(); close(); }
    else if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(results.length - 1, active + 1); mark(); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(0, active - 1); mark(); }
    else if (e.key === 'Enter') { e.preventDefault(); go(active); }
  });
});
