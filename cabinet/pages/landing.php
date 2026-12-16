<div class="space-y" style="margin-top:.5rem">
  <section class="hero" style="padding:2.4rem">
    <div>
      <div class="eyebrow">ГУ ДПО «ИРО Забайкальского края»</div>
      <h2 style="font-size:clamp(2rem,4vw,2.9rem)">Кабинет комплектования курсов</h2>
      <p>Заявки слушателей, подтверждение руководителем, расписание, отчёты и печать удостоверений — в одном месте.</p>
      <form method="get" action="<?= h(url_for('/')) ?>" class="hero-search" role="search">
        <input type="hidden" name="page" value="open-courses"><input type="hidden" name="when" value="all">
        <input type="search" name="q" placeholder="Найти курс: тема, программа, место…" aria-label="Найти курс">
        <button class="btn btn-primary" type="submit">Найти курс</button>
      </form>
      <div class="form-actions" style="margin-top:1rem">
        <a class="btn btn-soft" href="<?= h(url_for('/?page=login')) ?>">Войти в кабинет</a>
        <a class="btn btn-ghost" href="<?= h(url_for('/?page=register')) ?>">Регистрация слушателя</a>
      </div>
      <?php if ($openCourses): ?><p class="hero-note"><a class="link" href="#open-courses">Сейчас идёт набор на <?= count($openCourses) ?> <?= plural_ru(count($openCourses), 'курс', 'курса', 'курсов') ?> ↓</a></p><?php endif; ?>
    </div>
    <div class="hero-art"><?php require __DIR__ . '/../views/partials/hero_art.php'; ?></div>
  </section>

  <div class="section-row" id="open-courses" style="margin-top:2rem">
    <div>
      <div class="eyebrow">Идёт комплектование</div>
      <h2 class="section-title" style="margin:.25rem 0 0">Открытые курсы</h2>
    </div>
    <?php if (count($openCourses) > 6): ?><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=open-courses')) ?>">Все открытые курсы (<?= count($openCourses) ?>)</a><?php else: ?><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=open-courses&when=all')) ?>">Поиск курсов с фильтрами</a><?php endif; ?>
  </div>
  <?php $cardsLimit = 6; require __DIR__ . '/../views/partials/open_course_cards.php'; ?>

  <div class="panel panel-pad" style="margin-top:1.25rem;display:flex;flex-wrap:wrap;justify-content:space-between;gap:1rem;align-items:center">
    <div>
      <div class="eyebrow">Школам и детским садам</div>
      <h3 style="margin:.2rem 0 .35rem">План-график курсов на год</h3>
      <p class="muted" style="margin:0;max-width:40rem">Сроки, формы и категории слушателей по всем курсам учебного года — на сайте и в PDF/Excel.</p>
    </div>
    <a class="btn btn-soft" href="<?= h(url_for('/?page=schedule-plan')) ?>">Открыть план-график</a>
  </div>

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
      <div class="panel role-card accent-<?= $tone ?>">
        <div class="r-ico tone-<?= $tone ?>"><?= h($i) ?></div>
        <h3><?= h($t) ?></h3>
        <p><?= h($d) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</div>
