<div class="space-y" style="margin-top:.5rem">
  <section class="hero" style="padding:2.4rem">
    <div>
      <div class="eyebrow">ГУ ДПО «ИРО Забайкальского края»</div>
      <h2 style="font-size:clamp(2rem,4vw,2.9rem)">Кабинет комплектования курсов</h2>
      <p>Заявки слушателей, подтверждение руководителем, расписание, отчёты и печать удостоверений — в одном месте.</p>
      <div class="form-actions" style="margin-top:1.5rem">
        <a class="btn btn-primary" href="<?= h(url_for('/?page=login')) ?>">Войти в кабинет</a>
        <a class="btn btn-ghost" href="<?= h(url_for('/?page=register')) ?>">Регистрация слушателя</a>
      </div>
    </div>
    <div class="hero-art"><?php require __DIR__ . '/../views/partials/hero_art.php'; ?></div>
  </section>

  <h2 class="section-title" style="margin-top:2rem">Для кого кабинет</h2>
  <div class="grid-4">
    <?php
    $cards = [
        ['Слушатели', 'Подают заявку на курс, заполняют заявление и принимают договор.', '☰', 'sage'],
        ['Руководители курсов', 'Подтверждают заявки, ведут группы и расписание, формируют приказы.', '✓', 'sky'],
        ['Преподаватели', 'Видят свои курсы и расписание занятий.', '◷', 'sand'],
        ['Сотрудники печати', 'Отмечают выдачу удостоверений и дипломов.', '⎙', 'rose'],
    ];
    foreach ($cards as [$t, $d, $i, $tone]): ?>
      <div class="panel role-card">
        <div class="r-ico tone-<?= $tone ?>"><?= h($i) ?></div>
        <h3><?= h($t) ?></h3>
        <p><?= h($d) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</div>
