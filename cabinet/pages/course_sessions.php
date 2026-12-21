<?php
/** @var array $course */
/** @var array $sessions */
/** @var ?array $editSession */
$edit = $editSession ?? null;
?>
<div class="panel panel-pad">
  <?php require __DIR__ . '/../views/partials/course_tabs.php'; ?>
  <div class="form-block-head" style="margin-bottom:1rem">
    <h3>Сессии курса</h3>
    <p>Профессиональная переподготовка — один курс и одна заявка слушателя. Обучение идёт сессиями: у каждой свои сроки и часы. Даты курса считаются от первой до последней сессии. В Moodle курс один на всю переподготовку. Статус сессии ставится по датам; отменить сессию можно вручную. Сроки сессий не должны пересекаться.</p>
  </div>
  <?php $hoursWarn = course_sessions_hours_warning($pdo, $course, $sessions); if ($hoursWarn !== ''): ?>
    <div class="note-box" style="margin-bottom:1rem"><?= h($hoursWarn) ?>. Сессию можно сохранить, часы нужно выровнять до документов.</div>
  <?php endif; ?>

  <div class="table-wrap" style="margin-bottom:1.25rem">
    <table class="table">
      <thead><tr><th>№</th><th>Название</th><th>Сроки</th><th>Часы</th><th>Статус</th><th>Занятий</th><?php if ($canEdit ?? false): ?><th></th><?php endif; ?></tr></thead>
      <tbody>
      <?php foreach ($sessions as $s): ?>
        <tr>
          <td class="t-strong"><?= (int)$s['number'] ?></td>
          <td><?= h($s['title'] !== '' ? $s['title'] : course_session_label($s)) ?><?php if (!empty($s['notes'])): ?><div class="hint"><?= h($s['notes']) ?></div><?php endif; ?></td>
          <td class="nowrap"><?= !empty($s['start_date']) ? h(format_date($s['start_date'])) . ' — ' . h(format_date($s['end_date'] ?: $s['start_date'])) : 'сроки не указаны' ?></td>
          <td><?= (int)$s['hours'] ?></td>
          <td><span class="badge"><?= h($s['status']) ?></span></td>
          <td><?= (int)($s['lessons'] ?? 0) ?></td>
          <?php if ($canEdit ?? false): ?>
          <td style="text-align:right;white-space:nowrap">
            <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=course&id=' . urlencode($course['id']) . '&tab=sessions&session=' . urlencode($s['id']))) ?>">Изменить</a>
            <form method="post" action="<?= h(url_for('/actions/session_delete.php')) ?>" style="display:inline" onsubmit="return confirm('Удалить сессию?')">
              <input type="hidden" name="id" value="<?= h($s['id']) ?>">
              <button class="btn btn-danger btn-sm" type="submit" title="Удалить">✕</button>
            </form>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      <?php if (!$sessions): ?><tr><td colspan="7" class="empty">Сессий пока нет.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($canEdit ?? false): ?>
  <form method="post" action="<?= h(url_for('/actions/session_save.php')) ?>">
    <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= h($edit['id']) ?>"><?php endif; ?>
    <section class="form-block">
      <div class="form-block-head"><h3><?= $edit ? 'Изменить сессию' : 'Новая сессия' ?></h3><p>Номер должен быть уникальным в пределах курса.</p></div>
      <div class="grid-2">
        <div class="field"><label>Номер</label><input type="number" name="number" min="1" max="99" value="<?= h((string)($edit['number'] ?? $nextNumber ?? 1)) ?>" required></div>
        <div class="field"><label>Название</label><input name="title" maxlength="255" value="<?= h($edit['title'] ?? '') ?>" placeholder="например, установочная"></div>
        <div class="field"><label>Дата начала</label><input type="date" name="start_date" value="<?= h($edit['start_date'] ?? '') ?>" required></div>
        <div class="field"><label>Дата окончания</label><input type="date" name="end_date" value="<?= h($edit['end_date'] ?? '') ?>" required></div>
        <div class="field"><label>Часы</label><input type="number" name="hours" min="0" max="5000" value="<?= (int)($edit['hours'] ?? 0) ?>"></div>
        <div class="field"><label>Статус</label>
          <select name="status">
            <option value="" <?= ($edit['status'] ?? '') !== 'отменена' ? 'selected' : '' ?>>по датам</option>
            <option value="отменена" <?= ($edit['status'] ?? '') === 'отменена' ? 'selected' : '' ?>>отменена</option>
          </select>
          <span class="hint">Планируется, идёт или завершена — по датам начала и окончания.</span>
        </div>
        <div class="field" style="grid-column:1/-1"><label>Примечание</label><textarea name="notes" rows="2"><?= h($edit['notes'] ?? '') ?></textarea></div>
      </div>
    </section>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit"><?= $edit ? 'Сохранить сессию' : 'Добавить сессию' ?></button>
      <?php if ($edit): ?><a class="btn btn-ghost" href="<?= h(url_for('/?page=course&id=' . urlencode($course['id']) . '&tab=sessions')) ?>">Отмена</a><?php endif; ?>
    </div>
  </form>
  <?php endif; ?>
</div>
