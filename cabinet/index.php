<?php
/**
 * Точка входа для OpenServer / Apache.
 * Next.js сам по себе не открывается как папка — нужен Node.js на порту 3000.
 */
declare(strict_types=1);

$port = 3000;
$host = '127.0.0.1';
$nextUrl = "http://{$host}:{$port}/";

$fp = @fsockopen($host, $port, $errno, $errstr, 0.4);
$isUp = is_resource($fp);
if ($isUp) {
    fclose($fp);
    header('Location: ' . $nextUrl, true, 302);
    exit;
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Запуск кабинета — OpenServer</title>
  <style>
    :root { color-scheme: light; }
    body {
      margin: 0;
      font-family: "Segoe UI", Tahoma, sans-serif;
      background: linear-gradient(160deg, #eef4ff, #f8fafc 45%, #ecfeff);
      color: #0f172a;
      min-height: 100vh;
      display: grid;
      place-items: center;
      padding: 24px;
    }
    .card {
      width: min(640px, 100%);
      background: #fff;
      border: 1px solid #e2e8f0;
      border-radius: 18px;
      box-shadow: 0 16px 40px rgba(15, 23, 42, .08);
      padding: 28px;
    }
    h1 { margin: 0 0 8px; font-size: 1.6rem; }
    p { color: #475569; line-height: 1.5; }
    code, pre {
      background: #f1f5f9;
      border-radius: 10px;
      font-family: Consolas, monospace;
    }
    code { padding: 2px 6px; }
    pre { padding: 14px; overflow: auto; }
    .ok { color: #047857; font-weight: 700; }
    .bad { color: #b91c1c; font-weight: 700; }
    a.btn {
      display: inline-block;
      margin-top: 12px;
      background: #1d4ed8;
      color: #fff;
      text-decoration: none;
      padding: 10px 16px;
      border-radius: 12px;
      font-weight: 700;
    }
    ol { padding-left: 1.2rem; color: #334155; }
    li { margin: 6px 0; }
  </style>
</head>
<body>
  <div class="card">
    <h1>Кабинет комплектования</h1>
    <p>
      Сейчас Node.js-сервер Next.js
      <span class="bad">не запущен</span>
      на <code><?= htmlspecialchars($nextUrl, ENT_QUOTES, 'UTF-8') ?></code>.
      Поэтому OpenServer показывает папку проекта, а не сайт.
    </p>

    <h2 style="font-size:1.1rem;margin:1.2rem 0 .4rem">Как запустить на OpenServer</h2>
    <ol>
      <li>Установите <strong>Node.js LTS</strong> (https://nodejs.org/) и перезапустите терминал.</li>
      <li>В папке <code>cabinet</code> выполните один раз: <code>npm install</code></li>
      <li>Запустите сайт двойным кликом по <code>start.bat</code>
          или командой <code>npm run dev</code></li>
      <li>Откройте <a href="<?= htmlspecialchars($nextUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nextUrl, ENT_QUOTES, 'UTF-8') ?></a>
          — или обновите эту страницу: если сервер уже поднят, вас перенаправит автоматически.</li>
    </ol>

    <pre>cd cabinet
npm install
npm run dev</pre>

    <p>
      Демо-вход: <code>manager@iro.demo</code> / <code>demo1234</code>
    </p>
    <a class="btn" href="<?= htmlspecialchars($nextUrl, ENT_QUOTES, 'UTF-8') ?>">Проверить http://127.0.0.1:3000</a>
  </div>
  <script>
    // Автопроверка каждые 2 секунды
    setInterval(async () => {
      try {
        await fetch(<?= json_encode($nextUrl) ?>, { mode: 'no-cors' });
        location.href = <?= json_encode($nextUrl) ?>;
      } catch (_) {}
    }, 2000);
  </script>
</body>
</html>
