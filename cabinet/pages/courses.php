<?php if (can_manage($user)): ?>
<details class="panel" style="padding:1rem 1.25rem;margin-bottom:1rem">
  <summary style="cursor:pointer;font-weight:700;color:#1d4ed8">+ Новый курс</summary>
  <form method="post" action="<?= h(url_for('/actions/course_create.php')) ?>" style="margin-top:1rem">
    <div class="grid-2">
      <div class="field"><label>Код курса</label><input name="code" required placeholder="003200"></div>
      <div class="field"><label>Образовательная программа</label>
        <select name="program_id" required><?php foreach ($programs as $p): ?><option value="<?= h($p['id']) ?>"><?= h($p['title']) ?> (<?= (int)$p['hours'] ?> ч.)</option><?php endforeach; ?></select>
      </div>
      <div class="field" style="grid-column:1/-1"><label>УТП (если пусто — по названию программы)</label><input name="utp_title"></div>
      <div class="field"><label>Дата начала</label><input type="date" name="start_date"></div>
      <div class="field"><label>Дата окончания</label><input type="date" name="end_date"></div>
      <div class="field"><label>Учебный год</label><input name="academic_year" value="<?= h(date('Y')) ?>"></div>
      <div class="field"><label>Статус</label>
        <select name="status"><?php foreach (['планирование','комплектование','текущий'] as $s): ?><option <?= ($filterStatus ?? '') === $s ? 'selected' : '' ?>><?= h($s) ?></option><?php endforeach; ?></select>
      </div>
    </div>
    <?php if (!$programs): ?><p class="muted">Сначала добавьте программу в разделе «Программы».</p><?php endif; ?>
    <button class="btn btn-primary" type="submit" <?= $programs ? '' : 'disabled' ?>>Создать курс</button>
  </form>
</details>
<?php endif; ?>
<div class="panel" style="overflow:hidden">
  <table class="table">
    <thead><tr><th>Код</th><th>Программа / УТП</th><th>Сроки</th><th>Руководитель</th><th>Статус</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($courses as $c): ?>
      <tr>
        <td style="font-weight:700"><?= h($c['code']) ?></td>
        <td><div><?= h($c['program_title']) ?></div><div class="muted"><?= h($c['utp_title']) ?></div></td>
        <td><?= h(format_date($c['start_date'])) ?> — <?= h(format_date($c['end_date'])) ?></td>
        <td><?= h($c['manager_name'] ?: '—') ?></td>
        <td><span class="badge"><?= h($c['status']) ?></span></td>
        <td><a class="btn btn-ghost" href="<?= h(url_for('/?page=course&id=' . urlencode($c['id']))) ?>">Работа с курсом</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$courses): ?><tr><td colspan="6" class="muted">Курсов в этом разделе пока нет.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
