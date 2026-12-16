<?php
declare(strict_types=1);

const LOGIN_MAX_FAILS_PER_EMAIL = 5;
const LOGIN_MAX_FAILS_PER_IP = 30;
const LOGIN_LOCK_MINUTES = 15;

function request_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

/** Вызывается до session_start(). */
function security_boot(): void
{
    if (php_sapi_name() === 'cli') {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    $secure = request_is_https();
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    } else {
        session_set_cookie_params(0, '/; samesite=Lax', '', $secure, true);
    }
    if (!headers_sent()) {
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
    }
    ob_start('csrf_inject_forms');
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/** Добавляет токен во все POST-формы страницы, чтобы ни одна форма не осталась без защиты. */
function csrf_inject_forms(string $buffer): string
{
    if (stripos($buffer, '<form') === false) {
        return $buffer;
    }
    foreach (headers_list() as $h) {
        if (stripos($h, 'Content-Type:') === 0 && stripos($h, 'text/html') === false) {
            return $buffer;
        }
    }
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return $buffer;
    }
    $field = csrf_field();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && array_intersect_key($_GET, array_flip(list_state_keys()))) {
        $field .= '<input type="hidden" name="_return" value="' . htmlspecialchars('/?' . http_build_query($_GET), ENT_QUOTES, 'UTF-8') . '">';
    }
    return (string)preg_replace_callback('~<form\b[^>]*>~i', static function ($m) use ($field) {
        return preg_match('~\bmethod\s*=\s*["\']?post\b~i', $m[0]) ? $m[0] . $field : $m[0];
    }, $buffer);
}

function csrf_valid(): bool
{
    $sent = $_POST['_csrf'] ?? '';
    return is_string($sent) && $sent !== '' && !empty($_SESSION['_csrf']) && hash_equals((string)$_SESSION['_csrf'], $sent);
}

function redirect_back(string $fallback = '/'): void
{
    $ref = (string)($_SERVER['HTTP_REFERER'] ?? '');
    $parts = $ref !== '' ? parse_url($ref) : false;
    if ($parts && ($parts['host'] ?? '') === parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
        header('Location: ' . ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : ''));
        exit;
    }
    redirect($fallback);
}

/** Проверка POST-запроса: токен формы и превышение post_max_size. */
function csrf_guard(): void
{
    if (php_sapi_name() === 'cli' || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }
    if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash_set('danger', 'Файл слишком большой: сервер принимает не более ' . ini_get('post_max_size') . ' (параметр post_max_size в php.ini)');
        redirect_back();
    }
    if (!csrf_valid()) {
        flash_set('danger', 'Страница устарела или форма отправлена не с этого сайта. Обновите страницу и повторите действие.');
        redirect_back();
    }
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/** Сколько секунд осталось до разблокировки входа (0 — вход разрешён). */
function login_lock_seconds(PDO $pdo, string $email, string $ip): int
{
    $since = date('Y-m-d H:i:s', time() - LOGIN_LOCK_MINUTES * 60);
    $checks = [
        ['email', $email, LOGIN_MAX_FAILS_PER_EMAIL],
        ['ip', $ip, LOGIN_MAX_FAILS_PER_IP],
    ];
    $wait = 0;
    foreach ($checks as [$column, $value, $limit]) {
        if ($value === '') {
            continue;
        }
        $stmt = $pdo->prepare("SELECT created_at FROM login_attempts WHERE `{$column}` = ? AND success = 0 AND created_at >= ? ORDER BY created_at DESC LIMIT " . (int)$limit);
        $stmt->execute([$value, $since]);
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (count($rows) >= $limit) {
            $wait = max($wait, strtotime((string)end($rows)) + LOGIN_LOCK_MINUTES * 60 - time());
        }
    }
    return max(0, $wait);
}

function login_attempt_record(PDO $pdo, string $email, string $ip, bool $success): void
{
    if ($success) {
        $pdo->prepare('DELETE FROM login_attempts WHERE email = ? AND success = 0')->execute([$email]);
    }
    $pdo->prepare('INSERT INTO login_attempts (email, ip, success, created_at) VALUES (?, ?, ?, ?)')
        ->execute([mb_substr($email, 0, 190), $ip, $success ? 1 : 0, date('Y-m-d H:i:s')]);
    if (random_int(1, 50) === 1) {
        $pdo->prepare('DELETE FROM login_attempts WHERE created_at < ?')->execute([date('Y-m-d H:i:s', time() - 30 * 86400)]);
    }
}

function login_fail_count(PDO $pdo, string $email): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND success = 0 AND created_at >= ?');
    $stmt->execute([$email, date('Y-m-d H:i:s', time() - LOGIN_LOCK_MINUTES * 60)]);
    return (int)$stmt->fetchColumn();
}

function login_lock_clear(PDO $pdo, string $email): void
{
    $pdo->prepare('DELETE FROM login_attempts WHERE email = ? AND success = 0')->execute([mb_strtolower($email)]);
}

function locked_emails(PDO $pdo): array
{
    $stmt = $pdo->prepare('SELECT email, COUNT(*) AS n, MAX(created_at) AS last_at FROM login_attempts
        WHERE success = 0 AND created_at >= ? GROUP BY email HAVING n >= ?');
    $stmt->execute([date('Y-m-d H:i:s', time() - LOGIN_LOCK_MINUTES * 60), LOGIN_MAX_FAILS_PER_EMAIL]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[$row['email']] = $row;
    }
    return $out;
}

function audit_categories(): array
{
    return [
        'auth' => 'Вход и профиль',
        'user' => 'Пользователи',
        'dict' => 'Справочники',
        'signer' => 'Ректор и замещения',
        'application' => 'Заявки',
        'print' => 'Печать',
        'course' => 'Курсы и расписание',
        'program' => 'Программы и УТП',
        'template' => 'Шаблоны документов',
        'report' => 'Отчёты',
        'mail' => 'Почта',
    ];
}

function audit_action_labels(): array
{
    return [
        'auth.login' => 'Вход',
        'auth.login_failed' => 'Неудачный вход',
        'auth.login_blocked' => 'Вход заблокирован',
        'auth.logout' => 'Выход',
        'auth.register' => 'Регистрация',
        'auth.profile' => 'Изменён профиль',
        'auth.password' => 'Смена пароля',
        'user.create' => 'Создан пользователь',
        'user.update' => 'Изменён пользователь',
        'dict.update' => 'Изменён справочник',
        'signer.update' => 'Ректор и замещения',
        'user.delete' => 'Удалён пользователь',
        'user.unlock' => 'Снята блокировка входа',
        'application.create' => 'Подана заявка',
        'application.status' => 'Статус заявки',
        'application.verify' => 'Заявление проверено',
        'application.statement' => 'Изменено заявление',
        'application.contract' => 'Принят договор',
        'application.scan' => 'Сканы документов',
        'print.numbers' => 'Номера бланков',
        'print.mark' => 'Отмечена печать',
        'print.download' => 'Сформированы удостоверения',
        'print.issued' => 'Документ выдан',
        'print.numbering' => 'Настройки нумерации',
        'course.create' => 'Создан курс',
        'course.update' => 'Изменён курс',
        'course.group' => 'Группы',
        'course.schedule' => 'Расписание',
        'course.schedule_check' => 'Проверка расписания',
        'course.teacher' => 'Преподаватели курса',
        'program.create' => 'Создана программа',
        'program.update' => 'Изменена программа',
        'program.delete' => 'Удалена программа',
        'program.utp' => 'Темы и УТП',
        'template.upload' => 'Загружен шаблон',
        'template.reset' => 'Возвращён стандартный шаблон',
        'template.background' => 'Фон документа',
        'template.variant' => 'Варианты шаблона',
        'report.download' => 'Сформирован отчёт',
        'report.stats' => 'Выгрузка статистики',
        'report.state_task' => 'Выгрузка выполнения госзадания',
        'report.state_task_plan' => 'План госзадания',
        'report.schedule_plan' => 'План-график курсов',
        'report.registry' => 'Выгрузка реестра документов',
        'report.frdo' => 'Выгрузка в ФИС ФРДО',
        'print.frdo_settings' => 'Настройки выгрузки ФРДО',
        'auth.password_reset' => 'Восстановление пароля',
        'mail.settings' => 'Настройки писем',
        'mail.test' => 'Тестовое письмо',
        'org.access' => 'Доступ ответственных от ОО',
        'org.request' => 'Заявка на доступ от ОО',
        'org.view' => 'Просмотр обучения сотрудников ОО',
        'org.export' => 'Выгрузка обучения сотрудников ОО',
    ];
}

/** Записывает действие в журнал. Ошибка записи не должна ломать само действие. */
function audit(PDO $pdo, ?array $user, string $action, string $summary, ?string $courseId = null, ?string $entityId = null): void
{
    try {
        $pdo->prepare('INSERT INTO audit_log (created_at, user_id, user_name, user_role, action, summary, course_id, entity_id, ip)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')->execute([
            date('Y-m-d H:i:s'),
            $user['id'] ?? null,
            $user ? mb_substr((string)$user['full_name'], 0, 255) : null,
            $user['role'] ?? null,
            $action,
            mb_substr($summary, 0, 2000),
            $courseId ?: null,
            $entityId ?: null,
            client_ip(),
        ]);
    } catch (Throwable $e) {
        error_log('audit: ' . $e->getMessage());
    }
}

/** «Поле: было → стало; …» для изменившихся полей. */
function audit_diff(array $old, array $new, array $labels): string
{
    $parts = [];
    foreach ($labels as $key => $label) {
        $a = trim((string)($old[$key] ?? ''));
        $b = trim((string)($new[$key] ?? ''));
        if ($a !== $b) {
            $parts[] = $label . ': ' . ($a === '' ? '—' : $a) . ' → ' . ($b === '' ? '—' : $b);
        }
    }
    return implode('; ', $parts);
}

function audit_user_name(PDO $pdo, ?string $userId): string
{
    if (!$userId) {
        return '';
    }
    $stmt = $pdo->prepare('SELECT full_name FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    return (string)$stmt->fetchColumn();
}

/** Слушатель и курс заявки для подписи в журнале. */
function audit_application(PDO $pdo, string $appId): array
{
    $stmt = $pdo->prepare('SELECT a.*, u.full_name, c.code AS course_code FROM applications a
        JOIN users u ON u.id = a.user_id JOIN courses c ON c.id = a.course_id WHERE a.id = ?');
    $stmt->execute([$appId]);
    return $stmt->fetch() ?: [];
}

function course_code_of(PDO $pdo, string $courseId): string
{
    $stmt = $pdo->prepare('SELECT code FROM courses WHERE id = ?');
    $stmt->execute([$courseId]);
    return (string)$stmt->fetchColumn();
}

function audit_filters_from_request(): array
{
    $date = static function (string $key): string {
        $v = (string)($_GET[$key] ?? '');
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
    };
    $category = (string)($_GET['category'] ?? '');
    return [
        'q' => trim((string)($_GET['q'] ?? '')),
        'category' => isset(audit_categories()[$category]) ? $category : '',
        'user_id' => (string)($_GET['user_id'] ?? ''),
        'course_id' => (string)($_GET['course_id'] ?? ''),
        'from' => $date('from'),
        'to' => $date('to'),
        'p' => max(1, (int)($_GET['p'] ?? 1)),
    ];
}

/** @return array{0: array, 1: int} записи страницы и общее число */
function audit_search(PDO $pdo, array $f, int $perPage): array
{
    $where = [];
    $args = [];
    if ($f['q'] !== '') {
        $where[] = '(a.summary LIKE ? OR a.user_name LIKE ? OR a.ip LIKE ?)';
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $f['q']) . '%';
        array_push($args, $like, $like, $like);
    }
    if ($f['category'] !== '') {
        $where[] = 'a.action LIKE ?';
        $args[] = $f['category'] . '.%';
    }
    if ($f['user_id'] !== '') {
        $where[] = '(a.user_id = ? OR a.entity_id = ?)';
        array_push($args, $f['user_id'], $f['user_id']);
    }
    if ($f['course_id'] !== '') {
        $where[] = 'a.course_id = ?';
        $args[] = $f['course_id'];
    }
    if ($f['from'] !== '') {
        $where[] = 'a.created_at >= ?';
        $args[] = $f['from'] . ' 00:00:00';
    }
    if ($f['to'] !== '') {
        $where[] = 'a.created_at <= ?';
        $args[] = $f['to'] . ' 23:59:59';
    }
    $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $count = $pdo->prepare('SELECT COUNT(*) FROM audit_log a' . $sqlWhere);
    $count->execute($args);
    $total = (int)$count->fetchColumn();
    $offset = ($f['p'] - 1) * $perPage;
    $stmt = $pdo->prepare('SELECT a.*, c.code AS course_code FROM audit_log a LEFT JOIN courses c ON c.id = a.course_id'
        . $sqlWhere
        . ' ORDER BY a.id DESC LIMIT ' . (int)$perPage . ' OFFSET ' . (int)$offset);
    $stmt->execute($args);
    return [$stmt->fetchAll(), $total];
}
