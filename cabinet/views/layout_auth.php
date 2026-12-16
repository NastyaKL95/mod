<?php /** @var string $view */ /** @var array|null $flash */ ?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <?php require __DIR__ . '/partials/head.php'; ?>
</head>
<body class="pub-body">
<header class="site-header">
  <div class="container">
    <a class="brand" href="<?= h(url_for('/')) ?>">
      <span class="brand-mark">ИРО</span>
      <span class="brand-text"><small>Забайкальский край</small><strong>Кабинет курсов</strong></span>
    </a>
    <nav class="main-nav pub-nav">
      <a class="<?= $view === 'landing' ? 'active' : '' ?>" href="<?= h(url_for('/')) ?>">Главная</a>
      <a class="<?= $view === 'open_courses' ? 'active' : '' ?>" href="<?= h(url_for('/?page=open-courses')) ?>">Поиск курсов</a>
      <a class="<?= $view === 'schedule_plan' ? 'active' : '' ?>" href="<?= h(url_for('/?page=schedule-plan')) ?>">План-график</a>
      <a class="<?= in_array($view, ['org_access', 'org_access_done'], true) ? 'active' : '' ?>" href="<?= h(url_for('/?page=org-access')) ?>">Для школ</a>
      <a href="https://irozk.ru" target="_blank" rel="noopener">Сайт института <?= icon('external', 14) ?></a>
    </nav>
    <div class="user-box">
      <a class="btn btn-ghost btn-sm" href="<?= h(url_for('/?page=login')) ?>"><?= icon('login', 16) ?> Вход</a>
      <a class="btn btn-primary btn-sm" href="<?= h(url_for('/?page=register')) ?>">Регистрация</a>
    </div>
  </div>
</header>
<main class="page">
  <div class="container">
    <?php require __DIR__ . '/../pages/' . $view . '.php'; ?>
  </div>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
</body>
</html>
