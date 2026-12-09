<div class="panel" style="padding:1.25rem">
  <?php require __DIR__ . '/../views/partials/course_tabs.php'; ?>
  <?php if (can_manage($user)): ?>
  <form method="post" action="<?= h(url_for('/actions/group_add.php')) ?>" class="grid-2" style="margin-bottom:1rem">
    <input type="hidden" name="course_id" value="<?= h($course['id']) ?>">
    <div class="field"><label>Название группы</label><input name="name" required placeholder="Группа 2"></div>
    <div class="field"><label>Вместимость</label><input type="number" name="capacity" value="25"></div>
    <button class="btn btn-primary" type="submit">Добавить</button>
  </form>
  <?php endif; ?>
  <table class="table"><thead><tr><th>Группа</th><th>Вместимость</th></tr></thead>
    <tbody><?php foreach ($groups as $g): ?><tr><td><?= h($g['name']) ?></td><td><?= (int)$g['capacity'] ?></td></tr><?php endforeach; ?></tbody>
  </table>
</div>
