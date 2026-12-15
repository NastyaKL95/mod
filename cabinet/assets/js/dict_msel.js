/**
 * Множественный выбор из справочника с поиском (data-msel).
 */
(function () {
  function syncChips(root) {
    var chips = root.querySelector('.msel-chips');
    if (!chips) return;
    chips.innerHTML = '';
    root.querySelectorAll('.msel-option input:checked').forEach(function (cb) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'msel-chip';
      btn.dataset.value = cb.value;
      btn.innerHTML = cb.value + ' <span aria-hidden="true">×</span>';
      chips.appendChild(btn);
    });
  }

  function bind(root) {
    if (root.dataset.mselBound) return;
    root.dataset.mselBound = '1';
    var search = root.querySelector('.msel-search');
    var list = root.querySelector('.msel-list');
    if (search) {
      search.addEventListener('input', function () {
        var q = (search.value || '').toLowerCase().replace(/\s+/g, ' ').trim();
        root.querySelectorAll('.msel-option').forEach(function (opt) {
          var label = opt.getAttribute('data-label') || '';
          opt.hidden = q !== '' && label.indexOf(q) === -1;
        });
      });
    }
    if (list) {
      list.addEventListener('change', function (e) {
        if (e.target && e.target.matches('input[type=checkbox]')) syncChips(root);
      });
    }
    root.addEventListener('click', function (e) {
      var chip = e.target.closest('.msel-chip');
      if (!chip || !root.contains(chip)) return;
      var value = chip.dataset.value;
      root.querySelectorAll('.msel-option input').forEach(function (cb) {
        if (cb.value === value) cb.checked = false;
      });
      syncChips(root);
    });
    var form = root.closest('form');
    if (form && root.getAttribute('data-required') === '1') {
      form.addEventListener('submit', function (e) {
        if (!root.querySelector('.msel-option input:checked')) {
          e.preventDefault();
          root.classList.add('msel-invalid');
          if (search) search.focus();
          alert('Выберите хотя бы одну должность из списка');
        } else {
          root.classList.remove('msel-invalid');
        }
      });
    }
  }

  function apply(scope) {
    (scope || document).querySelectorAll('[data-msel]').forEach(bind);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { apply(); });
  else apply();
})();
