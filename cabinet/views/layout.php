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
<body class="app-body">
<div class="app">
  <?php require __DIR__ . '/partials/nav.php'; ?>
  <div class="app-main">
    <header class="topbar">
      <button class="topbar-menu" type="button" data-nav-open aria-label="Открыть меню" aria-controls="sidebar"><?= icon('menu') ?></button>
      <div class="topbar-crumbs min-w-0">
        <?php if (empty($hideCrumbs)): ?>
          <?php require __DIR__ . '/partials/crumbs.php'; ?>
        <?php else: ?>
          <span class="topbar-date"><?= h(format_date(date('Y-m-d'))) ?></span>
        <?php endif; ?>
      </div>
      <?php if (can_manage($user)): ?>
      <form class="search-form topbar-search" method="get" action="<?= h(url_for('/')) ?>" role="search">
        <?= icon('search', 18) ?>
        <input type="hidden" name="page" value="search">
        <input name="q" value="<?= h($q ?? '') ?>" placeholder="Поиск по курсам и слушателям" aria-label="Поиск по курсам и слушателям">
        <kbd title="Нажмите / для поиска">/</kbd>
      </form>
      <?php endif; ?>
    </header>
    <main class="page">
      <div class="container">
        <?php if (empty($hideHead)): ?>
        <div class="page-head">
          <div class="min-w-0">
            <h1><?= h($title ?? '') ?></h1>
            <?php if (!empty($subtitle)): ?><p><?= h($subtitle) ?></p><?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
        <?php if ($flash): ?>
          <div class="flash <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
        <?php endif; ?>
        <?php require __DIR__ . '/../pages/' . $view . '.php'; ?>
      </div>
    </main>
    <footer class="app-footer">
      <div class="container">
        <span>© ГУ ДПО «Институт развития образования Забайкальского края», <?= date('Y') ?></span>
        <span class="app-footer-links"><a href="tel:+73022419321">8 (3022) 41-93-21</a><a href="mailto:cit@iro75.ru">cit@iro75.ru</a><a href="https://irozk.ru" target="_blank" rel="noopener">irozk.ru</a></span>
      </div>
    </footer>
  </div>
</div>
<?php require __DIR__ . '/partials/scripts.php'; ?>
</body>
</html>
