<?php $crumbs = [[null, 'Вход']]; require __DIR__ . '/../views/partials/crumbs.php'; ?>
<div class="panel auth-card">
  <h1>Вход</h1>
  <?php if (!empty($flash)): ?><div class="flash <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
  <form method="post" action="<?= h(url_for('/actions/login.php')) ?>" id="login-form">
    <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" required autocomplete="username"></div>
    <div class="field">
      <div class="label-row"><label for="password">Пароль</label><a class="link" style="margin-left:auto;margin-right:.6rem;font-size:.86rem" href="<?= h(url_for('/?page=forgot')) ?>">Забыли пароль?</a><button type="button" onclick="var p=document.getElementById('password');p.type=p.type==='password'?'text':'password';this.textContent=p.type==='password'?'Показать':'Скрыть'">Показать</button></div>
      <input id="password" type="password" name="password" required autocomplete="current-password">
    </div>
    <button class="btn btn-primary btn-block" type="submit">Войти</button>
  </form>
  <div class="auth-sep">Нет аккаунта? <a class="link" href="<?= h(url_for('/?page=register')) ?>">Регистрация слушателя</a></div>
  <div class="auth-sep" style="margin-top:.4rem">Ответственный от школы или детского сада? <a class="link" href="<?= h(url_for('/?page=org-access')) ?>">Доступ для образовательных организаций</a></div>
  <?php if (demo_data_loaded($pdo)): ?>
  <div class="demo-box">
    <strong>Демо-доступ</strong> <span class="muted">· пароль demo1234</span><br>
    <?php foreach (['admin' => 'Администратор', 'head' => 'Управляющий', 'manager' => 'Руководитель', 'listener' => 'Слушатель', 'teacher' => 'Преподаватель', 'printer' => 'Печать', 'manager2' => 'Несколько ролей', 'teacher2' => 'Преподаватель + печать'] as $r => $label): ?>
      <button type="button" onclick="document.getElementById('email').value='<?= $r ?>@iro.demo';document.getElementById('password').value='demo1234';document.getElementById('login-form').submit()"><?= h($label) ?></button>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
