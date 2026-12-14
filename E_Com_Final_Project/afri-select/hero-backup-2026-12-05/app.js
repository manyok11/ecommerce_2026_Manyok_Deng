document.addEventListener('DOMContentLoaded', function () {
  var t = document.querySelector('[data-nav-toggle]'), n = document.getElementById('navlinks');
  if (t && n) t.addEventListener('click', function () { var o = n.classList.toggle('open'); t.setAttribute('aria-expanded', o ? 'true' : 'false'); });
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
  document.querySelectorAll('.flash').forEach(function (f) { setTimeout(function () { f.style.opacity = '.0'; f.style.transition = 'opacity .6s'; setTimeout(function () { f.remove(); }, 700); }, 8000); });
});
