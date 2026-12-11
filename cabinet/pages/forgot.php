<?php $crumbs = [['/?page=login', 'Вход'], [null, 'Восстановление пароля']]; require __DIR__ . '/../views/partials/crumbs.php'; ?>
<div class="panel auth-card">
  <h1>Восстановление пароля</h1>
  <?php if (!empty($flash)): ?><div class="flash <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
  <p class="muted" style="margin-top:0">Укажите почту, с которой вы входите в кабинет. Мы отправим ссылку для смены пароля — она действует <?= PASSWORD_RESET_TTL_MINUTES ?> минут.</p>
  <form method="post" action="<?= h(url_for('/actions/password_forgot.php')) ?>">
    <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" required autocomplete="username"></div>
    <button class="btn btn-primary btn-block" type="submit">Отправить ссылку</button>
  </form>
  <div class="auth-sep">Вспомнили пароль? <a class="link" href="<?= h(url_for('/?page=login')) ?>">Войти</a></div>
</div>
