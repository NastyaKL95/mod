<div class="space-y">
  <div class="hero-card">
    <div style="position:relative;z-index:1;display:flex;flex-wrap:wrap;justify-content:space-between;gap:1rem;align-items:end">
      <div>
        <div style="color:#dbeafe">Здравствуйте</div>
        <div class="display" style="font-size:1.8rem;font-weight:800;margin-top:.25rem"><?= h($user['full_name']) ?></div>
        <p style="color:#dbeafe;margin:.6rem 0 0">Подайте заявку на курс, заполните заявление и примите договор.</p>
      </div>
      <a class="btn btn-soft" style="width:auto" href="<?= h(url_for('/?page=apply')) ?>">Подать заявку</a>
    </div>
  </div>
  <div class="panel" style="overflow:hidden">
    <table class="table">
      <thead><tr><th>Курс</th><th>Статус</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($apps as $a): ?>
        <tr>
          <td><div style="font-weight:700"><?= h($a['course_title']) ?></div><div class="muted">код <?= h($a['course_code']) ?></div></td>
          <td><span class="badge"><?= h(app_status_label($a['status'])) ?></span></td>
          <td><a class="btn btn-ghost" href="<?= h(url_for('/?page=application&id=' . urlencode($a['id']))) ?>">Открыть</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$apps): ?>
        <tr><td colspan="3" class="muted">Заявок пока нет. <a href="<?= h(url_for('/?page=apply')) ?>" style="color:#1d4ed8;font-weight:700">Подать заявку</a></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
