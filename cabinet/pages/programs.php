<div class="panel" style="overflow:hidden">
  <table class="table">
    <thead><tr><th>Код</th><th>Название</th><th>Вид</th><th>Часы</th><th>Кафедра</th></tr></thead>
    <tbody>
    <?php foreach ($programs as $p): ?>
      <tr>
        <td><?= h($p['code']) ?></td>
        <td style="font-weight:700"><?= h($p['title']) ?></td>
        <td><?= h($p['kind']) ?></td>
        <td><?= (int)$p['hours'] ?></td>
        <td><?= h($p['department']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
