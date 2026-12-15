<?php
/** @var array $user */
/** @var array $repOrgs */
/** @var array $myRequests */
$old = $_SESSION['org_request_old'] ?? [];
unset($_SESSION['org_request_old']);
$statuses = org_access_statuses();
$tones = ['pending' => 'warn', 'approved' => 'ok', 'rejected' => 'danger'];
$hasPending = false;
foreach ($myRequests as $r) {
    if ($r['status'] === 'pending') {
        $hasPending = true;
    }
}
?>
<div class="space-y">
  <?php if ($repOrgs): ?>
    <div class="panel panel-pad">
      <h3>Вы ответственный от организаций</h3>
      <ul class="org-rep-list">
        <?php foreach ($repOrgs as $o): ?>
          <li><a class="link" href="<?= h(url_for('/?page=org&id=' . urlencode($o['id']))) ?>"><?= h($o['name']) ?></a>
            <span class="hint"><?= h($o['district']) ?><?= $o['rep_position'] ? ' · ' . h($o['rep_position']) : '' ?></span></li>
        <?php endforeach; ?>
      </ul>
      <p class="hint" style="margin:.5rem 0 0">Обучение сотрудников — в разделе <a class="link" href="<?= h(url_for('/?ws=org')) ?>">«Моя организация»</a>. Ниже можно запросить доступ ещё к одной организации.</p>
    </div>
  <?php endif; ?>

  <?php if ($myRequests): ?>
    <div class="panel" style="overflow:hidden">
      <div class="panel-head"><h3>Мои заявки на доступ</h3></div>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>Организация</th><th>Должность</th><th>Подана</th><th>Статус</th></tr></thead>
        <tbody>
        <?php foreach ($myRequests as $r): ?>
          <tr>
            <td><span class="t-strong"><?= h($r['org_name']) ?></span><div class="hint"><?= h($r['org_district']) ?></div></td>
            <td><?= h($r['position']) ?></td>
            <td style="white-space:nowrap"><?= h(format_datetime($r['created_at'])) ?></td>
            <td>
              <span class="badge <?= h($tones[$r['status']] ?? '') ?>"><?= h($statuses[$r['status']] ?? $r['status']) ?></span>
              <?php if ($r['status'] === 'pending' && !$r['email_verified_at']): ?><div class="hint">Подтвердите почту по ссылке из письма</div><?php endif; ?>
              <?php if ($r['decision_note']): ?><div class="hint">«<?= h($r['decision_note']) ?>»</div><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php if ($hasPending): ?><p class="hint" style="margin:0;padding:.85rem 1.3rem">Когда ИРО рассмотрит заявку, придёт письмо, а в меню появится раздел «Моя организация».</p><?php endif; ?>
    </div>
  <?php endif; ?>

  <div class="panel panel-pad">
    <h3>Заявка: я ответственный от образовательной организации</h3>
    <p class="muted" style="margin-top:0">Ответственный от школы, детского сада или другой ОО видит, кто из сотрудников подал заявки на курсы ИРО, зачислен, завершил обучение и получил удостоверение.
      Заявку проверят сотрудники института; входить будете как сейчас — по своей почте и паролю.</p>
    <div class="info-box" style="margin-bottom:1rem">Заявитель: <b><?= h($user['full_name']) ?></b>, <?= h($user['email']) ?>. Почту подтверждать не нужно — вы уже вошли в кабинет.
      Если ФИО указано неверно, исправьте его в <a class="link" href="<?= h(url_for('/?page=profile')) ?>">профиле</a>.</div>
    <form method="post" action="<?= h(url_for('/actions/org_access_request_user.php')) ?>" class="form-2 org-request-form">
      <div class="field"><label>Район (городской округ)</label><?= dict_select($pdo, 'districts', 'district', (string)($old['district'] ?? ($user['district'] ?? '')), true, '— выберите район —') ?></div>
      <div class="field org-combo<?= !empty($old['org_id']) ? ' is-picked' : '' ?>" data-org-combo data-strict data-src="<?= h(url_for('/actions/orgs_search.php')) ?>" data-district-field="district">
        <label>Образовательная организация</label>
        <div class="org-anchor">
          <input name="org_name" data-org-text value="<?= h($old['org_name'] ?? '') ?>" required autocomplete="off" maxlength="255" placeholder="Название или ИНН">
          <div class="org-drop" data-org-drop hidden></div>
        </div>
        <input type="hidden" name="org_id" data-org-id value="<?= h($old['org_id'] ?? '') ?>">
        <span class="hint">Из справочника «Сетевого Города». Нет вашей организации — напишите об этом в комментарии.</span>
      </div>
      <div class="field"><label>Должность</label><input name="position" required maxlength="255" value="<?= h($old['position'] ?? '') ?>" placeholder="Заместитель директора по УВР"></div>
      <div class="field"><label>Телефон</label><input name="phone" data-mask="phone" maxlength="18" placeholder="+7 (XXX) XXX-XX-XX" autocomplete="tel" value="<?= h($old['phone'] ?? ($user['phone'] ?? '')) ?>"><span class="hint">Необязательно</span></div>
      <div class="field wide"><label>Комментарий для ИРО</label><input name="comment" maxlength="1000" value="<?= h($old['comment'] ?? '') ?>" placeholder="Необязательно: приказ о назначении, телефон школы…"></div>
      <label class="check wide"><input type="checkbox" name="consent" value="1" required> <span>Подтверждаю, что назначен(а) ответственным от организации. Обязуюсь использовать сведения об обучении сотрудников только в служебных целях.</span></label>
      <div class="wide"><button class="btn btn-primary" type="submit">Отправить заявку</button></div>
    </form>
  </div>
</div>
