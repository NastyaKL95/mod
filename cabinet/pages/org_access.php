<?php $crumbs = [[url_for('/?page=login'), 'Вход'], [null, 'Доступ для образовательных организаций']]; require __DIR__ . '/../views/partials/crumbs.php'; ?>
<?php $old = $_SESSION['org_access_old'] ?? []; unset($_SESSION['org_access_old']); ?>
<div class="panel auth-card auth-card-wide">
  <h1>Доступ для образовательной организации</h1>
  <p class="muted" style="margin-top:-.5rem">Ответственный от школы, детского сада или другой ОО видит, кто из сотрудников подал заявки на курсы ИРО, зачислен, завершил обучение и получил удостоверение.</p>
  <ol class="org-access-steps">
    <li>Заполните заявку и подтвердите почту по ссылке из письма.</li>
    <li>Сотрудники ИРО проверят заявку и назначат вас ответственным от организации.</li>
    <li>Входите как обычно — по почте и паролю — в раздел «Моя организация».</li>
  </ol>
  <?php if (!empty($flash)): ?><div class="flash <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
  <form method="post" action="<?= h(url_for('/actions/org_access_request.php')) ?>" class="form-2">
    <div class="field"><label>Район (городской округ)</label><?= dict_select($pdo, 'districts', 'district', (string)($old['district'] ?? ''), true, '— выберите район —') ?></div>
    <div class="field org-combo<?= !empty($old['org_id']) ? ' is-picked' : '' ?>" data-org-combo data-strict data-src="<?= h(url_for('/actions/orgs_search.php')) ?>" data-district-field="district">
      <label>Образовательная организация</label>
      <div class="org-anchor">
        <input name="org_name" data-org-text value="<?= h($old['org_name'] ?? '') ?>" required autocomplete="off" maxlength="255" placeholder="Название или ИНН">
        <div class="org-drop" data-org-drop hidden></div>
      </div>
      <input type="hidden" name="org_id" data-org-id value="<?= h($old['org_id'] ?? '') ?>">
      <span class="hint">Из справочника «Сетевого Города». Нет вашей организации — напишите об этом в комментарии.</span>
    </div>
    <div class="field"><label>ФИО</label><input name="full_name" required maxlength="120" autocomplete="name" value="<?= h($old['full_name'] ?? '') ?>" placeholder="Иванова Мария Петровна" pattern="[А-Яа-яЁё\-']+(?:\s+[А-Яа-яЁё\-']+){1,4}" title="Фамилия Имя Отчество кириллицей"></div>
    <div class="field"><label>Должность</label><input name="position" required maxlength="255" value="<?= h($old['position'] ?? '') ?>" placeholder="Заместитель директора по УВР"></div>
    <div class="field"><label>Email</label><input type="email" name="email" required maxlength="190" autocomplete="username" value="<?= h($old['email'] ?? '') ?>"><span class="hint">На него придёт ссылка для подтверждения, по нему вы будете входить</span></div>
    <div class="field"><label>Телефон</label><input name="phone" data-mask="phone" maxlength="18" placeholder="+7 (XXX) XXX-XX-XX" autocomplete="tel" value="<?= h($old['phone'] ?? '') ?>"><span class="hint">Необязательно</span></div>
    <div class="field"><label>Пароль <span class="muted" style="font-weight:400">— не менее <?= PASSWORD_MIN_LEN ?> символов</span></label><input type="password" name="password" minlength="<?= PASSWORD_MIN_LEN ?>" required autocomplete="new-password"><span class="hint">Если вы уже зарегистрированы в кабинете (например, как слушатель), укажите свой текущий пароль</span></div>
    <div class="field"><label>Комментарий для ИРО</label><input name="comment" maxlength="1000" value="<?= h($old['comment'] ?? '') ?>" placeholder="Необязательно: приказ о назначении, телефон школы…"></div>
    <label class="check wide"><input type="checkbox" name="consent" value="1" required> <span>Подтверждаю, что назначен(а) ответственным от организации, и согласен(на) на обработку персональных данных. Обязуюсь использовать сведения об обучении сотрудников только в служебных целях.</span></label>
    <div class="wide"><button class="btn btn-primary btn-block" type="submit">Отправить заявку</button></div>
  </form>
  <div class="auth-sep">Доступ уже выдан? <a class="link" href="<?= h(url_for('/?page=login')) ?>">Войти</a></div>
</div>
