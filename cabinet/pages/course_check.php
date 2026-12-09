<div class="panel" style="overflow:hidden">
  <table class="table">
    <thead><tr><th>Курс</th><th>Заявки на проверке</th><th>Непроверенные заявления</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><?= h($row['course']['code']) ?> — <?= h($row['course']['program_title']) ?></td>
        <td><?= (int)$row['pending'] ?></td>
        <td><?= (int)$row['unverified'] ?></td>
        <td><a class="btn btn-ghost" href="<?= h(url_for('/?page=course&id=' . urlencode($row['course']['id']) . '&tab=listeners')) ?>">Открыть слушателей</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
