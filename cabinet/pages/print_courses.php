<?php
$sum = ['total' => 0, 'waiting' => 0, 'printed' => 0, 'issued' => 0];
foreach ($printCourses as $c) {
    foreach ($sum as $k => $v) {
        $sum[$k] += (int)$c[$k];
    }
}
$show = (string)($_GET['show'] ?? '');
if (!in_array($show, ['waiting', 'all'], true)) {
    $show = $sum['waiting'] > 0 ? 'waiting' : 'all';
}
$shownCourses = $show === 'waiting' ? array_filter($printCourses, static function ($c) { return (int)$c['waiting'] > 0; }) : $printCourses;
$pg = paginate(list_filter($shownCourses, ['code', 'program_title', 'manager_name']));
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
        <a class="<?= $show === 'waiting' ? 'active' : '' ?>" href="<?= h(list_url(['show' => 'waiting', 'p' => null])) ?>">Есть к печати</a>
        <a class="<?= $show === 'all' ? 'active' : '' ?>" href="<?= h(list_url(['show' => 'all', 'p' => null])) ?>">Все курсы</a>
      </div>
      <?php $searchHint = 'Код, программа или руководитель'; require __DIR__ . '/../views/partials/list_search.php'; ?>
    </div>
    <div class="table-wrap">
    <table class="table print-courses">
      <thead><tr><th>Курс</th><th>Даты</th><th>Документ</th><th class="num">Слушателей</th><th>Ход выдачи</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $c): $total = max(1, (int)$c['total']); ?>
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
      <?php if (!$pg['rows']): ?><tr><td colspan="6" class="empty"><?= list_query() !== '' ? 'Ничего не найдено.' : ($printCourses ? 'Все документы по курсам напечатаны. Откройте «Все курсы», чтобы отметить выдачу.' : 'Нет курсов с зачисленными слушателями.') ?></td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
    <?php require __DIR__ . '/../views/partials/pager.php'; ?>
  </div>
</div>
