<div class="panel" style="overflow:hidden">
  <table class="table">
    <thead><tr><th>Курс</th><th>Результат проверки</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($courses as $c): ?>
      <tr>
        <td style="font-weight:700"><?= h($c['code']) ?> — <?= h($c['program_title']) ?></td>
        <td><span class="badge warn"><?= h($c['schedule_check']) ?></span></td>
        <td><a class="btn btn-ghost" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']) . '&tab=schedule')) ?>">Проверить</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$courses): ?><tr><td colspan="3" class="muted">Все расписания проверены.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
