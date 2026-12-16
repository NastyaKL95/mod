<?php
$searchKeep = array_diff_key($_GET, array_flip(['q', 'p']));
$searchValue = list_query();
?>
<form method="get" action="<?= h(url_for('/')) ?>" class="list-search" role="search">
  <?php foreach ($searchKeep as $k => $v): if (!is_string($v)) continue; ?><input type="hidden" name="<?= h((string)$k) ?>" value="<?= h($v) ?>"><?php endforeach; ?>
  <input type="search" name="q" value="<?= h($searchValue) ?>" placeholder="<?= h($searchHint ?? 'Поиск по списку') ?>" aria-label="<?= h($searchHint ?? 'Поиск по списку') ?>">
  <button class="btn btn-soft btn-sm" type="submit">Найти</button>
  <?php if ($searchValue !== ''): ?><a class="btn btn-ghost btn-sm" href="<?= h(list_url(['q' => null, 'p' => null])) ?>">Сбросить</a><?php endif; ?>
</form>
