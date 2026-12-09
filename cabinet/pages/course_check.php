<div class="panel" style="overflow:hidden">
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>Курс</th><th>Заявки на рассмотрении</th><th>Непроверенные заявления</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><span class="t-code"><?= h($row['course']['code']) ?></span> <span class="t-strong"><?= h($row['course']['program_title']) ?></span></td>
        <td><span class="badge <?= $row['pending'] ? 'warn' : 'ok' ?>"><?= (int)$row['pending'] ?></span></td>
        <td><span class="badge <?= $row['unverified'] ? 'info' : 'ok' ?>"><?= (int)$row['unverified'] ?></span></td>
        <td style="text-align:right"><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=course&id=' . urlencode($row['course']['id']) . '&tab=listeners')) ?>">Открыть слушателей</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="4" class="empty">Нет курсов в комплектовании.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
