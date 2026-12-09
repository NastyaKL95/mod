<?php /** @var string $view */ /** @var array|null $flash */ ?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title ?? 'Вход') ?> · ИРО</title>
  <link rel="stylesheet" href="<?= h(url_for('/assets/css/app.css')) ?>">
</head>
<body>
<?php require __DIR__ . '/../pages/' . $view . '.php'; ?>
</body>
</html>
