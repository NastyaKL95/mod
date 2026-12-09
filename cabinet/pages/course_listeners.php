<div class="panel" style="padding:1.25rem">
  <?php require __DIR__ . '/../views/partials/course_tabs.php'; ?>
  <?php if (can_manage($user)): ?>
  <div style="background:#eff6ff;border-radius:14px;padding:1rem;margin-bottom:1rem">
    <strong>Назначение преподавателей</strong>
    <form method="post" action="<?= h(url_for('/actions/teacher_assign.php')) ?>" style="display:flex;flex-wrap:wrap;gap:.75rem;margin-top:.75rem">
      <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
      <select name="teacher_id" style="border:1px solid var(--line);border-radius:12px;padding:.55rem .8rem">
        <?php foreach ($allTeachers as $t): ?><option value="<?= h($t['id']) ?>"><?= h($t['full_name']) ?></option><?php endforeach; ?>
      </select>
      <button class="btn btn-primary" type="submit">Назначить</button>
    </form>
    <div class="muted" style="margin-top:.5rem;font-size:.9rem">Сейчас: <?= h(implode(', ', array_column($assignedTeachers, 'full_name')) ?: 'не назначены') ?></div>
  </div>
  <?php endif; ?>

  <table class="table">
    <thead><tr><th>Слушатель</th><th>Заявление</th><th>Статус</th><th>Группа</th><th>Действия</th></tr></thead>
    <tbody>
    <?php foreach ($apps as $a): ?>
      <tr>
        <td><div style="font-weight:700"><?= h($a['full_name']) ?></div><div class="muted"><?= h($a['email']) ?></div></td>
        <td>
          <?php if ((int)$a['statement_verified']): ?><span class="badge ok">проверено</span>
          <?php elseif (!empty($a['statement_data'])): ?><span class="badge warn">заполнено</span>
          <?php else: ?><span class="badge">нет</span><?php endif; ?>
        </td>
        <td><span class="badge"><?= h(app_status_label($a['status'])) ?></span></td>
        <td><?= h($a['group_name'] ?: '—') ?></td>
        <td>
          <?php if (can_manage($user)): ?>
          <form method="post" action="<?= h(url_for('/actions/application_status.php')) ?>" style="display:flex;flex-wrap:wrap;gap:.4rem">
            <input type="hidden" name="id" value="<?= h($a['id']) ?>">
            <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
            <select name="status" style="border:1px solid var(--line);border-radius:10px;padding:.35rem">
              <?php foreach (['pending','accepted','rejected','enrolled','expelled','completed'] as $st): ?>
                <option value="<?= $st ?>" <?= $a['status']===$st?'selected':'' ?>><?= h(app_status_label($st)) ?></option>
              <?php endforeach; ?>
            </select>
            <select name="group_id" style="border:1px solid var(--line);border-radius:10px;padding:.35rem">
              <option value="">Без группы</option>
              <?php foreach ($groups as $g): ?><option value="<?= h($g['id']) ?>" <?= ($a['group_id']??'')===$g['id']?'selected':'' ?>><?= h($g['name']) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-ghost" type="submit">Сохранить</button>
          </form>
          <?php if (!empty($a['statement_data']) && !(int)$a['statement_verified']): ?>
            <form method="post" action="<?= h(url_for('/actions/application_verify.php')) ?>" style="margin-top:.4rem">
              <input type="hidden" name="id" value="<?= h($a['id']) ?>">
              <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
              <button class="btn btn-primary" type="submit">Проверить заявление</button>
            </form>
          <?php endif; ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
