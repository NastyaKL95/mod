<?php $pg = paginate($found); ?>
<?php
$viewMode = $viewMode ?? 'list';
$calMode = $calMode ?? 'month';
$calDate = $calDate ?? date('Y-m-d');
$weekdays = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];
$monthNames = [1=>'январь',2=>'февраль',3=>'март',4=>'апрель',5=>'май',6=>'июнь',7=>'июль',8=>'август',9=>'сентябрь',10=>'октябрь',11=>'ноябрь',12=>'декабрь'];
$queryBase = static function (array $over) use ($filters, $viewMode, $calMode, $calDate): string {
    $params = array_merge(['page' => 'open-courses', 'view' => $viewMode, 'cal' => $calMode, 'date' => $calDate], $filters, $over);
    return url_for('/?' . http_build_query(array_filter($params, static function ($v) {
        return $v !== '' && $v !== null;
    })));
};
$ts = strtotime($calDate) ?: time();
if ($calMode === 'week') {
    $dow = (int)date('N', $ts);
    $weekStart = strtotime('-' . ($dow - 1) . ' days', $ts);
    $prev = date('Y-m-d', strtotime('-7 days', $weekStart));
    $next = date('Y-m-d', strtotime('+7 days', $weekStart));
    $periodLabel = 'неделя ' . date('d.m', $weekStart) . ' — ' . date('d.m.Y', strtotime('+6 days', $weekStart));
    $rangeStart = date('Y-m-d', $weekStart);
    $rangeEnd = date('Y-m-d', strtotime('+6 days', $weekStart));
} else {
    $monthStart = strtotime(date('Y-m-01', $ts));
    $prev = date('Y-m-d', strtotime('-1 month', $monthStart));
    $next = date('Y-m-d', strtotime('+1 month', $monthStart));
    $periodLabel = $monthNames[(int)date('n', $monthStart)] . ' ' . date('Y', $monthStart);
    $rangeStart = date('Y-m-01', $monthStart);
    $rangeEnd = date('Y-m-t', $monthStart);
}
$byDate = [];
foreach ($found as $c) {
    $sessions = $c['sessions'] ?? [];
    if (($c['program_kind'] ?? '') === 'ПП' && count($sessions) > 1) {
        foreach ($sessions as $session) {
            $d = (string)($session['start_date'] ?? '');
            if ($d === '') {
                continue;
            }
            $item = $c;
            $item['session_label'] = course_session_label($session);
            $byDate[$d][] = $item;
        }
        continue;
    }
    $d = (string)($c['start_date'] ?? '');
    if ($d === '') {
        continue;
    }
    $byDate[$d][] = $c;
}
?>
<div class="space-y" style="margin-top:.5rem">
  <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:1rem;align-items:flex-end">
    <div>
      <div class="eyebrow">Повышение квалификации и переподготовка</div>
      <h2 class="section-title" style="margin:.3rem 0 .4rem">Поиск курсов</h2>
      <p class="muted" style="margin:0;max-width:760px">Найдите курс по названию, теме или месту и уточните фильтрами. На курсы с открытым набором можно сразу записаться: нажмите «Записаться», зарегистрируйтесь — и попадёте к заявке на выбранный курс.</p>
    </div>
    <div class="segmented" style="margin:0">
      <a class="<?= $viewMode === 'list' ? 'active' : '' ?>" href="<?= h($queryBase(['view' => 'list'])) ?>">Список</a>
      <a class="<?= $viewMode === 'calendar' ? 'active' : '' ?>" href="<?= h($queryBase(['view' => 'calendar'])) ?>">Календарь записи</a>
    </div>
  </div>
  <?php $cf = $filters; $co = $filterOptions; $cfFound = count($found); require __DIR__ . '/../views/partials/course_filters.php'; ?>

  <?php if ($viewMode === 'calendar'): ?>
  <div class="panel panel-pad">
    <div class="cal-toolbar">
      <div class="cal-nav">
        <a class="btn btn-ghost btn-sm" href="<?= h($queryBase(['date' => $prev])) ?>" aria-label="Назад">←</a>
        <a class="btn btn-ghost btn-sm" href="<?= h($queryBase(['date' => date('Y-m-d')])) ?>">Сегодня</a>
        <a class="btn btn-ghost btn-sm" href="<?= h($queryBase(['date' => $next])) ?>" aria-label="Вперёд">→</a>
        <strong class="cal-period"><?= h($periodLabel) ?></strong>
      </div>
      <div class="segmented" style="margin:0">
        <a class="<?= $calMode === 'week' ? 'active' : '' ?>" href="<?= h($queryBase(['cal' => 'week'])) ?>">Неделя</a>
        <a class="<?= $calMode === 'month' ? 'active' : '' ?>" href="<?= h($queryBase(['cal' => 'month'])) ?>">Месяц</a>
      </div>
    </div>
    <p class="muted" style="margin:.8rem 0 0">Показаны даты <b>начала</b> курсов и сессий переподготовки из текущего поиска. Нажмите на курс, чтобы записаться.</p>
  </div>
  <div class="panel" style="overflow:hidden">
    <div class="cal-wrap">
      <?php if ($calMode === 'week'): ?>
        <div class="cal-week">
          <?php for ($i = 0; $i < 7; $i++):
            $day = date('Y-m-d', strtotime('+' . $i . ' days', strtotime($rangeStart)));
            $items = $byDate[$day] ?? [];
            $isToday = $day === date('Y-m-d');
            $isWeekend = $i >= 5;
          ?>
            <div class="cal-day<?= $isToday ? ' today' : '' ?><?= $isWeekend ? ' weekend' : '' ?>">
              <div class="cal-day-head"><?= h($weekdays[$i]) ?> <strong><?= h(date('d.m', strtotime($day))) ?></strong></div>
              <div class="cal-day-body">
                <?php if (!$items): ?><div class="cal-empty">—</div><?php endif; ?>
                <?php foreach ($items as $c): $isOpen = !isset($c['is_open']) || (int)$c['is_open']; ?>
                  <a class="cal-event c<?= course_color_index((string)$c['code']) ?>" href="<?= h(url_for('/?page=register&course=' . urlencode($c['id']))) ?>" title="<?= h($c['program_title']) ?>">
                    <div class="cal-code"><?= h($c['code']) ?><?= !empty($c['session_label']) ? ' · ' . h($c['session_label']) : '' ?><?= $isOpen ? '' : ' · скоро' ?></div>
                    <div class="cal-topic"><?= h($c['program_title']) ?></div>
                    <div class="cal-meta"><?= (int)$c['hours'] ?> ч.<?= $c['format'] ? ' · ' . h($c['format']) : '' ?></div>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endfor; ?>
        </div>
      <?php else:
        $firstDow = (int)date('N', strtotime($rangeStart));
        $daysInMonth = (int)date('t', strtotime($rangeStart));
        $cells = [];
        for ($i = 1; $i < $firstDow; $i++) {
            $cells[] = null;
        }
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $cells[] = date('Y-m-d', strtotime(date('Y-m-', strtotime($rangeStart)) . sprintf('%02d', $d)));
        }
        while (count($cells) % 7 !== 0) {
            $cells[] = null;
        }
      ?>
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
              <?php foreach ($shown as $c): ?>
                <a class="cal-event c<?= course_color_index((string)$c['code']) ?>" href="<?= h(url_for('/?page=register&course=' . urlencode($c['id']))) ?>" title="<?= h($c['program_title'] . (!empty($c['session_label']) ? ' · ' . $c['session_label'] : '')) ?>"><?= h($c['code']) ?><?= !empty($c['session_label']) ? ' · ' . h($c['session_label']) : '' ?></a>
              <?php endforeach; ?>
              <?php if ($more > 0): ?><div class="cal-more">ещё <?= $more ?></div><?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <?php else: ?>
  <?php $openCourses = $pg['rows']; $cardsEmpty = $filters['q'] !== '' || course_filters_active($filters)
      ? 'По запросу ничего не нашлось. Попробуйте убрать часть фильтров или выбрать «Все предстоящие».'
      : null; require __DIR__ . '/../views/partials/open_course_cards.php'; ?>
  <?php if ($pg['pages'] > 1): ?><div class="panel" style="overflow:hidden"><?php require __DIR__ . '/../views/partials/pager.php'; ?></div><?php endif; ?>
  <?php endif; ?>
</div>
