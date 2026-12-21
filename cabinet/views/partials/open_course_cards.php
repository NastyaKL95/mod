<?php
/** @var array $openCourses */
$cardsLimit = $cardsLimit ?? null;
$shownCourses = $cardsLimit ? array_slice($openCourses, 0, $cardsLimit) : $openCourses;
?>
<div class="open-courses">
<?php foreach ($shownCourses as $c): $apply = '/?page=register&course=' . urlencode($c['id']); $isOpen = !isset($c['is_open']) || (int)$c['is_open']; ?>
  <article class="panel open-course <?= $isOpen ? '' : 'is-planned' ?>" id="c-<?= h($c['id']) ?>">
    <div class="oc-top">
      <span class="oc-code"><?= h($c['code']) ?></span>
      <span class="badge <?= $c['program_kind'] === 'ПП' ? 'brand' : 'ok' ?>"><?= $c['program_kind'] === 'ПП' ? 'Переподготовка' : 'Повышение квалификации' ?></span>
    </div>
    <?php if (!$isOpen): ?><span class="badge warn" style="align-self:flex-start">Набор скоро</span><?php endif; ?>
    <h3><?= h($c['program_title']) ?></h3>
    <?php if (trim((string)$c['annotation']) !== ''): ?><p class="oc-annot"><?= h(mb_strimwidth(trim((string)$c['annotation']), 0, 220, '…')) ?></p><?php endif; ?>
    <dl class="oc-facts">
      <div><dt>Даты</dt><dd><?= $c['start_date'] ? h(format_date($c['start_date'])) . ' — ' . h(format_date($c['end_date'])) : 'уточняются' ?><?php if (!empty($c['sessions']) && count($c['sessions']) > 1): ?><div class="oc-sessions"><?php foreach ($c['sessions'] as $session): if (($session['status'] ?? '') === 'отменена') continue; ?><span><?= h(course_session_label($session)) ?><?php if (!empty($session['start_date'])): ?> · <?= h(format_date($session['start_date'])) ?><?php if (!empty($session['end_date']) && $session['end_date'] !== $session['start_date']): ?> — <?= h(format_date($session['end_date'])) ?><?php endif; ?><?php endif; ?></span><?php endforeach; ?></div><?php endif; ?></dd></div>
      <div><dt>Объём</dt><dd><?= (int)$c['hours'] ?> ч.</dd></div>
      <?php if ($c['format']): ?><div><dt>Форма</dt><dd><?= h($c['format']) ?></dd></div><?php endif; ?>
      <?php if ($c['listener_category']): ?><div><dt>Для кого</dt><dd><?= h($c['listener_category']) ?></dd></div><?php endif; ?>
      <?php if ($c['location']): ?><div><dt>Место</dt><dd><?= h($c['location']) ?></dd></div><?php endif; ?>
      <?php if ($c['funding_type']): ?><div><dt>Обучение</dt><dd><?= h($c['funding_type']) ?></dd></div><?php endif; ?>
    </dl>
    <div class="oc-actions">
      <?php if ($isOpen): ?>
      <a class="btn btn-primary btn-sm" href="<?= h(url_for($apply)) ?>">Записаться</a>
      <a class="link" href="<?= h(url_for('/?page=login&course=' . urlencode($c['id']))) ?>">Уже есть аккаунт — войти</a>
      <?php else: ?>
      <span class="muted">Приём заявок откроется ближе к началу курса</span>
      <?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>
<?php if (!$shownCourses): ?>
  <div class="panel empty" style="grid-column:1/-1"><span class="empty-ico">☰</span><?= h($cardsEmpty ?? 'Сейчас нет курсов, на которые идёт набор. Загляните позже.') ?></div>
<?php endif; ?>
</div>
