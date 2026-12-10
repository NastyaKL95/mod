<?php require __DIR__ . '/../views/partials/reports_tabs.php'; ?>
<div class="panel" style="overflow:hidden">
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>Курс</th><th>Статус</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($courses as $c): ?>
      <tr>
        <td><span class="t-code"><?= h($c['code']) ?></span> <span class="t-strong"><?= h($c['program_title']) ?></span></td>
        <td><?= course_status_badge($c['status']) ?></td>
        <td style="text-align:right"><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']) . '&tab=reports')) ?>">Документы курса</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$courses): ?><tr><td colspan="3" class="empty">Курсов пока нет.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
