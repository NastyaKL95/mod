<?php
/** @var array $pg результат paginate() */
if ($pg['total'] <= min(list_page_sizes()) && $pg['page'] === 1) {
    if (list_query() !== '' && $pg['total'] > 0) {
        echo '<nav class="list-pager"><span class="muted">Найдено: ' . (int)$pg['total'] . '</span></nav>';
    }
    return;
}
$pagerLinks = [];
$window = 2;
for ($i = 1; $i <= $pg['pages']; $i++) {
    if ($i === 1 || $i === $pg['pages'] || abs($i - $pg['page']) <= $window) {
        $pagerLinks[] = $i;
    } elseif (end($pagerLinks) !== '…') {
        $pagerLinks[] = '…';
    }
}
?>
<nav class="list-pager" aria-label="Страницы списка">
  <span class="muted">Показаны <?= (int)$pg['from'] ?>–<?= (int)$pg['to'] ?> из <?= (int)$pg['total'] ?></span>
  <?php if ($pg['pages'] > 1): ?>
  <span class="list-pages">
    <?php if ($pg['page'] > 1): ?><a href="<?= h(list_url(['p' => $pg['page'] - 1])) ?>" aria-label="Предыдущая страница">‹</a><?php endif; ?>
    <?php foreach ($pagerLinks as $l): ?>
      <?php if ($l === '…'): ?><span class="gap">…</span>
      <?php elseif ($l === $pg['page']): ?><span class="current" aria-current="page"><?= $l ?></span>
      <?php else: ?><a href="<?= h(list_url(['p' => $l])) ?>"><?= $l ?></a><?php endif; ?>
    <?php endforeach; ?>
    <?php if ($pg['page'] < $pg['pages']): ?><a href="<?= h(list_url(['p' => $pg['page'] + 1])) ?>" aria-label="Следующая страница">›</a><?php endif; ?>
  </span>
  <?php endif; ?>
  <span class="list-per">По
    <?php foreach (list_page_sizes() as $n): ?>
      <?php if ($n === $pg['per']): ?><span class="current"><?= $n ?></span><?php else: ?><a href="<?= h(list_url(['per' => $n, 'p' => null])) ?>"><?= $n ?></a><?php endif; ?>
    <?php endforeach; ?>
  </span>
</nav>
