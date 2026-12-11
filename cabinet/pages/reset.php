<?php $crumbs = [['/?page=login', 'Вход'], [null, 'Новый пароль']]; require __DIR__ . '/../views/partials/crumbs.php'; ?>
<div class="panel auth-card">
  <h1>Новый пароль</h1>
  <?php if (!empty($flash)): ?><div class="flash <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
  <?php if (!$resetUser): ?>
    <div class="flash warn">Ссылка недействительна: она устарела или уже использована.</div>
    <a class="btn btn-primary btn-block" href="<?= h(url_for('/?page=forgot')) ?>">Запросить новую ссылку</a>
  <?php else: ?>
    <p class="muted" style="margin-top:0">Учётная запись: <strong><?= h($resetUser['email']) ?></strong></p>
    <form method="post" action="<?= h(url_for('/actions/password_reset.php')) ?>">
      <input type="hidden" name="token" value="<?= h($token) ?>">
      <div class="field"><label for="password">Новый пароль</label><input id="password" type="password" name="password" minlength="8" required autocomplete="new-password"><span class="hint">Не короче 8 символов</span></div>
      <div class="field"><label for="password2">Повторите пароль</label><input id="password2" type="password" name="password2" minlength="8" required autocomplete="new-password"></div>
      <button class="btn btn-primary btn-block" type="submit">Сохранить пароль</button>
    </form>
  <?php endif; ?>
</div>
