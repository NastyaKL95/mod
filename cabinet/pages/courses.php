<?php
$filters = [
    '' => ['/?page=courses', 'Все'],
    'планирование' => ['/?page=planning', 'Планирование'],
    'комплектование' => ['/?page=courses&status=' . urlencode('комплектование'), 'Комплектование'],
    'текущий' => ['/?page=courses&status=' . urlencode('текущий'), 'Текущие'],
    'завершен' => ['/?page=courses&status=' . urlencode('завершен'), 'Завершённые'],
    'отменен' => ['/?page=courses&status=' . urlencode('отменен'), 'Отменённые'],
];
$current = (string)($filterStatus ?? '');
?>
<div class="space-y">
  <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem">
    <div class="segmented" style="margin:0">
      <?php foreach ($filters as $key => [$href, $label]): ?>
        <a class="<?= $current === $key ? 'active' : '' ?>" href="<?= h(url_for($href)) ?>"><?= h($label) ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if (can_manage($user)): ?>
  <details class="panel drawer">
    <summary>Новый курс</summary>
    <div class="drawer-body">
      <form method="post" action="<?= h(url_for('/actions/course_create.php')) ?>">
        <div class="grid-2">
          <div class="field"><label>Код курса</label><input name="code" required maxlength="32" pattern="[0-9A-Za-zА-Яа-яЁё\-]{2,32}" placeholder="003200" title="2–32 символа: буквы, цифры, дефис"></div>
          <div></div>
          <?php $selectedProgram = null; $selectedUtp = null; require __DIR__ . '/../views/partials/program_utp_select.php'; ?>
          <div class="field"><label>Дата начала</label><input type="date" name="start_date"><span class="hint">Для переподготовки это сроки первой сессии. Остальные сессии добавляются в карточке курса.</span></div>
          <div class="field"><label>Дата окончания</label><input type="date" name="end_date"></div>
          <div class="field"><label>Учебный год</label><input name="academic_year" value="<?= h(date('Y')) ?>" maxlength="9" pattern="\d{4}([/\-]\d{2,4})?" placeholder="2026" title="2026 или 2026/27"></div>
          <?php if (can_oversee($user)): ?>
          <div class="field"><label>Руководитель курсов</label>
            <select name="manager_id"><?php foreach (($managers ?? []) as $m): ?><option value="<?= h($m['id']) ?>" <?= $m['id'] === $user['id'] ? 'selected' : '' ?>><?= h($m['full_name']) ?></option><?php endforeach; ?></select>
          </div>
          <?php endif; ?>
          <div class="field"><label>Статус</label>
            <select name="status"><?php foreach (['планирование','комплектование','текущий'] as $s): ?><option <?= $current === $s ? 'selected' : '' ?>><?= h($s) ?></option><?php endforeach; ?></select>
          </div>
        </div>
        <?php if (!$programs): ?><p class="note-box">Сначала добавьте программу в разделе «Программы».</p><?php endif; ?>
        <button class="btn btn-primary" type="submit" <?= $programs ? '' : 'disabled' ?>>Создать курс</button>
      </form>
    </div>
  </details>
  <?php endif; ?>

  <?php
  $cfFields = ['q', 'kind', 'category', 'format', 'department', 'funding', 'hours', 'from', 'to', 'year'];
  if (can_oversee($user)) {
      $cfFields[] = 'manager';
  }
  $cf = course_filters_from_request($cfFields);
  $co = course_filter_options($courses);
  $found = course_filter_apply($courses, $cf);
  $cfFound = count($found);
  $cfHint = 'Код, программа, УТП, руководитель, место…';
  require __DIR__ . '/../views/partials/course_filters.php';
  $pg = paginate($found);
  $exportQs = http_build_query(array_filter(array_merge(
      ['status' => $current !== '' ? $current : null],
      $cf
  ), static function ($v) { return $v !== '' && $v !== null; }));
  ?>
  <div style="display:flex;justify-content:flex-end;margin:.4rem 0 .7rem">
    <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/actions/courses_export.php?' . $exportQs)) ?>">Excel по текущим фильтрам</a>
    <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/actions/courses_export.php?' . $exportQs . ($exportQs !== '' ? '&' : '') . 'full=1')) ?>" title="Все 37 полей курса в формате таблицы dep_courses прежней системы">Полная выгрузка (все поля)</a>
  </div>
  <div class="panel" style="overflow:hidden">
    <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Код</th><th>Программа / УТП</th><th>Сроки</th><th>Руководитель</th><th>Статус</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $c): ?>
        <tr>
          <td class="t-code"><?= h($c['code']) ?></td>
          <td><div class="t-strong"><?= h($c['program_title']) ?></div><div class="muted" style="font-size:.88rem"><?= h($c['utp_title'] ?: 'УТП не выбран') ?></div></td>
          <td><?= h(format_date($c['start_date'])) ?> — <?= h(format_date($c['end_date'])) ?><?php if ((int)($c['sessions_count'] ?? 0) > 1): ?><div class="hint"><?= (int)$c['sessions_count'] ?> <?= plural_ru((int)$c['sessions_count'], 'сессия', 'сессии', 'сессий') ?>: <?= h(course_sessions_period_text($c['sessions'])) ?></div><?php endif; ?></td>
          <td><?= h($c['manager_name'] ?: '—') ?></td>
          <td><?= course_status_badge($c['status']) ?><?php
            $phase = (string)($c['phase'] ?? '');
            $phaseLabel = course_phase_label($phase);
            $showPhase = $phaseLabel !== '' && ((int)($c['sessions_count'] ?? 0) > 1 || ($c['program_kind'] ?? '') === 'ПП')
                && in_array($phase, ['break', 'running'], true);
            if ($showPhase): ?><div class="hint"><?= h($phaseLabel) ?></div><?php endif; ?></td>
          <td style="text-align:right"><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']))) ?>">Работа с курсом</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pg['rows']): ?><tr><td colspan="6" class="empty"><span class="empty-ico">▣</span><?= $cf['q'] !== '' || course_filters_active($cf) ? 'По запросу ничего не нашлось.' : 'Курсов в этом разделе пока нет.' ?></td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
    <?php require __DIR__ . '/../views/partials/pager.php'; ?>
  </div>
</div>
