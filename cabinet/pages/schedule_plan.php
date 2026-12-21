<?php
/** @var string $year */
/** @var array $years */
/** @var array $filters */
/** @var array $filterOptions */
/** @var array $courses */
/** @var array $summary */
/** @var bool $pdf */
/** @var string $viewMode */
/** @var string $calMode */
/** @var string $calDate */
$viewMode = $viewMode ?? 'list';
$calMode = $calMode ?? 'year';
$calDate = $calDate ?? date('Y-m-d');
$months = schedule_plan_month_names();
$byMonth = schedule_plan_by_month($courses);
$calYear = schedule_plan_calendar_year($year, $courses);
$weekdays = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];
$monthNamesLower = [1 => 'январь', 2 => 'февраль', 3 => 'март', 4 => 'апрель', 5 => 'май', 6 => 'июнь',
    7 => 'июль', 8 => 'август', 9 => 'сентябрь', 10 => 'октябрь', 11 => 'ноябрь', 12 => 'декабрь'];
$logged = isset($user) && is_array($user) && !empty($user['id']);
$canOpenCourse = $logged && can_manage($user);
$qs = static function (array $over = []) use ($year, $filters, $viewMode, $calMode, $calDate): string {
    return http_build_query(array_filter(array_merge([
        'page' => 'schedule-plan',
        'year' => $year,
        'view' => $viewMode,
        'cal' => $calMode,
        'date' => $calDate,
    ], $filters, $over), static function ($v) {
        return $v !== '' && $v !== null;
    }));
};
$exportBase = http_build_query(array_filter(array_merge(['year' => $year], $filters), static function ($v) {
    return $v !== '' && $v !== null;
}));
$courseHref = static function (array $c) use ($canOpenCourse, $logged): string {
    if ($canOpenCourse) {
        return url_for('/?page=course&id=' . urlencode($c['id']));
    }
    $isOpen = ($c['status'] === 'комплектование' && !(int)$c['applications_closed']);
    if ($isOpen) {
        return url_for('/?page=' . ($logged ? 'apply' : 'login') . '&course=' . urlencode($c['id']));
    }
    return url_for('/?page=schedule-plan');
};
$periodOf = static function (array $c): string {
    if (!empty($c['start_date'])) {
        $p = format_date($c['start_date']);
        if (!empty($c['end_date'])) {
            $p .= ' — ' . format_date($c['end_date']);
        }
        return $p;
    }
    return (string)($c['estimated_period'] ?? '—');
};
$sessionsOf = static function (array $c): string {
    $sessions = $c['sessions'] ?? [];
    if (count($sessions) < 2) {
        return '';
    }
    return course_sessions_period_text($sessions);
};
?>
<div class="space-y" style="margin-top:.5rem">
  <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:1rem;align-items:flex-end">
    <div>
      <div class="eyebrow">Для школ и слушателей</div>
      <h2 class="section-title" style="margin:.3rem 0 .4rem">План-график курсов на <?= h($year) ?> год</h2>
      <p class="muted" style="margin:0;max-width:760px">Все курсы учебного года: сроки, форма, категория слушателей и статус набора. Можно смотреть списком или календарём, скачать Excel<?= $pdf ? ' или PDF' : '' ?>.</p>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:.5rem;align-items:center">
      <div class="segmented" style="margin:0">
        <a class="<?= $viewMode === 'list' ? 'active' : '' ?>" href="<?= h(url_for('/?' . $qs(['view' => 'list']))) ?>">Список</a>
        <a class="<?= $viewMode === 'calendar' ? 'active' : '' ?>" href="<?= h(url_for('/?' . $qs(['view' => 'calendar']))) ?>">Календарь</a>
      </div>
      <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/actions/schedule_plan_export.php?' . $exportBase)) ?>">Скачать Excel</a>
      <?php if ($pdf): ?>
        <a class="btn btn-primary btn-sm" href="<?= h(url_for('/actions/schedule_plan_export.php?' . $exportBase . ($exportBase !== '' ? '&' : '') . 'format=pdf')) ?>">Скачать PDF</a>
      <?php endif; ?>
    </div>
  </div>

  <form method="get" action="<?= h(url_for('/')) ?>" class="panel panel-pad plan-filters">
    <input type="hidden" name="page" value="schedule-plan">
    <input type="hidden" name="view" value="<?= h($viewMode) ?>">
    <input type="hidden" name="cal" value="<?= h($calMode) ?>">
    <input type="hidden" name="date" value="<?= h($calDate) ?>">
    <div class="grid-4" style="gap:.75rem 1rem;align-items:end">
      <div class="field"><label>Учебный год</label>
        <select name="year"><?php foreach ($years as $y): ?><option value="<?= h($y) ?>" <?= $y === $year ? 'selected' : '' ?>><?= h($y) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field"><label>Вид</label>
        <select name="kind">
          <option value="">Все</option>
          <?php foreach ($filterOptions['kind'] as $k => $label): ?><option value="<?= h($k) ?>" <?= $filters['kind'] === $k ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>Кафедра / подразделение</label>
        <select name="department">
          <option value="">Все</option>
          <?php foreach ($filterOptions['department'] as $d): ?><option value="<?= h($d) ?>" <?= $filters['department'] === $d ? 'selected' : '' ?>><?= h($d) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>Финансирование</label>
        <select name="funding">
          <option value="">Все</option>
          <?php foreach ($filterOptions['funding'] as $f): ?><option value="<?= h($f) ?>" <?= $filters['funding'] === $f ? 'selected' : '' ?>><?= h($f) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field" style="grid-column:span 2"><label>Поиск</label><input type="search" name="q" value="<?= h($filters['q']) ?>" placeholder="Код, программа, категория, место…"></div>
      <label class="check" style="padding-bottom:.55rem"><input type="checkbox" name="cancelled" value="1" <?= $filters['cancelled'] ? 'checked' : '' ?>> Показать отменённые</label>
      <div style="display:flex;gap:.5rem;justify-content:flex-end;padding-bottom:.15rem">
        <a class="btn btn-ghost" href="<?= h(url_for('/?page=schedule-plan&year=' . urlencode($year) . '&view=' . urlencode($viewMode))) ?>">Сбросить</a>
        <button class="btn btn-primary" type="submit">Показать</button>
      </div>
    </div>
  </form>

  <div class="grid-4">
    <div class="metric-card"><div class="metric-label">Курсов</div><div class="metric-value"><?= (int)$summary['courses'] ?></div></div>
    <div class="metric-card"><div class="metric-label">ПК / ПП</div><div class="metric-value"><?= (int)$summary['pk'] ?> / <?= (int)$summary['pp'] ?></div></div>
    <div class="metric-card"><div class="metric-label">Открыт набор</div><div class="metric-value"><?= (int)$summary['open'] ?></div></div>
    <div class="metric-card"><div class="metric-label">Часов</div><div class="metric-value"><?= (int)$summary['hours'] ?></div></div>
  </div>

  <?php if ($viewMode === 'calendar'): ?>
    <?php
    $ts = strtotime($calDate) ?: time();
    $monthStart = strtotime(date('Y-m-01', $ts));
    $prevMonth = date('Y-m-d', strtotime('-1 month', $monthStart));
    $nextMonth = date('Y-m-d', strtotime('+1 month', $monthStart));
    $periodLabel = $monthNamesLower[(int)date('n', $monthStart)] . ' ' . date('Y', $monthStart);
    $byDate = schedule_plan_by_start_date($courses);
    $bars = [];
    foreach ($courses as $c) {
        $sessionBars = [];
        $sessions = $c['sessions'] ?? [];
        if (($c['program_kind'] ?? '') === 'ПП' && count($sessions) > 1) {
            foreach ($sessions as $session) {
                $bar = schedule_plan_bar([
                    'start_date' => $session['start_date'] ?? '',
                    'end_date' => $session['end_date'] ?? '',
                ], $calYear);
                if ($bar) {
                    $sessionBars[] = ['session' => $session, 'bar' => $bar];
                }
            }
        }
        $bar = schedule_plan_bar($c, $calYear);
        if ($bar || $sessionBars) {
            $bars[] = ['course' => $c, 'bar' => $bar, 'sessionBars' => $sessionBars];
        }
    }
    ?>
    <div class="panel panel-pad">
      <div class="cal-toolbar">
        <div class="cal-nav">
          <?php if ($calMode === 'month'): ?>
            <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?' . $qs(['date' => $prevMonth]))) ?>" aria-label="Назад">←</a>
            <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?' . $qs(['date' => $calYear . date('-m-d')]))) ?>">Сегодня</a>
            <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?' . $qs(['date' => $nextMonth]))) ?>" aria-label="Вперёд">→</a>
            <strong class="cal-period"><?= h($periodLabel) ?></strong>
          <?php else: ?>
            <strong class="cal-period">Календарный год <?= (int)$calYear ?></strong>
          <?php endif; ?>
        </div>
        <div class="segmented" style="margin:0">
          <a class="<?= $calMode === 'year' ? 'active' : '' ?>" href="<?= h(url_for('/?' . $qs(['cal' => 'year']))) ?>">Год</a>
          <a class="<?= $calMode === 'month' ? 'active' : '' ?>" href="<?= h(url_for('/?' . $qs(['cal' => 'month']))) ?>">Месяц</a>
        </div>
      </div>
      <p class="muted" style="margin:.8rem 0 0"><?= $calMode === 'year'
          ? 'Полоски показывают сроки курсов от даты начала до окончания. Нажмите на курс, чтобы открыть его' . ($canOpenCourse ? '' : ' или записаться') . '.'
          : 'В ячейках — дата <b>начала</b> курса. Переключитесь на «Год», чтобы увидеть весь учебный год на одной шкале.' ?></p>
    </div>

    <?php if (!$courses): ?>
      <div class="panel"><div class="empty"><span class="empty-ico">◷</span>По выбранным условиям курсов нет. Измените год или фильтры.</div></div>
    <?php elseif ($calMode === 'year'): ?>
      <div class="panel" style="overflow:hidden">
        <div class="plan-year-wrap">
          <div class="plan-year-head">
            <div class="plan-year-label">Курс</div>
            <div class="plan-year-scale">
              <?php foreach ($months as $m => $name): ?>
                <div class="plan-year-month"><?= h(mb_substr($name, 0, 3)) ?></div>
              <?php endforeach; ?>
            </div>
          </div>
          <?php if (!$bars): ?>
            <div class="panel-pad empty">У курсов нет дат начала — укажите сроки в карточке курса, чтобы они появились на шкале.</div>
          <?php endif; ?>
          <?php foreach ($bars as $row):
              $c = $row['course'];
              $bar = $row['bar'];
              $sessionBars = $row['sessionBars'] ?? [];
              $isOpen = ($c['status'] === 'комплектование' && !(int)$c['applications_closed']);
              $title = $c['code'] . ' · ' . schedule_plan_title($c) . "\n" . $periodOf($c) . ' · ' . schedule_plan_status_label($c);
              $trackH = $sessionBars ? (16 + count($sessionBars) * 28) : 52;
              ?>
            <div class="plan-year-row">
              <div class="plan-year-label">
                <a class="t-strong" href="<?= h($courseHref($c)) ?>"><?= h($c['code']) ?></a>
                <div class="hint"><?= h(schedule_plan_title($c)) ?></div>
                <div class="hint"><?= h($c['program_kind']) ?> · <?= h(schedule_plan_status_label($c)) ?></div>
                <?php if ($sessionsOf($c) !== ''): ?><div class="hint"><?= h($sessionsOf($c)) ?></div><?php endif; ?>
              </div>
              <div class="plan-year-track" style="min-height:<?= (int)$trackH ?>px">
                <?php if ($sessionBars): ?>
                  <?php foreach ($sessionBars as $i => $sb):
                      $sBar = $sb['bar'];
                      $ses = $sb['session'];
                      $sTitle = $c['code'] . ' · ' . course_session_label($ses) . "\n" . format_date($ses['start_date'] ?? null) . ' — ' . format_date($ses['end_date'] ?? ($ses['start_date'] ?? null));
                      ?>
                    <a class="plan-bar plan-bar-session cal-event c<?= course_color_index((string)$c['code']) ?><?= $isOpen ? ' open' : '' ?>"
                       href="<?= h($courseHref($c)) ?>"
                       style="left:<?= $sBar['left'] ?>%;width:<?= $sBar['width'] ?>%;top:<?= 8 + $i * 28 ?>px"
                       title="<?= h($sTitle) ?>">
                      <span class="plan-bar-text"><?= h((int)$ses['number'] . ' сессия') ?></span>
                    </a>
                  <?php endforeach; ?>
                <?php elseif ($bar): ?>
                <a class="plan-bar cal-event c<?= course_color_index((string)$c['code']) ?><?= $isOpen ? ' open' : '' ?>"
                   href="<?= h($courseHref($c)) ?>"
                   style="left:<?= $bar['left'] ?>%;width:<?= $bar['width'] ?>%"
                   title="<?= h($title) ?>">
                  <span class="plan-bar-text"><?= h($c['code']) ?> · <?= (int)$c['hours'] ?> ч.</span>
                </a>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php else:
      $firstDow = (int)date('N', $monthStart);
      $daysInMonth = (int)date('t', $monthStart);
      $cells = [];
      for ($i = 1; $i < $firstDow; $i++) {
          $cells[] = null;
      }
      for ($d = 1; $d <= $daysInMonth; $d++) {
          $cells[] = date('Y-m-', $monthStart) . sprintf('%02d', $d);
      }
      while (count($cells) % 7 !== 0) {
          $cells[] = null;
      }
      ?>
      <div class="panel" style="overflow:hidden">
        <div class="cal-wrap">
          <div class="cal-month">
            <?php foreach ($weekdays as $wd): ?><div class="cal-wd"><?= h($wd) ?></div><?php endforeach; ?>
            <?php foreach ($cells as $day):
              if ($day === null): ?><div class="cal-cell out"></div><?php continue; endif;
              $items = $byDate[$day] ?? [];
              $isToday = $day === date('Y-m-d');
              $shown = array_slice($items, 0, 3);
              $more = count($items) - count($shown);
              ?>
              <div class="cal-cell<?= $isToday ? ' today' : '' ?>">
                <div class="cal-cell-num"><?= (int)date('j', strtotime($day)) ?></div>
                <?php foreach ($shown as $c):
                    $isOpen = ($c['status'] === 'комплектование' && !(int)$c['applications_closed']);
                    ?>
                  <a class="cal-event c<?= course_color_index((string)$c['code']) ?>" href="<?= h($courseHref($c)) ?>" title="<?= h(schedule_plan_title($c) . (!empty($c['session_label']) ? ' · ' . $c['session_label'] : '') . ' · ' . schedule_plan_status_label($c)) ?>"><?= h($c['code']) ?><?= !empty($c['session_label']) ? ' · ' . h($c['session_label']) : '' ?></a>
                <?php endforeach; ?>
                <?php if ($more > 0): ?><div class="cal-more">ещё <?= $more ?></div><?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

  <?php elseif (!$courses): ?>
    <div class="panel"><div class="empty"><span class="empty-ico">◷</span>По выбранным условиям курсов нет. Измените год или фильтры.</div></div>
  <?php else: ?>
    <?php foreach ($byMonth as $m => $list): ?>
      <div class="panel" style="overflow:hidden">
        <div class="panel-head"><h3><?= h($m ? $months[$m] : 'Без даты начала') ?> <span class="muted" style="font-weight:500">· <?= count($list) ?></span></h3></div>
        <div class="table-wrap"><table class="table">
          <thead><tr><th>Код</th><th>Программа / курс</th><th>Сроки</th><th>Часы</th><th>Форма</th><th>Категория</th><th>Финанс.</th><th>Статус</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($list as $c):
              $isOpen = ($c['status'] === 'комплектование' && !(int)$c['applications_closed']);
              ?>
            <tr>
              <td><span class="t-strong"><?= h($c['code']) ?></span><div class="hint"><?= h($c['program_kind']) ?></div></td>
              <td>
                <span class="t-strong"><?= h(schedule_plan_title($c)) ?></span>
                <div class="hint"><?= h($c['department']) ?><?= $c['location'] ? ' · ' . h($c['location']) : '' ?></div>
              </td>
              <td class="nowrap"><?= h($periodOf($c)) ?><?php if ($sessionsOf($c) !== ''): ?><div class="hint"><?= h($sessionsOf($c)) ?></div><?php endif; ?></td>
              <td><?= (int)$c['hours'] ?></td>
              <td><?= h($c['format']) ?></td>
              <td><?= h($c['listener_category'] ?: '—') ?></td>
              <td><?= h($c['funding_type']) ?></td>
              <td><span class="badge <?= $isOpen ? 'ok' : ($c['status'] === 'отменен' ? 'danger' : '') ?>"><?= h(schedule_plan_status_label($c)) ?></span></td>
              <td><?php if ($isOpen): ?><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=' . ($logged ? 'apply' : 'login') . '&course=' . urlencode($c['id']))) ?>">Записаться</a><?php elseif ($canOpenCourse): ?><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']))) ?>">Открыть</a><?php endif; ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <p class="hint">План формируется по учебному году курса. Актуальный набор также в разделе <a class="link" href="<?= h(url_for('/?page=open-courses')) ?>">«Поиск курсов»</a>. Ответственным от ОО доступен раздел <a class="link" href="<?= h(url_for('/?page=org-access')) ?>">«Для школ»</a>.</p>
</div>
