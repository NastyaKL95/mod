<?php $crumbs = [[url_for('/?page=org-access'), 'Доступ для образовательных организаций'], [null, $doneTitle]]; require __DIR__ . '/../views/partials/crumbs.php'; ?>
<div class="panel auth-card auth-done">
  <div class="auth-done-ico"><?= $doneOk ? '✉' : '!' ?></div>
  <h1><?= h($doneTitle) ?></h1>
  <?php if (!empty($flash)): ?><div class="flash <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div><?php endif; ?>
  <?php foreach ($doneText as $p): ?><p><?= h($p) ?></p><?php endforeach; ?>
  <div class="auth-sep"><a class="link" href="<?= h(url_for('/?page=login')) ?>">Перейти ко входу</a></div>
</div>
