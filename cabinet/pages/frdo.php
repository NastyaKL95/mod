<?php
$cols = frdo_columns();
$qs = http_build_query(['from' => $filters['from'], 'to' => $filters['to'], 'kind' => $filters['kind'], 'course_id' => $filters['course_id']]);
?>
<?php require __DIR__ . '/../views/partials/print_tabs.php'; ?>
<div class="space-y">
  <div class="panel panel-pad">
    <form method="get" class="registry-filters">
      <input type="hidden" name="page" value="frdo">
      <div class="field" style="margin:0"><label for="frdo-from">Дата выдачи с</label><input type="date" id="frdo-from" name="from" value="<?= h($filters['from']) ?>"></div>
      <div class="field" style="margin:0"><label for="frdo-to">по</label><input type="date" id="frdo-to" name="to" value="<?= h($filters['to']) ?>"></div>
      <div class="field" style="margin:0"><label for="frdo-kind">Документ</label>
        <select id="frdo-kind" name="kind"><option value="">Все</option><option value="ПК" <?= $filters['kind'] === 'ПК' ? 'selected' : '' ?>>Удостоверения</option><option value="ПП" <?= $filters['kind'] === 'ПП' ? 'selected' : '' ?>>Дипломы</option></select></div>
      <div class="field" style="margin:0;min-width:240px;flex:1"><label for="frdo-course">Курс</label>
        <select id="frdo-course" name="course_id"><option value="">Все курсы</option><?php foreach ($courses as $c): ?><option value="<?= h($c['id']) ?>" <?= $filters['course_id'] === $c['id'] ? 'selected' : '' ?>><?= h($c['code'] . ' · ' . $c['program_title']) ?></option><?php endforeach; ?></select></div>
      <label class="check" style="margin:0 0 .6rem"><input type="checkbox" name="problems" value="1" <?= $filters['problems'] ? 'checked' : '' ?>> только с незаполненными сведениями</label>
      <button class="btn btn-ghost" type="submit">Показать</button>
      <a class="btn btn-primary" href="<?= h(url_for('/actions/frdo_export.php?' . $qs)) ?>">Выгрузить для ФРДО (Excel)</a>
    </form>
  </div>

  <div class="print-sum" style="grid-template-columns:repeat(3,minmax(0,1fr))">
    <div><b><?= (int)$totalCount ?></b><span><?= plural_ru((int)$totalCount, 'документ', 'документа', 'документов') ?> за период</span></div>
    <div class="ok"><b><?= (int)$totalCount - (int)$problemCount ?></b><span>готовы к выгрузке</span></div>
    <div class="<?= $problemCount ? 'warn' : 'ok' ?>"><b><?= (int)$problemCount ?></b><span>не хватает сведений</span></div>
  </div>

  <?php if ($problemCount): ?>
  <div class="flash warn" style="margin:0">У <?= (int)$problemCount ?> <?= plural_ru((int)$problemCount, 'документа', 'документов', 'документов') ?> не заполнены обязательные для ФРДО сведения. Их можно выгрузить и дописать в Excel, но удобнее исправить заявление слушателя — ссылка в строке таблицы.</div>
  <?php endif; ?>

  <?php $pg = paginate(list_filter($rows, ['full_name', 'course_code']), 50);
  $canFix = static function (string $courseId) use ($pdo, $user): bool {
      static $cache = [];
      if (!isset($cache[$courseId])) {
          $c = get_course($pdo, $courseId);
          $cache[$courseId] = $c && user_can_manage_course($user, $c);
      }
      return $cache[$courseId];
  }; ?>
  <div class="panel" style="overflow:hidden">
    <div class="list-head">
      <span class="muted">В файл выгрузки попадают все строки по фильтру, а не только эта страница.</span>
      <?php $searchHint = 'ФИО или код курса'; require __DIR__ . '/../views/partials/list_search.php'; ?>
    </div>
    <div class="table-wrap">
    <table class="table frdo-table">
      <thead><tr><th>Получатель</th><th>Документ</th><th>Курс</th><th>Выдан</th><th>СНИЛС / дата рождения</th><th>Образование</th><th>Проверка</th></tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $r): $c = $r['cells']; ?>
        <tr>
          <td><div class="t-strong"><?= h($r['full_name']) ?></div><div class="muted" style="font-size:.84rem"><?= h($c[25] ?: 'пол не указан') ?> · <?= h($c[30]) ?></div></td>
          <td><?= $r['program_kind'] === 'ПП' ? 'Диплом' : 'Удостоверение' ?><div class="mono" style="font-size:.86rem"><?= h(trim($c[5] . ' ' . $c[6]) ?: '—') ?> · <?= h($c[8] ?: '—') ?></div></td>
          <td><span class="t-code"><?= h($r['course_code']) ?></span><div class="muted" style="font-size:.84rem"><?= h($c[27]) ?> · <?= h($c[28] ?: '—') ?></div></td>
          <td class="nowrap"><?= h($c[7]) ?></td>
          <td class="nowrap"><span class="mono"><?= h($c[26] ?: '—') ?></span><div class="muted" style="font-size:.84rem"><?= h($c[24] ?: '—') ?></div></td>
          <td><?= h($c[14] ?: '—') ?><div class="muted" style="font-size:.84rem"><?= h(trim($c[16] . ' ' . $c[17]) ?: '') ?></div></td>
          <td>
            <?php if ($r['problems']): ?>
              <div class="stack-legend" style="margin:0"><?php foreach ($r['problems'] as $p): ?><span class="badge warn"><?= h($p) ?></span><?php endforeach; ?></div>
              <?php if ($canFix($r['course_id'])): ?><a class="link" style="font-size:.86rem" href="<?= h(url_for('/?page=application&id=' . urlencode($r['id']))) ?>">Исправить заявление</a>
              <?php else: ?><span class="muted" style="font-size:.86rem">исправляет руководитель курса</span><?php endif; ?>
            <?php else: ?><span class="badge ok">готово</span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$pg['rows']): ?><tr><td colspan="7" class="empty"><?= list_query() !== '' ? 'Ничего не найдено.' : ($filters['problems'] ? 'Все сведения заполнены.' : 'За выбранный период документы не напечатаны.') ?></td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
    <?php require __DIR__ . '/../views/partials/pager.php'; ?>
  </div>

  <div class="grid-2" style="align-items:start">
    <div class="panel panel-pad">
      <h3 style="margin-top:0">Как загрузить в ФРДО</h3>
      <ol class="frdo-steps">
        <li>Выберите период по дате выдачи (дата приказа об окончании, а если его нет — дата печати) и нажмите «Выгрузить для ФРДО».</li>
        <li>Откройте файл и проверьте строки, отмеченные как неполные.</li>
        <li>В личном кабинете ФИС ФРДО (модуль ДПО) скачайте актуальный шаблон и перенесите строки — порядок и названия столбцов совпадают с шаблоном ДПО: <?= count($cols) ?> <?= plural_ru(count($cols), 'столбец', 'столбца', 'столбцов') ?>, от «Вид документа» до «Гражданство получателя».</li>
      </ol>
      <p class="hint">Значения приведены к справочникам ФРДО: форма обучения «Очная / Очно-заочная (вечерняя) / Заочная», источник финансирования «Федеральный / Региональный / Местный бюджет / Платное обучение» (госзадание — региональный бюджет, договор — платное обучение), СНИЛС в виде 111-222-333 44, гражданство РФ — код 643.</p>
    </div>
    <?php if (can_oversee($user)): ?>
    <div class="panel panel-pad">
      <h3 style="margin-top:0">Настройки выгрузки</h3>
      <form method="post" action="<?= h(url_for('/actions/frdo_settings.php')) ?>">
        <div class="field"><label for="frdo-area">Область профессиональной деятельности (для дипломов о переподготовке)</label><input id="frdo-area" name="area" value="<?= h($settings['area']) ?>"></div>
        <div class="field"><label for="frdo-series">Серия бланка — первые символы номера</label><input id="frdo-series" type="number" min="0" max="10" name="series_len" value="<?= (int)$settings['series_len'] ?>">
          <span class="hint">0 — весь номер бланка идёт в «Номер документа». Например, при 4 номер 752420260003 разделится на серию 7524 и номер 20260003.</span></div>
        <p class="hint">Присваиваемая квалификация для переподготовки указывается в карточке программы.</p>
        <button class="btn btn-primary" type="submit">Сохранить</button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
