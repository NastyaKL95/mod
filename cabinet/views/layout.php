<?php
/** @var string $view */
/** @var array $user */
/** @var string $title */
/** @var string|null $subtitle */
/** @var string $active */
/** @var array|null $flash */
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title ?? 'Кабинет') ?> · ИРО</title>
  <link rel="stylesheet" href="<?= h(url_for('/assets/css/app.css')) ?>">
</head>
<body>
<div class="shell">
  <?php require __DIR__ . '/partials/nav.php'; ?>
  <div class="content">
    <div class="topbar">
      <div>
        <h1 class="display" style="margin:0;font-size:1.9rem;font-weight:800"><?= h($title ?? '') ?></h1>
        <p class="muted" style="margin:.35rem 0 0"><?= h($subtitle ?? 'ГУ ДПО «ИРО Забайкальского края»') ?></p>
      </div>
      <div class="search-pill"><span>⌕</span><span style="font-size:.9rem">Поиск по курсам и слушателям…</span></div>
    </div>
    <?php if ($flash): ?>
      <div class="flash <?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
    <?php endif; ?>
    <?php require __DIR__ . '/../pages/' . $view . '.php'; ?>
  </div>
</div>
</body>
</html>
