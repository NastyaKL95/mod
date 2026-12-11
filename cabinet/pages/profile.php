<div class="grid-2" style="align-items:start">
  <div class="panel panel-pad">
    <div class="form-section">Личные данные</div>
    <form method="post" action="<?= h(url_for('/actions/profile_save.php')) ?>">
      <div class="field"><label>ФИО</label><input name="full_name" value="<?= h($user['full_name']) ?>" required></div>
      <div class="field"><label>Email (логин)</label><input value="<?= h($user['email']) ?>" disabled></div>
      <div class="field"><label>Телефон</label><input name="phone" value="<?= h($user['phone'] ?? '') ?>"></div>
      <div class="field"><label>Роль</label><input value="<?= h(role_label($user['role'])) ?>" disabled></div>
      <label class="check"><input type="checkbox" name="notify_email" value="1" <?= (int)($user['notify_email'] ?? 1) ? 'checked' : '' ?>> Присылать уведомления на почту<?= $user['role'] === 'listener' ? ' (статус заявки, напоминание о начале курса, готовность удостоверения)' : ' (новые заявки на мои курсы)' ?></label>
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
