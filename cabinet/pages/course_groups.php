<div class="panel" style="padding:1.25rem">
  <?php require __DIR__ . '/../views/partials/course_tabs.php'; ?>
  <form method="post" action="<?= h(url_for('/actions/group_add.php')) ?>" class="grid-2" style="margin-bottom:1rem;align-items:end">
    <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
    <div class="field"><label>Название группы</label><input name="name" required placeholder="Группа <?= count($groups) + 1 ?>"></div>
    <div class="field"><label>Вместимость</label><input type="number" name="capacity" value="25"></div>
    <button class="btn btn-primary" type="submit">Добавить группу</button>
  </form>
  <table class="table"><thead><tr><th>Группа</th><th>Вместимость</th><th>Слушателей</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($groups as $g): ?>
      <tr>
        <td style="font-weight:700"><?= h($g['name']) ?></td>
        <td><?= (int)$g['capacity'] ?></td>
        <td><?= (int)($g['members'] ?? 0) ?></td>
        <td>
          <form method="post" action="<?= h(url_for('/actions/group_delete.php')) ?>" onsubmit="return confirm('Удалить группу?')">
            <input type="hidden" name="id" value="<?= h($g['id']) ?>">
            <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
            <button class="btn btn-danger" type="submit">Удалить</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$groups): ?><tr><td colspan="4" class="muted">Групп пока нет.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
