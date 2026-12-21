<?php
/**
 * Тестовые данные для знакомства с кабинетом и проверки.
 *
 *   php seed.php                демо-набор в пустую базу
 *   php seed.php --reset        очистить базу и загрузить демо-набор
 *   php seed.php --reset --big  то же плюс большой объём (1500 слушателей, 240 курсов, тысячи заявок)
 *   php seed.php --big=5000     свой объём слушателей
 *
 * Из браузера скрипт открывается только с компьютера, где установлен сайт.
 * На рабочем сервере с настоящими данными его не запускайте: очистка удаляет всё.
 */
declare(strict_types=1);

$config = require __DIR__ . '/config/config.php';
if (is_file(__DIR__ . '/config/config.local.php')) {
    $config = array_replace_recursive($config, require __DIR__ . '/config/config.local.php');
}
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/helpers.php';
require_once __DIR__ . '/lib/migrate.php';
require_once __DIR__ . '/lib/seed.php';
require_once __DIR__ . '/lib/sessions.php';

const SEED_BULK_DEFAULT = 1500;

function seed_execute(array $config, bool $reset, int $bulk): array
{
    @set_time_limit(600);
    $pdo = install_database($config['db']);
    if ($reset) {
        seed_reset($pdo);
    }
    $started = microtime(true);
    $stats = seed_run($pdo, $bulk);
    $lines = ['Демо-набор загружен: учётные записи *@iro.demo, пароль demo1234 (admin@iro.demo — администратор).'];
    if ($stats) {
        $lines[] = sprintf('Большой объём: пользователей %d, программ %d, курсов %d, заявок %d.', $stats['users'], $stats['programs'], $stats['courses'], $stats['applications']);
    }
    $lines[] = sprintf('Заняло %.1f с.', microtime(true) - $started);
    return $lines;
}

if (PHP_SAPI === 'cli') {
    $args = array_slice($argv, 1);
    $reset = in_array('--reset', $args, true);
    $bulk = 0;
    foreach ($args as $arg) {
        if ($arg === '--big') {
            $bulk = SEED_BULK_DEFAULT;
        } elseif (preg_match('/^--big=(\d+)$/', $arg, $m)) {
            $bulk = max(1, (int)$m[1]);
        } elseif (!in_array($arg, ['--reset'], true)) {
            fwrite(STDERR, "Неизвестный параметр {$arg}. Допустимо: --reset, --big, --big=N\n");
            exit(2);
        }
    }
    try {
        foreach (seed_execute($config, $reset, $bulk) as $line) {
            echo $line, PHP_EOL;
        }
        exit(0);
    } catch (Throwable $e) {
        fwrite(STDERR, 'Ошибка: ' . $e->getMessage() . ($reset ? '' : ' Параметр: --reset') . PHP_EOL);
        exit(1);
    }
}

$remote = (string)($_SERVER['REMOTE_ADDR'] ?? '');
if (!in_array($remote, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Тестовые данные загружаются только с компьютера, где установлен сайт, или командой php seed.php.\n";
    exit;
}

session_name('iro_install');
session_start();
if (empty($_SESSION['install_token'])) {
    $_SESSION['install_token'] = bin2hex(random_bytes(16));
}
$messages = [];
$error = null;
$hasUsers = null;
try {
    $probe = install_database($config['db']);
    $hasUsers = (int)$probe->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        if (!hash_equals($_SESSION['install_token'], (string)($_POST['token'] ?? ''))) {
            throw new RuntimeException('Форма устарела, отправьте её ещё раз');
        }
        $reset = !empty($_POST['reset']);
        if ($hasUsers && !$reset) {
            throw new RuntimeException('В базе уже есть пользователи. Чтобы загрузить тестовые данные, отметьте «Очистить базу».');
        }
        if ($reset && trim((string)($_POST['confirm'] ?? '')) !== 'ОЧИСТИТЬ') {
            throw new RuntimeException('Для очистки базы впишите слово ОЧИСТИТЬ');
        }
        $messages = seed_execute($config, $reset, ($_POST['size'] ?? '') === 'big' ? SEED_BULK_DEFAULT : 0);
        $hasUsers = true;
    }
} catch (Throwable $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Тестовые данные</title>
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="landing-hero">
  <div class="panel" style="max-width:720px;margin:3rem auto;padding:2rem">
    <h1 class="display">Тестовые данные</h1>
    <?php if ($error): ?><p class="badge danger">Ошибка: <?= h($error) ?></p><?php endif; ?>
    <?php foreach ($messages as $m): ?><p class="badge ok"><?= h($m) ?></p><?php endforeach; ?>
    <?php if ($messages): ?>
      <p><a class="btn btn-primary" href="index.php">Открыть сайт</a></p>
    <?php else: ?>
      <p class="muted">Демо-набор: программы, курсы в разных статусах, слушатели с заявлениями, расписание, выданные удостоверения и учётные записи всех ролей (пароль <code>demo1234</code>).
        Большой объём добавляет <?= SEED_BULK_DEFAULT ?> слушателей, 240 курсов за несколько лет и тысячи заявок — чтобы проверить длинные списки.</p>
      <form method="post" action="seed.php">
        <input type="hidden" name="token" value="<?= h($_SESSION['install_token']) ?>">
        <div class="field"><label class="check"><input type="radio" name="size" value="demo" checked> Только демо-набор</label>
          <label class="check"><input type="radio" name="size" value="big"> Демо-набор и большой объём</label></div>
        <div class="field">
          <label class="check"><input type="checkbox" name="reset" value="1" <?= $hasUsers ? 'checked' : '' ?>> Очистить базу перед загрузкой — все текущие данные будут удалены</label>
          <input name="confirm" placeholder="впишите ОЧИСТИТЬ" autocomplete="off" style="max-width:240px;margin-top:.4rem">
          <?php if ($hasUsers): ?><span class="hint">В базе уже есть пользователи: без очистки загрузка невозможна.</span><?php endif; ?>
        </div>
        <button class="btn btn-primary" type="submit">Загрузить</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
