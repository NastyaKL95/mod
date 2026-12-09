<details class="panel" style="padding:1rem 1.25rem;margin-bottom:1rem">
  <summary style="cursor:pointer;font-weight:700;color:#1d4ed8">+ Добавить программу</summary>
  <form method="post" action="<?= h(url_for('/actions/program_save.php')) ?>" style="margin-top:1rem">
    <div class="grid-2">
      <div class="field"><label>Код</label><input name="code" placeholder="ПК-01"></div>
      <div class="field"><label>Вид</label><select name="kind"><option>ПК</option><option>ПП</option></select></div>
      <div class="field" style="grid-column:1/-1"><label>Название</label><input name="title" required></div>
      <div class="field"><label>Объём, ч.</label><input type="number" name="hours" value="72"></div>
      <div class="field"><label>Кафедра</label><input name="department" value="Кафедра общего образования"></div>
    </div>
    <button class="btn btn-primary" type="submit">Добавить</button>
  </form>
</details>
<div class="panel" style="overflow:hidden">
  <table class="table">
    <thead><tr><th>Код</th><th>Название</th><th>Вид</th><th>Часы</th><th>Кафедра</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($programs as $p): ?>
      <tr>
        <td><?= h($p['code']) ?></td>
        <td style="font-weight:700"><?= h($p['title']) ?></td>
        <td><?= h($p['kind']) ?></td>
        <td><?= (int)$p['hours'] ?></td>
        <td><?= h($p['department']) ?></td>
        <td>
          <details>
            <summary class="btn btn-ghost" style="list-style:none">Изменить</summary>
            <form method="post" action="<?= h(url_for('/actions/program_save.php')) ?>" style="margin-top:.6rem;min-width:260px">
              <input type="hidden" name="id" value="<?= h($p['id']) ?>">
              <div class="field"><label>Код</label><input name="code" value="<?= h($p['code']) ?>"></div>
              <div class="field"><label>Название</label><input name="title" value="<?= h($p['title']) ?>" required></div>
              <div class="field"><label>Вид</label><select name="kind"><?php foreach (['ПК','ПП'] as $k): ?><option <?= $p['kind']===$k?'selected':'' ?>><?= $k ?></option><?php endforeach; ?></select></div>
              <div class="field"><label>Часы</label><input type="number" name="hours" value="<?= (int)$p['hours'] ?>"></div>
              <div class="field"><label>Кафедра</label><input name="department" value="<?= h($p['department']) ?>"></div>
              <button class="btn btn-primary" type="submit">Сохранить</button>
            </form>
          </details>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$programs): ?><tr><td colspan="6" class="muted">Программ пока нет.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
