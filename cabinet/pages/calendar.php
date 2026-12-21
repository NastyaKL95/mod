<?php
$weekdays = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'];
$query = static function (array $over) use ($mode, $date, $filters): string {
    $params = array_merge([
        'page' => 'calendar',
        'view' => $mode,
        'date' => $date,
        'course' => $filters['course'],
        'teacher' => $filters['teacher'],
        'room' => $filters['room'],
        'conflicts' => $filters['conflicts'] ? '1' : '',
    ], $over);
    return url_for('/?' . http_build_query(array_filter($params, static function ($v) { return $v !== ''; })));
};
$today = date('Y-m-d');
$eventHtml = static function (array $s, bool $compact) use ($conflicts, $user): string {
    $time = $s['_b'] ? minutes_label($s['_b'][0]) . '–' . minutes_label($s['_b'][1]) : (string)$s['start_time'];
    $bad = isset($conflicts[$s['id']]);
    $sessionLabel = !empty($s['session_number']) ? course_session_label(['number' => $s['session_number'], 'title' => $s['session_title'] ?? '']) : '';
    $title = $s['course_code'] . ($sessionLabel !== '' ? ' · ' . $sessionLabel : '') . ' · ' . $s['topic'] . ($bad ? "\nНакладка: " . implode('; ', $conflicts[$s['id']]) : '');
    $href = url_for('/?page=course&id=' . urlencode($s['course_id']) . '&tab=schedule');
    $tag = can_manage($user) || (string)$s['teacher_id'] === (string)$user['id'] ? 'a' : 'div';
    $out = '<' . $tag . ($tag === 'a' ? ' href="' . h($href) . '"' : '') . ' class="cal-event c' . course_color_index((string)$s['course_code']) . ($bad ? ' conflict' : '') . '" title="' . h($title) . '">';
    if ($compact) {
        return $out . '<span class="cal-time">' . h(substr($time, 0, 5)) . '</span> ' . h($s['course_code']) . ($sessionLabel !== '' ? ' · ' . h($sessionLabel) : '') . ($bad ? ' <span class="cal-warn">!</span>' : '') . '</' . $tag . '>';
    }
    $out .= '<div class="cal-time">' . h($time) . ($bad ? ' <span class="cal-warn">накладка</span>' : '') . '</div>';
    $out .= '<div class="cal-code">' . h($s['course_code']) . ($sessionLabel !== '' ? ' · ' . h($sessionLabel) : '') . ($s['group_name'] ? ' · ' . h($s['group_name']) : '') . '</div>';
    $out .= '<div class="cal-topic">' . h($s['topic']) . '</div>';
    $meta = [];
    if (!empty($s['teacher_name'])) {
        $meta[] = h(short_name((string)$s['teacher_name']));
    }
    if (trim((string)$s['room']) !== '') {
        $meta[] = 'ауд. ' . h($s['room']);
    }
    $meta[] = h(rtrim(rtrim(number_format((float)$s['hours'], 1, '.', ''), '0'), '.')) . ' ч';
    return $out . '<div class="cal-meta">' . implode(' · ', $meta) . '</div></' . $tag . '>';
};
?>
<?php require __DIR__ . '/../views/partials/schedule_tabs.php'; ?>
<div class="space-y">
  <div class="panel panel-pad">
    <div class="cal-toolbar">
      <div class="cal-nav">
        <a class="btn btn-ghost btn-sm" href="<?= h($query(['date' => $prev])) ?>" aria-label="Назад">←</a>
        <a class="btn btn-ghost btn-sm" href="<?= h($query(['date' => $today])) ?>">Сегодня</a>
        <a class="btn btn-ghost btn-sm" href="<?= h($query(['date' => $next])) ?>" aria-label="Вперёд">→</a>
        <strong class="cal-period"><?= h($periodLabel) ?></strong>
      </div>
      <div class="segmented" style="margin:0">
        <a class="<?= $mode === 'week' ? 'active' : '' ?>" href="<?= h($query(['view' => 'week'])) ?>">Неделя</a>
        <a class="<?= $mode === 'month' ? 'active' : '' ?>" href="<?= h($query(['view' => 'month'])) ?>">Месяц</a>
      </div>
    </div>
    <form class="cal-filters" method="get" action="<?= h(url_for('/')) ?>">
      <input type="hidden" name="page" value="calendar">
      <input type="hidden" name="view" value="<?= h($mode) ?>">
      <input type="hidden" name="date" value="<?= h($date) ?>">
      <select name="course" class="input-sm"><option value="">Все курсы</option><?php foreach ($courseOpts as $k => $v): ?><option value="<?= h($k) ?>" <?= $filters['course'] === (string)$k ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select>
      <select name="teacher" class="input-sm"><option value="">Все преподаватели</option><?php foreach ($teacherOpts as $k => $v): ?><option value="<?= h($k) ?>" <?= $filters['teacher'] === (string)$k ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select>
      <select name="room" class="input-sm"><option value="">Все аудитории</option><?php foreach ($roomOpts as $k => $v): ?><option value="<?= h($v) ?>" <?= normalize_room($filters['room']) === (string)$k ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select>
      <label class="check"><input type="checkbox" name="conflicts" value="1" <?= $filters['conflicts'] ? 'checked' : '' ?>> только накладки</label>
      <button class="btn btn-primary btn-sm" type="submit">Показать</button>
      <?php if ($filters['course'] !== '' || $filters['teacher'] !== '' || $filters['room'] !== '' || $filters['conflicts']): ?>
        <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=calendar&view=' . $mode . '&date=' . $date)) ?>">Сбросить</a>
      <?php endif; ?>
    </form>
  </div>

  <?php if ($conflictList): ?>
  <div class="panel panel-pad conflict-panel">
    <h3 style="margin:0 0 .6rem">Накладки в расписании: <?= count($conflictList) ?></h3>
    <ul class="conflict-list">
      <?php foreach ($conflictList as $s): ?>
        <li>
          <a class="t-strong" href="<?= h(url_for('/?page=course&id=' . urlencode($s['course_id']) . '&tab=schedule')) ?>"><?= h(format_date($s['session_date'])) ?>, <?= h($s['_b'] ? minutes_label($s['_b'][0]) . '–' . minutes_label($s['_b'][1]) : $s['start_time']) ?> · курс <?= h($s['course_code']) ?></a>
          <span class="muted">«<?= h($s['topic']) ?>»</span>
          <div class="conflict-why"><?= h(implode('; ', $conflicts[$s['id']])) ?></div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <div class="panel cal-wrap">
    <?php if ($mode === 'week'): ?>
      <div class="cal-week">
        <?php for ($i = 0; $i < 7; $i++): $d = date('Y-m-d', strtotime($from . ' +' . $i . ' days')); $events = $byDay[$d] ?? []; ?>
          <div class="cal-day <?= $d === $today ? 'today' : '' ?> <?= $i >= 5 ? 'weekend' : '' ?>">
            <div class="cal-day-head"><span><?= $weekdays[$i] ?></span> <strong><?= date('d.m', strtotime($d)) ?></strong></div>
            <div class="cal-day-body">
              <?php foreach ($events as $s): ?><?= $eventHtml($s, false) ?><?php endforeach; ?>
              <?php if (!$events): ?><div class="cal-empty">—</div><?php endif; ?>
            </div>
          </div>
        <?php endfor; ?>
      </div>
    <?php else: ?>
      <div class="cal-month">
        <?php foreach ($weekdays as $wd): ?><div class="cal-wd"><?= $wd ?></div><?php endforeach; ?>
        <?php for ($d = $gridFrom; $d <= $gridTo; $d = date('Y-m-d', strtotime($d . ' +1 day'))): $events = $byDay[$d] ?? []; $inMonth = $d >= $from && $d <= $to; ?>
          <div class="cal-cell <?= $inMonth ? '' : 'out' ?> <?= $d === $today ? 'today' : '' ?>">
            <a class="cal-cell-num" href="<?= h($query(['view' => 'week', 'date' => $d])) ?>"><?= (int)date('j', strtotime($d)) ?></a>
            <?php foreach (array_slice($events, 0, 4) as $s): ?><?= $eventHtml($s, true) ?><?php endforeach; ?>
            <?php if (count($events) > 4): ?><a class="cal-more" href="<?= h($query(['view' => 'week', 'date' => $d])) ?>">ещё <?= count($events) - 4 ?></a><?php endif; ?>
          </div>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  </div>
  <p class="hint" style="margin:0">Занятий в выборке: <?= (int)$shownCount ?>. Время окончания считается по академическим часам (45 минут) с перерывом 10 минут между парами. Накладка — один преподаватель или одна аудитория заняты в пересекающееся время<?= can_manage($user) ? ', в том числе на курсах других кураторов' : '' ?>.</p>
</div>
