<div class="auth-shell">
  <section class="auth-hero">
    <div>
      <div class="sidebar-logo" style="margin-bottom:1.5rem">ИР</div>
      <h1 class="display" style="font-size:2.2rem;max-width:26rem">Создайте аккаунт слушателя</h1>
      <p style="color:#dbeafe;max-width:26rem">После регистрации заполните заявление и договор.</p>
    </div>
  </section>
  <section style="display:grid;place-items:center;padding:2rem;background:#f8fafc">
    <div class="panel" style="width:min(420px,100%);padding:1.75rem">
      <h2 class="display" style="margin:0;font-size:1.8rem">Регистрация</h2>
      <?php if (!empty($flash)): ?><div class="flash <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
      <form method="post" action="<?= h(url_for('/actions/register.php')) ?>" style="margin-top:1.25rem">
        <div class="field"><label>ФИО</label><input name="full_name" required></div>
        <div class="field"><label>Email</label><input type="email" name="email" required></div>
        <div class="field"><label>Телефон</label><input name="phone" placeholder="+7 (XXX) XXX-XX-XX"></div>
        <div class="field"><label>Пароль</label><input type="password" name="password" minlength="8" required></div>
        <button class="btn btn-primary" style="width:100%" type="submit">Зарегистрироваться</button>
      </form>
      <a class="btn btn-ghost" style="width:100%;margin-top:.75rem" href="<?= h(url_for('/?page=login')) ?>">Уже есть аккаунт</a>
    </div>
  </section>
</div>
