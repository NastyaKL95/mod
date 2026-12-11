<div class="panel panel-pad">
  <?php require __DIR__ . '/../views/partials/program_tabs.php'; ?>
  <form method="post" action="<?= h(url_for('/actions/program_save.php')) ?>">
    <input type="hidden" name="id" value="<?= h($program['id']) ?>">
    <div class="grid-2">
      <div class="field" style="grid-column:1/-1"><label>Подразделение</label><?= dict_select($pdo, 'departments', 'department', (string)$program['department'], true, '— выберите подразделение —') ?></div>
      <div class="field" style="grid-column:1/-1"><label>Название (сокращённое)</label><input name="short_title" value="<?= h($program['short_title'] ?? '') ?>" placeholder="Используется в списках и меню"></div>
      <div class="field" style="grid-column:1/-1"><label>Название (полное)</label><input name="title" value="<?= h($program['title']) ?>" required></div>
      <div class="field"><label>Вид программы</label>
        <select name="kind">
          <option value="ПК" <?= $program['kind'] !== 'ПП' ? 'selected' : '' ?>>повышение квалификации</option>
          <option value="ПП" <?= $program['kind'] === 'ПП' ? 'selected' : '' ?>>профессиональная переподготовка</option>
        </select>
      </div>
      <div class="field"><label>Объём, ч.</label><input type="number" name="hours" min="0" value="<?= (int)$program['hours'] ?>"></div>
      <div class="field"><label>Код</label><input name="code" value="<?= h($program['code']) ?>"></div>
      <div class="field"><label>Присваиваемая квалификация</label><input name="qualification" value="<?= h($program['qualification'] ?? '') ?>" placeholder="Для переподготовки, например «Воспитатель»"><span class="hint">Попадает в выгрузку ФИС ФРДО для дипломов о переподготовке</span></div>
      <div class="field" style="grid-column:1/-1"><label>Описание</label><textarea name="description" rows="4"><?= h($program['description'] ?? '') ?></textarea></div>
      <div class="field" style="grid-column:1/-1"><label>Аннотация</label><textarea name="annotation" rows="3"><?= h($program['annotation'] ?? '') ?></textarea></div>
    </div>
    <div class="form-actions">
      <button class="btn btn-primary" type="submit">Сохранить изменения</button>
      <button class="btn btn-ghost" type="reset">Отменить изменения</button>
    </div>
  </form>
  <hr class="divider">
  <form method="post" action="<?= h(url_for('/actions/program_delete.php')) ?>" onsubmit="return confirm('Удалить программу вместе с темами и УТП?')">
    <input type="hidden" name="id" value="<?= h($program['id']) ?>">
    <button class="btn btn-danger btn-sm" type="submit">Удалить программу</button>
  </form>
</div>
