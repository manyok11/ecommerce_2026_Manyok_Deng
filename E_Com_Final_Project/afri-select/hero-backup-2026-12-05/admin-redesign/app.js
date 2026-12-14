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
  if (opener) opener.addEventListener('click', function () { setSide(true); });
  document.querySelectorAll('[data-side-close]').forEach(function (c) { c.addEventListener('click', function () { setSide(false); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && side && side.classList.contains('open')) setSide(false); });
  window.matchMedia('(min-width:1101px)').addEventListener('change', function (m) { if (m.matches) setSide(false); });
  var s = document.querySelector('[data-side-toggle]'), sb = document.getElementById('sidebar');
  if (s && sb) s.addEventListener('click', function () { sb.classList.toggle('open'); });
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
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
