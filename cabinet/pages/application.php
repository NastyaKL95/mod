<?php $s = $statement; ?>
<div class="panel panel-pad">
  <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:1rem;align-items:flex-start">
    <div>
      <div class="eyebrow">Курс <?= h($app['course_code']) ?> · <?= (int)$app['hours'] ?> ч.</div>
      <h2 style="margin:.3rem 0 0;font-size:1.6rem"><?= h($app['course_title']) ?></h2>
      <?php if (!empty($appSessions) && count($appSessions) > 1): ?>
        <p class="hint" style="margin:.4rem 0 0">Заявка на весь курс. Сессии: <?= h(course_sessions_period_text($appSessions)) ?></p>
      <?php endif; ?>
    </div>
    <?= app_status_badge($app['status']) ?>
  </div>

  <?php require __DIR__ . '/../views/partials/listener_steps.php'; ?>

  <?php if (!empty($app['printed_at'])): $docWord = $docKind === 'diploma' ? 'Диплом' : 'Удостоверение'; ?>
    <div class="ready-box <?= !empty($app['issued_at']) ? 'issued' : '' ?>">
      <div class="ready-ico"><?= !empty($app['issued_at']) ? '✓' : '★' ?></div>
      <div style="flex:1;min-width:240px">
        <?php if (!empty($app['issued_at'])): ?>
          <strong><?= h($docWord) ?> выдан <?= h(format_date($app['issued_at'])) ?></strong>
          <p>Электронную копию можно скачать в любой момент.</p>
        <?php else: ?>
          <strong><?= h($docWord) ?> готов — можно забрать</strong>
          <p>Получить документ можно <?= h(issue_place()) ?>.</p>
        <?php endif; ?>
        <div class="muted" style="font-size:.9rem">№ <?= h(($docKind === 'diploma' ? ($app['diploma_number'] ?: $app['certificate_number']) : $app['certificate_number']) ?: '—') ?><?= $app['registration_number'] ? ' · рег. № ' . h($app['registration_number']) : '' ?></div>
      </div>
      <div class="doc-actions">
        <?php if ($pdf): ?><a class="btn btn-primary btn-sm" target="_blank" href="<?= h(url_for('/actions/my_certificate.php?app_id=' . urlencode($app['id']) . '&format=pdf')) ?>">Электронная копия (PDF)</a><?php endif; ?>
        <a class="btn <?= $pdf ? 'btn-ghost' : 'btn-primary' ?> btn-sm" href="<?= h(url_for('/actions/my_certificate.php?app_id=' . urlencode($app['id']))) ?>">Электронная копия (Word)</a>
      </div>
    </div>
  <?php endif; ?>

  <div class="form-section" style="margin-top:1.6rem">Заявление</div>
  <?php if (!empty($statementPrefilled)): ?>
    <p class="note-box">Телефон, район и фамилия подставлены из <a class="link" href="<?= h(url_for('/?page=profile')) ?>">профиля</a> (<?= h($ownerProfile['full_name'] ?? '') ?>). Проверьте и дополните остальные поля.</p>
  <?php endif; ?>
  <?php if (!empty($snilsDupes)): ?>
    <div class="flash warn" style="margin-bottom:1rem">Такой СНИЛС уже указан у другого слушателя<?= count($snilsDupes) === 1 ? ': ' . h($snilsDupes[0]['full_name']) . ' (курс ' . h($snilsDupes[0]['course_code']) . ')' : ' (' . count($snilsDupes) . ')' ?>. Возможно, это дубль учётной записи — проверьте перед зачислением.</div>
  <?php endif; ?>
  <form method="post" action="<?= h(url_for('/actions/statement_save.php')) ?>">
    <input type="hidden" name="id" value="<?= h($app['id']) ?>">
    <div class="grid-2">
      <div class="field"><label>Дата рождения</label><input type="date" name="birthdate" value="<?= h($s['birthdate'] ?? '') ?>" required min="<?= date('Y-m-d', strtotime('-80 years')) ?>" max="<?= date('Y-m-d', strtotime('-16 years')) ?>"></div>
      <div class="field"><label>СНИЛС</label><input name="snils" data-mask="snils" maxlength="14" value="<?= h($s['snils'] ?? '') ?>" required placeholder="111-222-333 44" inputmode="numeric"><span class="hint">11 цифр с контрольным числом</span></div>
      <div class="field"><label>Пол</label><select name="gender"><option value="female" <?= ($s['gender'] ?? '')==='female'?'selected':'' ?>>женский</option><option value="male" <?= ($s['gender'] ?? '')==='male'?'selected':'' ?>>мужской</option></select></div>
      <div class="field"><label>Гражданство</label><input name="citizenship" value="<?= h($s['citizenship'] ?? 'Российская Федерация') ?>" required></div>
      <?php $eduRaw = (string)($s['edu_level'] ?? ''); $eduSel = frdo_edu_level($eduRaw); ?>
      <div class="field"><label>Уровень образования</label><select name="edu_level" required>
        <option value="">— выберите —</option>
        <?php foreach (frdo_edu_levels() as $lvl): ?><option <?= $eduSel === $lvl ? 'selected' : '' ?>><?= h($lvl) ?></option><?php endforeach; ?>
        <?php if ($eduRaw !== '' && $eduSel === ''): ?><option selected value="<?= h($eduRaw) ?>"><?= h($eduRaw) ?> (уточните)</option><?php endif; ?>
      </select></div>
      <div class="field"><label>Учебное заведение</label><input name="edu_institution" value="<?= h($s['edu_institution'] ?? '') ?>" required></div>
      <div class="field"><label>Фамилия в дипломе</label><input name="diploma_lastname" value="<?= h($s['diploma_lastname'] ?? '') ?>" required maxlength="80" pattern="[А-Яа-яЁё\-']+" title="Кириллица"></div>
      <div class="field"><label>Серия диплома</label><input name="diploma_series" value="<?= h($s['diploma_series'] ?? '') ?>" required maxlength="20" pattern="[0-9A-Za-zА-Яа-яЁё\-]+" title="Буквы и цифры"></div>
      <div class="field"><label>Номер диплома</label><input name="diploma_number" value="<?= h($s['diploma_number'] ?? '') ?>" required maxlength="30" pattern="[0-9A-Za-zА-Яа-яЁё\-]+" title="Буквы и цифры"></div>
      <div class="field"><label>Квалификация</label><input name="qualification" value="<?= h($s['qualification'] ?? '') ?>" required></div>
      <div class="field"><label>Дата выдачи диплома</label><input type="date" name="diploma_date" value="<?= h($s['diploma_date'] ?? '') ?>" required max="<?= date('Y-m-d') ?>"></div>
      <div class="field"><label>Город / район</label><?= dict_select($pdo, 'districts', 'district', (string)(($s['district'] ?? '') ?: ($ownerDistrict ?? '')), true, '— выберите район —') ?></div>
      <div class="field org-combo<?= !empty($s['org_id']) ? ' is-picked' : '' ?>" data-org-combo data-src="<?= h(url_for('/actions/orgs_search.php')) ?>" data-district-field="district">
        <label>Образовательная организация (место работы)</label>
        <div class="org-anchor">
          <input name="workplace" data-org-text value="<?= h($s['workplace'] ?? '') ?>" required autocomplete="off" maxlength="255" placeholder="Начните вводить: СОШ, детский сад…">
          <div class="org-drop" data-org-drop hidden></div>
        </div>
        <input type="hidden" name="org_id" data-org-id value="<?= h($s['org_id'] ?? '') ?>">
        <span class="hint">Подсказки — из справочника организаций выбранного района. Если вашей нет, впишите название полностью. Если организация выбрана из справочника, ход вашего обучения (этап заявки, сроки курса, выдача удостоверения) увидит её ответственный, назначенный ИРО.</span>
      </div>
      <div class="field" style="grid-column:1/-1"><label>Должность</label><?= dict_multiselect($pdo, 'positions', 'position', statement_positions($s), true, 'Поиск должности…') ?></div>
      <div class="field"><label>Стаж в должности, лет</label><input name="experience_position" value="<?= h($s['experience_position'] ?? '') ?>" required inputmode="numeric" maxlength="2" pattern="\d{1,2}" title="Число лет от 0 до 70"></div>
      <div class="field"><label>Педагогический стаж, лет</label><input name="pedagogical_experience" value="<?= h($s['pedagogical_experience'] ?? '') ?>" required inputmode="numeric" maxlength="2" pattern="\d{1,2}" title="Число лет от 0 до 70"></div>
      <div class="field"><label>Преподаваемые предметы</label><input name="subjects" value="<?= h($s['subjects'] ?? '') ?>" required></div>
      <div class="field"><label>Ученая степень / звание</label><input name="degree_title" value="<?= h($s['degree_title'] ?? 'нет') ?>" required></div>
      <div class="field"><label>Телефон</label><input name="phone" data-mask="phone" maxlength="18" value="<?= h($s['phone'] ?? '') ?>" required placeholder="+7 (XXX) XXX-XX-XX" autocomplete="tel"></div>
    </div>
    <label class="check"><input type="checkbox" name="confirmaccuracy" <?= !empty($s['confirmaccuracy'])?'checked':'' ?> required> Достоверность сведений подтверждаю</label>
    <button class="btn btn-primary" type="submit">Сохранить заявление</button>
  </form>

  <hr class="divider">
  <div class="form-section">Договор</div>
  <p class="note-box">Слушатель принимает условия договора на обучение по программе ДПО объёмом <?= (int)$app['hours'] ?> академических часов в ГУ ДПО «ИРО Забайкальского края».</p>
  <form method="post" action="<?= h(url_for('/actions/contract_save.php')) ?>">
    <input type="hidden" name="id" value="<?= h($app['id']) ?>">
    <label class="check"><input type="checkbox" name="accepted" <?= !empty($app['contract_accepted'])?'checked':'' ?> required> С условиями договора ознакомлен(а) и согласен(на)</label>
    <button class="btn btn-primary" type="submit">Принять договор</button>
  </form>

  <hr class="divider">
  <div class="form-section" id="scans">Документы к заявке</div>
  <p class="muted" style="margin-top:0">Скачайте заявление и договор — в них уже подставлены ваши данные. Распечатайте, подпишите и загрузите скан или фото. После заявки также приложите документ об образовании (диплом или аттестат). Форматы: PDF, JPG или PNG, до <?= (int)(SCAN_MAX_BYTES / 1048576) ?> МБ. Руководитель курса проверит документы.</p>
  <div class="grid-2 scans-grid">
    <?php foreach (application_file_kinds() as $kind => $kindTitle):
      $f = $files[$kind] ?? null;
      $isEducation = $kind === 'education';
      $docName = $kind === 'statement' ? 'заявление' : ($kind === 'contract' ? 'договор' : '');
    ?>
    <div class="scan-card">
      <div class="scan-head">
        <strong><?= h($kindTitle) ?></strong>
        <?= $f ? application_file_status_badge($f['status']) : '<span class="badge warn">не загружен</span>' ?>
      </div>
      <?php if ($isEducation): ?>
        <p class="muted" style="margin:0;font-size:.88rem">Копия диплома (или иного документа об образовании), указанного в заявлении.</p>
      <?php else: ?>
      <div class="doc-actions">
        <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/actions/listener_document.php?app_id=' . urlencode($app['id']) . '&doc=' . $kind)) ?>">Скачать <?= h($docName) ?> (Word)</a>
        <?php if ($pdf): ?><a class="btn btn-ghost btn-sm" target="_blank" href="<?= h(url_for('/actions/listener_document.php?app_id=' . urlencode($app['id']) . '&doc=' . $kind . '&format=pdf')) ?>">PDF для печати</a><?php endif; ?>
      </div>
      <?php endif; ?>
      <?php if ($f): ?>
        <div class="scan-file">
          <a class="link" target="_blank" href="<?= h(url_for('/actions/application_file.php?id=' . urlencode($f['id']))) ?>"><?= h($f['original_name']) ?></a>
          <span class="muted">· <?= h(number_format($f['size'] / 1024, 0, ',', ' ')) ?> КБ · <?= h(date('d.m.Y H:i', strtotime($f['uploaded_at']))) ?></span>
        </div>
        <?php if ($f['status'] === 'rejected' && $f['comment']): ?>
          <div class="scan-comment"><b>Что исправить:</b> <?= h($f['comment']) ?></div>
        <?php elseif ($f['status'] === 'accepted'): ?>
          <div class="muted" style="font-size:.88rem">Принят<?= $f['reviewed_by_name'] ? ': ' . h(short_name($f['reviewed_by_name'])) : '' ?><?= $f['reviewed_at'] ? ', ' . h(format_date($f['reviewed_at'])) : '' ?><?= $f['comment'] ? ' · ' . h($f['comment']) : '' ?></div>
        <?php endif; ?>
      <?php endif; ?>
      <?php if (!$f || $f['status'] !== 'accepted' || !$ownApp): ?>
        <form method="post" enctype="multipart/form-data" action="<?= h(url_for('/actions/application_file_upload.php')) ?>" class="upload-form">
          <input type="hidden" name="application_id" value="<?= h($app['id']) ?>"><input type="hidden" name="kind" value="<?= h($kind) ?>">
          <label class="file-pick"><input type="file" name="scan" accept="application/pdf,image/jpeg,image/png" required onchange="this.closest('form').querySelector('.file-name').textContent=this.files[0]?this.files[0].name:''"><span><?= $f ? 'Заменить файл' : 'Выбрать файл' ?></span></label>
          <span class="file-name muted"></span>
          <button class="btn btn-primary btn-sm" type="submit">Загрузить</button>
        </form>
      <?php endif; ?>
      <?php if ($f && $canManageApp && $f['status'] !== 'accepted'): ?>
        <form method="post" action="<?= h(url_for('/actions/application_file_review.php')) ?>" class="review-form">
          <input type="hidden" name="id" value="<?= h($f['id']) ?>">
          <input class="input-sm" name="comment" placeholder="Комментарий (обязателен при отклонении)">
          <button class="btn btn-primary btn-sm" name="decision" value="accept" type="submit">Принять</button>
          <button class="btn btn-danger btn-sm" name="decision" value="reject" type="submit">Отклонить</button>
        </form>
      <?php endif; ?>
      <?php if ($f && (!$ownApp || $canManageApp || $f['status'] !== 'accepted')): ?>
        <form method="post" action="<?= h(url_for('/actions/application_file_delete.php')) ?>" onsubmit="return confirm('Удалить файл?')" style="margin-top:.4rem">
          <input type="hidden" name="id" value="<?= h($f['id']) ?>"><button class="btn btn-ghost btn-sm" type="submit">Удалить файл</button>
        </form>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</div>
