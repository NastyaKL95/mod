(function () {
  'use strict';
  var body = document.body;
  function setNav(open) {
    body.classList.toggle('nav-open', open);
    var btn = document.querySelector('[data-nav-open]');
    if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-nav-open]')) { setNav(true); return; }
    if (e.target.closest('[data-nav-close]')) { setNav(false); return; }
    document.querySelectorAll('details.ws-switch[open], details.pub-menu[open]').forEach(function (d) {
      if (!d.contains(e.target)) d.removeAttribute('open');
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') setNav(false);
    var t = e.target;
    var typing = t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName));
    if (e.key === '/' && !typing && !e.ctrlKey && !e.metaKey && !e.altKey) {
      var q = document.querySelector('.topbar-search input[name=q]');
      if (q) { e.preventDefault(); q.focus(); q.select(); }
    }
  });
})();
document.querySelectorAll('form[data-dirty-form]').forEach(function (f) {
  var mark = function () { f.classList.add('is-dirty'); };
  f.addEventListener('input', mark);
  f.addEventListener('change', mark);
  f.addEventListener('submit', function () { f.classList.remove('is-dirty'); f.dataset.submitting = '1'; });
  window.addEventListener('beforeunload', function (e) {
    if (f.classList.contains('is-dirty') && !f.dataset.submitting) { e.preventDefault(); e.returnValue = ''; }
  });
});
