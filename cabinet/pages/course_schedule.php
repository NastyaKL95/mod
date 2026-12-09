<div class="panel panel-pad">
  <?php require __DIR__ . '/../views/partials/course_tabs.php'; ?>
  <div class="grid-4" style="margin-bottom:1.25rem">
    <div class="metric-card" style="box-shadow:none"><span class="muted">Всего часов</span><div class="metric-value"><?= h((string)$totals['total']) ?></div></div>
    <div class="metric-card" style="box-shadow:none"><span class="muted">Лекции</span><div class="metric-value"><?= h((string)$totals['lecture']) ?></div></div>
    <div class="metric-card" style="box-shadow:none"><span class="muted">Практика</span><div class="metric-value"><?= h((string)$totals['practice']) ?></div></div>
    <div class="metric-card" style="box-shadow:none"><span class="muted">Аттестация / самост.</span><div class="metric-value"><?= h((string)$totals['exam']) ?> / <?= h((string)$totals['self']) ?></div></div>
  </div>

  <?php if (can_manage($user)): ?>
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
          <div class="field" style="grid-column:1/-1"><label>Тема</label><input name="topic" required></div>
          <div class="field"><label>Вид занятия</label>
            <select name="session_type"><option>лекция</option><option>практическое занятие</option><option>самостоятельная работа</option><option>итоговая аттестация</option></select>
          </div>
          <div class="field"><label>Группа</label>
            <select name="group_id"><option value="">—</option><?php foreach ($groups as $g): ?><option value="<?= h($g['id']) ?>"><?= h($g['name']) ?></option><?php endforeach; ?></select>
          </div>
          <div class="field"><label>Дата</label><input type="date" name="session_date" required></div>
          <div class="field"><label>Время начала</label><input type="time" name="start_time" value="09:00" required></div>
          <div class="field"><label>Часы</label><input type="number" step="0.5" name="hours" value="2"></div>
          <div class="field"><label>Преподаватель</label>
            <select name="teacher_id"><option value="">—</option><?php foreach ($teachers as $t): ?><option value="<?= h($t['id']) ?>"><?= h($t['full_name']) ?></option><?php endforeach; ?></select>
          </div>
        </div>
        <button class="btn btn-primary" type="submit">Добавить занятие</button>
      </form>
    </div>
  </details>
  <?php endif; ?>

  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Дата</th><th>Время</th><th>Тема</th><th>Вид</th><th>Группа</th><th>Часы</th><th>Преподаватель</th><?php if (can_manage($user)): ?><th></th><?php endif; ?></tr></thead>
      <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td style="white-space:nowrap" class="t-strong"><?= h(format_date($item['session_date'])) ?></td>
          <td><?= h($item['start_time']) ?></td>
          <td><?= h($item['topic']) ?></td>
          <td><span class="badge"><?= h($item['session_type']) ?></span></td>
          <td><?= h($item['group_name'] ?? '—') ?></td>
          <td><?= h((string)$item['hours']) ?></td>
          <td><?= h($item['teacher_name'] ?: '—') ?></td>
          <?php if (can_manage($user)): ?>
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
      <?php if (!$items): ?><tr><td colspan="8" class="empty">Занятий пока нет.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
