<div class="panel" style="overflow:hidden">
  <table class="table">
    <thead><tr><th>Дата</th><th>Время</th><th>Курс</th><th>Тема</th><th>Часы</th></tr></thead>
    <tbody>
    <?php foreach ($items as $s): ?>
      <tr>
        <td><?= h(format_date($s['session_date'])) ?></td>
        <td><?= h($s['start_time']) ?></td>
        <td><?= h($s['course_code']) ?> — <?= h($s['program_title']) ?></td>
        <td><?= h($s['topic']) ?></td>
        <td><?= h((string)$s['hours']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="5" class="muted">Занятий пока нет.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
