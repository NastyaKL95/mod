<div class="space-y">
  <section class="hero">
    <div>
      <div class="eyebrow">Печать удостоверений</div>
      <h2>Здравствуйте, <?= h($user['full_name']) ?></h2>
      <p><?= (int)$waiting ?> слушателей ожидают выдачи удостоверений.</p>
      <div class="form-actions" style="margin-top:1.3rem">
        <a class="btn btn-primary" href="<?= h(url_for('/?page=print')) ?>">Открыть очередь печати</a>
      </div>
    </div>
    <div class="hero-art"><?php require __DIR__ . '/../views/partials/hero_art.php'; ?></div>
  </section>
</div>
