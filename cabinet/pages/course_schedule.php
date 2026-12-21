<div class="panel panel-pad">
  <?php require __DIR__ . '/../views/partials/course_tabs.php'; ?>
  <div class="grid-4" style="margin-bottom:1.25rem">
    <div class="metric-card" style="box-shadow:none"><span class="muted">Всего часов</span><div class="metric-value"><?= h((string)$totals['total']) ?></div></div>
    <div class="metric-card" style="box-shadow:none"><span class="muted">Лекции</span><div class="metric-value"><?= h((string)$totals['lecture']) ?></div></div>
    <div class="metric-card" style="box-shadow:none"><span class="muted">Практика</span><div class="metric-value"><?= h((string)$totals['practice']) ?></div></div>
    <div class="metric-card" style="box-shadow:none"><span class="muted">Аттестация / самост.</span><div class="metric-value"><?= h((string)$totals['exam']) ?> / <?= h((string)$totals['self']) ?></div></div>
  </div>

  <?php if (!empty($utpStructure)): $ut = $utpStructure['totals']; ?>
  <div class="info-box" style="margin-bottom:1.25rem;display:flex;flex-wrap:wrap;gap:.5rem 1.25rem;align-items:center">
    <strong>План по УТП «<?= h($course['utp_name']) ?>»:</strong>
    <span>лекции <b><?= h(hours_fmt($ut['lecture'])) ?></b> <span class="muted">(в расписании <?= h(hours_fmt($totals['lecture'])) ?>)</span></span>
    <span>практика <b><?= h(hours_fmt($ut['practice'])) ?></b> <span class="muted">(в расписании <?= h(hours_fmt($totals['practice'] + $totals['exam'])) ?>)</span></span>
    <span>самост. <b><?= h(hours_fmt($ut['self_work'])) ?></b> <span class="muted">(в расписании <?= h(hours_fmt($totals['self'])) ?>)</span></span>
    <span><?= (float)$ut['total'] === (float)$totals['total'] ? '<span class="badge ok">расписание совпадает с УТП</span>' : '<span class="badge warn">всего по УТП ' . h(hours_fmt($ut['total'])) . ' ч., в расписании ' . h(hours_fmt($totals['total'])) . ' ч.</span>' ?></span>
  </div>
  <?php elseif (($canEdit ?? false)): ?>
  <div class="note-box" style="margin-bottom:1.25rem">У курса не выбран УТП. Выберите его на вкладке <a class="link" href="<?= h(url_for('/?page=course&id=' . urlencode($course['id']))) ?>">«Курс»</a> — темы из УТП появятся в подсказках при добавлении занятий.</div>
  <?php endif; ?>

  <?php if (($canEdit ?? false)): ?>
  <form method="post" action="<?= h(url_for('/actions/schedule_check_set.php')) ?>" class="note-box" style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:center;margin-bottom:1.25rem">
    <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
    <input type="hidden" name="back" value="course">
    <span style="margin-right:auto">Проверка расписания: <?= schedule_check_badge($course['schedule_check']) ?></span>
    <button class="btn btn-primary btn-sm" name="schedule_check" value="проверено" type="submit">Проверено</button>
    <button class="btn btn-danger btn-sm" name="schedule_check" value="есть замечания" type="submit">Есть замечания</button>
  </form>

  <details class="panel drawer" style="box-shadow:none;margin-bottom:1.25rem;background:var(--bg)">
    <summary>Добавить занятие</summary>
    <div class="drawer-body">
      <form method="post" action="<?= h(url_for('/actions/schedule_add.php')) ?>">
        <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
        <div class="grid-2">
          <div class="field" style="grid-column:1/-1"><label>Тема<?= !empty($utpStructure) ? ' <span class="muted" style="font-weight:400">— начните вводить, появятся темы УТП</span>' : '' ?></label><input name="topic" list="utp-topics" required autocomplete="off"></div>
          <?php if (!empty($utpStructure)): ?>
          <datalist id="utp-topics">
            <?php foreach ($utpStructure['modules'] as $m): foreach ($m['items'] as $it): ?>
              <option value="<?= h($it['topic_title']) ?>"><?= h($m['title']) ?></option>
            <?php endforeach; endforeach; ?>
          </datalist>
          <?php endif; ?>
          <div class="field"><label>Вид занятия</label>
            <?= dict_select($pdo, 'session_types', 'session_type', '', true) ?>
          </div>
          <div class="field"><label>Группа</label>
            <select name="group_id"><option value="">—</option><?php foreach ($groups as $g): ?><option value="<?= h($g['id']) ?>"><?= h($g['name']) ?></option><?php endforeach; ?></select>
          </div>
          <?php if (course_is_pp($course) && !empty($sessions)): ?>
          <div class="field"><label>Сессия</label>
            <select name="course_session_id" <?= count($sessions) > 1 ? 'required' : '' ?>>
              <?php if (count($sessions) > 1): ?><option value="">— выберите сессию —</option><?php endif; ?>
              <?php foreach ($sessions as $ses): ?>
                <option value="<?= h($ses['id']) ?>"><?= h(course_session_label($ses)) ?><?= !empty($ses['start_date']) ? ' · ' . h(format_date($ses['start_date'])) . ' — ' . h(format_date($ses['end_date'] ?: $ses['start_date'])) : '' ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php endif; ?>
          <div class="field"><label>Дата</label><input type="date" name="session_date" required></div>
          <div class="field"><label>Время начала</label><input type="time" name="start_time" value="09:00" required pattern="\d{2}:\d{2}" title="ЧЧ:ММ"></div>
          <div class="field"><label>Часы</label><input type="number" step="0.5" name="hours" value="2" min="0.5" max="12"></div>
          <div class="field"><label>Преподаватель</label>
            <select name="teacher_id"><option value="">—</option><?php foreach ($teachers as $t): ?><option value="<?= h($t['id']) ?>"><?= h($t['full_name']) ?></option><?php endforeach; ?></select>
          </div>
          <div class="field"><label>Аудитория</label><input name="room" maxlength="100" placeholder="например, 305 или онлайн" list="rooms-list"></div>
          <datalist id="rooms-list"><?php foreach (array_unique(array_merge(dict_values($pdo, 'rooms'), $rooms)) as $r): ?><option value="<?= h($r) ?>"><?php endforeach; ?></datalist>
        </div>
        <button class="btn btn-primary" type="submit">Добавить занятие</button>
      </form>
    </div>
  </details>
  <?php endif; ?>

  <div class="table-wrap">
    <table class="table">
      <?php $showSessionCol = course_is_pp($course); ?>
      <thead><tr><th>Дата</th><th>Время</th><?php if ($showSessionCol): ?><th>Сессия</th><?php endif; ?><th>Тема</th><th>Вид</th><th>Группа</th><th>Часы</th><th>Преподаватель</th><th>Аудитория</th><?php if (($canEdit ?? false)): ?><th></th><?php endif; ?></tr></thead>
      <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td style="white-space:nowrap" class="t-strong"><?= h(format_date($item['session_date'])) ?></td>
          <td><?= h($item['start_time']) ?></td>
          <?php if ($showSessionCol): ?><td><?= !empty($item['session_number']) ? h((string)$item['session_number'] . (!empty($item['session_title']) ? ' · ' . $item['session_title'] : '')) : '—' ?></td><?php endif; ?>
          <td><?= h($item['topic']) ?></td>
          <td><span class="badge"><?= h($item['session_type']) ?></span></td>
          <td><?= h($item['group_name'] ?? '—') ?></td>
          <td><?= h((string)$item['hours']) ?></td>
          <td><?= h($item['teacher_name'] ?: '—') ?></td>
          <td><?= h(trim((string)($item['room'] ?? '')) ?: '—') ?><?php if (isset($conflicts[$item['id']])): ?><div><span class="badge danger" title="<?= h(implode('; ', $conflicts[$item['id']])) ?>">накладка</span></div><div class="muted" style="font-size:.8rem;max-width:260px"><?= h(implode('; ', $conflicts[$item['id']])) ?></div><?php endif; ?></td>
          <?php if (($canEdit ?? false)): ?>
          <td style="text-align:right">
            <form method="post" action="<?= h(url_for('/actions/schedule_delete.php')) ?>" onsubmit="return confirm('Удалить занятие?')">
              <input type="hidden" name="id" value="<?= h($item['id']) ?>">
              <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
              <button class="btn btn-danger btn-sm" type="submit" title="Удалить">✕</button>
            </form>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      <?php if (!$items): ?><tr><td colspan="<?= ($canEdit ?? false) ? ($showSessionCol ? 10 : 9) : ($showSessionCol ? 9 : 8) ?>" class="empty">Занятий пока нет.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
