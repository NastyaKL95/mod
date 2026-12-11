<div class="panel panel-pad">
  <?php require __DIR__ . '/../views/partials/course_tabs.php'; ?>
  <div class="info-box" style="margin-bottom:1.25rem">
    <strong>Преподаватели курса</strong>
    <div class="teacher-chips">
      <?php foreach ($assignedTeachers as $t): ?>
        <form method="post" action="<?= h(url_for('/actions/teacher_assign.php')) ?>" class="teacher-chip">
          <input type="hidden" name="course_id" value="<?= h($course['id']) ?>"><input type="hidden" name="remove_id" value="<?= h($t['id']) ?>">
          <span><?= h($t['full_name']) ?></span><button type="submit" title="Снять с курса" aria-label="Снять с курса">×</button>
        </form>
      <?php endforeach; ?>
      <?php if (!$assignedTeachers): ?><span class="muted" style="font-size:.92rem">Преподаватели не назначены</span><?php endif; ?>
    </div>
    <form method="post" action="<?= h(url_for('/actions/teacher_assign.php')) ?>" style="display:flex;flex-wrap:wrap;gap:.6rem">
      <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
      <select name="teacher_id" class="input-sm" style="min-width:260px">
        <option value="">— выберите сотрудника —</option>
        <?php foreach ($allTeachers as $t): ?><option value="<?= h($t['id']) ?>"><?= h($t['full_name']) ?></option><?php endforeach; ?>
      </select>
      <input type="email" name="teacher_email" class="input-sm" style="min-width:240px" placeholder="или email любого пользователя">
      <button class="btn btn-primary btn-sm" type="submit">Назначить</button>
    </form>
  </div>

  <?php $pg = paginate(list_filter($apps, ['full_name', 'email']), 50); ?>
  <div class="list-head" style="padding-left:0;padding-right:0">
    <span class="list-count">Заявки: <?= count($apps) ?></span>
    <?php $searchHint = 'ФИО или email слушателя'; require __DIR__ . '/../views/partials/list_search.php'; ?>
  </div>
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>Слушатель</th><th>Заявление</th><th>Сканы</th><th>Статус</th><th>Группа</th><th>Действия</th></tr></thead>
    <tbody>
    <?php foreach ($pg['rows'] as $a): ?>
      <tr>
        <td><a class="t-strong" href="<?= h(url_for('/?page=application&id=' . urlencode($a['id']))) ?>"><?= h($a['full_name']) ?></a><div class="muted" style="font-size:.86rem"><?= h($a['email']) ?></div></td>
        <td>
          <?php if ((int)$a['statement_verified']): ?><span class="badge ok">проверено</span>
          <?php elseif (!empty($a['statement_data'])): ?><span class="badge info">заполнено</span>
          <?php else: ?><span class="badge">нет</span><?php endif; ?>
        </td>
        <td><?php $sc = $scans[$a['id']] ?? null; $kinds = count(application_file_kinds()); ?>
          <?php if (!$sc): ?><span class="muted">—</span>
          <?php elseif ($sc['uploaded'] > 0): ?><a class="badge warn" href="<?= h(url_for('/?page=application&id=' . urlencode($a['id']) . '#scans')) ?>">на проверке: <?= (int)$sc['uploaded'] ?></a>
          <?php elseif ($sc['rejected'] > 0): ?><span class="badge danger">нужно переделать</span>
          <?php else: ?><span class="badge <?= $sc['accepted'] >= $kinds ? 'ok' : 'info' ?>">приняты <?= (int)$sc['accepted'] ?> из <?= $kinds ?></span><?php endif; ?>
        </td>
        <td><?= app_status_badge($a['status']) ?></td>
        <td><?= h($a['group_name'] ?: '—') ?></td>
        <td>
          <form method="post" action="<?= h(url_for('/actions/application_status.php')) ?>" style="display:flex;flex-wrap:wrap;gap:.4rem">
            <input type="hidden" name="id" value="<?= h($a['id']) ?>">
            <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
            <select name="status" class="input-sm">
              <?php foreach (['pending','accepted','rejected','enrolled','expelled','completed'] as $st): ?>
                <option value="<?= $st ?>" <?= $a['status']===$st?'selected':'' ?>><?= h(app_status_label($st)) ?></option>
              <?php endforeach; ?>
            </select>
            <select name="group_id" class="input-sm">
              <option value="">Без группы</option>
              <?php foreach ($groups as $g): ?><option value="<?= h($g['id']) ?>" <?= ($a['group_id']??'')===$g['id']?'selected':'' ?>><?= h($g['name']) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-ghost btn-sm" type="submit">Сохранить</button>
          </form>
          <?php if (!empty($a['statement_data']) && !(int)$a['statement_verified']): ?>
            <form method="post" action="<?= h(url_for('/actions/application_verify.php')) ?>" style="margin-top:.4rem">
              <input type="hidden" name="id" value="<?= h($a['id']) ?>">
              <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
              <button class="btn btn-soft btn-sm" type="submit">✓ Заявление проверено</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$pg['rows']): ?><tr><td colspan="6" class="empty"><?= list_query() !== '' ? 'Ничего не найдено.' : 'Заявок на курс пока нет.' ?></td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <?php require __DIR__ . '/../views/partials/pager.php'; ?>
</div>
