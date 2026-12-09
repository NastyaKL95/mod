<div class="landing-hero">
  <div style="max-width:1100px;margin:0 auto;padding:4rem 1.25rem;display:grid;gap:2.5rem">
    <div>
      <div class="badge" style="margin-bottom:1rem">ГУ ДПО «ИРО Забайкальского края»</div>
      <h1 class="display" style="font-size:clamp(2.4rem,5vw,3.6rem);margin:0;line-height:1.05;font-weight:800">
        Кабинет комплектования курсов
      </h1>
      <p class="muted" style="max-width:36rem;font-size:1.1rem;margin:1.2rem 0 0">
        Заявки слушателей, подтверждение руководителем, расписание, отчёты и печать удостоверений — в одном контуре на PHP / OpenServer.
      </p>
      <div style="display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1.75rem">
        <a class="btn btn-primary" href="<?= h(url_for('/?page=login')) ?>">Войти в кабинет</a>
        <a class="btn btn-ghost" href="<?= h(url_for('/?page=register')) ?>">Регистрация слушателя</a>
      </div>
    </div>
    <div class="grid-3">
      <?php
      $cards = [
          ['Слушатели', 'Подают заявку, заполняют заявление и договор', '#2563eb'],
          ['Руководитель', 'Подтверждает заявки, ведёт курс и формирует отчёты', '#0f766e'],
          ['Печать и преподаватели', 'Выдают удостоверения и ведут занятия', '#ea580c'],
      ];
      foreach ($cards as [$t, $d, $c]): ?>
        <div class="panel" style="overflow:hidden">
          <div style="height:6px;background:<?= h($c) ?>"></div>
          <div style="padding:1.2rem">
            <div class="display" style="font-size:1.25rem;font-weight:700"><?= h($t) ?></div>
            <p class="muted" style="margin:.5rem 0 0"><?= h($d) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
