<div class="space-y">
  <section class="hero">
    <div>
      <div class="eyebrow">Кабинет преподавателя</div>
      <h2><?= h($user['full_name']) ?></h2>
      <p>Курсы, на которые вас назначили, и ваше расписание занятий.</p>
      <div class="form-actions" style="margin-top:1.3rem">
        <a class="btn btn-primary" href="<?= h(url_for('/?page=my-schedule')) ?>">Моё расписание</a>
      </div>
    </div>
    <div class="hero-art"><?php require __DIR__ . '/../views/partials/hero_art.php'; ?></div>
  </section>
  <h2 class="section-title">Мои курсы</h2>
  <div class="grid-2">
    <?php foreach ($courses as $c): ?>
      <a class="panel panel-pad" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']) . '&tab=schedule')) ?>">
        <div style="display:flex;justify-content:space-between;gap:1rem"><span class="t-code" style="font-family:var(--font-display);font-weight:700;color:var(--brand-ink)"><?= h($c['code']) ?></span><?= course_status_badge($c['status']) ?></div>
        <h3 style="margin:.5rem 0 .25rem"><?= h($c['program_title']) ?></h3>
        <div class="muted"><?= h(format_date($c['start_date'])) ?> — <?= h(format_date($c['end_date'])) ?> · <?= (int)$c['hours'] ?> ч.</div>
      </a>
    <?php endforeach; ?>
    <?php if (!$courses): ?><div class="panel empty" style="grid-column:1/-1">Вас пока не назначили ни на один курс.</div><?php endif; ?>
  </div>
</div>
