(function () {
  'use strict';

  function init(box) {
    var input = box.querySelector('input[data-org-text]');
    var hidden = box.querySelector('input[data-org-id]');
    var drop = box.querySelector('[data-org-drop]');
    var form = box.closest('form');
    var districtField = form ? form.querySelector('[name="' + (box.getAttribute('data-district-field') || 'district') + '"]') : null;
    var src = box.getAttribute('data-src');
    var strict = box.hasAttribute('data-strict');
    var timer = null;
    var seq = 0;
    var items = [];
    var active = -1;

    function close() {
      drop.hidden = true;
      active = -1;
    }

    function choose(item) {
      input.setCustomValidity('');
      input.value = item.name;
      hidden.value = item.id;
      box.classList.add('is-picked');
      close();
    }

    function render(list, query) {
      items = list;
      active = -1;
      drop.innerHTML = '';
      if (!list.length) {
        var empty = document.createElement('div');
        empty.className = 'org-empty';
        empty.textContent = strict
          ? (query ? 'Не найдено. Проверьте район или введите часть названия либо ИНН' : 'Выберите район и начните вводить название')
          : (query ? 'В справочнике не найдено — оставьте название как ввели' : 'Нет организаций в справочнике для выбранного района');
        drop.appendChild(empty);
      }
      list.forEach(function (item, i) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'org-option';
        var name = document.createElement('span');
        name.textContent = item.name;
        var meta = document.createElement('small');
        meta.textContent = [item.city, item.org_type].filter(Boolean).join(' · ');
        b.appendChild(name);
        b.appendChild(meta);
        b.addEventListener('mousedown', function (e) { e.preventDefault(); choose(item); });
        b.addEventListener('mouseenter', function () { setActive(i); });
        drop.appendChild(b);
      });
      drop.hidden = false;
    }

    function setActive(i) {
      var opts = drop.querySelectorAll('.org-option');
      if (!opts.length) return;
      active = (i + opts.length) % opts.length;
      opts.forEach(function (o, k) { o.classList.toggle('active', k === active); });
      opts[active].scrollIntoView({ block: 'nearest' });
    }

    function load() {
      var q = input.value.trim();
      var district = districtField ? districtField.value : '';
      var my = ++seq;
      var url = src + (src.indexOf('?') < 0 ? '?' : '&') + 'district=' + encodeURIComponent(district) + '&q=' + encodeURIComponent(q);
      fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : { items: [] }; })
        .then(function (data) { if (my === seq && document.activeElement === input) render(data.items || [], q); })
        .catch(function () { /* без подсказок поле остаётся обычным */ });
    }

    input.addEventListener('input', function () {
      hidden.value = '';
      box.classList.remove('is-picked');
      clearTimeout(timer);
      timer = setTimeout(load, 200);
    });
    input.addEventListener('focus', load);
    input.addEventListener('blur', function () { setTimeout(close, 120); });
    input.addEventListener('keydown', function (e) {
      if (drop.hidden) return;
      if (e.key === 'ArrowDown') { e.preventDefault(); setActive(active + 1); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(active - 1); }
      else if (e.key === 'Enter' && active >= 0 && items[active]) { e.preventDefault(); choose(items[active]); }
      else if (e.key === 'Escape') { close(); }
    });
    if (strict && form) {
      form.addEventListener('submit', function (e) {
        if (!hidden.value) {
          e.preventDefault();
          input.setCustomValidity('Выберите организацию из списка подсказок');
          input.reportValidity();
        }
      });
      input.addEventListener('input', function () { input.setCustomValidity(''); });
    }
    if (districtField) {
      districtField.addEventListener('change', function () {
        if (hidden.value) {
          hidden.value = '';
          box.classList.remove('is-picked');
        }
      });
    }
  }

  function boot() {
    document.querySelectorAll('[data-org-combo]').forEach(init);

    var detailsForm = document.querySelector('form[data-org-details]');
    if (detailsForm) {
      detailsForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var btn = detailsForm.querySelector('button');
        var out = document.querySelector('[data-org-details-status]');
        var tok = detailsForm.querySelector('input[name="_csrf"]');
        var total = 0;
        btn.disabled = true;
        (function batch() {
          var fd = new FormData();
          if (tok) fd.append('_csrf', tok.value);
          fd.append('do', 'details');
          out.textContent = 'Запрашиваю реквизиты… обновлено ' + total;
          fetch(detailsForm.action, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (r) {
              if (r.error) throw new Error(r.error);
              total += r.done;
              if (r.errors && r.errors.length) throw new Error(r.errors.join('; '));
              if (r.done > 0) return batch();
              out.textContent = 'Готово: реквизиты обновлены у ' + total + ' организаций.';
              btn.disabled = false;
            })
            .catch(function (err) { out.textContent = 'Обновлено ' + total + '. Ошибка: ' + err.message; btn.disabled = false; });
        })();
      });
    }

    var quickForm = document.querySelector('form[data-org-quick]');
    if (quickForm) {
      quickForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var btn = quickForm.querySelector('button');
        var box = document.querySelector('[data-org-progress]');
        var st = document.querySelector('[data-org-status]');
        var tok = quickForm.querySelector('input[name="_csrf"]');
        var fd = new FormData();
        if (tok) fd.append('_csrf', tok.value);
        fd.append('do', 'search');
        btn.disabled = true;
        box.hidden = false;
        st.textContent = 'Загружаю список организаций из Сетевого Города…';
        fetch(quickForm.action, { method: 'POST', body: fd, credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (r) {
            if (r.error) throw new Error(r.error);
            st.textContent = 'Готово: в Сетевом Городе ' + r.total + ' организаций (с ИНН ' + r.with_inn + '). Новых ' + r.added + ', обновлено ' + r.updated
              + ', переименовано ' + r.renamed + ', пропало ' + r.missing + '. Обновляю страницу…';
            setTimeout(function () { location.reload(); }, 1500);
          })
          .catch(function (err) { st.textContent = 'Ошибка: ' + err.message + '. Повторите позже или запустите полную сверку.'; btn.disabled = false; });
      });
    }

    var importForm = document.querySelector('form[data-org-import]');
    if (!importForm) return;
    var progress = document.querySelector('[data-org-progress]');
    var bar = document.querySelector('[data-org-bar]');
    var status = document.querySelector('[data-org-status]');
    var log = document.querySelector('[data-org-log]');
    var token = importForm.querySelector('input[name="_csrf"]');

    function post(fields) {
      var fd = new FormData();
      if (token) fd.append('_csrf', token.value);
      Object.keys(fields).forEach(function (k) { fd.append(k, fields[k]); });
      return fetch(importForm.action, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json().catch(function () { return { error: 'Сервер вернул не JSON (HTTP ' + r.status + ')' }; }); });
    }

    function line(text, bad) {
      var li = document.createElement('li');
      li.textContent = text;
      if (bad) li.className = 'bad';
      log.appendChild(li);
    }

    importForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = importForm.querySelector('button');
      btn.disabled = true;
      progress.hidden = false;
      log.innerHTML = '';
      status.textContent = 'Получаю список районов…';
      post({ do: 'provinces' }).then(function (data) {
        if (data.error) throw new Error(data.error);
        var list = data.provinces || [];
        var done = 0, added = 0, updated = 0, failed = [];
        function step(i, attempt) {
          if (i >= list.length) {
            bar.style.width = '100%';
            status.textContent = 'Готово: новых ' + added + ', обновлено ' + updated + (failed.length ? '. Не загрузились: ' + failed.join('; ') + ' — нажмите кнопку ещё раз.' : '. Обновите страницу, чтобы увидеть список.');
            btn.disabled = false;
            return;
          }
          var p = list[i];
          status.textContent = 'Район ' + (i + 1) + ' из ' + list.length + ': ' + p.name + (attempt ? ' (повтор)' : '') + '…';
          post({ pid: p.id, name: p.name, last: i === list.length - 1 ? '1' : '0' }).then(function (r) {
            if (r.error) throw new Error(r.error);
            added += r.added; updated += r.updated;
            line(p.name + ' → ' + (r.district || 'район не сопоставлен') + ': новых ' + r.added + ', обновлено ' + r.updated
              + (r.renamed ? ', переименовано ' + r.renamed : '') + (r.missing ? ', пропало из Сетевого Города ' + r.missing : '')
              + (r.openapi_error ? ' (ИНН не получены: ' + r.openapi_error + ')' : ''), !r.district || !!r.openapi_error);
            next(i);
          }).catch(function (err) {
            if (!attempt) return step(i, 1);
            failed.push(p.name);
            line(p.name + ': ' + err.message, true);
            next(i);
          });
        }
        function next(i) {
          done = i + 1;
          bar.style.width = Math.round(done / list.length * 100) + '%';
          step(i + 1, 0);
        }
        step(0, 0);
      }).catch(function (err) {
        status.textContent = 'Ошибка: ' + err.message;
        btn.disabled = false;
      });
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
