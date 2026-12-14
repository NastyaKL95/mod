<?php $pg = paginate($found); ?>
<div class="space-y" style="margin-top:.5rem">
  <div>
    <div class="eyebrow">Повышение квалификации и переподготовка</div>
    <h2 class="section-title" style="margin:.3rem 0 .4rem">Поиск курсов</h2>
    <p class="muted" style="margin:0;max-width:760px">Найдите курс по названию, теме или месту и уточните фильтрами. На курсы с открытым набором можно сразу записаться: нажмите «Записаться», зарегистрируйтесь — и попадёте к заявке на выбранный курс.</p>
  </div>
  <?php $cf = $filters; $co = $filterOptions; $cfFound = count($found); require __DIR__ . '/../views/partials/course_filters.php'; ?>
  <?php $openCourses = $pg['rows']; $cardsEmpty = $filters['q'] !== '' || course_filters_active($filters)
      ? 'По запросу ничего не нашлось. Попробуйте убрать часть фильтров или выбрать «Все предстоящие».'
      : null; require __DIR__ . '/../views/partials/open_course_cards.php'; ?>
  <?php if ($pg['pages'] > 1): ?><div class="panel" style="overflow:hidden"><?php require __DIR__ . '/../views/partials/pager.php'; ?></div><?php endif; ?>
</div>
