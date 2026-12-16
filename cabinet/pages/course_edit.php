<div class="panel panel-pad">
  <?php require __DIR__ . '/../views/partials/course_tabs.php'; ?>
  <form method="post" action="<?= h(url_for('/actions/course_save.php')) ?>">
    <input type="hidden" name="id" value="<?= h($course['id']) ?>">
    <div class="form-section">Информация о курсе</div>
    <div class="grid-2">
      <div class="field"><label>Код курса</label><input name="code" maxlength="32" pattern="[0-9A-Za-zА-Яа-яЁё\-]{2,32}" value="<?= h($course['code']) ?>" required></div>
      <div></div>
      <?php $selectedProgram = $course['program_id']; $selectedUtp = $course['utp_id'] ?? ''; require __DIR__ . '/../views/partials/program_utp_select.php'; ?>
      <div class="field"><label>Руководитель курса</label>
        <?php if (can_oversee($user)): ?>
        <select name="manager_id"><option value="">— не назначен —</option><?php foreach ($managers as $m): ?><option value="<?= h($m['id']) ?>" <?= $m['id']===($course['manager_id']??'')?'selected':'' ?>><?= h($m['full_name']) ?><?= (int)$m['managed_count'] ? ' · курсов: ' . (int)$m['managed_count'] : '' ?></option><?php endforeach; ?></select>
        <input type="email" name="manager_email" placeholder="или email любого пользователя кабинета" style="margin-top:.45rem">
        <span class="hint">Руководителем курса может быть любой пользователь, в том числе преподаватель или слушатель других курсов</span>
        <?php else: ?>
        <input value="<?= h($course['manager_name'] ?? '—') ?>" disabled>
        <span class="hint">Назначить другого руководителя может управляющий курсами</span>
        <?php endif; ?>
      </div>
      <div class="field"><label>Учебный год</label><input name="academic_year" value="<?= h($course['academic_year']) ?>"></div>
      <div class="field"><label>Ориентировочные сроки</label><input name="estimated_period" value="<?= h($course['estimated_period'] ?? '') ?>"></div>
      <div class="field"><label>Место проведения</label><input name="location" value="<?= h($course['location'] ?? '') ?>" list="dict-locations" placeholder="выберите или введите"><?= dict_datalist($pdo, 'locations', 'dict-locations') ?></div>
      <div class="field"><label>Дата начала</label><input type="date" name="start_date" value="<?= h($course['start_date'] ?? '') ?>"></div>
      <div class="field"><label>Дата окончания</label><input type="date" name="end_date" value="<?= h($course['end_date'] ?? '') ?>"></div>
      <div class="field"><label>Вид финансирования</label><?= dict_select($pdo, 'funding_types', 'funding_type', (string)$course['funding_type'], true) ?></div>
      <div class="field"><label>Форма проведения</label><?= dict_select($pdo, 'formats', 'format', (string)$course['format'], true) ?></div>
      <div class="field" style="grid-column:1/-1"><label>Категория слушателей</label><input name="listener_category" value="<?= h($course['listener_category'] ?? '') ?>" list="dict-categories" placeholder="выберите или введите"><?= dict_datalist($pdo, 'listener_categories', 'dict-categories') ?></div>
      <div class="field"><label>Количество групп</label><input type="number" name="groups_planned" value="<?= (int)$course['groups_planned'] ?>"></div>
      <div class="field"><label>Планируемое число слушателей</label><input type="number" name="listeners_planned" value="<?= (int)$course['listeners_planned'] ?>"></div>
      <div class="field"><label>Объём, ч.</label><input type="number" name="hours" value="<?= (int)$course['hours'] ?>"></div>
    </div>

    <div class="form-section">Текущее состояние курса</div>
    <div class="grid-2">
      <div class="field"><label>№ приказа о зачислении</label><input name="enroll_order_number" value="<?= h($course['enroll_order_number'] ?? '') ?>"></div>
      <div class="field"><label>Дата приказа о зачислении</label><input type="date" name="enroll_order_date" value="<?= h($course['enroll_order_date'] ?? '') ?>"></div>
      <div class="field"><label>№ приказа об окончании</label><input name="end_order_number" value="<?= h($course['end_order_number'] ?? '') ?>"></div>
      <div class="field"><label>Дата приказа об окончании</label><input type="date" name="end_order_date" value="<?= h($course['end_order_date'] ?? '') ?>"></div>
      <div class="field"><label>№ приказа об отчислении</label><input name="expel_order_number" value="<?= h($course['expel_order_number'] ?? '') ?>"></div>
      <div class="field"><label>Дата приказа об отчислении</label><input type="date" name="expel_order_date" value="<?= h($course['expel_order_date'] ?? '') ?>"></div>
      <div class="field"><label>Статус</label>
        <select name="status"><?php foreach (['планирование','комплектование','текущий','отменен','завершен'] as $s): ?><option <?= $course['status']===$s?'selected':'' ?>><?= h($s) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field"><label>Проверка расписания</label>
        <select name="schedule_check"><?php foreach (['не проверено','проверено','есть замечания'] as $s): ?><option <?= $course['schedule_check']===$s?'selected':'' ?>><?= h($s) ?></option><?php endforeach; ?></select>
      </div>
      <label class="check" style="grid-column:1/-1"><input type="checkbox" name="applications_closed" <?= !empty($course['applications_closed'])?'checked':'' ?>> Приём заявок закрыт</label>
      <div class="field" style="grid-column:1/-1"><label>Примечания</label><textarea name="notes" rows="3"><?= h($course['notes'] ?? '') ?></textarea></div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Сохранить изменения</button></div>
  </form>
</div>
