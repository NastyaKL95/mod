<?php
$t = $stats['totals'];
$num = static function ($v): string {
    $v = (float)$v;
    return $v == floor($v) ? number_format($v, 0, ',', ' ') : number_format($v, 1, ',', ' ');
};
$year = (int)date('Y');
$presets = [
    'Этот год' => [$year . '-01-01', $year . '-12-31'],
    'Прошлый год' => [($year - 1) . '-01-01', ($year - 1) . '-12-31'],
    'I полугодие' => [$year . '-01-01', $year . '-06-30'],
    'II полугодие' => [$year . '-07-01', $year . '-12-31'],
];
$baseParams = ['kind' => $filters['kind'], 'manager_id' => $filters['manager_id']];
$link = static function (array $over) use ($filters, $baseParams): string {
    $p = array_filter(array_merge(['from' => $filters['from'], 'to' => $filters['to']], $baseParams, $over), static function ($v) { return $v !== ''; });
    return '?' . http_build_query($p);
};
$bar = static function ($value, $max, string $tone = 'sage'): string {
    $w = $max > 0 ? max(2, (int)round((float)$value / (float)$max * 100)) : 0;
    return '<div class="stat-bar"><span class="bar-' . $tone . '" style="width:' . $w . '%"></span></div>';
};
$maxOf = static function (array $rows, string $key): float {
    return $rows ? (float)max(array_column($rows, $key)) : 0.0;
};
?>
<?php require __DIR__ . '/../views/partials/reports_tabs.php'; ?>
<div class="space-y">
  <div class="panel panel-pad">
    <form method="get" action="<?= h(url_for('/')) ?>" class="stats-filters">
      <input type="hidden" name="page" value="stats">
      <div class="field" style="margin:0"><label>Окончание курса с</label><input type="date" name="from" value="<?= h($filters['from']) ?>"></div>
      <div class="field" style="margin:0"><label>по</label><input type="date" name="to" value="<?= h($filters['to']) ?>"></div>
      <div class="field" style="margin:0"><label>Вид программ</label>
        <select name="kind"><option value="">Все</option><option value="ПК" <?= $filters['kind'] === 'ПК' ? 'selected' : '' ?>>Повышение квалификации</option><option value="ПП" <?= $filters['kind'] === 'ПП' ? 'selected' : '' ?>>Профессиональная переподготовка</option></select>
      </div>
      <?php if ($managers): ?>
      <div class="field" style="margin:0"><label>Куратор</label>
        <select name="manager_id"><option value="">Все кураторы</option><?php foreach ($managers as $m): ?><option value="<?= h($m['id']) ?>" <?= $filters['manager_id'] === (string)$m['id'] ? 'selected' : '' ?>><?= h($m['full_name']) ?></option><?php endforeach; ?></select>
      </div>
      <?php endif; ?>
      <button class="btn btn-primary" type="submit">Показать</button>
      <a class="btn btn-ghost" href="<?= h(url_for('/actions/stats_export.php' . $link([]))) ?>">Выгрузить в Excel</a>
    </form>
    <div class="stats-presets">
      <?php foreach ($presets as $label => [$pf, $pt]): ?>
        <a class="chip <?= $filters['from'] === $pf && $filters['to'] === $pt ? 'active' : '' ?>" href="<?= h(url_for('/' . $link(['page' => 'stats', 'from' => $pf, 'to' => $pt]))) ?>"><?= h($label) ?></a>
      <?php endforeach; ?>
    </div>
    <p class="hint" style="margin:.6rem 0 0">Учитываются курсы, которые заканчиваются в выбранном периоде (кроме отменённых). Обученные — слушатели со статусом «зачислен» или «завершил обучение»<?= scope_manager_id($user) !== null ? '; показаны только ваши курсы' : '' ?>. Нагрузка преподавателей считается по занятиям в расписании за период.</p>
  </div>

  <div class="metrics-grid stats-metrics">
    <?php foreach ([
        ['Курсов', $t['courses'], '◎', 'sand'],
        ['Обучено', $t['trained'], '★', 'sage'],
        ['Выдано документов', $t['issued'], '⎙', 'sky'],
        ['Отчислено', $t['expelled'], '✕', 'rose'],
        ['Человеко-часов', $t['person_hours'], '◷', 'violet'],
    ] as [$label, $value, $icon, $tone]): ?>
      <div class="metric-card accent-<?= $tone ?>">
        <div class="metric-top"><span class="muted" style="font-weight:600"><?= h($label) ?></span><span class="metric-ico tone-<?= $tone ?>"><?= h($icon) ?></span></div>
        <div class="metric-value"><?= h($num($value)) ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if (!$t['courses']): ?>
    <div class="panel panel-pad empty">За выбранный период завершённых курсов нет. Попробуйте другой период.</div>
  <?php endif; ?>

  <?php if ($stats['by_program']): $max = $maxOf($stats['by_program'], 'trained'); ?>
  <div class="panel" style="overflow:hidden">
    <div class="panel-head"><h3>По программам</h3></div>
    <div class="table-wrap"><table class="table stats-table">
      <thead><tr><th>Программа</th><th>Вид</th><th class="num">Курсов</th><th class="num">Обучено</th><th style="width:22%"></th><th class="num">Выдано</th><th class="num">Отчислено</th><th class="num">Чел.-часов</th></tr></thead>
      <tbody>
      <?php foreach ($stats['by_program'] as $r): ?>
        <tr><td class="t-strong"><?= h($r['title']) ?></td><td><span class="badge"><?= h($r['kind']) ?></span></td><td class="num"><?= (int)$r['courses'] ?></td><td class="num t-strong"><?= (int)$r['trained'] ?></td><td><?= $bar($r['trained'], $max) ?></td><td class="num"><?= (int)$r['issued'] ?></td><td class="num"><?= (int)$r['expelled'] ?></td><td class="num"><?= h($num($r['person_hours'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
  <?php endif; ?>

  <div class="grid-2" style="align-items:start">
    <?php if ($stats['by_district']): $max = $maxOf($stats['by_district'], 'trained'); ?>
    <div class="panel" style="overflow:hidden">
      <div class="panel-head"><h3>По районам</h3></div>
      <div class="table-wrap"><table class="table stats-table">
        <thead><tr><th>Район</th><th class="num">Обучено</th><th style="width:35%"></th><th class="num">Чел.-часов</th></tr></thead>
        <tbody>
        <?php foreach ($stats['by_district'] as $r): ?>
          <tr><td><?= h($r['title']) ?></td><td class="num t-strong"><?= (int)$r['trained'] ?></td><td><?= $bar($r['trained'], $max, 'sky') ?></td><td class="num"><?= h($num($r['person_hours'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
    <?php endif; ?>
    <div class="space-y">
      <?php if ($stats['by_funding']): $max = $maxOf($stats['by_funding'], 'trained'); ?>
      <div class="panel" style="overflow:hidden">
        <div class="panel-head"><h3>По источникам финансирования</h3></div>
        <div class="table-wrap"><table class="table stats-table">
          <thead><tr><th>Источник</th><th class="num">Курсов</th><th class="num">Обучено</th><th style="width:30%"></th></tr></thead>
          <tbody>
          <?php foreach ($stats['by_funding'] as $r): ?>
            <tr><td><?= h($r['title']) ?></td><td class="num"><?= (int)$r['courses'] ?></td><td class="num t-strong"><?= (int)$r['trained'] ?></td><td><?= $bar($r['trained'], $max, 'sand') ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
      </div>
      <?php endif; ?>
      <?php if ($stats['by_month']): $max = $maxOf($stats['by_month'], 'trained'); ?>
      <div class="panel panel-pad">
        <h3 style="margin:0 0 .8rem">По месяцам окончания</h3>
        <div class="month-bars">
          <?php foreach ($stats['by_month'] as $r): ?>
            <div class="month-bar" title="<?= h($r['title']) ?>: <?= (int)$r['trained'] ?> обученных, курсов <?= (int)$r['courses'] ?>">
              <b><?= (int)$r['trained'] ?></b>
              <span style="height:<?= $max > 0 ? max(4, (int)round($r['trained'] / $max * 100)) : 4 ?>%"></span>
              <small><?= h(mb_substr($r['title'], 0, 3)) ?></small>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($stats['teachers']): $max = $maxOf($stats['teachers'], 'total'); ?>
  <div class="panel" style="overflow:hidden">
    <div class="panel-head"><h3>Нагрузка преподавателей, часов</h3></div>
    <div class="table-wrap"><table class="table stats-table">
      <thead><tr><th>Преподаватель</th><th class="num">Курсов</th><th class="num">Занятий</th><th class="num">Лекции</th><th class="num">Практика</th><th class="num">Самост.</th><th class="num">Аттестация</th><th class="num">Всего</th><th style="width:18%"></th></tr></thead>
      <tbody>
      <?php foreach ($stats['teachers'] as $r): ?>
        <tr><td class="t-strong"><?= h($r['title']) ?></td><td class="num"><?= (int)$r['courses'] ?></td><td class="num"><?= (int)$r['sessions'] ?></td><td class="num"><?= h($num($r['lecture'])) ?></td><td class="num"><?= h($num($r['practice'])) ?></td><td class="num"><?= h($num($r['self'])) ?></td><td class="num"><?= h($num($r['attestation'])) ?></td><td class="num t-strong"><?= h($num($r['total'])) ?></td><td><?= $bar($r['total'], $max, 'rose') ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
  <?php endif; ?>

  <?php if ($stats['courses']): ?>
  <details class="panel panel-pad">
    <summary class="t-strong">Курсы периода: <?= count($stats['courses']) ?></summary>
    <div class="table-wrap" style="margin-top:.8rem"><table class="table">
      <thead><tr><th>Код</th><th>Программа</th><th>Окончание</th><th>Финансирование</th><th>Статус</th></tr></thead>
      <tbody>
      <?php foreach ($stats['courses'] as $c): ?>
        <tr><td><a class="t-code" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']))) ?>"><?= h($c['code']) ?></a></td><td><?= h($c['program_title']) ?></td><td><?= h(format_date($c['end_date'])) ?></td><td><?= h($c['funding_type'] ?: '—') ?></td><td><?= h($c['status']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </details>
  <?php endif; ?>
</div>
