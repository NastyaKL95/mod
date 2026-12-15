<?php
declare(strict_types=1);

/**
 * Роли пользователя.
 * Общесистемные (таблица user_roles): администратор, управляющий курсами, ответственный за печать.
 * Роли на курсе вытекают из данных: руководитель курса (courses.manager_id),
 * преподаватель (course_teachers или занятия в расписании), слушатель (заявка на курс).
 */

function system_roles(): array
{
    return [
        'admin' => 'Администратор',
        'supervisor' => 'Управляющий курсами',
        'printer' => 'Ответственный за печать удостоверений',
    ];
}

function system_role_hint(string $role): string
{
    $hints = [
        'admin' => 'пользователи, шаблоны, почта, журнал действий и всё, что может управляющий',
        'supervisor' => 'все курсы института, назначение руководителей и преподавателей',
        'printer' => 'печать и выдача удостоверений и дипломов по всем курсам, реестр, ФРДО',
    ];
    return $hints[$role] ?? '';
}

function course_roles(): array
{
    return [
        'manager' => 'Руководитель курса',
        'teacher' => 'Преподаватель',
        'listener' => 'Слушатель',
    ];
}

function user_system_roles(PDO $pdo, string $userId): array
{
    $stmt = $pdo->prepare('SELECT role FROM user_roles WHERE user_id = ?');
    $stmt->execute([$userId]);
    $roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
    return array_values(array_intersect(array_keys(system_roles()), $roles));
}

function set_user_system_roles(PDO $pdo, string $userId, array $roles): void
{
    $roles = array_values(array_intersect(array_keys(system_roles()), $roles));
    $pdo->prepare('DELETE FROM user_roles WHERE user_id = ?')->execute([$userId]);
    $insert = $pdo->prepare('INSERT INTO user_roles (user_id, role) VALUES (?, ?)');
    foreach ($roles as $role) {
        $insert->execute([$userId, $role]);
    }
    $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$roles[0] ?? 'listener', $userId]);
}

/** Счётчики ролей на курсах: сколько курсов ведёт, на скольких преподаёт, сколько заявок подал. */
function user_course_counts(PDO $pdo, string $userId): array
{
    $stmt = $pdo->prepare('SELECT
        (SELECT COUNT(*) FROM courses WHERE manager_id = ?) AS manages,
        (SELECT COUNT(*) FROM (SELECT course_id FROM course_teachers WHERE teacher_id = ?
            UNION SELECT course_id FROM schedule_items WHERE teacher_id = ?) t) AS teaches,
        (SELECT COUNT(*) FROM applications WHERE user_id = ?) AS learns,
        (SELECT COUNT(*) FROM org_reps WHERE user_id = ?) AS org_reps');
    $stmt->execute([$userId, $userId, $userId, $userId, $userId]);
    $row = $stmt->fetch() ?: [];
    return [
        'manages' => (int)($row['manages'] ?? 0),
        'teaches' => (int)($row['teaches'] ?? 0),
        'learns' => (int)($row['learns'] ?? 0),
        'org_reps' => (int)($row['org_reps'] ?? 0),
    ];
}

function has_role(?array $user, string $role): bool
{
    return $user !== null && in_array($role, $user['roles'] ?? [], true);
}

/** Рабочие места пользователя: от них зависят рабочий стол и меню. */
function workspace_labels(): array
{
    return [
        'manage' => 'Руководство курсами',
        'print' => 'Печать удостоверений',
        'org' => 'Моя организация',
        'teach' => 'Преподавание',
        'learn' => 'Обучение',
    ];
}

function user_workspaces(array $user): array
{
    $ws = [];
    if (has_role($user, 'admin') || has_role($user, 'supervisor') || (int)($user['manages'] ?? 0) > 0) {
        $ws[] = 'manage';
    }
    if (has_role($user, 'printer')) {
        $ws[] = 'print';
    }
    if ((int)($user['org_reps'] ?? 0) > 0) {
        $ws[] = 'org';
    }
    if ((int)($user['teaches'] ?? 0) > 0) {
        $ws[] = 'teach';
    }
    if ((int)($user['learns'] ?? 0) > 0 || !$ws || $ws === ['org']) {
        $ws[] = 'learn';
    }
    return $ws;
}

/** Роль, под которой пользователь сейчас работает: для подписи в шапке и журнала действий. */
function workspace_role(array $user, string $ws): string
{
    switch ($ws) {
        case 'manage':
            return has_role($user, 'admin') ? 'admin' : (has_role($user, 'supervisor') ? 'supervisor' : 'manager');
        case 'print':
            return 'printer';
        case 'teach':
            return 'teacher';
        case 'org':
            return 'org_rep';
        default:
            return 'listener';
    }
}

function workspace_hint(array $user, string $ws): string
{
    switch ($ws) {
        case 'manage':
            return can_oversee($user) ? 'все курсы института' . ((int)$user['manages'] ? ', из них ваших: ' . (int)$user['manages'] : '') : 'ваших курсов: ' . (int)$user['manages'];
        case 'print':
            return 'удостоверения и дипломы всех курсов';
        case 'teach':
            return 'курсов: ' . (int)$user['teaches'];
        case 'org':
            return 'обучение сотрудников' . ((int)$user['org_reps'] > 1 ? ', организаций: ' . (int)$user['org_reps'] : '');
        default:
            return (int)$user['learns'] ? 'заявок: ' . (int)$user['learns'] : 'запись на курсы';
    }
}

function workspace_label(array $user, string $ws): string
{
    return $ws === 'manage' ? role_label(workspace_role($user, $ws)) : (workspace_labels()[$ws] ?? $ws);
}

function attach_user_roles(PDO $pdo, array $user): array
{
    $user['roles'] = user_system_roles($pdo, (string)$user['id']);
    $user = array_merge($user, user_course_counts($pdo, (string)$user['id']));
    $user['workspaces'] = user_workspaces($user);
    $ws = (string)($_SESSION['ws'] ?? '');
    $user['ws'] = in_array($ws, $user['workspaces'], true) ? $ws : $user['workspaces'][0];
    $user['role'] = workspace_role($user, $user['ws']);
    return $user;
}

/** Все роли пользователя для показа: общесистемные и на курсах. */
function user_role_badges(array $u): array
{
    $out = [];
    $tones = ['admin' => 'danger', 'supervisor' => 'warn', 'printer' => 'info', 'manager' => 'ok', 'teacher' => 'violet', 'listener' => 'brand', 'org_rep' => 'info'];
    foreach ($u['roles'] ?? [] as $r) {
        $out[] = [$tones[$r], role_label($r)];
    }
    if ((int)($u['managed_count'] ?? $u['manages'] ?? 0)) {
        $out[] = [$tones['manager'], 'Руководитель курсов · ' . (int)($u['managed_count'] ?? $u['manages'])];
    }
    if ((int)($u['teaching_count'] ?? $u['teaches'] ?? 0)) {
        $out[] = [$tones['teacher'], 'Преподаватель · ' . (int)($u['teaching_count'] ?? $u['teaches'])];
    }
    if ((int)($u['org_reps'] ?? 0)) {
        $out[] = [$tones['org_rep'], role_label('org_rep') . ((int)$u['org_reps'] > 1 ? ' · ' . (int)$u['org_reps'] : '')];
    }
    if ((int)($u['apps_count'] ?? $u['learns'] ?? 0)) {
        $out[] = [$tones['listener'], 'Слушатель · ' . (int)($u['apps_count'] ?? $u['learns'])];
    }
    return $out;
}

/** Роли пользователя по каждому курсу, где он руководитель, преподаватель или слушатель. */
function user_course_roles(PDO $pdo, string $userId): array
{
    $stmt = $pdo->prepare("SELECT c.id, c.code, c.status, c.start_date, p.title AS program_title,
            c.manager_id = ? AS is_manager,
            EXISTS(SELECT 1 FROM course_teachers ct WHERE ct.course_id = c.id AND ct.teacher_id = ?)
              OR EXISTS(SELECT 1 FROM schedule_items s WHERE s.course_id = c.id AND s.teacher_id = ?) AS is_teacher,
            (SELECT a.status FROM applications a WHERE a.course_id = c.id AND a.user_id = ? LIMIT 1) AS app_status,
            (SELECT a.id FROM applications a WHERE a.course_id = c.id AND a.user_id = ? LIMIT 1) AS app_id
        FROM courses c JOIN programs p ON p.id = c.program_id
        WHERE c.manager_id = ?
           OR EXISTS(SELECT 1 FROM course_teachers ct WHERE ct.course_id = c.id AND ct.teacher_id = ?)
           OR EXISTS(SELECT 1 FROM schedule_items s WHERE s.course_id = c.id AND s.teacher_id = ?)
           OR EXISTS(SELECT 1 FROM applications a WHERE a.course_id = c.id AND a.user_id = ?)
        ORDER BY c.start_date DESC, c.code");
    $stmt->execute(array_fill(0, 9, $userId));
    return $stmt->fetchAll();
}

/** Сотрудники для выбора руководителя и преподавателя: с общесистемной ролью или уже ведущие курсы. */
function staff_users(PDO $pdo): array
{
    return $pdo->query("SELECT u.id, u.full_name, u.email,
            (SELECT COUNT(*) FROM courses c WHERE c.manager_id = u.id) AS managed_count,
            (SELECT COUNT(DISTINCT ct.course_id) FROM course_teachers ct WHERE ct.teacher_id = u.id) AS teaching_count
        FROM users u
        WHERE EXISTS(SELECT 1 FROM user_roles r WHERE r.user_id = u.id AND r.role IN ('admin','supervisor'))
           OR EXISTS(SELECT 1 FROM courses c WHERE c.manager_id = u.id)
           OR EXISTS(SELECT 1 FROM course_teachers ct WHERE ct.teacher_id = u.id)
           OR EXISTS(SELECT 1 FROM schedule_items s WHERE s.teacher_id = u.id)
        ORDER BY u.full_name")->fetchAll();
}

function find_user_by_email(PDO $pdo, string $email): ?array
{
    $stmt = $pdo->prepare('SELECT id, full_name, email FROM users WHERE email = ?');
    $stmt->execute([mb_strtolower(trim($email))]);
    return $stmt->fetch() ?: null;
}

/** Выбранный в форме пользователь: из списка или по email (если человека ещё нет в списке сотрудников). */
function picked_user_id(PDO $pdo, string $selectName, string $emailName): array
{
    $email = trim((string)post($emailName));
    if ($email !== '') {
        $found = find_user_by_email($pdo, $email);
        return $found ? [(string)$found['id'], ''] : ['', 'Пользователь с email ' . $email . ' не найден. Сначала он должен зарегистрироваться или администратор должен создать учётную запись.'];
    }
    $id = (string)post($selectName);
    if ($id === '') {
        return ['', ''];
    }
    $stmt = $pdo->prepare('SELECT id FROM users WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetchColumn() ? [$id, ''] : ['', 'Пользователь не найден'];
}
