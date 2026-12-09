<?php
/** @var string $view */
/** @var array $user */
/** @var string $title */
/** @var string|null $subtitle */
/** @var array|null $flash */
$crumbs = $crumbs ?? [[null, $title ?? '']];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <?php require __DIR__ . '/partials/head.php'; ?>
</head>
<body>
<?php require __DIR__ . '/partials/nav.php'; ?>
<main class="page">
  <div class="container">
    <?php if (empty($hideCrumbs)): ?>
      <?php require __DIR__ . '/partials/crumbs.php'; ?>
    <?php endif; ?>
    <?php if (empty($hideHead)): ?>
    <div class="page-head">
      <div>
        <h1><?= h($title ?? '') ?></h1>
        <?php if (!empty($subtitle)): ?><p><?= h($subtitle) ?></p><?php endif; ?>
      </div>
      <?php if (can_manage($user)): ?>
      <form class="search-form" method="get" action="<?= h(url_for('/')) ?>">
        <input type="hidden" name="page" value="search">
        <input name="q" value="<?= h($q ?? '') ?>" placeholder="Поиск по курсам и слушателям">
        <button class="btn btn-primary btn-sm" type="submit">Поиск</button>
      </form>
      <?php endif; ?>
    </div>
    <?php else: ?>
      <div style="height:1.25rem"></div>
    <?php endif; ?>
    <?php if ($flash): ?>
      <div class="flash <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
    <?php endif; ?>
    <?php require __DIR__ . '/../pages/' . $view . '.php'; ?>
  </div>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
</body>
</html>
