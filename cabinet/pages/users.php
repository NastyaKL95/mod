<?php
$roleFilters = ['' => 'Все'];
foreach (users_filter_roles() as $r) {
    $roleFilters[$r] = $r === 'multi' ? 'Несколько ролей' : role_label($r);
}
?>
<?php $adminTab = 'users'; require __DIR__ . '/../views/partials/admin_tabs.php'; ?>
<div class="space-y">
  <div class="grid-4">
    <?php foreach ([['supervisor', 'sand'], ['manager', 'sage'], ['teacher', 'violet'], ['multi', 'sky']] as [$r, $tone]): ?>
      <a class="metric-card accent-<?= $tone ?>" href="<?= h(url_for('/?page=users&role=' . $r)) ?>">
        <div class="metric-top"><span class="muted" style="font-weight:600"><?= h($roleFilters[$r]) ?></span><span class="metric-ico tone-<?= $tone ?>">●</span></div>
        <div class="metric-value"><?= (int)($roleCounts[$r] ?? 0) ?></div>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="segmented" style="margin:0">
    <?php foreach ($roleFilters as $key => $label): ?>
      <a class="<?= $roleFilter === $key ? 'active' : '' ?>" href="<?= h(url_for('/?page=users' . ($key !== '' ? '&role=' . $key : ''))) ?>"><?= h($label) ?><?= $key !== '' ? ' · ' . (int)($roleCounts[$key] ?? 0) : '' ?></a>
    <?php endforeach; ?>
  </div>

  <details class="panel drawer">
    <summary>Новый пользователь</summary>
    <div class="drawer-body">
      <form method="post" action="<?= h(url_for('/actions/user_save.php')) ?>">
        <div class="grid-2">
          <div class="field"><label>ФИО</label><input name="full_name" required maxlength="120" autocomplete="name" pattern="[А-Яа-яЁё\-']+(?:\s+[А-Яа-яЁё\-']+){1,4}" title="Фамилия Имя Отчество кириллицей"></div>
          <div class="field"><label>Email (логин)</label><input type="email" name="email" required></div>
          <div class="field"><label>Общесистемные роли</label>
            <div class="sys-roles"><?php foreach (system_roles() as $r => $label): ?><label class="check"><input type="checkbox" name="roles[]" value="<?= h($r) ?>" <?= $r === $roleFilter ? 'checked' : '' ?>> <?= h($label) ?></label><?php endforeach; ?></div>
            <span class="hint">Без галочек — обычный пользователь. Руководителем или преподавателем курса его назначают на карточке курса или пользователя, слушателем он становится, подав заявку.</span>
          </div>
          <div class="field"><label>Пароль</label><input name="password" minlength="8" required placeholder="не короче 8 символов"></div>
          <div class="field"><label>Телефон</label><input name="phone" data-mask="phone" maxlength="18" placeholder="+7 (XXX) XXX-XX-XX" autocomplete="tel"></div>
          <div class="field"><label>Район</label><?= dict_select($pdo, 'districts', 'district', '', true, '— выберите район —') ?></div>
        </div>
        <button class="btn btn-primary" type="submit">Создать</button>
      </form>
    </div>
  </details>

  <?php $pg = paginate(list_filter($users, ['full_name', 'email', 'phone', 'district'])); ?>
  <div class="panel" style="overflow:hidden">
    <div class="list-head">
      <?php $searchHint = 'ФИО, email, телефон или район'; require __DIR__ . '/../views/partials/list_search.php'; ?>
    </div>
    <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Пользователь</th><th>Роли</th><th>Создан</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $u): $self = $u['id'] === $user['id']; ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:.7rem">
              <span class="avatar"><?= h(initials($u['full_name'])) ?></span>
              <div><div class="t-strong"><?= h($u['full_name']) ?><?= $self ? ' <span class="badge info">это вы</span>' : '' ?></div><div class="muted" style="font-size:.86rem"><?= h($u['email']) ?><?= $u['phone'] ? ' · ' . h($u['phone']) : '' ?></div><div style="font-size:.84rem"><?= trim((string)($u['district'] ?? '')) !== '' ? '<span class="district-tag">' . h($u['district']) . '</span>' : '<span class="badge warn">район не указан</span>' ?></div></div>
            </div>
          </td>
          <td>
            <div class="role-badges">
              <?php foreach (user_role_badges($u) as [$tone, $label]): ?><span class="badge <?= h($tone) ?>"><?= h($label) ?></span><?php endforeach; ?>
              <?php if (!user_role_badges($u)): ?><span class="muted">нет ролей</span><?php endif; ?>
            </div>
            <?php if (isset($locked[mb_strtolower($u['email'])])): ?>
              <div style="margin-top:.4rem"><span class="badge danger" title="Неудачных попыток: <?= (int)$locked[mb_strtolower($u['email'])]['n'] ?>">вход заблокирован</span></div>
              <form method="post" action="<?= h(url_for('/actions/user_unlock.php')) ?>" style="margin-top:.35rem"><input type="hidden" name="id" value="<?= h($u['id']) ?>"><button class="btn btn-ghost btn-sm" type="submit">Снять блокировку</button></form>
            <?php endif; ?>
          </td>
          <td style="white-space:nowrap"><?= h(format_date($u['created_at'])) ?></td>
          <td style="text-align:right;white-space:nowrap">
            <a class="btn btn-soft btn-sm" href="<?= h(url_for('/?page=user&id=' . urlencode($u['id']))) ?>">Роли на курсах</a>
            <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=audit&user_id=' . urlencode($u['id']))) ?>">История</a>
            <details class="inline-edit" style="display:inline-block;text-align:left">
              <summary class="btn btn-ghost btn-sm">Изменить</summary>
              <form method="post" action="<?= h(url_for('/actions/user_save.php')) ?>">
                <input type="hidden" name="id" value="<?= h($u['id']) ?>">
                <div class="field"><label>ФИО</label><input name="full_name" value="<?= h($u['full_name']) ?>" required></div>
                <div class="field"><label>Email</label><input type="email" name="email" value="<?= h($u['email']) ?>" required></div>
                <div class="field"><label>Телефон</label><input name="phone" data-mask="phone" maxlength="18" value="<?= h($u['phone'] ?? '') ?>" placeholder="+7 (XXX) XXX-XX-XX" autocomplete="tel"></div>
                <div class="field"><label>Район</label><?= dict_select($pdo, 'districts', 'district', (string)($u['district'] ?? ''), true, '— выберите район —') ?></div>
                <div class="field"><label>Общесистемные роли</label>
                  <div class="sys-roles"><?php foreach (system_roles() as $r => $label): ?><label class="check"><input type="checkbox" name="roles[]" value="<?= h($r) ?>" <?= in_array($r, $u['roles'], true) ? 'checked' : '' ?> <?= $self && $r === 'admin' ? 'disabled' : '' ?>> <?= h($label) ?></label><?php endforeach; ?></div>
                  <?php if ($self): ?><span class="hint">Снять с себя роль администратора нельзя</span><?php endif; ?>
                </div>
                <div class="field"><label>Новый пароль</label><input name="password" minlength="6" placeholder="оставьте пустым, чтобы не менять" minlength="8"></div>
                <button class="btn btn-primary btn-sm" type="submit">Сохранить</button>
              </form>
            </details>
            <?php if (!$self): ?>
            <form method="post" action="<?= h(url_for('/actions/user_delete.php')) ?>" style="display:inline" onsubmit="return confirm('Удалить пользователя <?= h(addslashes($u['full_name'])) ?>?')">
              <input type="hidden" name="id" value="<?= h($u['id']) ?>">
              <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--danger-ink)">Удалить</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pg['rows']): ?><tr><td colspan="4" class="empty">Пользователей не найдено.</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
    <?php require __DIR__ . '/../views/partials/pager.php'; ?>
  </div>
</div>
