/**
 * Выпадающий мультивыбор из справочника (data-msel).
 * Клик по полю открывает список; можно отметить несколько и искать.
 */
(function () {
  function selectedValues(root) {
    var out = [];
    root.querySelectorAll('.msel-option input:checked').forEach(function (cb) {
      out.push(cb.value);
    });
    return out;
  }

  function syncChips(root) {
    var chips = root.querySelector('.msel-chips');
    if (!chips) return;
    var values = selectedValues(root);
    chips.innerHTML = '';
    if (!values.length) {
      var ph = document.createElement('span');
      ph.className = 'msel-placeholder';
      ph.textContent = root.getAttribute('data-empty') || '— выберите из списка —';
      chips.appendChild(ph);
      return;
    }
    values.forEach(function (value) {
      var chip = document.createElement('span');
      chip.className = 'msel-chip';
      chip.dataset.value = value;
      chip.appendChild(document.createTextNode(value + ' '));
      var x = document.createElement('button');
      x.type = 'button';
      x.className = 'msel-chip-x';
      x.setAttribute('aria-label', 'Убрать');
      x.dataset.value = value;
      x.textContent = '×';
      chip.appendChild(x);
      chips.appendChild(chip);
    });
  }

  function setOpen(root, open) {
    var drop = root.querySelector('.msel-drop');
    var toggle = root.querySelector('.msel-toggle');
    var search = root.querySelector('.msel-search');
    if (!drop || !toggle) return;
    if (open) {
      drop.hidden = false;
      root.classList.add('is-open');
      toggle.setAttribute('aria-expanded', 'true');
      if (search) {
        search.value = '';
        root.querySelectorAll('.msel-option').forEach(function (opt) { opt.hidden = false; });
        setTimeout(function () { search.focus(); }, 0);
      }
    } else {
      drop.hidden = true;
      root.classList.remove('is-open');
      toggle.setAttribute('aria-expanded', 'false');
    }
  }

  function uncheck(root, value) {
    root.querySelectorAll('.msel-option input').forEach(function (cb) {
      if (cb.value === value) cb.checked = false;
    });
    syncChips(root);
  }

  function bind(root) {
    if (root.dataset.mselBound) return;
    root.dataset.mselBound = '1';
    var toggle = root.querySelector('.msel-toggle');
    var drop = root.querySelector('.msel-drop');
    var search = root.querySelector('.msel-search');
    var list = root.querySelector('.msel-list');

    if (toggle) {
      toggle.addEventListener('click', function (e) {
        if (e.target.closest('.msel-chip-x')) return;
        setOpen(root, !root.classList.contains('is-open'));
      });
    }

    root.addEventListener('click', function (e) {
      var x = e.target.closest('.msel-chip-x');
      if (!x || !root.contains(x)) return;
      e.preventDefault();
      e.stopPropagation();
      uncheck(root, x.dataset.value);
    });

    if (search) {
      search.addEventListener('input', function () {
        var q = (search.value || '').toLowerCase().replace(/\s+/g, ' ').trim();
        root.querySelectorAll('.msel-option').forEach(function (opt) {
          var label = opt.getAttribute('data-label') || '';
          opt.hidden = q !== '' && label.indexOf(q) === -1;
        });
      });
      search.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
          setOpen(root, false);
          if (toggle) toggle.focus();
        }
      });
    }

    if (list) {
      list.addEventListener('change', function (e) {
        if (e.target && e.target.matches('input[type=checkbox]')) syncChips(root);
      });
    }

    document.addEventListener('click', function (e) {
      if (!root.classList.contains('is-open')) return;
      if (!root.contains(e.target)) setOpen(root, false);
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && root.classList.contains('is-open')) setOpen(root, false);
    });

    var form = root.closest('form');
    if (form && root.getAttribute('data-required') === '1') {
      form.addEventListener('submit', function (e) {
        if (!root.querySelector('.msel-option input:checked')) {
          e.preventDefault();
          root.classList.add('msel-invalid');
          setOpen(root, true);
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
