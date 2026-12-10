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
    return $user ?: null;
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
