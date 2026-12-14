/**
 * Маски ввода: телефон +7 (XXX) XXX-XX-XX и СНИЛС 111-222-333 44.
 * Подключается к полям с data-mask="phone" или data-mask="snils".
 */
(function () {
  function digits(v) { return String(v || '').replace(/\D+/g, ''); }

  function phoneMask(v) {
    var d = digits(v);
    if (d.charAt(0) === '8' || d.charAt(0) === '7') d = d.slice(1);
    d = d.slice(0, 10);
    var out = '+7';
    if (d.length) out += ' (' + d.slice(0, 3);
    if (d.length >= 3) out += ')';
    if (d.length > 3) out += ' ' + d.slice(3, 6);
    if (d.length > 6) out += '-' + d.slice(6, 8);
    if (d.length > 8) out += '-' + d.slice(8, 10);
    return out;
  }

  function snilsMask(v) {
    var d = digits(v).slice(0, 11);
    var out = d.slice(0, 3);
    if (d.length > 3) out += '-' + d.slice(3, 6);
    if (d.length > 6) out += '-' + d.slice(6, 9);
    if (d.length > 9) out += ' ' + d.slice(9, 11);
    return out;
  }

  function bind(el, format, maxDigits) {
    if (el.dataset.maskBound) return;
    el.dataset.maskBound = '1';
    el.setAttribute('autocomplete', el.getAttribute('autocomplete') || 'off');
    el.setAttribute('inputmode', 'numeric');
    el.addEventListener('input', function () {
      var start = el.selectionStart;
      var before = el.value.length;
      el.value = format(el.value);
      var after = el.value.length;
      if (document.activeElement === el && start != null) {
        var pos = Math.max(0, start + (after - before));
        try { el.setSelectionRange(pos, pos); } catch (e) {}
      }
    });
    el.addEventListener('blur', function () {
      var d = digits(el.value);
      if (!d.length) { el.value = ''; return; }
      if (d.length < maxDigits) el.classList.add('is-invalid');
      else el.classList.remove('is-invalid');
      el.value = format(el.value);
    });
    if (el.value) el.value = format(el.value);
  }

  function apply(root) {
    (root || document).querySelectorAll('[data-mask=phone]').forEach(function (el) { bind(el, phoneMask, 10); });
    (root || document).querySelectorAll('[data-mask=snils]').forEach(function (el) { bind(el, snilsMask, 11); });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { apply(); });
  else apply();
  document.addEventListener('toggle', function (e) {
    if (e.target && e.target.tagName === 'DETAILS') apply(e.target);
  }, true);
})();
