<?php $s = $statement; ?>
<div class="panel" style="padding:1.25rem" class="space-y">
  <div>
    <div class="muted"><?= h($app['course_code']) ?></div>
    <h2 class="display" style="margin:.25rem 0;font-size:1.8rem"><?= h($app['course_title']) ?></h2>
    <span class="badge"><?= h(app_status_label($app['status'])) ?></span>
  </div>

  <h3 style="margin-top:1.5rem">Заявление</h3>
  <form method="post" action="<?= h(url_for('/actions/statement_save.php')) ?>">
    <input type="hidden" name="id" value="<?= h($app['id']) ?>">
    <div class="grid-2">
      <div class="field"><label>Дата рождения</label><input type="date" name="birthdate" value="<?= h($s['birthdate'] ?? '') ?>" required></div>
      <div class="field"><label>СНИЛС</label><input name="snils" value="<?= h($s['snils'] ?? '') ?>" required></div>
      <div class="field"><label>Пол</label><select name="gender"><option value="female" <?= ($s['gender'] ?? '')==='female'?'selected':'' ?>>женский</option><option value="male" <?= ($s['gender'] ?? '')==='male'?'selected':'' ?>>мужской</option></select></div>
      <div class="field"><label>Гражданство</label><input name="citizenship" value="<?= h($s['citizenship'] ?? 'Российская Федерация') ?>" required></div>
      <div class="field"><label>Уровень образования</label><input name="edu_level" value="<?= h($s['edu_level'] ?? '') ?>" required></div>
      <div class="field"><label>Учебное заведение</label><input name="edu_institution" value="<?= h($s['edu_institution'] ?? '') ?>" required></div>
      <div class="field"><label>Фамилия в дипломе</label><input name="diploma_lastname" value="<?= h($s['diploma_lastname'] ?? '') ?>" required></div>
      <div class="field"><label>Серия диплома</label><input name="diploma_series" value="<?= h($s['diploma_series'] ?? '') ?>" required></div>
      <div class="field"><label>Номер диплома</label><input name="diploma_number" value="<?= h($s['diploma_number'] ?? '') ?>" required></div>
      <div class="field"><label>Квалификация</label><input name="qualification" value="<?= h($s['qualification'] ?? '') ?>" required></div>
      <div class="field"><label>Дата выдачи диплома</label><input type="date" name="diploma_date" value="<?= h($s['diploma_date'] ?? '') ?>" required></div>
      <div class="field"><label>Место работы</label><input name="workplace" value="<?= h($s['workplace'] ?? '') ?>" required></div>
      <div class="field"><label>Должность</label><input name="position" value="<?= h($s['position'] ?? '') ?>" required></div>
      <div class="field"><label>Стаж в должности</label><input name="experience_position" value="<?= h($s['experience_position'] ?? '') ?>" required></div>
      <div class="field"><label>Педагогический стаж</label><input name="pedagogical_experience" value="<?= h($s['pedagogical_experience'] ?? '') ?>" required></div>
      <div class="field"><label>Преподаваемые предметы</label><input name="subjects" value="<?= h($s['subjects'] ?? '') ?>" required></div>
      <div class="field"><label>Ученая степень / звание</label><input name="degree_title" value="<?= h($s['degree_title'] ?? 'нет') ?>" required></div>
      <div class="field"><label>Телефон</label><input name="phone" value="<?= h($s['phone'] ?? '') ?>" required></div>
    </div>
    <label style="display:flex;gap:.5rem;align-items:center;margin:1rem 0"><input type="checkbox" name="confirmaccuracy" <?= !empty($s['confirmaccuracy'])?'checked':'' ?> required> Достоверность сведений подтверждаю</label>
    <button class="btn btn-primary" type="submit">Сохранить заявление</button>
  </form>

  <hr style="border:none;border-top:1px solid var(--line);margin:1.5rem 0">
  <h3>Договор</h3>
  <p class="muted">Слушатель принимает условия договора на обучение по программе ДПО объёмом <?= (int)$app['hours'] ?> академических часов в ГУ ДПО «ИРО Забайкальского края».</p>
  <form method="post" action="<?= h(url_for('/actions/contract_save.php')) ?>">
    <input type="hidden" name="id" value="<?= h($app['id']) ?>">
    <label style="display:flex;gap:.5rem;align-items:center;margin:1rem 0"><input type="checkbox" name="accepted" <?= !empty($app['contract_accepted'])?'checked':'' ?> required> С условиями договора ознакомлен(а) и согласен(на)</label>
    <button class="btn btn-primary" type="submit">Принять договор</button>
  </form>
</div>
