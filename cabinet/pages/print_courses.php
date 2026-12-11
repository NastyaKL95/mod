<?php
$sum = ['total' => 0, 'waiting' => 0, 'printed' => 0, 'issued' => 0];
foreach ($printCourses as $c) {
    foreach ($sum as $k => $v) {
        $sum[$k] += (int)$c[$k];
    }
}
?>
<?php require __DIR__ . '/../views/partials/print_tabs.php'; ?>
<div class="space-y">
  <div class="print-sum">
    <div><b><?= count($printCourses) ?></b><span><?= plural_ru(count($printCourses), 'курс', 'курса', 'курсов') ?></span></div>
    <div class="warn"><b><?= $sum['waiting'] ?></b><span>ожидают печати</span></div>
    <div class="info"><b><?= $sum['printed'] ?></b><span>напечатано, ждут выдачи</span></div>
    <div class="ok"><b><?= $sum['issued'] ?></b><span>выдано</span></div>
  </div>

  <div class="panel" style="overflow:hidden">
    <div class="panel-head print-head">
      <h3 style="margin:0">Курсы</h3>
      <div class="segmented segmented-sm" id="print-filter">
        <button type="button" class="active" data-f="waiting">Есть к печати</button>
        <button type="button" data-f="all">Все курсы</button>
      </div>
    </div>
    <div class="table-wrap">
    <table class="table print-courses">
      <thead><tr><th>Курс</th><th>Даты</th><th>Документ</th><th class="num">Слушателей</th><th>Ход выдачи</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($printCourses as $c): $total = max(1, (int)$c['total']); ?>
        <tr data-waiting="<?= (int)$c['waiting'] > 0 ? '1' : '0' ?>">
          <td>
            <a class="t-code" href="<?= h(url_for(print_url($c['id']))) ?>"><?= h($c['code']) ?></a>
            <div class="t-strong" style="max-width:420px"><?= h($c['program_title']) ?></div>
            <?php if ($c['manager_name']): ?><div class="muted" style="font-size:.84rem">Руководитель: <?= h(fio_short($c['manager_name'])) ?></div><?php endif; ?>
          </td>
          <td class="nowrap"><?= h(format_date($c['start_date'])) ?> —<br><?= h(format_date($c['end_date'])) ?></td>
          <td><?= $c['program_kind'] === 'ПП' ? 'Дипломы' : 'Удостоверения' ?></td>
          <td class="num"><?= (int)$c['total'] ?></td>
          <td style="min-width:210px">
            <div class="stack-bar" title="Ожидают <?= (int)$c['waiting'] ?>, напечатано <?= (int)$c['printed'] ?>, выдано <?= (int)$c['issued'] ?>">
              <span class="ok" style="width:<?= round(100 * (int)$c['issued'] / $total, 1) ?>%"></span><span class="info" style="width:<?= round(100 * (int)$c['printed'] / $total, 1) ?>%"></span>
            </div>
            <div class="stack-legend">
              <?php if ((int)$c['waiting']): ?><span class="badge warn">ждут печати <?= (int)$c['waiting'] ?></span><?php endif; ?>
              <?php if ((int)$c['printed']): ?><span class="badge info">ждут выдачи <?= (int)$c['printed'] ?></span><?php endif; ?>
              <?php if ((int)$c['issued']): ?><span class="badge ok">выдано <?= (int)$c['issued'] ?></span><?php endif; ?>
            </div>
          </td>
          <td style="text-align:right"><a class="btn <?= (int)$c['waiting'] ? 'btn-primary' : 'btn-ghost' ?> btn-sm" href="<?= h(url_for(print_url($c['id']))) ?>">Слушатели и номера</a></td>
        </tr>
      <?php endforeach; ?>
      <tr class="print-empty" <?= $printCourses ? 'hidden' : '' ?>><td colspan="6" class="empty">Нет курсов с зачисленными слушателями.</td></tr>
      </tbody>
    </table>
    </div>
  </div>
</div>
<script>
(function () {
  var box = document.getElementById('print-filter');
  var rows = document.querySelectorAll('.print-courses tbody tr[data-waiting]');
  var empty = document.querySelector('.print-courses .print-empty');
  var apply = function (f) {
    var shown = 0;
    rows.forEach(function (r) { var on = f === 'all' || r.dataset.waiting === '1'; r.hidden = !on; if (on) shown++; });
    empty.hidden = shown > 0;
    empty.firstElementChild.textContent = rows.length ? 'Все документы по курсам напечатаны. Откройте «Все курсы», чтобы отметить выдачу.' : 'Нет курсов с зачисленными слушателями.';
    box.querySelectorAll('button').forEach(function (b) { b.classList.toggle('active', b.dataset.f === f); });
  };
  box.addEventListener('click', function (e) { if (e.target.dataset.f) apply(e.target.dataset.f); });
  var hasWaiting = Array.prototype.some.call(rows, function (r) { return r.dataset.waiting === '1'; });
  apply(hasWaiting ? 'waiting' : 'all');
})();
</script>
