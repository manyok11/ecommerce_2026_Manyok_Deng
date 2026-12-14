/*
 * AI DECLARATION (CS442 Task 1.4)
 * File: public/assets/js/app.js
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
document.documentElement.classList.add('js');   // CSS uses this to tell whether JavaScript is running
document.addEventListener('DOMContentLoaded', function () {
  // Storefront sidebar: fixed on wide screens, an off-canvas drawer below 1100px.
  var side = document.getElementById('side'), opener = document.querySelector('[data-side-open]'), scrim = document.querySelector('.side-scrim');
  function setSide(open) {
    if (!side) return;
    side.classList.toggle('open', open);
    if (scrim) scrim.hidden = !open;
    if (opener) opener.setAttribute('aria-expanded', open ? 'true' : 'false');
    document.documentElement.style.overflow = open ? 'hidden' : '';
    if (open) { var first = side.querySelector('a,button'); if (first) first.focus(); } else if (opener && side.contains(document.activeElement)) opener.focus();
  }
  if (opener) opener.addEventListener('click', function (e) { e.preventDefault(); setSide(true); });   // without JS the link opens the drawer via #side
  document.querySelectorAll('[data-side-close]').forEach(function (c) { c.addEventListener('click', function () { setSide(false); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && side && side.classList.contains('open')) setSide(false); });
  window.matchMedia('(min-width:1101px)').addEventListener('change', function (m) { if (m.matches) setSide(false); });
  // Admin sidebar drawer is handled in admin.js.
  // Top navigation dropdowns (Shop mega menu, Company). CSS opens them on hover/focus; JS adds click/tap,
  // Escape, click-outside and keeps aria-expanded accurate.
  var dds = document.querySelectorAll('[data-dd]');
  function closeAll(except) { dds.forEach(function (d) { if (d !== except) { d.classList.remove('open'); var b = d.querySelector('[data-dd-btn]'); if (b) b.setAttribute('aria-expanded', 'false'); } }); }
  dds.forEach(function (d) {
    var btn = d.querySelector('[data-dd-btn]'), t = null, hoverAt = 0;
    function set(open) { d.classList.toggle('open', open); btn.setAttribute('aria-expanded', open ? 'true' : 'false'); if (open) closeAll(d); }
    btn.addEventListener('click', function () {
      // A click straight after hover-open should keep it open, not toggle it shut.
      if (d.classList.contains('open') && Date.now() - hoverAt < 600) return;
      set(!d.classList.contains('open'));
    });
    d.addEventListener('mouseenter', function () { clearTimeout(t); if (window.matchMedia('(hover: hover)').matches && !d.classList.contains('open')) { hoverAt = Date.now(); set(true); } });
    d.addEventListener('mouseleave', function () { t = setTimeout(function () { set(false); }, 140); });
    d.addEventListener('focusout', function (e) { if (!d.contains(e.relatedTarget)) set(false); });
    d.addEventListener('keydown', function (e) { if (e.key === 'Escape' && d.classList.contains('open')) { set(false); btn.focus(); } });
  });
  document.addEventListener('click', function (e) { if (!e.target.closest('[data-dd]')) closeAll(null); });
  var topnav = document.querySelector('.topnav');
  if (topnav) {
    var onScroll = function () { topnav.classList.toggle('is-scrolled', window.scrollY > 8); };
    window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
  }
  // Confirmation dialog styled like the site (the browser's own confirm() popup looks foreign).
  var dlg = null, dlgForm = null, dlgSubmitter = null, dlgReturn = null;
  function svg(path) { return '<svg class="icon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + path + '</svg>'; }
  function buildDialog() {
    dlg = document.createElement('div'); dlg.className = 'afx-dialog'; dlg.hidden = true;
    dlg.setAttribute('role', 'alertdialog'); dlg.setAttribute('aria-modal', 'true'); dlg.setAttribute('aria-labelledby', 'afx-dlg-t'); dlg.setAttribute('aria-describedby', 'afx-dlg-m');
    dlg.innerHTML = '<div class="afx-dialog-scrim" data-dlg-cancel></div><div class="afx-dialog-card"><span class="afx-dialog-ico"></span><h2 id="afx-dlg-t"></h2><p id="afx-dlg-m"></p>'
      + '<div class="afx-dialog-actions"><button type="button" class="btn btn-ghost btn-sm" data-dlg-cancel>Cancel</button><button type="button" class="btn btn-primary btn-sm afx-ok">Continue</button></div></div>';
    document.body.appendChild(dlg);
    dlg.querySelectorAll('[data-dlg-cancel]').forEach(function (b) { b.addEventListener('click', closeDialog); });
    dlg.querySelector('.afx-ok').addEventListener('click', function () {
      var f = dlgForm, sub = dlgSubmitter; closeDialog(true);
      if (!f) return;
      f.setAttribute('data-confirmed', '1');
      if (f.requestSubmit) f.requestSubmit(sub && f.contains(sub) ? sub : undefined); else f.submit();
    });
    dlg.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { e.preventDefault(); closeDialog(); }
      if (e.key === 'Tab') {   // keep focus inside the dialog
        var btns = dlg.querySelectorAll('.afx-dialog-actions button'), first = btns[0], last = btns[btns.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });
  }
  function openDialog(f, submitter) {
    if (!dlg) buildDialog();
    var msg = f.getAttribute('data-confirm') || 'Are you sure?';
    var danger = /^(delete|remove|record a refund|cancel)/i.test(msg) || !!f.querySelector('.btn-danger,.mini-danger');
    var parts = msg.match(/^([^?.!]+[?.!])\s*(.*)$/) || [null, msg, ''];
    dlg.classList.toggle('is-danger', danger);
    dlg.querySelector('.afx-dialog-ico').innerHTML = danger ? svg('<path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/>') : svg('<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.6v.1"/>');
    dlg.querySelector('h2').textContent = parts[1];
    dlg.querySelector('p').textContent = parts[2] || (danger ? 'This cannot be undone.' : 'Please confirm to continue.');
    dlg.querySelector('.afx-ok').textContent = f.getAttribute('data-confirm-ok') || (danger ? (/^delete/i.test(msg) ? 'Delete' : 'Yes, continue') : 'Continue');
    dlgForm = f; dlgSubmitter = submitter; dlgReturn = document.activeElement;
    dlg.hidden = false; document.documentElement.style.overflow = 'hidden';
    setTimeout(function () { dlg.querySelector(danger ? '[data-dlg-cancel].btn' : '.afx-ok').focus(); }, 20);
  }
  function closeDialog(keepForm) {
    if (!dlg) return;
    dlg.hidden = true; document.documentElement.style.overflow = '';
    if (!keepForm && dlgReturn && dlgReturn.focus) dlgReturn.focus();
    if (!keepForm) { dlgForm = null; dlgSubmitter = null; }
  }
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (f.getAttribute('data-confirmed') === '1') { f.removeAttribute('data-confirmed'); return; }
      e.preventDefault(); e.stopImmediatePropagation();
      openDialog(f, e.submitter || null);
    });
  });
  document.querySelectorAll('[data-toggle-fields]').forEach(function (group) {
    var target = document.getElementById(group.getAttribute('data-toggle-fields'));
    function sync() { var sel = group.querySelector('input[type=radio]:checked'); if (target && sel) target.style.display = sel.value === 'delivery' ? '' : 'none'; }
    group.addEventListener('change', sync); sync();
  });
  // Toast notifications: auto-dismiss with a countdown bar, paused while hovered or focused.
  function wireToast(t) {
    var ms = t.classList.contains('toast-error') ? 9000 : 6000, left = ms, started = Date.now(), timer = null;
    t.style.setProperty('--toast-ms', ms + 'ms');
    function close() { clearTimeout(timer); t.classList.add('is-leaving'); setTimeout(function () { t.remove(); }, 320); }
    function run() { started = Date.now(); timer = setTimeout(close, left); t.classList.remove('is-paused'); }
    function pause() { clearTimeout(timer); left -= Date.now() - started; t.classList.add('is-paused'); }
    t.addEventListener('mouseenter', pause); t.addEventListener('mouseleave', run);
    t.addEventListener('focusin', pause); t.addEventListener('focusout', run);
    var x = t.querySelector('[data-toast-close]'); if (x) x.addEventListener('click', close);
    run();
  }
  document.querySelectorAll('[data-toast]').forEach(wireToast);
  window.afrToast = function (type, msg) {
    var box = document.getElementById('toasts'); if (!box) return;
    var titles = { success: 'Done', error: 'Something needs attention', info: 'Heads up' };
    var t = document.createElement('div'); t.className = 'toast toast-' + (titles[type] ? type : 'info'); t.setAttribute('role', type === 'error' ? 'alert' : 'status'); t.setAttribute('data-toast', '');
    var b = document.createElement('div'); b.className = 'toast-body';
    var h = document.createElement('strong'); h.textContent = titles[type] || titles.info; var m = document.createElement('span'); m.textContent = msg;
    b.appendChild(h); b.appendChild(m);
    var x = document.createElement('button'); x.className = 'toast-x'; x.type = 'button'; x.setAttribute('aria-label', 'Dismiss notification'); x.setAttribute('data-toast-close', ''); x.textContent = '\u00d7';
    var bar = document.createElement('span'); bar.className = 'toast-bar';
    t.appendChild(b); t.appendChild(x); t.appendChild(bar); box.appendChild(t); wireToast(t);
  };
  // Immediate feedback while a form round-trips to the server.
  document.querySelectorAll('form[method=post]').forEach(function (f) {
    f.addEventListener('submit', function () {
      var btn = f.querySelector('button[type=submit]'); if (!btn || btn.disabled) return;
      setTimeout(function () { btn.classList.add('is-busy'); btn.setAttribute('aria-busy', 'true'); }, 0);
    });
  });
});
