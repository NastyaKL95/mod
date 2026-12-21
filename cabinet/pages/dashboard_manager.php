<?php
$parts = preg_split('/\s+/u', trim($user['full_name'])) ?: [];
$firstName = $parts[1] ?? ($parts[0] ?? $user['full_name']);
$attention = (int)($pendingApps + $unverified + $scheduleIssues);
?>
<div class="space-y">
  <section class="hero">
    <div>
      <div class="eyebrow"><?= h(can_oversee($user) ? 'Рабочий стол · ' . mb_strtolower(role_label($user['role'])) : 'Рабочий стол руководителя') ?></div>
      <h2><?= h($firstName) ?>, добрый день!</h2>
      <p><?= can_oversee($user)
          ? 'Все курсы института в одном месте: распределяйте курсы между руководителями и следите за ходом комплектования.'
          : 'Подтверждайте заявки слушателей, проверяйте расписание и формируйте документы по вашим курсам ДПО.' ?></p>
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
        ['Завершённые', count($completed), '/?page=courses&status=' . urlencode('завершен'), '★', 'violet'],
    ];
    foreach ($metrics as [$label, $value, $href, $icon, $tone]): ?>
      <a class="metric-card accent-<?= $tone ?>" href="<?= h(url_for($href)) ?>">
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
          ['/actions/manager_guide.php', 'Справка', 'Инструкция руководителю', '☰', 'violet', 'Word · кабинет и Moodle'],
      ];
      foreach ($actions as [$href, $eyebrow, $label, $icon, $tone, $foot]): ?>
        <a class="action-card accent-<?= $tone ?>" href="<?= h(url_for($href)) ?>">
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

  <?php if (can_oversee($user)): ?>
  <div class="panel" style="overflow:hidden">
    <div class="panel-head">
      <strong>Руководители курсов</strong>
      <span style="display:flex;gap:.5rem;align-items:center">
        <?php if ($unassigned): ?><span class="badge warn">без руководителя: <?= (int)$unassigned ?></span><?php endif; ?>
        <?php if (is_admin($user)): ?><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=users&role=manager')) ?>">Управление пользователями</a><?php endif; ?>
      </span>
    </div>
    <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Руководитель</th><th>Всего</th><th>Планирование</th><th>Комплектование</th><th>Текущие</th><th>Завершённые</th><th>Новые заявки</th><th>Расписание</th></tr></thead>
      <tbody>
      <?php foreach ($overview as $m): ?>
        <tr>
          <td><div style="display:flex;align-items:center;gap:.6rem"><span class="avatar"><?= h(initials($m['full_name'])) ?></span><div><div class="t-strong"><?= h($m['full_name']) ?></div></div></div></td>
          <td class="t-strong"><?= (int)$m['total'] ?></td>
          <td><?= (int)$m['planning'] ?></td>
          <td><?= (int)$m['staffing'] ?></td>
          <td><?= (int)$m['current_cnt'] ?></td>
          <td><?= (int)$m['completed'] ?></td>
          <td><?= (int)$m['pending'] ? '<span class="badge warn">' . (int)$m['pending'] . '</span>' : '<span class="muted">0</span>' ?></td>
          <td><?= (int)$m['schedule_issues'] ? '<span class="badge danger">' . (int)$m['schedule_issues'] . ' к проверке</span>' : '<span class="badge ok">в порядке</span>' ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$overview): ?><tr><td colspan="8" class="empty">Руководителей курсов пока нет</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
  <?php endif; ?>

  <div class="panel" style="overflow:hidden">
    <div class="panel-head">
      <strong>Курсы в работе</strong>
      <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=courses')) ?>">Все курсы</a>
    </div>
    <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Код</th><th>Программа</th><?php if (can_oversee($user)): ?><th>Руководитель</th><?php endif; ?><th>Статус</th><th>Сроки</th><th></th></tr></thead>
      <tbody>
      <?php foreach (array_slice($courses, 0, 8) as $c): ?>
        <tr>
          <td class="t-code"><?= h($c['code']) ?></td>
          <td><div class="t-strong"><?= h($c['program_title']) ?></div><div class="muted" style="font-size:.88rem"><?= h($c['utp_title']) ?></div></td>
          <?php if (can_oversee($user)): ?><td><?= $c['manager_name'] ? h(short_name($c['manager_name'])) : '<span class="badge warn">не назначен</span>' ?></td><?php endif; ?>
          <td><?= course_status_badge($c['status']) ?><?php $phaseLabel = course_phase_label((string)($c['phase'] ?? '')); if (($c['phase'] ?? '') === 'break'): ?><div class="hint"><?= h($phaseLabel) ?></div><?php endif; ?></td>
          <td><?= h(format_date($c['start_date'])) ?> — <?= h(format_date($c['end_date'])) ?><?php if ((int)($c['sessions_count'] ?? 0) > 1): ?><div class="hint"><?= (int)$c['sessions_count'] ?> сессии</div><?php endif; ?></td>
          <td style="text-align:right"><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']))) ?>">Открыть</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$courses): ?><tr><td colspan="5" class="empty">Курсов пока нет</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>
