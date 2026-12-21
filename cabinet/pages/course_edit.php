<div class="panel panel-pad">
  <?php require __DIR__ . '/../views/partials/course_tabs.php'; ?>
  <form method="post" action="<?= h(url_for('/actions/course_save.php')) ?>" data-dirty-form>
    <input type="hidden" name="id" value="<?= h($course['id']) ?>">
    <section class="form-block">
      <div class="form-block-head"><h3>Программа и руководитель</h3><p>Код курса, программа с учебно-тематическим планом и кто отвечает за курс.</p></div>
      <div class="grid-2">
      <div class="field"><label>Код курса</label><input name="code" maxlength="32" pattern="[0-9A-Za-zА-Яа-яЁё\-]{2,32}" value="<?= h($course['code']) ?>" required></div>
      <div class="field"><label>Учебный год</label><input name="academic_year" value="<?= h($course['academic_year']) ?>"></div>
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
      </div>
    </section>
    <section class="form-block">
      <div class="form-block-head"><h3>Сроки и место</h3><p><?= course_is_pp($course) ? 'У переподготовки сроки считаются по сессиям: от начала первой до окончания последней.' : 'Даты попадают в расписание, отчёты и статистику по дате окончания.' ?></p></div>
      <div class="grid-2">
      <?php if (course_is_pp($course)): ?>
      <div class="field"><label>Дата начала</label><input type="date" value="<?= h($course['start_date'] ?? '') ?>" disabled>
        <span class="hint">Задаётся на вкладке <a class="link" href="<?= h(url_for('/?page=course&id=' . urlencode($course['id']) . '&tab=sessions')) ?>">«Сессии»</a></span></div>
      <div class="field"><label>Дата окончания</label><input type="date" value="<?= h($course['end_date'] ?? '') ?>" disabled></div>
      <?php else: ?>
      <div class="field"><label>Дата начала</label><input type="date" name="start_date" value="<?= h($course['start_date'] ?? '') ?>"></div>
      <div class="field"><label>Дата окончания</label><input type="date" name="end_date" value="<?= h($course['end_date'] ?? '') ?>"></div>
      <?php endif; ?>
      <div class="field"><label>Ориентировочные сроки</label><input name="estimated_period" value="<?= h($course['estimated_period'] ?? '') ?>"></div>
      <div class="field"><label>Место проведения</label><input name="location" value="<?= h($course['location'] ?? '') ?>" list="dict-locations" placeholder="выберите или введите"><?= dict_datalist($pdo, 'locations', 'dict-locations') ?></div>
      </div>
    </section>
    <section class="form-block">
      <div class="form-block-head"><h3>Формат и слушатели</h3><p>Финансирование «госзадание» учитывается в отчёте о выполнении госзадания.</p></div>
      <div class="grid-2">
      <div class="field"><label>Вид финансирования</label><?= dict_select($pdo, 'funding_types', 'funding_type', (string)$course['funding_type'], true) ?></div>
      <div class="field"><label>Форма проведения</label><?= dict_select($pdo, 'formats', 'format', (string)$course['format'], true) ?></div>
      <div class="field" style="grid-column:1/-1"><label>Категория слушателей</label><input name="listener_category" value="<?= h($course['listener_category'] ?? '') ?>" list="dict-categories" placeholder="выберите или введите"><?= dict_datalist($pdo, 'listener_categories', 'dict-categories') ?></div>
      <div class="field"><label>Количество групп</label><input type="number" name="groups_planned" value="<?= (int)$course['groups_planned'] ?>"></div>
      <div class="field"><label>Планируемое число слушателей</label><input type="number" name="listeners_planned" value="<?= (int)$course['listeners_planned'] ?>"></div>
      <div class="field"><label>Объём, ч.</label>
        <?php if (course_is_pp($course)): ?>
        <input type="number" value="<?= (int)$course['hours'] ?>" disabled>
        <span class="hint">Сумма часов сессий</span>
        <?php else: ?>
        <input type="number" name="hours" value="<?= (int)$course['hours'] ?>">
        <?php endif; ?>
      </div>
      </div>
    </section>
    <section class="form-block">
      <div class="form-block-head"><h3>Приказы</h3><p>Номера и даты приказов подставляются в документы курса.</p></div>
      <div class="grid-2">
<div class="field"><label>№ приказа о зачислении</label><input name="enroll_order_number" value="<?= h($course['enroll_order_number'] ?? '') ?>"></div>
      <div class="field"><label>Дата приказа о зачислении</label><input type="date" name="enroll_order_date" value="<?= h($course['enroll_order_date'] ?? '') ?>"></div>
      <div class="field"><label>№ приказа об окончании</label><input name="end_order_number" value="<?= h($course['end_order_number'] ?? '') ?>"></div>
      <div class="field"><label>Дата приказа об окончании</label><input type="date" name="end_order_date" value="<?= h($course['end_order_date'] ?? '') ?>"></div>
      <div class="field"><label>№ приказа об отчислении</label><input name="expel_order_number" value="<?= h($course['expel_order_number'] ?? '') ?>"></div>
      <div class="field"><label>Дата приказа об отчислении</label><input type="date" name="expel_order_date" value="<?= h($course['expel_order_date'] ?? '') ?>"></div>
      </div>
    </section>
    <section class="form-block">
      <div class="form-block-head"><h3>Состояние курса</h3><p>Статус определяет, виден ли курс слушателям и открыт ли приём заявок. Когда начинается сессия, курс становится текущим. После последней сессии текущий курс становится завершённым. В перерыве между сессиями курс остаётся текущим, а в списке видно «перерыв между сессиями». Отменённый курс даты не меняют.</p></div>
      <div class="grid-2">
      <div class="field"><label>Статус</label>
        <select name="status"><?php foreach (['планирование','комплектование','текущий','отменен','завершен'] as $s): ?><option <?= $course['status']===$s?'selected':'' ?>><?= h($s) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field"><label>Проверка расписания</label>
        <select name="schedule_check"><?php foreach (['не проверено','проверено','есть замечания'] as $s): ?><option <?= $course['schedule_check']===$s?'selected':'' ?>><?= h($s) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field" style="grid-column:1/-1"><label>Причина, если расписание не согласовано</label><input name="schedule_check_reason" maxlength="500" value="<?= h($course['schedule_check_reason'] ?? '') ?>"><span class="hint">Нужна, если выбрано «есть замечания». Попадает в полную выгрузку курсов.</span></div>
      <label class="check" style="grid-column:1/-1"><input type="checkbox" name="applications_closed" <?= !empty($course['applications_closed'])?'checked':'' ?>> Приём заявок закрыт</label>
      <div class="field" style="grid-column:1/-1"><label>Примечания</label><textarea name="notes" rows="3"><?= h($course['notes'] ?? '') ?></textarea></div>
      </div>
    </section>
    <section class="form-block">
      <div class="form-block-head"><h3>Дистанционное обучение (Moodle)</h3><p>Зачисленные слушатели автоматически получают доступ к этому курсу Moodle, отчисленные — приостанавливаются.</p></div>
      <div class="grid-2">
      <div class="field"><label>ID курса в Moodle</label><input name="moodle_course_id" inputmode="numeric" pattern="\d*" value="<?= !empty($course['moodle_course_id']) ? (int)$course['moodle_course_id'] : '' ?>" placeholder="например, 125">
        <span class="hint">Число из адреса курса: …/course/view.php?id=<b>125</b>. Пусто — курс без Moodle.</span></div>
      <div class="field"><label>&nbsp;</label>
        <?php if (!moodle_configured()): ?><span class="hint">Подключение к Moodle не настроено — администратор настраивает его в разделе «Администрирование → Moodle».</span>
        <?php elseif (!empty($course['moodle_course_id'])): ?><a class="btn btn-ghost btn-sm" target="_blank" rel="noopener" href="<?= h(moodle_course_url((int)$course['moodle_course_id'])) ?>">Открыть курс в Moodle ↗</a>
        <?php endif; ?>
      </div>
      </div>
    </section>
    <div class="form-sticky">
      <span class="form-dirty-note">Есть несохранённые изменения</span>
      <button class="btn btn-primary" type="submit">Сохранить изменения</button>
    </div>
  </form>
</div>
