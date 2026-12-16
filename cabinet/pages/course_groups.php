<div class="panel panel-pad">
  <?php require __DIR__ . '/../views/partials/course_tabs.php'; ?>
  <form method="post" action="<?= h(url_for('/actions/group_add.php')) ?>" class="info-box" style="display:flex;flex-wrap:wrap;gap:.75rem;align-items:flex-end;margin-bottom:1.25rem">
    <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
    <div class="field" style="margin:0;flex:2;min-width:200px"><label>Название группы</label><input name="name" required placeholder="Группа <?= count($groups) + 1 ?>"></div>
    <div class="field" style="margin:0;flex:1;min-width:120px"><label>Вместимость</label><input type="number" name="capacity" value="25"></div>
    <button class="btn btn-primary" type="submit">Добавить группу</button>
  </form>
  <div class="table-wrap">
  <table class="table"><thead><tr><th>Группа</th><th>Вместимость</th><th>Слушателей</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($groups as $g): ?>
      <tr>
        <td class="t-strong"><?= h($g['name']) ?></td>
        <td><?= (int)$g['capacity'] ?></td>
        <td><span class="badge brand"><?= (int)($g['members'] ?? 0) ?></span></td>
        <td style="text-align:right">
          <form method="post" action="<?= h(url_for('/actions/group_delete.php')) ?>" onsubmit="return confirm('Удалить группу?')">
            <input type="hidden" name="id" value="<?= h($g['id']) ?>">
            <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
            <button class="btn btn-danger btn-sm" type="submit">Удалить</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$groups): ?><tr><td colspan="4" class="empty">Групп пока нет.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
