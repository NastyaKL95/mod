<div class="space-y">
  <details class="panel drawer">
    <summary>Добавить программу</summary>
    <div class="drawer-body">
      <form method="post" action="<?= h(url_for('/actions/program_save.php')) ?>">
        <div class="grid-2">
          <div class="field"><label>Код</label><input name="code" placeholder="ПК-01"></div>
          <div class="field"><label>Вид</label><select name="kind"><option value="ПК">ПК — повышение квалификации</option><option value="ПП">ПП — переподготовка</option></select></div>
          <div class="field" style="grid-column:1/-1"><label>Название</label><input name="title" required></div>
          <div class="field"><label>Объём, ч.</label><input type="number" name="hours" value="72"></div>
          <div class="field"><label>Кафедра</label><input name="department" value="Кафедра общего образования"></div>
        </div>
        <button class="btn btn-primary" type="submit">Добавить</button>
      </form>
    </div>
  </details>
  <div class="panel" style="overflow:hidden">
    <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Код</th><th>Название</th><th>Вид</th><th>Часы</th><th>Кафедра</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($programs as $p): ?>
        <tr>
          <td class="t-code"><?= h($p['code']) ?></td>
          <td class="t-strong"><?= h($p['title']) ?></td>
          <td><span class="badge <?= $p['kind'] === 'ПП' ? 'info' : 'brand' ?>"><?= h($p['kind']) ?></span></td>
          <td><?= (int)$p['hours'] ?></td>
          <td class="muted"><?= h($p['department']) ?></td>
          <td style="text-align:right">
            <details class="inline-edit">
              <summary class="btn btn-ghost btn-sm">Изменить</summary>
              <form method="post" action="<?= h(url_for('/actions/program_save.php')) ?>" style="text-align:left">
                <input type="hidden" name="id" value="<?= h($p['id']) ?>">
                <div class="field"><label>Код</label><input name="code" value="<?= h($p['code']) ?>"></div>
                <div class="field"><label>Название</label><input name="title" value="<?= h($p['title']) ?>" required></div>
                <div class="field"><label>Вид</label><select name="kind"><?php foreach (['ПК','ПП'] as $k): ?><option <?= $p['kind']===$k?'selected':'' ?>><?= $k ?></option><?php endforeach; ?></select></div>
                <div class="field"><label>Часы</label><input type="number" name="hours" value="<?= (int)$p['hours'] ?>"></div>
                <div class="field"><label>Кафедра</label><input name="department" value="<?= h($p['department']) ?>"></div>
                <button class="btn btn-primary btn-sm" type="submit">Сохранить</button>
              </form>
            </details>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$programs): ?><tr><td colspan="6" class="empty">Программ пока нет.</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>
