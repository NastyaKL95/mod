<?php
declare(strict_types=1);

$remote = (string)($_SERVER['REMOTE_ADDR'] ?? '');
if (php_sapi_name() !== 'cli' && !in_array($remote, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Установка и обновление схемы открываются только с компьютера, где установлен сайт.\n";
    exit;
}

$config = require __DIR__ . '/config/config.php';
if (is_file(__DIR__ . "/config/config.local.php")) {
    $config = array_replace_recursive($config, require __DIR__ . "/config/config.local.php");
}
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/helpers.php';
require_once __DIR__ . '/lib/migrate.php';
require_once __DIR__ . '/lib/seed.php';
require_once __DIR__ . '/lib/sessions.php';

session_name('iro_install');
session_start();
$messages = [];
$error = null;
$needAdmin = false;
$formError = null;
$form = ['full_name' => '', 'email' => '', 'district' => ''];

$missing = array_values(array_filter(['pdo_mysql', 'mbstring', 'zip', 'dom'], static function ($ext) {
    return !extension_loaded($ext);
}));

try {
    if (version_compare(PHP_VERSION, '7.1.0', '<')) {
        throw new RuntimeException('Нужен PHP 7.1 или новее, сейчас ' . PHP_VERSION . '. Выберите другую версию PHP в настройках OpenServer.');
    }
    if ($missing) {
        throw new RuntimeException('Включите расширения PHP: ' . implode(', ', $missing));
    }
    $pdo = install_database($config['db']);
    $messages[] = 'PHP ' . PHP_VERSION . ', MySQL ' . $pdo->query('SELECT VERSION()')->fetchColumn() . ' — ок.';
    $messages[] = 'Таблицы созданы, схема версии ' . SCHEMA_VERSION . '.';
    $needAdmin = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0;
    if ($needAdmin && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $form = [
            'full_name' => trim((string)($_POST['full_name'] ?? '')),
            'email' => mb_strtolower(trim((string)($_POST['email'] ?? ''))),
            'district' => trim((string)($_POST['district'] ?? '')),
        ];
        $password = (string)($_POST['password'] ?? '');
        if (!hash_equals((string)($_SESSION['install_token'] ?? ''), (string)($_POST['token'] ?? ''))) {
            $formError = 'Форма устарела, отправьте её ещё раз';
        } elseif ($form['full_name'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $formError = 'Укажите ФИО и корректный email';
        } elseif (mb_strlen($password) < 8) {
            $formError = 'Пароль администратора — не короче 8 символов';
        } elseif (!dict_has($pdo, 'districts', $form['district'])) {
            $formError = 'Выберите район из списка';
        } else {
            $adminId = new_id('usr_');
            $pdo->prepare("INSERT INTO users (id,email,password_hash,full_name,role,email_verified,district) VALUES (?,?,?,?,'admin',1,?)")
                ->execute([$adminId, $form['email'], hash_password($password), $form['full_name'], $form['district']]);
            $pdo->prepare("INSERT INTO user_roles (user_id, role) VALUES (?, 'admin')")->execute([$adminId]);
            $needAdmin = false;
            $messages[] = 'Администратор ' . $form['email'] . ' создан. Войдите под ним и заведите сотрудников в разделе «Администрирование».';
        }
    } elseif (!$needAdmin) {
        $messages[] = demo_data_loaded($pdo) ? 'В базе тестовые данные, установка их не меняла.' : 'Пользователи уже есть, данные не изменялись.';
    }
    if (!$needAdmin) {
        $messages[] = 'Готово. Откройте главную страницу.';
    }
} catch (Throwable $e) {
    $error = $e->getMessage();
}
if (empty($_SESSION['install_token'])) {
    $_SESSION['install_token'] = bin2hex(random_bytes(16));
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Установка кабинета</title>
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="landing-hero">
  <div class="panel" style="max-width:720px;margin:3rem auto;padding:2rem">
    <h1 class="display">Установка PHP-кабинета</h1>
    <?php if ($error): ?>
      <p class="badge danger">Ошибка: <?= h($error) ?></p>
      <p>Проверьте MySQL в OpenServer и настройки в <code>config/config.php</code>.</p>
    <?php else: ?>
      <?php foreach ($messages as $m): ?>
        <p class="badge ok"><?= h($m) ?></p>
      <?php endforeach; ?>
      <?php if ($needAdmin): ?>
        <h2 style="margin-top:1.5rem">Администратор кабинета</h2>
        <p class="muted">База пустая. Создайте первого администратора — остальных сотрудников он заведёт сам.</p>
        <?php if ($formError): ?><p class="badge danger"><?= h($formError) ?></p><?php endif; ?>
        <form method="post" action="install.php">
          <input type="hidden" name="token" value="<?= h($_SESSION['install_token']) ?>">
          <div class="field"><label for="i-name">ФИО</label><input id="i-name" name="full_name" value="<?= h($form['full_name']) ?>" required></div>
          <div class="field"><label for="i-email">Email (логин)</label><input id="i-email" type="email" name="email" value="<?= h($form['email']) ?>" required></div>
          <div class="field"><label for="i-pass">Пароль</label><input id="i-pass" type="password" name="password" minlength="8" required autocomplete="new-password"></div>
          <div class="field"><label>Район</label><?= dict_select($pdo, 'districts', 'district', $form['district'], true, '— выберите район —') ?></div>
          <button class="btn btn-primary" type="submit">Создать администратора</button>
        </form>
        <p class="note-box" style="margin-top:1.2rem">Нужна база с тестовыми данными для знакомства или проверки? Вместо администратора загрузите их скриптом
          <a class="link" href="seed.php">seed.php</a> (только с этого компьютера) или командой <code>php seed.php</code>.</p>
      <?php else: ?>
        <p><a class="btn btn-primary" href="index.php">Открыть сайт</a></p>
        <?php if (isset($pdo) && demo_data_loaded($pdo)): ?>
          <p>Тестовые учётные записи (пароль <code>demo1234</code>): администратор <code>admin@iro.demo</code>, управляющий курсами <code>head@iro.demo</code>, руководитель <code>manager@iro.demo</code></p>
        <?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</body>
</html>
