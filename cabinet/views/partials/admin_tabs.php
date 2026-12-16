<?php $adminTab = $adminTab ?? ''; $oarPending = org_access_pending_count($pdo); ?>
<div class="segmented" style="margin:0 0 1.25rem">
  <a class="<?= $adminTab === 'users' ? 'active' : '' ?>" href="<?= h(url_for('/?page=users')) ?>">Пользователи</a>
  <a class="<?= $adminTab === 'dicts' ? 'active' : '' ?>" href="<?= h(url_for('/?page=dicts')) ?>">Справочники</a>
  <a class="<?= $adminTab === 'orgs' ? 'active' : '' ?>" href="<?= h(url_for('/?page=orgs')) ?>">Организации</a>
  <a class="<?= $adminTab === 'org-requests' ? 'active' : '' ?>" href="<?= h(url_for('/?page=org-requests')) ?>">Доступ ОО<?php if ($oarPending): ?> <span class="badge warn"><?= $oarPending ?></span><?php endif; ?></a>
  <a class="<?= $adminTab === 'signers' ? 'active' : '' ?>" href="<?= h(url_for('/?page=signers')) ?>">Ректор и замещения</a>
  <a class="<?= $adminTab === 'templates' ? 'active' : '' ?>" href="<?= h(url_for('/?page=templates')) ?>">Шаблоны документов</a>
  <a class="<?= $adminTab === 'audit' ? 'active' : '' ?>" href="<?= h(url_for('/?page=audit')) ?>">Журнал действий</a>
  <a class="<?= $adminTab === 'mail' ? 'active' : '' ?>" href="<?= h(url_for('/?page=mail')) ?>">Почта</a>
  <a class="<?= $adminTab === 'moodle' ? 'active' : '' ?>" href="<?= h(url_for('/?page=moodle')) ?>">Moodle</a>
</div>
