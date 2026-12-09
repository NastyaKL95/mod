<div class="space-y">
  <section class="hero">
    <div>
      <div class="eyebrow">Кабинет слушателя</div>
      <h2>Здравствуйте, <?= h($user['full_name']) ?></h2>
      <p>Выберите курс, подайте заявку, заполните заявление и примите договор — руководитель курса увидит всё сразу.</p>
      <div class="form-actions" style="margin-top:1.3rem">
        <a class="btn btn-primary" href="<?= h(url_for('/?page=apply')) ?>">Подать заявку на курс</a>
      </div>
    </div>
    <div class="hero-art"><?php require __DIR__ . '/../views/partials/hero_art.php'; ?></div>
  </section>
  <h2 class="section-title">Мои заявки</h2>
  <div class="panel" style="overflow:hidden">
    <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Курс</th><th>Статус</th><th>Заявление</th><th>Договор</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($apps as $a): ?>
        <tr>
          <td><div class="t-strong"><?= h($a['course_title']) ?></div><div class="muted" style="font-size:.88rem">код <?= h($a['course_code']) ?> · <?= (int)$a['hours'] ?> ч.</div></td>
          <td><?= app_status_badge($a['status']) ?></td>
          <td><?php if ((int)$a['statement_verified']): ?><span class="badge ok">проверено</span><?php elseif (!empty($a['statement_data'])): ?><span class="badge info">заполнено</span><?php else: ?><span class="badge warn">нужно заполнить</span><?php endif; ?></td>
          <td><?= (int)$a['contract_accepted'] ? '<span class="badge ok">принят</span>' : '<span class="badge warn">не принят</span>' ?></td>
          <td style="text-align:right"><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=application&id=' . urlencode($a['id']))) ?>">Открыть</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$apps): ?>
        <tr><td colspan="5" class="empty"><span class="empty-ico">☰</span>Заявок пока нет. <a class="link" href="<?= h(url_for('/?page=apply')) ?>">Подать заявку</a></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>
