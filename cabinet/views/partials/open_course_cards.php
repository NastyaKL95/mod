<?php
/** @var array $openCourses */
$cardsLimit = $cardsLimit ?? null;
$shownCourses = $cardsLimit ? array_slice($openCourses, 0, $cardsLimit) : $openCourses;
?>
<div class="open-courses">
<?php foreach ($shownCourses as $c): $apply = '/?page=register&course=' . urlencode($c['id']); ?>
  <article class="panel open-course" id="c-<?= h($c['id']) ?>">
    <div class="oc-top">
      <span class="oc-code"><?= h($c['code']) ?></span>
      <span class="badge <?= $c['program_kind'] === 'ПП' ? 'brand' : 'ok' ?>"><?= $c['program_kind'] === 'ПП' ? 'Переподготовка' : 'Повышение квалификации' ?></span>
    </div>
    <h3><?= h($c['program_title']) ?></h3>
    <?php if (trim((string)$c['annotation']) !== ''): ?><p class="oc-annot"><?= h(mb_strimwidth(trim((string)$c['annotation']), 0, 220, '…')) ?></p><?php endif; ?>
    <dl class="oc-facts">
      <div><dt>Даты</dt><dd><?= $c['start_date'] ? h(format_date($c['start_date'])) . ' — ' . h(format_date($c['end_date'])) : 'уточняются' ?></dd></div>
      <div><dt>Объём</dt><dd><?= (int)$c['hours'] ?> ч.</dd></div>
      <?php if ($c['format']): ?><div><dt>Форма</dt><dd><?= h($c['format']) ?></dd></div><?php endif; ?>
      <?php if ($c['listener_category']): ?><div><dt>Для кого</dt><dd><?= h($c['listener_category']) ?></dd></div><?php endif; ?>
      <?php if ($c['location']): ?><div><dt>Место</dt><dd><?= h($c['location']) ?></dd></div><?php endif; ?>
      <?php if ($c['funding_type']): ?><div><dt>Обучение</dt><dd><?= h($c['funding_type']) ?></dd></div><?php endif; ?>
    </dl>
    <div class="oc-actions">
      <a class="btn btn-primary btn-sm" href="<?= h(url_for($apply)) ?>">Записаться</a>
      <a class="link" href="<?= h(url_for('/?page=login&course=' . urlencode($c['id']))) ?>">Уже есть аккаунт — войти</a>
    </div>
  </article>
<?php endforeach; ?>
<?php if (!$shownCourses): ?>
  <div class="panel empty" style="grid-column:1/-1"><span class="empty-ico">☰</span>Сейчас нет курсов, на которые идёт набор. Загляните позже.</div>
<?php endif; ?>
</div>
