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
$baseParams = ['kind' => $filters['kind'], 'manager_id' => $filters['manager_id'], 'form' => $filters['form'], 'funding' => $filters['funding'],
    'district' => $filters['district'], 'category' => $filters['category']];
$statusTones = ['планирование' => '#cbd5e1', 'комплектование' => '#e2b456', 'текущий' => '#7aa3d6', 'завершен' => '#6670b8'];
$pie = stats_pie($stats['by_district'], 'trained', 10);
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
      <div class="field" style="margin:0"><label>Форма обучения</label>
        <select name="form"><option value="">Очно и дистант</option><?php foreach (stats_form_groups() as $k => $label): ?><option value="<?= h($k) ?>" <?= $filters['form'] === $k ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field" style="margin:0"><label>Финансирование</label><?= dict_select($pdo, 'funding_types', 'funding', $filters['funding'], false, 'Все источники') ?></div>
      <div class="field" style="margin:0"><label>Район слушателя</label><?= dict_select($pdo, 'districts', 'district', $filters['district'], false, 'Все районы') ?></div>
      <div class="field" style="margin:0"><label>Категория слушателей</label><?= dict_select($pdo, 'listener_categories', 'category', $filters['category'], false, 'Все категории') ?></div>
      <button class="btn btn-primary" type="submit">Показать</button>
      <a class="btn btn-ghost" href="<?= h(url_for('/actions/stats_export.php' . $link([]))) ?>">Выгрузить в Excel</a>
    </form>
    <div class="stats-presets">
      <?php foreach ($presets as $label => [$pf, $pt]): ?>
        <a class="chip <?= $filters['from'] === $pf && $filters['to'] === $pt ? 'active' : '' ?>" href="<?= h(url_for('/' . $link(['page' => 'stats', 'from' => $pf, 'to' => $pt]))) ?>"><?= h($label) ?></a>
      <?php endforeach; ?>
    </div>
    <p class="hint" style="margin:.6rem 0 0">Учитываются курсы, которые заканчиваются в выбранном периоде (кроме отменённых). Обученные — слушатели со статусом «зачислен» или «завершил обучение»<?= scope_manager_id($user) !== null ? '; показаны только ваши курсы' : '' ?>. Нагрузка преподавателей считается по занятиям в расписании за период. Дистант — заочные с применением ДО и дистанционные курсы, остальные формы — очно. Фильтр по району отбирает слушателей по району из заявления.</p>
  </div>

  <div class="metrics-grid stats-metrics">
    <?php foreach ([
        ['Курсов', $t['courses'], '◎', 'sand'],
        ['Обучено', $t['trained'], '★', 'sage'],
        ['Выдано документов', $t['issued'], '⎙', 'sky'],
        ['Отчислено', $t['expelled'], '✕', 'rose'],
        ['Человеко-часов', $t['person_hours'], '◷', 'violet'],
        ['Обучено очно', $t['ochno'], '◉', 'sage'],
        ['Обучено дистант', $t['distant'], '⌁', 'sky'],
        ['По госзаданию', $t['state_task'], '₽', 'sand'],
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

  <?php
  $demo = $stats['demographics'] ?? stats_demographics_empty();
  $demoTotal = (int)$demo['total'];
  $demoTable = static function (string $title, array $labels, array $counts) use ($demoTotal, $num, $bar, $maxOf): void {
      $rows = stats_distribution_rows($labels, $counts, $demoTotal);
      $max = $maxOf($rows, 'count');
      ?>
      <div class="panel" style="overflow:hidden">
        <div class="panel-head"><h3><?= h($title) ?></h3><?php if ($demoTotal): ?><span class="hint">из <?= h($num($demoTotal)) ?> обученных</span><?php endif; ?></div>
        <?php if ($demoTotal): ?>
        <div class="table-wrap"><table class="table stats-table">
          <thead><tr><th>Категория</th><th class="num">Кол-во</th><th style="width:28%"></th><th class="num">Доля</th></tr></thead>
          <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= h($r['title']) ?></td>
              <td class="num t-strong"><?= (int)$r['count'] ?></td>
              <td><?= $bar($r['count'], $max, 'sage') ?></td>
              <td class="num"><?= h(number_format($r['percent'], 1, ',', '')) ?>%</td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
        <?php else: ?><div class="panel-pad empty">Нет обученных за период</div><?php endif; ?>
      </div>
      <?php
  };
  ?>
  <div class="panel panel-pad">
    <h3 style="margin:0 0 .35rem">Состав слушателей</h3>
    <p class="hint" style="margin:0">Те же разрезы, что в архиве потоков Moodle: пол, возраст на дату начала курса, стаж в должности и педагогический стаж — по данным заявления обученных слушателей.</p>
    <?php if ($demoTotal): ?>
      <p style="margin:.55rem 0 0">Всего обученных в выборке: <b><?= h($num($demoTotal)) ?></b>
        · М <?= (int)$demo['gender']['male'] ?> / Ж <?= (int)$demo['gender']['female'] ?><?php if ((int)$demo['gender']['unknown']): ?> · не указано <?= (int)$demo['gender']['unknown'] ?><?php endif; ?></p>
    <?php endif; ?>
  </div>
  <div class="grid-2" style="align-items:start">
    <?php $demoTable('Пол', stats_gender_labels(), $demo['gender']); ?>
    <?php $demoTable('Возраст', stats_age_labels(), $demo['age']); ?>
  </div>
  <div class="grid-2" style="align-items:start">
    <?php $demoTable('Стаж в должности', stats_experience_labels(), $demo['experience_position']); ?>
    <?php $demoTable('Педагогический стаж', stats_experience_labels(), $demo['pedagogical_experience']); ?>
  </div>

  <div class="grid-2" style="align-items:start">
    <div class="panel panel-pad">
      <h3 style="margin:0 0 .3rem">Курсы по месяцам начала</h3>
      <p class="hint" style="margin:0 0 .8rem">Курсы, у которых в этом месяце начинается курс или отдельная сессия. Цифра над столбцом — число курсов.</p>
      <?php if ($stats['by_start_month']): $max = $maxOf($stats['by_start_month'], 'courses'); ?>
      <div class="month-bars month-stack">
        <?php foreach ($stats['by_start_month'] as $r): ?>
          <div class="month-bar" title="<?= h($r['title']) ?>: курсов <?= (int)$r['courses'] ?>, слушателей <?= (int)$r['listeners'] ?>">
            <b><?= (int)$r['courses'] ?></b>
            <span class="stack" style="height:<?= $max > 0 ? max(4, (int)round($r['courses'] / $max * 100)) : 4 ?>%">
              <?php foreach ($r['statuses'] as $st => $n): ?><i style="flex:<?= (int)$n ?>;background:<?= h($statusTones[$st] ?? '#c2b8e3') ?>"></i><?php endforeach; ?>
            </span>
            <small><?= h(mb_substr($r['title'], 0, 3)) ?></small>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="legend"><?php foreach ($statusTones as $st => $color): ?><span><i style="background:<?= h($color) ?>"></i><?= h($st) ?></span><?php endforeach; ?></div>
      <?php else: ?><div class="empty">Нет курсов с началом в периоде</div><?php endif; ?>
    </div>

    <div class="panel" style="overflow:hidden">
      <div class="panel-head"><h3>Ближайшие курсы</h3></div>
      <?php if ($stats['upcoming']): ?>
      <div class="table-wrap"><table class="table stats-table">
        <thead><tr><th>Курс</th><th>Даты</th><th>Форма</th><th class="num" title="Заявки на рассмотрении, подтверждённые и зачисленные / план слушателей">Записалось</th></tr></thead>
        <tbody>
        <?php foreach ($stats['upcoming'] as $c): $fill = (int)$c['capacity'] > 0 ? (int)$c['listeners'] / (int)$c['capacity'] : 0; ?>
          <tr>
            <td><a class="t-code" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']))) ?>"><?= h($c['code']) ?></a> <?= h($c['program_title']) ?><div class="hint"><?= h($c['status']) ?> · <?= h($c['funding_type'] ?: 'финансирование не указано') ?></div></td>
            <td style="white-space:nowrap"><?= h(format_date($c['next_start'] ?: $c['start_date'])) ?><?php if (!empty($c['next_session']) && (int)$c['next_session'] > 1): ?><div class="hint"><?= (int)$c['next_session'] ?> сессия</div><?php elseif (!empty($c['start_date']) && ($c['next_start'] ?? '') !== '' && $c['next_start'] !== $c['start_date']): ?><div class="hint">начало курса <?= h(format_date($c['start_date'])) ?></div><?php endif; ?><div class="hint">до <?= h(format_date($c['end_date'])) ?></div></td>
            <td><span class="badge <?= stats_form_group((string)$c['format']) === 'distant' ? 'info' : '' ?>"><?= h(stats_form_groups()[stats_form_group((string)$c['format'])]) ?></span></td>
            <td class="num"><b><?= (int)$c['listeners'] ?></b><?php if ((int)$c['capacity'] > 0): ?> / <?= (int)$c['capacity'] ?><?= $bar($fill * 100, 100, $fill >= 1 ? 'rose' : 'sage') ?><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php else: ?><div class="panel-pad empty">Ближайших курсов нет</div><?php endif; ?>
    </div>
  </div>

  <div class="grid-2" style="align-items:start">
    <div class="panel panel-pad">
      <h3 style="margin:0 0 .8rem">Очно и дистант</h3>
      <?php $formMax = $maxOf($stats['by_form'], 'trained'); ?>
      <div class="form-split">
        <?php foreach ($stats['by_form'] as $r): ?>
          <a class="form-split-card <?= $filters['form'] === $r['key'] ? 'active' : '' ?>" href="<?= h(url_for('/' . $link(['page' => 'stats', 'form' => $filters['form'] === $r['key'] ? '' : $r['key']]))) ?>">
            <span class="muted"><?= h($r['title']) ?></span>
            <b><?= h($num($r['trained'])) ?></b>
            <small>обучено · курсов <?= (int)$r['courses'] ?> · <?= h($num($r['person_hours'])) ?> чел.-ч</small>
            <?= $bar($r['trained'], $formMax, $r['key'] === 'distant' ? 'sky' : 'sage') ?>
          </a>
        <?php endforeach; ?>
      </div>
      <?php if ($stats['by_format']): ?>
      <table class="table stats-table" style="margin-top:.8rem">
        <thead><tr><th>Форма проведения</th><th class="num">Курсов</th><th class="num">Обучено</th></tr></thead>
        <tbody><?php foreach ($stats['by_format'] as $r): ?><tr><td><?= h($r['title']) ?> <span class="hint">· <?= h(mb_strtolower(stats_form_groups()[$r['group']])) ?></span></td><td class="num"><?= (int)$r['courses'] ?></td><td class="num t-strong"><?= (int)$r['trained'] ?></td></tr><?php endforeach; ?></tbody>
      </table>
      <?php endif; ?>
    </div>

    <div class="panel panel-pad">
      <h3 style="margin:0 0 .8rem">Обучено по районам</h3>
      <?php if ($pie['slices']): ?>
      <div class="pie-wrap">
        <div class="pie" style="background:<?= h($pie['gradient']) ?>"><span><b><?= h($num($pie['total'])) ?></b><small>обучено</small></span></div>
        <ul class="legend legend-col">
          <?php foreach ($pie['slices'] as $sl): ?><li><i style="background:<?= h($sl['color']) ?>"></i><span><?= h($sl['title']) ?></span><b><?= (int)$sl['value'] ?></b><small><?= h(number_format($sl['share'], 1, ',', '')) ?>%</small></li><?php endforeach; ?>
        </ul>
      </div>
      <?php else: ?><div class="empty">Нет обученных за период</div><?php endif; ?>
    </div>
  </div>

  <?php if ($stats['by_org']): ?>
  <div class="panel" style="overflow:hidden">
    <div class="panel-head"><h3>По районам и образовательным организациям</h3><span class="hint">Организация — из справочника (выбор в заявлении) или как вписал слушатель</span></div>
    <div class="org-pivot">
      <?php $maxD = $maxOf($stats['by_org'], 'trained'); foreach ($stats['by_org'] as $i => $d): $maxO = $d['orgs'] ? max($d['orgs']) : 0; ?>
        <details <?= $i === 0 || $filters['district'] !== '' ? 'open' : '' ?>>
          <summary><span class="t-strong"><?= h($d['title']) ?></span><span class="hint"><?= (int)$d['org_count'] ?> орг.</span><b><?= (int)$d['trained'] ?></b><?= $bar($d['trained'], $maxD, 'sky') ?></summary>
          <?php foreach (array_chunk($d['orgs'], 10, true) as $chunkNo => $chunk): ?>
            <?php if ($chunkNo === 1): ?><details class="org-more"><summary>Показать все организации (<?= (int)$d['org_count'] ?>)</summary><?php endif; ?>
            <table class="table stats-table">
              <tbody><?php foreach ($chunk as $name => $n): ?><tr><td><?= h($name) ?></td><td class="num t-strong"><?= (int)$n ?></td><td style="width:30%"><?= $bar($n, $maxO, 'sand') ?></td></tr><?php endforeach; ?></tbody>
            </table>
          <?php endforeach; ?>
          <?php if ($d['org_count'] > 10): ?></details><?php endif; ?>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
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
