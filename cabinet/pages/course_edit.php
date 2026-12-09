<div class="panel" style="padding:1.25rem">
  <?php require __DIR__ . '/../views/partials/course_tabs.php'; ?>
  <form method="post" action="<?= h(url_for('/actions/course_save.php')) ?>">
    <input type="hidden" name="id" value="<?= h($course['id']) ?>">
    <h2 class="display" style="font-size:1.35rem">Информация о курсе</h2>
    <div class="grid-2" style="margin-top:1rem">
      <div class="field"><label>Код курса</label><input name="code" value="<?= h($course['code']) ?>" required></div>
      <div class="field"><label>Образовательная программа</label>
        <select name="program_id"><?php foreach ($programs as $p): ?><option value="<?= h($p['id']) ?>" <?= $p['id']===$course['program_id']?'selected':'' ?>><?= h($p['title']) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field" style="grid-column:1/-1"><label>УТП</label><input name="utp_title" value="<?= h($course['utp_title']) ?>" required></div>
      <div class="field"><label>Руководитель курсов</label>
        <select name="manager_id"><option value="">—</option><?php foreach ($managers as $m): ?><option value="<?= h($m['id']) ?>" <?= $m['id']===($course['manager_id']??'')?'selected':'' ?>><?= h($m['full_name']) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field"><label>Учебный год</label><input name="academic_year" value="<?= h($course['academic_year']) ?>"></div>
      <div class="field"><label>Ориентировочные сроки</label><input name="estimated_period" value="<?= h($course['estimated_period'] ?? '') ?>"></div>
      <div class="field"><label>Дата начала</label><input type="date" name="start_date" value="<?= h($course['start_date'] ?? '') ?>"></div>
      <div class="field"><label>Дата окончания</label><input type="date" name="end_date" value="<?= h($course['end_date'] ?? '') ?>"></div>
      <div class="field"><label>Вид финансирования</label><input name="funding_type" value="<?= h($course['funding_type']) ?>"></div>
      <div class="field"><label>Форма проведения</label><input name="format" value="<?= h($course['format']) ?>"></div>
      <div class="field" style="grid-column:1/-1"><label>Категория слушателей</label><textarea name="listener_category" rows="2"><?= h($course['listener_category'] ?? '') ?></textarea></div>
      <div class="field"><label>Количество групп</label><input type="number" name="groups_planned" value="<?= (int)$course['groups_planned'] ?>"></div>
      <div class="field"><label>Планируемое число слушателей</label><input type="number" name="listeners_planned" value="<?= (int)$course['listeners_planned'] ?>"></div>
      <div class="field"><label>Место проведения</label><input name="location" value="<?= h($course['location'] ?? '') ?>"></div>
      <div class="field"><label>Объем, ч.</label><input type="number" name="hours" value="<?= (int)$course['hours'] ?>"></div>
    </div>

    <h2 class="display" style="font-size:1.35rem;margin-top:1.5rem">Текущее состояние курса</h2>
    <div class="grid-2" style="margin-top:1rem">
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
      <label style="display:flex;gap:.5rem;align-items:center"><input type="checkbox" name="applications_closed" <?= !empty($course['applications_closed'])?'checked':'' ?>> Прием заявок закрыт</label>
      <div class="field" style="grid-column:1/-1"><label>Примечания</label><textarea name="notes" rows="3"><?= h($course['notes'] ?? '') ?></textarea></div>
    </div>
    <button class="btn btn-primary" type="submit">Сохранить изменения</button>
  </form>
</div>
