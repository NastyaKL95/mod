<?php require __DIR__ . '/../views/partials/schedule_tabs.php'; ?>
<div class="panel" style="overflow:hidden">
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>Дата</th><th>Время</th><th>Курс</th><th>Тема</th><th>Часы</th></tr></thead>
    <tbody>
    <?php foreach ($items as $s): ?>
      <tr>
        <td class="t-strong" style="white-space:nowrap"><?= h(format_date($s['session_date'])) ?></td>
        <td><?= h($s['start_time']) ?></td>
        <td><span class="t-code"><?= h($s['course_code']) ?></span> <span class="muted"><?= h($s['program_title']) ?></span></td>
        <td><?= h($s['topic']) ?></td>
        <td><?= h((string)$s['hours']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="5" class="empty">Занятий пока нет.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
