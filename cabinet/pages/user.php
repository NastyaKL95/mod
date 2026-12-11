<?php $adminTab = 'users'; require __DIR__ . '/../views/partials/admin_tabs.php'; ?>
<div class="space-y">
  <div class="panel panel-pad">
    <div style="display:flex;flex-wrap:wrap;gap:1rem;align-items:center;justify-content:space-between">
      <div style="display:flex;align-items:center;gap:.8rem">
        <span class="avatar" style="width:46px;height:46px;font-size:1rem"><?= h(initials($target['full_name'])) ?></span>
        <div>
          <div class="t-strong" style="font-size:1.15rem"><?= h($target['full_name']) ?></div>
          <div class="muted"><?= h($target['email']) ?><?= $target['phone'] ? ' · ' . h($target['phone']) : '' ?> · <?= h(trim((string)($target['district'] ?? '')) ?: 'район не указан') ?></div>
        </div>
      </div>
      <div class="role-badges"><?php foreach (user_role_badges($target) as [$tone, $label]): ?><span class="badge <?= h($tone) ?>"><?= h($label) ?></span><?php endforeach; ?></div>
    </div>
  </div>

  <div class="grid-2" style="align-items:start">
    <div class="panel panel-pad">
      <h3>Роли в системе</h3>
      <p class="muted" style="margin:0 0 .6rem;font-size:.92rem">Действуют на всех курсах. Можно выбрать несколько.</p>
      <form method="post" action="<?= h(url_for('/actions/user_save.php')) ?>">
        <input type="hidden" name="id" value="<?= h($target['id']) ?>">
        <input type="hidden" name="full_name" value="<?= h($target['full_name']) ?>">
        <input type="hidden" name="email" value="<?= h($target['email']) ?>">
        <input type="hidden" name="phone" value="<?= h($target['phone'] ?? '') ?>">
        <input type="hidden" name="district" value="<?= h($target['district'] ?? '') ?>">
        <input type="hidden" name="back" value="user">
        <div class="sys-roles">
          <?php foreach (system_roles() as $r => $label): ?>
            <label class="check"><input type="checkbox" name="roles[]" value="<?= h($r) ?>" <?= in_array($r, $target['roles'], true) ? 'checked' : '' ?> <?= $self && $r === 'admin' ? 'disabled' : '' ?>> <span><b><?= h($label) ?></b><br><small class="muted"><?= h(system_role_hint($r)) ?></small></span></label>
          <?php endforeach; ?>
        </div>
        <button class="btn btn-primary btn-sm" type="submit">Сохранить роли</button>
      </form>
    </div>
    <div class="panel panel-pad">
      <h3>Назначить на курс</h3>
      <p class="muted" style="margin:0 0 .6rem;font-size:.92rem">Руководитель курса ведёт заявки, расписание и документы курса. Преподаватель видит курс и своё расписание. Слушателем человек становится сам, подав заявку.</p>
      <form method="post" action="<?= h(url_for('/actions/user_course_role.php')) ?>" class="num-row">
        <input type="hidden" name="user_id" value="<?= h($target['id']) ?>">
        <div class="field" style="margin:0;flex:1;min-width:220px"><label for="ucr-course">Курс</label>
          <select id="ucr-course" name="course_id" required><option value="">— выберите курс (кроме завершённых и отменённых) —</option><?php foreach ($allCourses as $c): ?><option value="<?= h($c['id']) ?>"><?= h($c['code'] . ' · ' . $c['program_title'] . ' (' . $c['status'] . ')') ?></option><?php endforeach; ?></select></div>
        <div class="field" style="margin:0"><label for="ucr-role">Роль</label>
          <select id="ucr-role" name="role"><option value="teacher">Преподаватель</option><option value="manager">Руководитель курса</option></select></div>
        <button class="btn btn-primary" type="submit">Назначить</button>
      </form>
    </div>
  </div>

  <div class="panel" style="overflow:hidden">
    <div class="panel-head"><strong>Роли на курсах</strong><span class="badge brand"><?= count($courseRoles) ?></span></div>
    <div class="table-wrap">
      <table class="table course-roles">
        <thead><tr><th>Курс</th><th>Статус курса</th><th>Роли на курсе</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($courseRoles as $c): ?>
          <tr>
            <td><a class="t-code" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']))) ?>"><?= h($c['code']) ?></a><div class="muted" style="font-size:.88rem"><?= h($c['program_title']) ?></div></td>
            <td><?= course_status_badge($c['status']) ?></td>
            <td><div class="role-badges">
              <?php if ((int)$c['is_manager']): ?><span class="badge ok">Руководитель курса</span><?php endif; ?>
              <?php if ((int)$c['is_teacher']): ?><span class="badge violet">Преподаватель</span><?php endif; ?>
              <?php if ($c['app_id']): ?><a class="badge brand" href="<?= h(url_for('/?page=application&id=' . urlencode($c['app_id']))) ?>">Слушатель · <?= h(mb_strtolower(app_status_label((string)$c['app_status']))) ?></a><?php endif; ?>
            </div></td>
            <td><div class="row-actions">
              <?php if ((int)$c['is_teacher']): ?>
                <form method="post" action="<?= h(url_for('/actions/user_course_role.php')) ?>"><input type="hidden" name="user_id" value="<?= h($target['id']) ?>"><input type="hidden" name="course_id" value="<?= h($c['id']) ?>"><input type="hidden" name="role" value="teacher"><input type="hidden" name="remove" value="1"><button class="btn btn-ghost btn-sm" type="submit">Снять преподавателя</button></form>
              <?php endif; ?>
              <?php if ((int)$c['is_manager']): ?>
                <form method="post" action="<?= h(url_for('/actions/user_course_role.php')) ?>"><input type="hidden" name="user_id" value="<?= h($target['id']) ?>"><input type="hidden" name="course_id" value="<?= h($c['id']) ?>"><input type="hidden" name="role" value="manager"><input type="hidden" name="remove" value="1"><button class="btn btn-ghost btn-sm" type="submit">Снять руководителя</button></form>
              <?php endif; ?>
            </div></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$courseRoles): ?><tr><td colspan="4" class="empty">Пользователь пока не связан ни с одним курсом.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
