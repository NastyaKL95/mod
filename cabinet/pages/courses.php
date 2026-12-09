<div class="panel" style="overflow:hidden">
  <table class="table">
    <thead><tr><th>Код</th><th>Программа / УТП</th><th>Руководитель</th><th>Статус</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($courses as $c): ?>
      <tr>
        <td style="font-weight:700"><?= h($c['code']) ?></td>
        <td><div><?= h($c['program_title']) ?></div><div class="muted"><?= h($c['utp_title']) ?></div></td>
        <td><?= h($c['manager_name'] ?: '—') ?></td>
        <td><span class="badge"><?= h($c['status']) ?></span></td>
        <td><a class="btn btn-ghost" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']))) ?>">Работа с курсом</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$courses): ?><tr><td colspan="5" class="muted">Курсов в этом разделе пока нет.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
