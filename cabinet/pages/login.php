<div class="auth-split">
<aside class="auth-aside">
  <div class="eyebrow">ГУ ДПО «ИРО Забайкальского края»</div>
  <h2>Кабинет курсов повышения квалификации</h2>
  <ul class="auth-points">
    <li><?= icon('check', 18) ?><span>Заявка на курс и заявление — онлайн, без бумажных форм</span></li>
    <li><?= icon('calendar', 18) ?><span>Расписание занятий и статус обучения в одном месте</span></li>
    <li><?= icon('award', 18) ?><span>Удостоверения и дипломы — с отметкой о выдаче</span></li>
    <li><?= icon('school', 18) ?><span>Школы и детские сады видят, как учатся их педагоги</span></li>
  </ul>
  <div class="auth-aside-art"><?php require __DIR__ . '/../views/partials/hero_art.php'; ?></div>
</aside>
<div class="panel auth-card">
  <h1>Вход</h1>
  <p class="muted" style="margin:-.6rem 0 1.2rem">Войдите по email и паролю, указанным при регистрации.</p>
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
</div>
