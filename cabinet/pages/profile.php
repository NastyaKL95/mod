<div class="grid-2" style="align-items:start">
  <div class="panel panel-pad">
    <div class="form-section">Личные данные</div>
    <form method="post" action="<?= h(url_for('/actions/profile_save.php')) ?>">
      <div class="field"><label>ФИО</label><input name="full_name" value="<?= h($user['full_name']) ?>" required></div>
      <div class="field"><label>Email (логин)</label><input value="<?= h($user['email']) ?>" disabled></div>
      <div class="field"><label>Телефон</label><input name="phone" value="<?= h($user['phone'] ?? '') ?>"></div>
      <div class="field<?= trim((string)($user['district'] ?? '')) === '' ? ' field-attention' : '' ?>"><label>Район (городской округ) <span class="req">*</span></label><?= dict_select($pdo, 'districts', 'district', (string)($user['district'] ?? ''), true, '— выберите район —') ?></div>
      <div class="field"><label>Роли</label>
        <div class="role-badges"><?php foreach (user_role_badges($user) as [$tone, $label]): ?><span class="badge <?= h($tone) ?>"><?= h($label) ?></span><?php endforeach; ?></div>
        <span class="hint">Общесистемные роли назначает администратор, роли на курсах — руководитель курса или управляющий. <a class="link" href="<?= h(url_for('/?page=apply')) ?>">Записаться на курс слушателем</a></span>
      </div>
      <label class="check"><input type="checkbox" name="notify_email" value="1" <?= (int)($user['notify_email'] ?? 1) ? 'checked' : '' ?>> Присылать уведомления на почту<?= (int)$user['manages'] ? ' (новые заявки на мои курсы, статус моих заявок, напоминания о начале курса, готовность удостоверения)' : ' (статус заявки, напоминание о начале курса, готовность удостоверения)' ?></label>
      <button class="btn btn-primary" type="submit">Сохранить</button>
    </form>
  </div>
  <div class="panel panel-pad">
    <div class="form-section">Смена пароля</div>
    <form method="post" action="<?= h(url_for('/actions/password_change.php')) ?>">
      <div class="field"><label>Текущий пароль</label><input type="password" name="current" required autocomplete="current-password"></div>
      <div class="field"><label>Новый пароль</label><input type="password" name="password" minlength="6" required autocomplete="new-password"></div>
      <div class="field"><label>Повторите новый пароль</label><input type="password" name="password2" minlength="6" required autocomplete="new-password"></div>
      <button class="btn btn-primary" type="submit">Сменить пароль</button>
    </form>
  </div>
</div>
