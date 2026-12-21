<?php
$t = $st['total'];
$num = static function ($v): string {
    $v = (float)$v;
    return $v == floor($v) ? number_format($v, 0, ',', ' ') : number_format($v, 1, ',', ' ');
};
$pctText = static function (?float $v): string {
    return $v === null ? '—' : number_format($v, 1, ',', ' ') . '%';
};
$link = static function (array $over) use ($st, $metric): string {
    $p = array_filter(array_merge(['page' => 'state-task', 'year' => $st['year'], 'kind' => $st['kind'], 'metric' => $metric], $over), static function ($v) { return $v !== '' && $v !== null; });
    return '/?' . http_build_query($p);
};
$tone = static function (?float $pct): string {
    return $pct === null ? 'mute' : ($pct >= 100 ? 'ok' : ($pct >= 90 ? 'warn' : 'danger'));
};
$x = $metric === 'h' ? 'h' : 'l';
$unit = $x === 'h' ? 'чел.-ч' : 'слуш.';
$cumMax = 1;
foreach ($st['months'] as $m) {
    $cumMax = max($cumMax, $m['cum_plan_' . $x], $m['cum_fact_' . $x] + $m['cum_exp_' . $x]);
}
$isCurrent = $st['year'] === (int)date('Y');
$lagL = $t['fact_l'] - $t['plan_to_date_l'];
$lagH = $t['fact_h'] - $t['plan_to_date_h'];
$card = static function (string $title, int $fact, int $plan, ?float $pct, int $toDate, string $unit) use ($num, $pctText, $tone, $isCurrent): string {
    $w = $plan > 0 ? min(100, (int)round($fact * 100 / $plan)) : 0;
    $mark = $plan > 0 && $isCurrent ? min(100, (int)round($toDate * 100 / $plan)) : null;
    return '<div class="st-card"><div class="st-card-head"><span>' . h($title) . '</span><span class="badge ' . $tone($pct) . '">' . h($pctText($pct)) . '</span></div>'
        . '<div class="st-card-num"><b>' . h($num($fact)) . '</b> <small>из ' . h($plan > 0 ? $num($plan) : '—') . ' ' . h($unit) . '</small></div>'
        . '<div class="st-progress"><span style="width:' . $w . '%"></span>' . ($mark !== null ? '<i style="left:' . $mark . '%" title="План на сегодня: ' . h($num($toDate)) . '"></i>' : '') . '</div></div>';
};
?>
<?php require __DIR__ . '/../views/partials/reports_tabs.php'; ?>
<div class="space-y">
  <div class="panel panel-pad">
    <form method="get" action="<?= h(url_for('/')) ?>" class="stats-filters">
      <input type="hidden" name="page" value="state-task">
      <input type="hidden" name="metric" value="<?= h($metric) ?>">
      <div class="field" style="margin:0"><label>Год</label>
        <select name="year" onchange="this.form.submit()"><?php foreach ($years as $y): ?><option <?= $y === $st['year'] ? 'selected' : '' ?>><?= $y ?></option><?php endforeach; ?></select>
      </div>
      <div class="field" style="margin:0"><label>Вид программ</label>
        <select name="kind" onchange="this.form.submit()"><option value="">ПК и ПП</option><?php foreach (state_task_kinds() as $k => $label): ?><option value="<?= h($k) ?>" <?= $st['kind'] === $k ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select>
      </div>
      <noscript><button class="btn btn-primary" type="submit">Показать</button></noscript>
      <a class="btn btn-ghost" href="<?= h(url_for('/actions/state_task_export.php?' . http_build_query(['year' => $st['year'], 'kind' => $st['kind']]))) ?>">Выгрузить в Excel</a>
      <?php if ($canEditPlan): ?><a class="btn btn-soft" href="#plan">План на <?= $st['year'] ?> год</a><?php endif; ?>
    </form>
    <p class="hint" style="margin:.6rem 0 0">Курсы с финансированием «госзадание» (кроме отменённых), по дате окончания. <b>Факт</b> — зачисленные и завершившие обучение на уже закончившихся курсах, человеко-часы — слушатели × часы курса.
      <b>Ожидается</b> — по курсам, которые идут или впереди: зачисленные, а если зачисления ещё не было — плановое число слушателей курса.</p>
  </div>

  <?php if (!$st['has_plan']): ?>
    <div class="flash warn" style="margin:0">План госзадания на <?= $st['year'] ?> год не введён — показан только факт.<?= $canEditPlan ? ' Заполните план по кварталам <a class="link" href="#plan">внизу страницы</a>.' : ' План вводит управляющий курсами или администратор.' ?></div>
  <?php endif; ?>

  <div class="st-cards">
    <?= $card('Слушатели', $t['fact_l'], $t['plan_l'], $t['pct_l'], $t['plan_to_date_l'], 'слуш.') ?>
    <?= $card('Человеко-часы', $t['fact_h'], $t['plan_h'], $t['pct_h'], $t['plan_to_date_h'], 'чел.-ч') ?>
    <div class="st-card">
      <div class="st-card-head"><span>Прогноз на конец года</span><span class="badge <?= $tone($t['forecast_pct_' . $x]) ?>"><?= h($pctText($t['forecast_pct_' . $x])) ?></span></div>
      <div class="st-card-num"><b><?= h($num($t['forecast_l'])) ?></b> <small>слуш.</small> · <b><?= h($num($t['forecast_h'])) ?></b> <small>чел.-ч</small></div>
      <div class="hint">ещё ожидается <?= h($num($t['exp_l'])) ?> слуш. на <?= (int)$t['courses_ahead'] ?> <?= plural_ru((int)$t['courses_ahead'], 'курсе', 'курсах', 'курсах') ?></div>
    </div>
    <div class="st-card">
      <?php if (!$st['has_plan']): ?>
        <div class="st-card-head"><span>До плана</span></div><div class="st-card-num"><b>—</b></div><div class="hint">нет плана</div>
      <?php elseif ($t['gap_l'] > 0 || $t['gap_h'] > 0): ?>
        <div class="st-card-head"><span>Не хватает до плана</span><span class="badge danger">риск</span></div>
        <div class="st-card-num"><b><?= h($num($t['gap_l'])) ?></b> <small>слуш.</small> · <b><?= h($num($t['gap_h'])) ?></b> <small>чел.-ч</small></div>
        <div class="hint"><?= $t['courses_needed'] ? 'нужно ещё около ' . (int)$t['courses_needed'] . ' ' . plural_ru((int)$t['courses_needed'], 'курса', 'курсов', 'курсов') . ' при средней группе ' . h($num($t['avg_group'])) . ' чел.' : 'с учётом всех запланированных курсов' ?></div>
      <?php else: ?>
        <div class="st-card-head"><span>До плана</span><span class="badge ok">выполняется</span></div>
        <div class="st-card-num"><b>+<?= h($num($t['forecast_l'] - $t['plan_l'])) ?></b> <small>слуш. сверх плана</small></div>
        <div class="hint">с учётом идущих и запланированных курсов</div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($st['has_plan'] && $isCurrent): ?>
    <p class="st-status <?= $lagL < 0 ? 'is-behind' : 'is-ahead' ?>">На <?= h(format_date($st['today'])) ?> по плану должно быть обучено <b><?= h($num($t['plan_to_date_l'])) ?></b> слуш. и <b><?= h($num($t['plan_to_date_h'])) ?></b> чел.-ч,
      фактически — <b><?= h($num($t['fact_l'])) ?></b> и <b><?= h($num($t['fact_h'])) ?></b>:
      <?= $lagL < 0 ? 'отставание ' . h($num(-$lagL)) . ' слуш.' : 'опережение ' . h($num($lagL)) . ' слуш.' ?>,
      <?= $lagH < 0 ? 'отставание ' . h($num(-$lagH)) . ' чел.-ч' : 'опережение ' . h($num($lagH)) . ' чел.-ч' ?>.</p>
  <?php endif; ?>

  <div class="panel panel-pad">
    <div class="st-head">
      <h3 style="margin:0">Нарастающим итогом по месяцам</h3>
      <div class="segmented segmented-sm">
        <a class="<?= $x === 'l' ? 'active' : '' ?>" href="<?= h(url_for($link(['metric' => 'l']))) ?>">Слушатели</a>
        <a class="<?= $x === 'h' ? 'active' : '' ?>" href="<?= h(url_for($link(['metric' => 'h']))) ?>">Человеко-часы</a>
      </div>
    </div>
    <div class="st-chart">
      <?php foreach ($st['months'] as $m): ?>
        <?php
          $cFact = $m['cum_fact_' . $x];
          $cPlan = $m['cum_plan_' . $x];
          $cExp = $m['cum_exp_' . $x];
        ?>
        <div class="st-col <?= $m['past'] ? '' : 'is-future' ?>" title="<?= h($m['title']) ?>: факт <?= h($num($cFact)) ?>, план <?= h($num($cPlan)) ?> <?= h($unit) ?><?= $cExp ? ', с ожидаемыми ' . h($num($cFact + $cExp)) : '' ?>">
          <div class="st-col-area">
            <span class="st-fact" style="height:<?= round($cFact / $cumMax * 100, 2) ?>%"></span>
            <?php if ($cExp > 0): ?><span class="st-exp" style="bottom:<?= round($cFact / $cumMax * 100, 2) ?>%;height:<?= round($cExp / $cumMax * 100, 2) ?>%"></span><?php endif; ?>
            <?php if ($cPlan > 0): ?><i class="st-plan" style="bottom:<?= round($cPlan / $cumMax * 100, 2) ?>%"></i><?php endif; ?>
          </div>
          <small><?= h(mb_substr($m['title'], 0, 3)) ?></small>
        </div>
      <?php endforeach; ?>
    </div>
    <ul class="legend"><li><i style="background:var(--brand)"></i> факт нарастающим</li><li><i style="background:#d9773a;height:3px"></i> план нарастающим</li><li><i style="background:#cdd3ec"></i> ожидается по идущим и будущим курсам</li></ul>
  </div>

  <div class="panel" style="overflow:hidden">
    <div class="panel-pad" style="padding-bottom:0"><h3 style="margin:0">По кварталам</h3></div>
    <div class="table-wrap"><table class="table st-table">
      <thead><tr><th>Период</th><th class="num">План, слуш.</th><th class="num">Факт</th><th class="num">Ожидается</th><th>Выполнение</th><th class="num">План, чел.-ч</th><th class="num">Факт</th><th class="num">Ожидается</th><th>Выполнение</th></tr></thead>
      <tbody>
      <?php foreach (array_merge($st['quarters'], [$t + ['title' => 'Итого за год', 'is_total' => true]]) as $q): ?>
        <?php $pl = state_task_pct($q['fact_l'], $q['plan_l']); $ph = state_task_pct($q['fact_h'], $q['plan_h']); ?>
        <tr class="<?= !empty($q['is_total']) ? 'st-total' : '' ?>">
          <td><?= h($q['title']) ?><div class="hint">курсов: <?= (int)$q['courses_done'] ?><?= $q['courses_ahead'] ? ' + ' . (int)$q['courses_ahead'] . ' впереди' : '' ?></div></td>
          <td class="num"><?= h($num($q['plan_l'])) ?></td><td class="num"><b><?= h($num($q['fact_l'])) ?></b></td><td class="num"><?= $q['exp_l'] ? h($num($q['exp_l'])) : '—' ?></td>
          <td><span class="badge <?= $tone($pl) ?>"><?= h($pctText($pl)) ?></span></td>
          <td class="num"><?= h($num($q['plan_h'])) ?></td><td class="num"><b><?= h($num($q['fact_h'])) ?></b></td><td class="num"><?= $q['exp_h'] ? h($num($q['exp_h'])) : '—' ?></td>
          <td><span class="badge <?= $tone($ph) ?>"><?= h($pctText($ph)) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>

  <div class="<?= $st['kind'] === '' ? 'grid-2 ' : '' ?>st-grid">
    <?php if ($st['kind'] === ''): ?>
    <div class="panel" style="overflow:hidden">
      <div class="panel-pad" style="padding-bottom:0"><h3 style="margin:0">По видам программ</h3></div>
      <div class="table-wrap"><table class="table st-table">
        <thead><tr><th>Вид</th><th class="num">Слушатели: факт / план</th><th class="num">Чел.-ч: факт / план</th></tr></thead>
        <tbody>
        <?php foreach ($st['by_kind'] as $k): ?>
          <tr><td><?= h($k['title']) ?></td>
            <td class="num"><b><?= h($num($k['fact_l'])) ?></b> / <?= h($num($k['plan_l'])) ?> <span class="badge <?= $tone(state_task_pct($k['fact_l'], $k['plan_l'])) ?>"><?= h($pctText(state_task_pct($k['fact_l'], $k['plan_l']))) ?></span></td>
            <td class="num"><b><?= h($num($k['fact_h'])) ?></b> / <?= h($num($k['plan_h'])) ?> <span class="badge <?= $tone(state_task_pct($k['fact_h'], $k['plan_h'])) ?>"><?= h($pctText(state_task_pct($k['fact_h'], $k['plan_h']))) ?></span></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
    <?php endif; ?>
    <div class="panel" style="overflow:hidden">
      <div class="panel-pad" style="padding-bottom:0"><h3 style="margin:0">Вклад кафедр</h3></div>
      <div class="table-wrap"><table class="table st-table">
        <thead><tr><th>Кафедра</th><th class="num">Слушатели</th><th class="num">Чел.-ч</th><th class="num">Курсов</th></tr></thead>
        <tbody>
        <?php foreach ($st['by_dept'] as $d): ?>
          <tr><td><?= h($d['title']) ?></td>
            <td class="num"><b><?= h($num($d['fact_l'])) ?></b><?= $d['exp_l'] ? ' <span class="hint">+' . h($num($d['exp_l'])) . '</span>' : '' ?></td>
            <td class="num"><b><?= h($num($d['fact_h'])) ?></b><?= $d['exp_h'] ? ' <span class="hint">+' . h($num($d['exp_h'])) . '</span>' : '' ?></td>
            <td class="num"><?= (int)$d['courses_done'] ?><?= $d['courses_ahead'] ? ' <span class="hint">+' . (int)$d['courses_ahead'] . '</span>' : '' ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$st['by_dept']): ?><tr><td colspan="4" class="empty">Нет курсов</td></tr><?php endif; ?>
        </tbody>
      </table></div>
      <p class="hint panel-pad" style="margin:0">«+» — ожидается по идущим и будущим курсам.</p>
    </div>
  </div>

  <details class="panel drawer" <?= count($st['courses']) <= 15 ? 'open' : '' ?>>
    <summary>Курсы по госзаданию за <?= $st['year'] ?> год (<?= count($st['courses']) ?>)</summary>
    <div class="table-wrap"><table class="table st-table">
      <thead><tr><th>Курс</th><th>Окончание</th><th>Этап</th><th class="num">План</th><th class="num">Заявки</th><th class="num">Обучено</th><th class="num">Чел.-ч</th></tr></thead>
      <tbody>
      <?php foreach ($st['courses'] as $c): ?>
        <tr>
          <td><a class="link" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']))) ?>"><?= h($c['code']) ?></a> <span class="badge"><?= h($c['program_kind']) ?></span><div class="hint"><?= h($c['program_title']) ?>, <?= (int)$c['hours'] ?> ч</div></td>
          <td style="white-space:nowrap"><?= h(format_date($c['end_date'])) ?></td>
          <td><span class="badge <?= ['done' => 'ok', 'running' => 'info', 'break' => 'warn', 'ahead' => ''][$c['stage']] ?? '' ?>"><?= h(state_task_stage_labels()[$c['stage']] ?? $c['stage']) ?></span></td>
          <td class="num"><?= (int)$c['listeners_planned'] ?: '—' ?></td>
          <td class="num"><?= (int)$c['applied'] ?: '—' ?></td>
          <td class="num"><b><?= (int)$c['trained'] ?></b><?= (int)$c['expelled'] ? '<div class="hint">отчисл. ' . (int)$c['expelled'] . '</div>' : '' ?></td>
          <td class="num"><?= h($num($c['person_hours'])) ?><?= $c['done'] ? '' : '<div class="hint">прогноз</div>' ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$st['courses']): ?><tr><td colspan="7" class="empty">Курсов по госзаданию с окончанием в <?= $st['year'] ?> году нет</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </details>

  <?php if ($canEditPlan): ?>
  <div class="panel panel-pad" id="plan">
    <div class="st-head">
      <h3 style="margin:0">План госзадания на <?= $st['year'] ?> год</h3>
      <?php if ($planMeta): ?><span class="hint">изменён <?= h(format_datetime($planMeta['updated_at'])) ?><?= $planMeta['full_name'] ? ', ' . h(short_name((string)$planMeta['full_name'])) : '' ?></span><?php endif; ?>
    </div>
    <form method="post" action="<?= h(url_for('/actions/state_task_plan.php')) ?>" data-st-plan>
      <input type="hidden" name="year" value="<?= $st['year'] ?>">
      <input type="hidden" name="_return" value="<?= h($link([])) ?>">
      <div class="table-wrap"><table class="table st-plan-table">
        <thead><tr><th>Вид программ</th><th>Показатель</th><?php for ($q = 1; $q <= 4; $q++): ?><th><?= ['I', 'II', 'III', 'IV'][$q - 1] ?> квартал</th><?php endfor; ?><th class="num">За год</th></tr></thead>
        <tbody>
        <?php foreach (state_task_kinds() as $k => $label): ?>
          <?php foreach (['listeners' => 'Слушатели', 'person_hours' => 'Человеко-часы'] as $f => $fl): ?>
            <tr data-st-row>
              <?php if ($f === 'listeners'): ?><td rowspan="2"><b><?= h($k) ?></b><div class="hint"><?= h($label) ?></div></td><?php endif; ?>
              <td><?= h($fl) ?></td>
              <?php for ($q = 1; $q <= 4; $q++): ?>
                <td><input class="input input-sm" name="plan[<?= h($k) ?>][<?= $q ?>][<?= $f ?>]" value="<?= (int)$plan[$k][$q][$f] ?: '' ?>" inputmode="numeric" pattern="\d{0,9}" maxlength="9" placeholder="0"></td>
              <?php endfor; ?>
              <td class="num"><b data-st-sum><?= h($num(array_sum(array_column($plan[$k], $f)))) ?></b></td>
            </tr>
          <?php endforeach; ?>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <div class="st-plan-actions">
        <button class="btn btn-primary" type="submit">Сохранить план</button>
        <?php if ($prevHasPlan): ?><button class="btn btn-ghost" type="submit" name="do" value="copy" onclick="return confirm('Заменить план <?= $st['year'] ?> года планом <?= $st['year'] - 1 ?> года?')">Взять план <?= $st['year'] - 1 ?> года</button><?php endif; ?>
        <span class="hint">Цифры — из государственного задания института: число обученных и объём услуги в человеко-часах. Если в задании только годовые цифры, распределите их по кварталам так, как планируете курсы.</span>
      </div>
    </form>
  </div>
  <?php endif; ?>
</div>
