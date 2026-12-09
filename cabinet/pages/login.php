<div class="auth-shell">
  <section class="auth-hero">
    <div>
      <div class="sidebar-logo" style="margin-bottom:1.5rem">ИР</div>
      <div style="font-size:.85rem;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:#dbeafe">ИРО Забайкальского края</div>
      <h1 class="display" style="font-size:2.3rem;margin:.75rem 0 0;max-width:26rem">Добро пожаловать в кабинет комплектования</h1>
      <p style="color:#dbeafe;max-width:26rem;margin:1rem 0 0">PHP-версия для OpenServer: заявки, расписание, отчёты и печать удостоверений.</p>
    </div>
    <div class="grid-3">
      <div style="background:rgba(255,255,255,.1);border-radius:16px;padding:1rem"><div class="display" style="font-size:1.6rem;font-weight:800">4</div><div>роли</div></div>
      <div style="background:rgba(255,255,255,.1);border-radius:16px;padding:1rem"><div class="display" style="font-size:1.6rem;font-weight:800">10+</div><div>отчётов</div></div>
      <div style="background:rgba(255,255,255,.1);border-radius:16px;padding:1rem"><div class="display" style="font-size:1.6rem;font-weight:800">PHP</div><div>OpenServer</div></div>
    </div>
  </section>
  <section style="display:grid;place-items:center;padding:2rem;background:#f8fafc">
    <div class="panel" style="width:min(420px,100%);padding:1.75rem">
      <div style="font-size:.75rem;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:#1d4ed8">Вход</div>
      <h2 class="display" style="margin:.4rem 0 0;font-size:1.8rem">Войти в систему</h2>
      <?php if (!empty($flash)): ?><div class="flash <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
      <form method="post" action="<?= h(url_for('/actions/login.php')) ?>" style="margin-top:1.25rem">
        <div class="field"><label>Электронная почта</label><input type="email" name="email" required placeholder="name@yandex.ru"></div>
        <div class="field"><label>Пароль</label><input type="password" name="password" required></div>
        <button class="btn btn-primary" style="width:100%" type="submit">Войти</button>
      </form>
      <a class="btn btn-ghost" style="width:100%;margin-top:.75rem" href="<?= h(url_for('/?page=register')) ?>">Регистрация слушателя</a>
      <div style="margin-top:1.2rem;background:#eff6ff;border-radius:14px;padding:.9rem;font-size:.9rem">
        <strong>Демо · пароль demo1234</strong>
        <div class="muted" style="margin-top:.4rem">manager@iro.demo · listener@iro.demo · teacher@iro.demo · printer@iro.demo</div>
      </div>
    </div>
  </section>
</div>
