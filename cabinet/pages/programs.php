<div class="space-y">
  <details class="panel drawer">
    <summary>Добавить программу</summary>
    <div class="drawer-body">
      <form method="post" action="<?= h(url_for('/actions/program_save.php')) ?>">
        <div class="grid-2">
          <div class="field" style="grid-column:1/-1"><label>Подразделение</label><?= dict_select($pdo, 'departments', 'department', '', true, '— выберите подразделение —') ?></div>
          <div class="field" style="grid-column:1/-1"><label>Название (полное)</label><input name="title" required></div>
          <div class="field" style="grid-column:1/-1"><label>Название (сокращённое)</label><input name="short_title"></div>
          <div class="field"><label>Вид программы</label><select name="kind"><option value="ПК">повышение квалификации</option><option value="ПП">профессиональная переподготовка</option></select></div>
          <div class="field"><label>Объём, ч.</label><input type="number" name="hours" value="72" min="0"></div>
        </div>
        <button class="btn btn-primary" type="submit">Добавить и перейти к темам</button>
      </form>
    </div>
  </details>
  <?php $pg = paginate(list_filter($programs, ['title', 'short_title', 'code', 'department'])); ?>
  <div class="panel" style="overflow:hidden">
    <div class="list-head">
      <?php $searchHint = 'Название, код или подразделение'; require __DIR__ . '/../views/partials/list_search.php'; ?>
    </div>
    <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Программа</th><th>Вид</th><th>Часы</th><th>Темы</th><th>УТП</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $p): $href = url_for('/?page=program&id=' . urlencode($p['id'])); ?>
        <tr>
          <td><a class="t-strong" href="<?= h($href) ?>"><?= h(program_name($p)) ?></a><div class="muted" style="font-size:.86rem"><?= h($p['department']) ?></div></td>
          <td><span class="badge <?= $p['kind'] === 'ПП' ? 'info' : 'brand' ?>"><?= h(program_kind_label($p['kind'])) ?></span></td>
          <td><?= (int)$p['hours'] ?></td>
          <td><a class="link" href="<?= h($href . '&tab=topics') ?>"><?= (int)$p['topics_count'] ?></a></td>
          <td><a class="link" href="<?= h($href . '&tab=utp') ?>"><?= (int)$p['utps_count'] ?></a></td>
          <td style="text-align:right"><a class="btn btn-ghost btn-sm" href="<?= h($href) ?>">Открыть</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pg['rows']): ?><tr><td colspan="6" class="empty"><?= list_query() !== '' ? 'Ничего не найдено.' : 'Программ пока нет.' ?></td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
    <?php require __DIR__ . '/../views/partials/pager.php'; ?>
  </div>
</div>
