<div class="space-y">
  <div class="hero-card">
    <div style="position:relative;z-index:1">
      <div style="color:#dbeafe">Преподаватель</div>
      <div class="display" style="font-size:1.8rem;font-weight:800;margin-top:.25rem"><?= h($user['full_name']) ?></div>
    </div>
  </div>
  <div class="grid-2">
    <?php foreach ($courses as $c): ?>
      <a class="panel" style="padding:1.2rem;display:block" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']) . '&tab=schedule')) ?>">
        <div style="color:#1d4ed8;font-weight:700"><?= h($c['code']) ?></div>
        <div class="display" style="font-size:1.25rem;font-weight:800;margin-top:.25rem"><?= h($c['program_title']) ?></div>
        <div class="muted"><?= h($c['utp_title']) ?></div>
      </a>
    <?php endforeach; ?>
  </div>
</div>
