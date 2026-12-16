<?php
/** @var string $year */
/** @var array $years */
/** @var array $filters */
/** @var array $filterOptions */
/** @var array $courses */
/** @var array $summary */
/** @var bool $pdf */
$months = schedule_plan_month_names();
$byMonth = schedule_plan_by_month($courses);
$qs = static function (array $over = []) use ($year, $filters): string {
    return http_build_query(array_filter(array_merge(['page' => 'schedule-plan', 'year' => $year], $filters, $over), static function ($v) {
        return $v !== '' && $v !== null;
    }));
};
$exportBase = http_build_query(array_filter(array_merge(['year' => $year], $filters), static function ($v) {
    return $v !== '' && $v !== null;
}));
?>
<div class="space-y" style="margin-top:.5rem">
  <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:1rem;align-items:flex-end">
    <div>
      <div class="eyebrow">Для школ и слушателей</div>
      <h2 class="section-title" style="margin:.3rem 0 .4rem">План-график курсов на <?= h($year) ?> год</h2>
      <p class="muted" style="margin:0;max-width:760px">Все курсы учебного года: сроки, форма, категория слушателей и статус набора. Можно скачать Excel<?= $pdf ? ' или PDF' : '' ?> и передать в организацию.</p>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:.5rem">
      <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/actions/schedule_plan_export.php?' . $exportBase)) ?>">Скачать Excel</a>
      <?php if ($pdf): ?>
        <a class="btn btn-primary btn-sm" href="<?= h(url_for('/actions/schedule_plan_export.php?' . $exportBase . ($exportBase !== '' ? '&' : '') . 'format=pdf')) ?>">Скачать PDF</a>
      <?php endif; ?>
    </div>
  </div>

  <form method="get" action="<?= h(url_for('/')) ?>" class="panel panel-pad plan-filters">
    <input type="hidden" name="page" value="schedule-plan">
    <div class="grid-4" style="gap:.75rem 1rem;align-items:end">
      <div class="field"><label>Учебный год</label>
        <select name="year"><?php foreach ($years as $y): ?><option value="<?= h($y) ?>" <?= $y === $year ? 'selected' : '' ?>><?= h($y) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field"><label>Вид</label>
        <select name="kind">
          <option value="">Все</option>
          <?php foreach ($filterOptions['kind'] as $k => $label): ?><option value="<?= h($k) ?>" <?= $filters['kind'] === $k ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>Кафедра / подразделение</label>
        <select name="department">
          <option value="">Все</option>
          <?php foreach ($filterOptions['department'] as $d): ?><option value="<?= h($d) ?>" <?= $filters['department'] === $d ? 'selected' : '' ?>><?= h($d) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>Финансирование</label>
        <select name="funding">
          <option value="">Все</option>
          <?php foreach ($filterOptions['funding'] as $f): ?><option value="<?= h($f) ?>" <?= $filters['funding'] === $f ? 'selected' : '' ?>><?= h($f) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="field" style="grid-column:span 2"><label>Поиск</label><input type="search" name="q" value="<?= h($filters['q']) ?>" placeholder="Код, программа, категория, место…"></div>
      <label class="check" style="padding-bottom:.55rem"><input type="checkbox" name="cancelled" value="1" <?= $filters['cancelled'] ? 'checked' : '' ?>> Показать отменённые</label>
      <div style="display:flex;gap:.5rem;justify-content:flex-end;padding-bottom:.15rem">
        <a class="btn btn-ghost" href="<?= h(url_for('/?page=schedule-plan&year=' . urlencode($year))) ?>">Сбросить</a>
        <button class="btn btn-primary" type="submit">Показать</button>
      </div>
    </div>
  </form>

  <div class="grid-4">
    <div class="metric-card"><div class="metric-label">Курсов</div><div class="metric-value"><?= (int)$summary['courses'] ?></div></div>
    <div class="metric-card"><div class="metric-label">ПК / ПП</div><div class="metric-value"><?= (int)$summary['pk'] ?> / <?= (int)$summary['pp'] ?></div></div>
    <div class="metric-card"><div class="metric-label">Открыт набор</div><div class="metric-value"><?= (int)$summary['open'] ?></div></div>
    <div class="metric-card"><div class="metric-label">Часов</div><div class="metric-value"><?= (int)$summary['hours'] ?></div></div>
  </div>

  <?php if (!$courses): ?>
    <div class="panel"><div class="empty"><span class="empty-ico">◷</span>По выбранным условиям курсов нет. Измените год или фильтры.</div></div>
  <?php else: ?>
    <?php foreach ($byMonth as $m => $list): ?>
      <div class="panel" style="overflow:hidden">
        <div class="panel-head"><h3><?= h($m ? $months[$m] : 'Без даты начала') ?> <span class="muted" style="font-weight:500">· <?= count($list) ?></span></h3></div>
        <div class="table-wrap"><table class="table">
          <thead><tr><th>Код</th><th>Программа / курс</th><th>Сроки</th><th>Часы</th><th>Форма</th><th>Категория</th><th>Финанс.</th><th>Статус</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($list as $c):
              $period = '';
              if (!empty($c['start_date'])) {
                  $period = format_date($c['start_date']);
                  if (!empty($c['end_date'])) {
                      $period .= ' — ' . format_date($c['end_date']);
                  }
              } elseif (!empty($c['estimated_period'])) {
                  $period = (string)$c['estimated_period'];
              }
              $isOpen = ($c['status'] === 'комплектование' && !(int)$c['applications_closed']);
              ?>
            <tr>
              <td><span class="t-strong"><?= h($c['code']) ?></span><div class="hint"><?= h($c['program_kind']) ?></div></td>
              <td>
                <span class="t-strong"><?= h(schedule_plan_title($c)) ?></span>
                <div class="hint"><?= h($c['department']) ?><?= $c['location'] ? ' · ' . h($c['location']) : '' ?></div>
              </td>
              <td class="nowrap"><?= h($period ?: '—') ?></td>
              <td><?= (int)$c['hours'] ?></td>
              <td><?= h($c['format']) ?></td>
              <td><?= h($c['listener_category'] ?: '—') ?></td>
              <td><?= h($c['funding_type']) ?></td>
              <td><span class="badge <?= $isOpen ? 'ok' : ($c['status'] === 'отменен' ? 'danger' : '') ?>"><?= h(schedule_plan_status_label($c)) ?></span></td>
              <td><?php if ($isOpen): ?><a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=login&course=' . urlencode($c['id']))) ?>">Записаться</a><?php endif; ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <p class="hint">План формируется по учебному году курса. Актуальный набор также в разделе <a class="link" href="<?= h(url_for('/?page=open-courses')) ?>">«Поиск курсов»</a>. Ответственным от ОО доступен раздел <a class="link" href="<?= h(url_for('/?page=org-access')) ?>">«Для школ»</a>.</p>
</div>
