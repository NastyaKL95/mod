<?php
/**
 * @var array $cf фильтры (course_filters_from_request)
 * @var array $co значения списков (course_filter_options)
 * @var int $cfFound сколько курсов найдено
 */
$cfLabels = [
    'when' => ['Набор', null],
    'kind' => ['Вид программы', 'Любой'],
    'category' => ['Для кого', 'Все категории'],
    'format' => ['Форма обучения', 'Любая'],
    'department' => ['Подразделение', 'Все'],
    'funding' => ['Финансирование', 'Любое'],
    'hours' => ['Объём', 'Любой'],
    'year' => ['Учебный год', 'Все'],
    'manager' => ['Руководитель', 'Все'],
];
$cfKeep = array_diff_key($_GET, $cf, ['p' => 1]);
$cfActive = course_filters_active($cf);
$cfReset = list_url(array_fill_keys(array_merge(array_keys($cf), ['p']), null));
?>
<form method="get" action="<?= h(url_for('/')) ?>" class="panel course-filters" role="search" aria-label="Поиск курсов">
  <?php foreach ($cfKeep as $k => $v): if (!is_string($v)) continue; ?><input type="hidden" name="<?= h((string)$k) ?>" value="<?= h($v) ?>"><?php endforeach; ?>
  <div class="cf-main">
    <input type="search" name="q" value="<?= h($cf['q'] ?? '') ?>" placeholder="<?= h($cfHint ?? 'Название программы, код курса, тема, место…') ?>" aria-label="Поиск по курсам">
    <button class="btn btn-primary" type="submit">Найти</button>
    <?php if ($cfActive || ($cf['q'] ?? '') !== ''): ?><a class="btn btn-ghost" href="<?= h($cfReset) ?>">Сбросить</a><?php endif; ?>
  </div>
  <div class="cf-grid">
    <?php foreach ($cfLabels as $key => [$label, $any]): if (!array_key_exists($key, $cf) || (count($co[$key] ?? []) < 2 && $key !== 'when' && ($cf[$key] ?? '') === '')) continue; ?>
      <label class="cf-field"><span><?= h($label) ?></span>
        <select name="<?= h($key) ?>">
          <?php if ($any !== null): ?><option value=""><?= h($any) ?></option><?php endif; ?>
          <?php foreach ($co[$key] as $val => $text): ?><option value="<?= h((string)$val) ?>" <?= (string)$cf[$key] === (string)$val ? 'selected' : '' ?>><?= h((string)$text) ?></option><?php endforeach; ?>
        </select>
      </label>
    <?php endforeach; ?>
    <?php if (array_key_exists('from', $cf)): ?>
      <label class="cf-field"><span>Учёба идёт с</span><input type="date" name="from" value="<?= h($cf['from']) ?>"></label>
      <label class="cf-field"><span>по</span><input type="date" name="to" value="<?= h($cf['to']) ?>"></label>
    <?php endif; ?>
  </div>
  <div class="cf-foot">
    <span class="cf-found">Найдено: <b><?= (int)$cfFound ?></b> <?= plural_ru((int)$cfFound, 'курс', 'курса', 'курсов') ?></span>
    <?php if ($cfActive): ?><span class="badge brand">фильтров: <?= $cfActive ?></span><?php endif; ?>
    <noscript><span class="muted">Выберите значения и нажмите «Найти».</span></noscript>
  </div>
</form>
<script>
(function () {
  var f = document.currentScript.previousElementSibling;
  f.querySelectorAll('select, input[type=date]').forEach(function (el) {
    el.addEventListener('change', function () { f.submit(); });
  });
})();
</script>
