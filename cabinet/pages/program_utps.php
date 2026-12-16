<div class="panel panel-pad">
  <?php require __DIR__ . '/../views/partials/program_tabs.php'; ?>
  <p class="muted" style="margin-top:0">Учебно-тематические планы собираются из тем программы. У программы может быть несколько УТП — например, на разное количество часов; в курсе выбирается один из них.</p>
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>Название УТП</th><th>Модулей</th><th>Часов</th><th>Курсов</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($utps as $u): ?>
      <tr>
        <td><a class="t-strong" href="<?= h(url_for('/?page=program&id=' . urlencode($program['id']) . '&tab=utp&utp=' . urlencode($u['id']))) ?>"><?= h($u['title']) ?></a></td>
        <td><?= (int)$u['modules_count'] ?></td>
        <td><span class="badge <?= (float)$u['total_hours'] === (float)$program['hours'] ? 'ok' : 'info' ?>"><?= h(hours_fmt($u['total_hours'])) ?> ч.</span></td>
        <td><?= (int)$u['courses_count'] ?: '<span class="muted">—</span>' ?></td>
        <td style="text-align:right;white-space:nowrap">
          <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=program&id=' . urlencode($program['id']) . '&tab=utp&utp=' . urlencode($u['id']))) ?>">Редактировать</a>
          <form method="post" action="<?= h(url_for('/actions/program_edit.php')) ?>" style="display:inline">
            <input type="hidden" name="do" value="utp_copy">
            <input type="hidden" name="id" value="<?= h($u['id']) ?>">
            <button class="btn btn-soft btn-sm" type="submit" title="Создать копию, например на другое число часов">Копировать</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$utps): ?><tr><td colspan="5" class="empty">УТП пока нет.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <form method="post" action="<?= h(url_for('/actions/program_edit.php')) ?>" class="info-box" style="margin-top:1.25rem;display:flex;flex-wrap:wrap;gap:.75rem;align-items:flex-end">
    <input type="hidden" name="do" value="utp_create">
    <input type="hidden" name="program_id" value="<?= h($program['id']) ?>">
    <div class="field" style="margin:0;flex:1;min-width:260px"><label>Новый УТП</label><input name="title" value="<?= h(program_name($program)) ?>"></div>
    <button class="btn btn-primary" type="submit">Создать УТП</button>
  </form>
</div>
