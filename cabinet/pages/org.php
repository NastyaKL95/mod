<?php
$sgCode = $org['ext_id'] ? (string)$org['ext_id'] : '';
$facts = array_filter([
    'Полное название' => $org['full_name'] !== '' && $org['full_name'] !== $org['name'] ? $org['full_name'] : '',
    'Тип' => $org['org_type'],
    'Район' => $org['district'],
    'Населённый пункт' => $org['city'],
    'Адрес' => $org['address'],
    'ИНН' => $org['inn'],
    'ОГРН' => $org['ogrn'],
    'КПП' => $org['kpp'],
    'Статус' => $org['sg_status'] !== '' ? sg_org_status_label($org['sg_status']) : '',
    'Код в «Сетевом Городе»' => $sgCode,
], static function ($v) { return trim((string)$v) !== ''; });
$staffQuery = array_filter(['year' => $staffFilters['year'] ?: null, 'status' => $staffFilters['status'] ?: null, 'q' => $staffFilters['q'] ?: null]);
$exportUrl = '/actions/org_staff_export.php?' . http_build_query(['id' => $org['id']] + $staffQuery);
$filterStatuses = ['' => 'Все этапы', 'pending' => 'На рассмотрении', 'accepted' => 'Подтверждена', 'enrolled' => 'Учится (зачислен)', 'completed' => 'Завершил', 'issued' => 'Документ выдан', 'expelled' => 'Отчислен', 'rejected' => 'Отклонена'];
?>
<div class="space-y">
  <?php if ($orgDashboard): ?>
    <div class="page-head" style="margin:0">
      <div>
        <h1 style="margin:0"><?= h($org['name']) ?></h1>
        <p class="muted" style="margin:.2rem 0 0">Вы — ответственный от организации<?= $org['rep_position'] ?? '' ? ' (' . h($org['rep_position']) . ')' : '' ?>. Здесь видно обучение сотрудников, которые указали вашу организацию в заявлении на курс.</p>
      </div>
    </div>
    <?php if (count($repOrgs) > 1): ?>
      <div class="org-switch">
        <?php foreach ($repOrgs as $ro): ?>
          <a class="btn btn-sm <?= $ro['id'] === $org['id'] ? 'btn-primary' : 'btn-ghost' ?>" href="<?= h(url_for('/?org=' . urlencode($ro['id']))) ?>"><?= h($ro['name']) ?></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <div class="org-kpis">
    <div class="kpi"><b><?= (int)$staffSummary['people'] ?></b><small>сотрудников подавали заявки</small></div>
    <div class="kpi"><b><?= (int)$staffSummary['pending'] ?></b><small>заявок на рассмотрении</small></div>
    <div class="kpi"><b><?= (int)$staffSummary['learning'] ?></b><small>учатся сейчас</small></div>
    <div class="kpi"><b><?= (int)$staffSummary['completed'] ?></b><small>завершили обучение</small></div>
    <div class="kpi"><b><?= (int)$staffSummary['issued'] ?></b><small>получили документ</small></div>
  </div>

  <div class="org-card-grid">
    <div class="panel panel-pad">
      <h3 style="margin:0 0 .8rem">Карточка организации</h3>
      <dl class="org-facts">
        <?php foreach ($facts as $label => $value): ?>
          <dt><?= h($label) ?></dt><dd><?= h((string)$value) ?></dd>
        <?php endforeach; ?>
      </dl>
      <?php if ($org['missing_since']): ?><p style="margin:.8rem 0 0"><span class="badge warn">нет в «Сетевом Городе» с <?= h(format_date($org['missing_since'])) ?></span></p><?php endif; ?>
      <?php if ((string)$org['old_names'] !== ''): ?><details class="org-old" style="margin-top:.8rem"><summary>прежние названия</summary><?= nl2br(h($org['old_names'])) ?></details><?php endif; ?>
      <p class="hint" style="margin:.8rem 0 0">Данные из «Сетевого Города» (region.zabedu.ru)<?= $org['seen_at'] ? ', сверено ' . h(format_date($org['seen_at'])) : '' ?>. Неточность? Сообщите в ИРО.</p>
    </div>

    <div class="panel panel-pad">
      <h3 style="margin:0 0 .8rem">Ответственные от организации</h3>
      <?php if ($reps): ?>
        <ul class="org-reps-list">
          <?php foreach ($reps as $r): ?>
            <li>
              <div class="min-w-0">
                <b><?= h($r['full_name']) ?></b>
                <div class="hint"><?= h(trim($r['position'] . ($r['position'] !== '' ? ' · ' : '') . $r['email'])) ?></div>
                <?php if (is_admin($user)): ?><div class="oar-meta">с <?= h(format_date($r['created_at'])) ?><?= $r['created_by_name'] ? ', назначил(а) ' . h(short_name((string)$r['created_by_name'])) : '' ?></div><?php endif; ?>
              </div>
              <?php if (is_admin($user)): ?>
                <form method="post" action="<?= h(url_for('/actions/org_reps_save.php')) ?>" onsubmit="return confirm('Снять доступ ответственного?')">
                  <input type="hidden" name="do" value="remove"><input type="hidden" name="org_id" value="<?= h($org['id']) ?>"><input type="hidden" name="user_id" value="<?= h($r['id']) ?>">
                  <button class="btn btn-sm btn-ghost" type="submit">Снять</button>
                </form>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="muted">Пока никого. Школа может подать заявку сама: <span class="t-strong">Вход → «Доступ для образовательных организаций»</span>.</p>
      <?php endif; ?>
      <?php if (is_admin($user)): ?>
        <details class="drawer-inline">
          <summary class="link">Назначить ответственного</summary>
          <form method="post" action="<?= h(url_for('/actions/org_reps_save.php')) ?>" style="margin-top:.6rem">
            <input type="hidden" name="do" value="assign"><input type="hidden" name="org_id" value="<?= h($org['id']) ?>">
            <div class="field"><label>Email</label><input type="email" name="email" required maxlength="190"><span class="hint">Если пользователя с такой почтой нет, он будет создан — заполните ФИО и пароль</span></div>
            <div class="field"><label>Должность</label><input name="position" maxlength="255" placeholder="Заместитель директора по УВР"></div>
            <div class="field"><label>ФИО (для нового пользователя)</label><input name="full_name" maxlength="120"></div>
            <div class="field"><label>Пароль (для нового пользователя)</label><input type="text" name="password" minlength="<?= PASSWORD_MIN_LEN ?>" autocomplete="off"><span class="hint">Сообщите его ответственному; сменить можно через «Забыли пароль?»</span></div>
            <button class="btn btn-primary btn-sm" type="submit">Назначить</button>
          </form>
        </details>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel" style="overflow:hidden">
    <div class="panel-pad" style="padding-bottom:0">
      <h3 style="margin:0 0 .8rem">Обучение сотрудников</h3>
      <form method="get" action="<?= h(url_for('/')) ?>" class="org-staff-filters">
        <?php if ($orgDashboard): ?>
          <?php if (count($repOrgs) > 1): ?><input type="hidden" name="org" value="<?= h($org['id']) ?>"><?php endif; ?>
        <?php else: ?>
          <input type="hidden" name="page" value="org"><input type="hidden" name="id" value="<?= h($org['id']) ?>">
        <?php endif; ?>
        <div class="field grow"><label>Поиск</label><input class="input" type="search" name="q" value="<?= h($staffFilters['q']) ?>" placeholder="ФИО, код курса или программа"></div>
        <div class="field"><label>Год начала курса</label><select name="year"><option value="">Все годы</option><?php foreach ($staffYears as $y): ?><option <?= $staffFilters['year'] === $y ? 'selected' : '' ?>><?= $y ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>Этап</label><select name="status"><?php foreach ($filterStatuses as $k => $l): ?><option value="<?= h($k) ?>" <?= $staffFilters['status'] === $k ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></div>
        <button class="btn" type="submit">Показать</button>
        <a class="btn btn-soft" href="<?= h(url_for($exportUrl)) ?>">Excel</a>
      </form>
    </div>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Сотрудник</th><th>Курс</th><th>Сроки</th><th>Этап</th><th>Сканы документов</th><th>Удостоверение / диплом</th></tr></thead>
      <tbody>
      <?php foreach ($staff as $s): ?>
        <tr>
          <td><span class="t-strong"><?= h($s['full_name']) ?></span><?php if ($s['position'] !== ''): ?><div class="hint"><?= h($s['position']) ?></div><?php endif; ?></td>
          <td>
            <?php if (can_manage($user)): ?><a class="link" href="<?= h(url_for('/?page=application&id=' . urlencode($s['id']))) ?>"><?= h($s['course_code']) ?></a><?php else: ?><b><?= h($s['course_code']) ?></b><?php endif; ?>
            <div class="hint"><?= h($s['program_title']) ?> · <?= h($s['program_kind']) ?>, <?= (int)$s['hours'] ?> ч</div>
          </td>
          <td style="white-space:nowrap"><?= h(format_date($s['start_date'])) ?> —<br><?= h(format_date($s['end_date'])) ?></td>
          <td><?= app_status_badge($s['status']) ?><?php if ((int)$s['statement_verified']): ?><div class="oar-meta">заявление проверено</div><?php endif; ?></td>
          <td>
            <?php if ((int)$s['files_ok'] || (int)$s['files_bad']): ?>
              <?php if ((int)$s['files_ok']): ?><span class="badge ok">принято: <?= (int)$s['files_ok'] ?></span><?php endif; ?>
              <?php if ((int)$s['files_bad']): ?><span class="badge danger">на доработку: <?= (int)$s['files_bad'] ?></span><?php endif; ?>
            <?php else: ?><span class="muted">—</span><?php endif; ?>
          </td>
          <td>
            <?php if ($s['issued_at']): ?>
              <span class="badge ok">выдан<?= $s['doc_number'] !== '' ? ' № ' . h($s['doc_number']) : '' ?></span><div class="oar-meta"><?= h(format_date($s['issued_at'])) ?></div>
            <?php elseif ($s['printed_at']): ?>
              <span class="badge info">готов к выдаче</span>
            <?php else: ?><span class="muted">—</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$staff): ?><tr><td colspan="6" class="empty"><?= $staffFilters['q'] || $staffFilters['status'] || $staffFilters['year'] ? 'Ничего не найдено — измените фильтры' : 'Пока никто из сотрудников не указал эту организацию в заявлении на курс' ?></td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <p class="hint panel-pad" style="margin:0">В список попадают заявки, где сотрудник выбрал организацию из справочника в поле «Образовательная организация (место работы)».</p>
  </div>
</div>
