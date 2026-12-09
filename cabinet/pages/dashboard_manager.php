<?php
$parts = preg_split('/\s+/u', trim($user['full_name'])) ?: [];
$firstName = $parts[1] ?? ($parts[0] ?? $user['full_name']);
$attention = (int)($pendingApps + $unverified + $scheduleIssues);
?>
<div class="space-y">
  <section class="hero">
    <div>
      <div class="eyebrow">Рабочий стол руководителя</div>
      <h2><?= h($firstName) ?>, добрый день!</h2>
      <p>Подтверждайте заявки слушателей, проверяйте расписание и формируйте документы по курсам ДПО.</p>
      <form class="search-form" method="get" action="<?= h(url_for('/')) ?>" style="margin-top:1.3rem;max-width:520px">
        <input type="hidden" name="page" value="search">
        <input name="q" placeholder="Поиск курса, программы или слушателя">
        <button class="btn btn-primary" type="submit">Поиск</button>
      </form>
      <div class="hero-stats">
        <div class="hero-stat"><b><?= (int)$pendingApps ?></b><span>новых заявок</span></div>
        <div class="hero-stat"><b><?= count($current) ?></b><span>курсов идёт</span></div>
        <div class="hero-stat"><b><?= (int)$printWaiting ?></b><span>к печати</span></div>
      </div>
    </div>
    <div class="hero-art"><?php require __DIR__ . '/../views/partials/hero_art.php'; ?></div>
  </section>

  <div class="grid-4">
    <?php
    $metrics = [
        ['Комплектование', count($staffing), '/?page=courses&status=' . urlencode('комплектование'), '◎', 'sand'],
        ['Текущие курсы', count($current), '/?page=courses&status=' . urlencode('текущий'), '▶', 'sage'],
        ['Планирование', count($planning), '/?page=planning', '✎', 'sky'],
        ['Завершённые', count($completed), '/?page=courses&status=' . urlencode('завершен'), '★', 'rose'],
    ];
    foreach ($metrics as [$label, $value, $href, $icon, $tone]): ?>
      <a class="metric-card" href="<?= h(url_for($href)) ?>">
        <div class="metric-top">
          <span class="muted" style="font-weight:600"><?= h($label) ?></span>
          <span class="metric-ico tone-<?= $tone ?>"><?= h($icon) ?></span>
        </div>
        <div class="metric-value"><?= (int)$value ?></div>
        <div class="progress"><span class="bar-<?= $tone ?>" style="width:<?= min(100, max(10, $value * 30)) ?>%"></span></div>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="dash-main">
    <div class="grid-2">
      <?php
      $actions = [
          ['/?page=course-check', 'Проверка', 'Заявки слушателей', '✓', 'sage', $pendingApps . ' на рассмотрении'],
          ['/?page=schedule-check', 'Контроль', 'Расписание', '◷', 'sky', $scheduleIssues . ' к проверке'],
          ['/?page=reports', 'Документы', 'Приказы и ведомости', '▦', 'sand', 'DOCX по курсу'],
          ['/?page=print', 'Выдача', 'Печать удостоверений', '⎙', 'rose', $printWaiting . ' в очереди'],
      ];
      foreach ($actions as [$href, $eyebrow, $label, $icon, $tone, $foot]): ?>
        <a class="action-card" href="<?= h(url_for($href)) ?>">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem">
            <div><div class="eyebrow"><?= h($eyebrow) ?></div><div class="a-title"><?= h($label) ?></div></div>
            <span class="a-ico tone-<?= $tone ?>"><?= h($icon) ?></span>
          </div>
          <div class="a-foot"><span><?= h($foot) ?></span><b>Открыть →</b></div>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="panel">
      <div class="panel-head"><strong>Требует внимания</strong><span class="badge <?= $attention ? 'warn' : 'ok' ?>"><?= $attention ?></span></div>
      <div class="space-y" style="padding:1rem">
        <a class="todo-item" href="<?= h(url_for('/?page=course-check')) ?>"><div><div class="t-title">Новые заявки</div><div class="t-sub">Проверить и подтвердить</div></div><span class="count-pill tone-sand"><?= (int)$pendingApps ?></span></a>
        <a class="todo-item" href="<?= h(url_for('/?page=course-check')) ?>"><div><div class="t-title">Заявления без проверки</div><div class="t-sub">Отметить «проверено»</div></div><span class="count-pill tone-sky"><?= (int)$unverified ?></span></a>
        <a class="todo-item" href="<?= h(url_for('/?page=schedule-check')) ?>"><div><div class="t-title">Расписание</div><div class="t-sub">Не проверено или есть замечания</div></div><span class="count-pill tone-rose"><?= (int)$scheduleIssues ?></span></a>
      </div>
    </div>
  </div>

  <div class="panel" style="overflow:hidden">
    <div class="panel-head">
      <strong>Курсы в работе</strong>
      <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=courses')) ?>">Все курсы</a>
    </div>
    <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Код</th><th>Программа</th><th>Статус</th><th>Сроки</th><th></th></tr></thead>
      <tbody>
      <?php foreach (array_slice($courses, 0, 8) as $c): ?>
        <tr>
          <td class="t-code"><?= h($c['code']) ?></td>
          <td><div class="t-strong"><?= h($c['program_title']) ?></div><div class="muted" style="font-size:.88rem"><?= h($c['utp_title']) ?></div></td>
          <td><?= course_status_badge($c['status']) ?></td>
          <td style="white-space:nowrap"><?= h(format_date($c['start_date'])) ?> — <?= h(format_date($c['end_date'])) ?></td>
          <td style="text-align:right"><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']))) ?>">Открыть</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$courses): ?><tr><td colspan="5" class="empty">Курсов пока нет</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>
