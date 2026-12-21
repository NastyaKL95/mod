<?php $cf = $filters; $co = $filterOptions; $cfFound = count($courses); require __DIR__ . '/../views/partials/course_filters.php'; ?>
<?php $pg = paginate($courses); ?>
<div class="grid-2" style="margin-top:1rem">
<?php $wanted = (string)($_GET['course'] ?? ''); foreach ($pg['rows'] as $c): ?>
  <div class="panel panel-pad <?= $c['id'] === $wanted ? 'is-wanted' : '' ?>" id="c-<?= h($c['id']) ?>" style="display:flex;flex-direction:column;gap:.8rem">
    <?php if ($c['id'] === $wanted && !in_array($c['id'], $mineIds, true)): ?><div class="badge brand" style="align-self:flex-start">Вы выбрали этот курс</div><?php endif; ?>
    <div style="display:flex;justify-content:space-between;gap:1rem"><span class="t-code" style="font-family:var(--font-display);font-weight:700;color:var(--brand-ink)"><?= h($c['code']) ?></span><?= course_status_badge($c['status']) ?></div>
    <h3 style="margin:0"><?= h($c['program_title']) ?></h3>
    <div class="muted"><?= h(format_date($c['start_date'])) ?> — <?= h(format_date($c['end_date'])) ?> · <?= (int)$c['hours'] ?> ч.<?= $c['location'] ? ' · ' . h($c['location']) : '' ?></div>
    <?php if (!empty($c['sessions']) && count($c['sessions']) > 1): ?><div class="hint">Сессии: <?= h(course_sessions_period_text($c['sessions'])) ?></div><?php endif; ?>
    <div style="margin-top:auto">
    <?php if (in_array($c['id'], $mineIds, true)): ?>
      <span class="badge ok">Заявка уже подана</span>
    <?php elseif (!empty($c['applications_closed'])): ?>
      <span class="badge">Приём заявок закрыт</span>
    <?php else: ?>
      <form method="post" action="<?= h(url_for('/actions/application_create.php')) ?>">
        <input type="hidden" name="course_id" value="<?= h($c['id']) ?>">
        <button class="btn btn-primary" type="submit">Подать заявку</button>
      </form>
    <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
<?php if (!$courses): ?><div class="panel empty" style="grid-column:1/-1"><?= $filters['q'] !== '' || course_filters_active($filters) ? 'По запросу ничего не нашлось. Попробуйте убрать часть фильтров.' : 'Нет открытых курсов для записи.' ?></div><?php endif; ?>
</div>
<?php if ($pg['pages'] > 1): ?><div class="panel" style="overflow:hidden;margin-top:1rem"><?php require __DIR__ . '/../views/partials/pager.php'; ?></div><?php endif; ?>
