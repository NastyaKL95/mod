<?php $crumbs = [[null, 'Регистрация']]; require __DIR__ . '/../views/partials/crumbs.php'; ?>
<div class="panel auth-card">
  <h1>Регистрация</h1>
  <p class="muted" style="margin-top:-.5rem">Аккаунт слушателя: после регистрации подайте заявку на курс.</p>
  <?php if (!empty($flash)): ?><div class="flash <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
  <form method="post" action="<?= h(url_for('/actions/register.php')) ?>">
    <div class="field"><label>ФИО</label><input name="full_name" required maxlength="120" autocomplete="name" placeholder="Иванова Мария Петровна" pattern="[А-Яа-яЁё\-']+(?:\s+[А-Яа-яЁё\-']+){1,4}" title="Фамилия Имя Отчество кириллицей"></div>
    <div class="field"><label>Email</label><input type="email" name="email" required maxlength="190" autocomplete="username"></div>
    <div class="field"><label>Телефон</label><input name="phone" data-mask="phone" maxlength="18" placeholder="+7 (XXX) XXX-XX-XX" autocomplete="tel"><span class="hint">Необязательно · формат +7 (XXX) XXX-XX-XX</span></div>
    <div class="field"><label>Район (городской округ)</label><?= dict_select($pdo, 'districts', 'district', '', true, '— выберите район —') ?></div>
    <div class="field"><label>Пароль <span class="muted" style="font-weight:400">— не менее 8 символов</span></label><input type="password" name="password" minlength="8" required></div>
    <button class="btn btn-primary btn-block" type="submit">Зарегистрироваться</button>
  </form>
  <div class="auth-sep">Уже есть аккаунт? <a class="link" href="<?= h(url_for('/?page=login')) ?>">Войти</a></div>
</div>
