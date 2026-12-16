(function () {
  'use strict';
  document.querySelectorAll('form[data-st-plan] [data-st-row]').forEach(function (row) {
    var inputs = row.querySelectorAll('input');
    var out = row.querySelector('[data-st-sum]');
    function sum() {
      var s = 0;
      inputs.forEach(function (i) { s += parseInt(i.value.replace(/\D/g, ''), 10) || 0; });
      out.textContent = s.toLocaleString('ru-RU');
    }
    inputs.forEach(function (i) { i.addEventListener('input', sum); });
  });
})();
