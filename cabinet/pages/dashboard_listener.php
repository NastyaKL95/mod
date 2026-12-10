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
  <?php foreach ($apps as $a): if (!empty($a['printed_at']) && empty($a['issued_at'])): ?>
    <div class="ready-box">
      <div class="ready-ico">★</div>
      <div style="flex:1;min-width:240px">
        <strong>Документ об обучении готов — можно забрать</strong>
        <p>Курс «<?= h($a['course_title']) ?>». Получить документ можно <?= h(issue_place()) ?>.</p>
      </div>
      <a class="btn btn-primary btn-sm" href="<?= h(url_for('/?page=application&id=' . urlencode($a['id']))) ?>">Подробнее и электронная копия</a>
    </div>
  <?php endif; endforeach; ?>
  <h2 class="section-title">Мои заявки</h2>
  <?php foreach ($apps as $a): $steps = listener_steps($a, application_files($pdo, $a['id'])); ?>
    <div class="panel panel-pad app-card">
      <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:.8rem;align-items:flex-start">
        <div>
          <div class="eyebrow">Курс <?= h($a['course_code']) ?> · <?= (int)$a['hours'] ?> ч.</div>
          <div class="t-strong" style="font-size:1.12rem;margin-top:.2rem"><?= h($a['course_title']) ?></div>
        </div>
        <div style="display:flex;gap:.5rem;align-items:center"><?= app_status_badge($a['status']) ?><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=application&id=' . urlencode($a['id']))) ?>">Открыть</a></div>
      </div>
      <?php require __DIR__ . '/../views/partials/listener_steps.php'; ?>
    </div>
  <?php endforeach; ?>
  <?php if (!$apps): ?>
    <div class="panel"><div class="empty"><span class="empty-ico">☰</span>Заявок пока нет. <a class="link" href="<?= h(url_for('/?page=apply')) ?>">Подать заявку</a></div></div>
  <?php endif; ?>
</div>
