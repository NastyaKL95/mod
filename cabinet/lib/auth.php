<?php
declare(strict_types=1);

function current_user(PDO $pdo): ?array
{
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    return $user ? attach_user_roles($pdo, $user) : null;
}

function require_login(PDO $pdo): array
{
    $user = current_user($pdo);
    if (!$user) {
        redirect('/?page=login');
    }
    return $user;
}

function login_user(string $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool)$p['secure'], (bool)$p['httponly']);
    }
    session_destroy();
}

function verify_password(string $password, string $hash): bool
{
    return password_verify($password, $hash);
}

function hash_password(string $password): string
{
    return password_hash($password, PASSWORD_DEFAULT);
}

function demo_accounts(): array
{
    return [
        ['email' => 'manager@iro.demo', 'password' => 'demo1234', 'role' => 'manager', 'full_name' => 'Москвина Светлана Валерьевна'],
        ['email' => 'listener@iro.demo', 'password' => 'demo1234', 'role' => 'listener', 'full_name' => 'Иванова Мария Петровна'],
        ['email' => 'teacher@iro.demo', 'password' => 'demo1234', 'role' => 'teacher', 'full_name' => 'Петров Алексей Николаевич'],
        ['email' => 'printer@iro.demo', 'password' => 'demo1234', 'role' => 'printer', 'full_name' => 'Сидорова Елена Викторовна'],
        ['email' => 'head@iro.demo', 'password' => 'demo1234', 'role' => 'supervisor', 'full_name' => 'Карпова Ольга Ивановна'],
        ['email' => 'admin@iro.demo', 'password' => 'demo1234', 'role' => 'admin', 'full_name' => 'Белов Игорь Сергеевич'],
        ['email' => 'manager2@iro.demo', 'password' => 'demo1234', 'role' => 'manager', 'full_name' => 'Лазарева Татьяна Юрьевна', 'key' => 'manager2'],
    ];
}

const PASSWORD_RESET_TTL_MINUTES = 60;

/** Создаёт ссылку восстановления пароля. Возвращает токен или null, если превышен лимит запросов. */
function password_reset_create(PDO $pdo, array $user, string $ip): ?string
{
    $since = date('Y-m-d H:i:s', time() - 3600);
    $byUser = $pdo->prepare('SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at > ?');
    $byUser->execute([$user['id'], $since]);
    $byIp = $pdo->prepare('SELECT COUNT(*) FROM password_resets WHERE ip = ? AND created_at > ?');
    $byIp->execute([$ip, $since]);
    if ((int)$byUser->fetchColumn() >= 3 || (int)$byIp->fetchColumn() >= 10) {
        return null;
    }
    $token = bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO password_resets (token_hash, user_id, created_at, expires_at, ip) VALUES (?, ?, ?, ?, ?)')
        ->execute([hash('sha256', $token), $user['id'], date('Y-m-d H:i:s'), date('Y-m-d H:i:s', time() + PASSWORD_RESET_TTL_MINUTES * 60), $ip]);
    return $token;
}

/** Пользователь по действующему (не использованному и не просроченному) токену. */
function password_reset_user(PDO $pdo, string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT u.* FROM password_resets r JOIN users u ON u.id = r.user_id
        WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > ?');
    $stmt->execute([hash('sha256', $token), date('Y-m-d H:i:s')]);
    return $stmt->fetch() ?: null;
}

function password_reset_complete(PDO $pdo, array $user, string $password): void
{
    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([hash_password($password), $user['id']]);
    $pdo->prepare('UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL')->execute([date('Y-m-d H:i:s'), $user['id']]);
    login_lock_clear($pdo, (string)$user['email']);
}
