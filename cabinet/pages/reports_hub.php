<div class="space-y">
  <div class="panel" style="padding:1.1rem"><p class="muted" style="margin:0">Выберите курс, чтобы сформировать приказы, ведомости, УТП, расписание и нагрузку.</p></div>
  <div class="panel" style="overflow:hidden">
    <table class="table">
      <thead><tr><th>Курс</th><th>Статус</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($courses as $c): ?>
        <tr>
          <td><?= h($c['code']) ?> — <?= h($c['program_title']) ?></td>
          <td><span class="badge"><?= h($c['status']) ?></span></td>
          <td><a class="btn btn-ghost" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']) . '&tab=reports')) ?>">Отчеты курса</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
