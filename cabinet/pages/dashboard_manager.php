<?php
$parts = preg_split('/\s+/u', trim($user['full_name'])) ?: [];
$firstName = $parts[1] ?? ($parts[0] ?? $user['full_name']);
?>
<div class="space-y">
  <div class="hero-card">
    <div style="position:relative;z-index:1;display:grid;gap:1rem;grid-template-columns:1.4fr 1fr">
      <div>
        <div style="color:#dbeafe;font-size:.9rem">С возвращением</div>
        <div class="display" style="font-size:2rem;font-weight:800;margin-top:.25rem"><?= h($firstName) ?>, сегодня в работе</div>
        <p style="color:#dbeafe;margin:.75rem 0 0;max-width:36rem">Подтверждайте заявки, проверяйте расписание и формируйте отчёты по курсам ДПО.</p>
      </div>
      <div class="grid-2">
        <div style="background:rgba(255,255,255,.12);border-radius:16px;padding:.9rem">
          <div style="font-size:.75rem;color:#dbeafe">Заявки</div>
          <div class="display" style="font-size:1.7rem;font-weight:800"><?= (int)$pendingApps ?></div>
        </div>
        <div style="background:rgba(255,255,255,.12);border-radius:16px;padding:.9rem">
          <div style="font-size:.75rem;color:#dbeafe">Текущие курсы</div>
          <div class="display" style="font-size:1.7rem;font-weight:800"><?= count($current) ?></div>
        </div>
      </div>
    </div>
  </div>

  <div class="grid-4">
    <?php
    $metrics = [
        ['Комплектование', count($staffing), '/?page=courses&status=' . urlencode('комплектование'), '◎', 'bg:#dbeafe;color:#1d4ed8', '#3b82f6'],
        ['Текущие курсы', count($current), '/?page=courses&status=' . urlencode('текущий'), '▶', 'bg:#ccfbf1;color:#0f766e', '#14b8a6'],
        ['Планирование', count($planning), '/?page=planning', '✎', 'bg:#ffedd5;color:#c2410c', '#f97316'],
        ['Завершённые', count($completed), '/?page=courses&status=' . urlencode('завершен'), '★', 'bg:#e2e8f0;color:#334155', '#64748b'],
    ];
    foreach ($metrics as [$label, $value, $href, $icon, $tone, $bar]): ?>
      <a class="metric-card" href="<?= h(url_for($href)) ?>">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <div class="muted" style="font-size:.9rem"><?= h($label) ?></div>
          <div class="metric-ico" style="<?= h($tone) ?>"><?= h($icon) ?></div>
        </div>
        <div class="display" style="font-size:2rem;font-weight:800;margin-top:.4rem"><?= (int)$value ?></div>
        <div class="progress" style="margin-top:.75rem"><span style="width:<?= min(100, max(12, $value * 35)) ?>%;background:<?= h($bar) ?>"></span></div>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="dash-main">
    <div class="grid-2">
      <a class="action-card action-blue" href="<?= h(url_for('/?page=course-check')) ?>"><div><div style="opacity:.85;font-size:.9rem">Проверка</div><div class="display" style="font-size:1.2rem;font-weight:800;margin-top:.25rem">Заявки слушателей</div></div><div style="font-size:.9rem"><?= (int)$pendingApps ?> на рассмотрении</div></a>
      <a class="action-card action-teal" href="<?= h(url_for('/?page=schedule-check')) ?>"><div><div style="opacity:.85;font-size:.9rem">Контроль</div><div class="display" style="font-size:1.2rem;font-weight:800;margin-top:.25rem">Расписание</div></div><div style="font-size:.9rem"><?= (int)$scheduleIssues ?> к проверке</div></a>
      <a class="action-card action-orange" href="<?= h(url_for('/?page=reports')) ?>"><div><div style="opacity:.85;font-size:.9rem">Документы</div><div class="display" style="font-size:1.2rem;font-weight:800;margin-top:.25rem">Сформировать отчёты</div></div><div style="font-size:.9rem">Приказы, ведомости, УТП</div></a>
      <a class="action-card action-slate" href="<?= h(url_for('/?page=print')) ?>"><div><div style="opacity:.85;font-size:.9rem">Выдача</div><div class="display" style="font-size:1.2rem;font-weight:800;margin-top:.25rem">Печать удостоверений</div></div><div style="font-size:.9rem"><?= (int)$printWaiting ?> в очереди</div></a>
    </div>
    <div class="panel" style="padding:1rem">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem">
        <strong>Требует внимания</strong>
        <span class="badge warn"><?= (int)($pendingApps + $unverified + $scheduleIssues) ?></span>
      </div>
      <div class="space-y">
        <a class="pending-card pending-orange" href="<?= h(url_for('/?page=course-check')) ?>"><div style="display:flex;justify-content:space-between"><div><div style="font-weight:800">Новые заявки</div><div style="font-size:.85rem;opacity:.9">Проверить и подтвердить</div></div><span class="badge" style="background:rgba(255,255,255,.2);color:#fff"><?= (int)$pendingApps ?></span></div></a>
        <a class="pending-card pending-blue" href="<?= h(url_for('/?page=course-check')) ?>"><div style="display:flex;justify-content:space-between"><div><div style="font-weight:800">Заявления без проверки</div><div style="font-size:.85rem;opacity:.9">Отметить «проверено»</div></div><span class="badge" style="background:rgba(255,255,255,.2);color:#fff"><?= (int)$unverified ?></span></div></a>
        <a class="pending-card pending-red" href="<?= h(url_for('/?page=schedule-check')) ?>"><div style="display:flex;justify-content:space-between"><div><div style="font-weight:800">Расписание</div><div style="font-size:.85rem;opacity:.9">Не проверено / замечания</div></div><span class="badge" style="background:rgba(255,255,255,.2);color:#fff"><?= (int)$scheduleIssues ?></span></div></a>
      </div>
    </div>
  </div>

  <div class="panel" style="overflow:hidden">
    <div style="display:flex;justify-content:space-between;padding:.9rem 1rem;border-bottom:1px solid var(--line)">
      <strong>Курсы в работе</strong>
      <a href="<?= h(url_for('/?page=courses')) ?>" style="color:#1d4ed8;font-weight:700;font-size:.9rem">Все курсы →</a>
    </div>
    <table class="table">
      <thead><tr><th>Код</th><th>Программа</th><th>Статус</th><th>Сроки</th><th></th></tr></thead>
      <tbody>
      <?php foreach (array_slice($courses, 0, 10) as $c): ?>
        <tr>
          <td style="font-weight:700;color:#1d4ed8"><?= h($c['code']) ?></td>
          <td><div style="font-weight:700"><?= h($c['program_title']) ?></div><div class="muted" style="font-size:.85rem"><?= h($c['utp_title']) ?></div></td>
          <td><span class="badge"><?= h($c['status']) ?></span></td>
          <td><?= h(format_date($c['start_date'])) ?> — <?= h(format_date($c['end_date'])) ?></td>
          <td><a class="btn btn-ghost" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']))) ?>">Открыть</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
