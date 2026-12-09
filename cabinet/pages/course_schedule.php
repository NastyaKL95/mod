<div class="panel" style="padding:1.25rem">
  <?php require __DIR__ . '/../views/partials/course_tabs.php'; ?>
  <p class="muted">Итого <strong><?= h((string)$totals['total']) ?></strong> час.
    лекции: <?= h((string)$totals['lecture']) ?>,
    практические: <?= h((string)$totals['practice']) ?>,
    итоговая аттестация: <?= h((string)$totals['exam']) ?>,
    самостоятельная работа: <?= h((string)$totals['self']) ?>
  </p>

  <?php if (can_manage($user)): ?>
  <form method="post" action="<?= h(url_for('/actions/schedule_check_set.php')) ?>" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;margin:.75rem 0">
    <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
    <input type="hidden" name="back" value="course">
    <span class="muted">Проверка расписания: <span class="badge"><?= h($course['schedule_check']) ?></span></span>
    <button class="btn btn-primary" name="schedule_check" value="проверено" type="submit">Проверено</button>
    <button class="btn btn-danger" name="schedule_check" value="есть замечания" type="submit">Есть замечания</button>
  </form>
  <form method="post" action="<?= h(url_for('/actions/schedule_add.php')) ?>" class="panel" style="padding:1rem;margin:1rem 0;background:#f8fafc;box-shadow:none">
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
      <div class="field"><label>Часы</label><input type="number" step="0.5" name="hours" value="2"></div>
      <div class="field"><label>Время начала</label><input name="start_time" value="09:00" required></div>
      <div class="field"><label>Преподаватель</label>
        <select name="teacher_id"><option value="">—</option><?php foreach ($teachers as $t): ?><option value="<?= h($t['id']) ?>"><?= h($t['full_name']) ?></option><?php endforeach; ?></select>
      </div>
    </div>
    <button class="btn btn-primary" type="submit">Добавить занятие</button>
  </form>
  <?php endif; ?>

  <div style="overflow:auto">
    <table class="table">
      <thead><tr><th>Тема</th><th>Вид</th><th>Группа</th><th>Дата</th><th>Часы</th><th>Время</th><th>Преподаватель</th><?php if (can_manage($user)): ?><th></th><?php endif; ?></tr></thead>
      <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td style="color:#1d4ed8;font-weight:600"><?= h($item['topic']) ?></td>
          <td><?= h($item['session_type']) ?></td>
          <td><?= h($item['group_name'] ?? '') ?></td>
          <td><?= h(format_date($item['session_date'])) ?></td>
          <td><?= h((string)$item['hours']) ?></td>
          <td><?= h($item['start_time']) ?></td>
          <td><?= h($item['teacher_name'] ?: '—') ?></td>
          <?php if (can_manage($user)): ?>
          <td>
            <form method="post" action="<?= h(url_for('/actions/schedule_delete.php')) ?>">
              <input type="hidden" name="id" value="<?= h($item['id']) ?>">
              <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
              <button class="btn btn-danger" type="submit">✕</button>
            </form>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
