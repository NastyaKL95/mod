<?php
declare(strict_types=1);

function list_programs(PDO $pdo): array
{
    return $pdo->query('SELECT p.*,
        (SELECT COUNT(*) FROM program_topics t WHERE t.program_id = p.id) AS topics_count,
        (SELECT COUNT(*) FROM utps u WHERE u.program_id = p.id) AS utps_count
        FROM programs p ORDER BY p.title')->fetchAll();
}

function get_program(PDO $pdo, string $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM programs WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function program_name(array $program): string
{
    return (string)(($program['short_title'] ?? '') ?: $program['title']);
}

function program_kind_label(string $kind): string
{
    return $kind === 'ПП' ? 'профессиональная переподготовка' : 'повышение квалификации';
}

function list_topics(PDO $pdo, string $programId): array
{
    $stmt = $pdo->prepare('SELECT t.*, (SELECT COUNT(*) FROM utp_items i WHERE i.topic_id = t.id) AS used
        FROM program_topics t WHERE t.program_id = ? ORDER BY t.title');
    $stmt->execute([$programId]);
    return $stmt->fetchAll();
}

function utp_hours_sql(): string
{
    return '(SELECT COALESCE(SUM(i.lecture + i.practice + i.self_work), 0)
        FROM utp_items i JOIN utp_modules m ON m.id = i.module_id WHERE m.utp_id = u.id)';
}

function list_utps(PDO $pdo, string $programId): array
{
    $stmt = $pdo->prepare('SELECT u.*, ' . utp_hours_sql() . ' AS total_hours,
        (SELECT COUNT(*) FROM utp_modules m WHERE m.utp_id = u.id) AS modules_count,
        (SELECT COUNT(*) FROM courses c WHERE c.utp_id = u.id) AS courses_count
        FROM utps u WHERE u.program_id = ? ORDER BY u.title');
    $stmt->execute([$programId]);
    return $stmt->fetchAll();
}

function all_utps(PDO $pdo): array
{
    return $pdo->query('SELECT u.id, u.program_id, u.title, ' . utp_hours_sql() . ' AS total_hours
        FROM utps u ORDER BY u.title')->fetchAll();
}

function get_utp(PDO $pdo, string $id): ?array
{
    $stmt = $pdo->prepare('SELECT u.*, ' . utp_hours_sql() . ' AS total_hours FROM utps u WHERE u.id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function utp_structure(PDO $pdo, string $utpId): array
{
    $stmt = $pdo->prepare('SELECT * FROM utp_modules WHERE utp_id = ? ORDER BY sort_order, title');
    $stmt->execute([$utpId]);
    $modules = $stmt->fetchAll();
    $items = $pdo->prepare('SELECT i.*, t.title AS topic_title FROM utp_items i
        JOIN program_topics t ON t.id = i.topic_id WHERE i.module_id = ? ORDER BY i.sort_order, t.title');
    $totals = ['lecture' => 0.0, 'practice' => 0.0, 'self_work' => 0.0, 'total' => 0.0];
    foreach ($modules as &$module) {
        $items->execute([$module['id']]);
        $module['items'] = $items->fetchAll();
        $module['totals'] = ['lecture' => 0.0, 'practice' => 0.0, 'self_work' => 0.0, 'total' => 0.0];
        foreach ($module['items'] as $item) {
            foreach (['lecture', 'practice', 'self_work'] as $k) {
                $module['totals'][$k] += (float)$item[$k];
                $totals[$k] += (float)$item[$k];
            }
        }
        $module['totals']['total'] = $module['totals']['lecture'] + $module['totals']['practice'] + $module['totals']['self_work'];
    }
    unset($module);
    $totals['total'] = $totals['lecture'] + $totals['practice'] + $totals['self_work'];
    return ['modules' => $modules, 'totals' => $totals];
}

function hours_fmt($value): string
{
    $f = (float)$value;
    return rtrim(rtrim(number_format($f, 1, ',', ''), '0'), ',');
}

function list_courses(PDO $pdo, ?string $status = null, ?string $managerId = null): array
{
    $where = [];
    $params = [];
    if ($status) {
        $where[] = 'c.status = ?';
        $params[] = $status;
    }
    if ($managerId !== null) {
        $where[] = 'c.manager_id = ?';
        $params[] = $managerId;
    }
    $stmt = $pdo->prepare('SELECT c.*, p.title AS program_title, p.short_title, p.kind AS program_kind, p.department, u.full_name AS manager_name
        FROM courses c JOIN programs p ON p.id=c.program_id
        LEFT JOIN users u ON u.id=c.manager_id'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY c.start_date DESC, c.code');
    $stmt->execute($params);
    return courses_attach_sessions($pdo, $stmt->fetchAll());
}

/** Курсы, которые видит пользователь: управляющий и администратор — все, руководитель — свои. */
function courses_for(PDO $pdo, array $user, ?string $status = null): array
{
    $scope = !can_manage($user) && has_role($user, 'printer') ? null : scope_manager_id($user);
    return list_courses($pdo, $status, $scope);
}

/** Ограничение «только свои курсы»: null — все курсы (управляющий и администратор). */
function scope_manager_id(array $user): ?string
{
    return can_oversee($user) ? null : (string)$user['id'];
}

/** То же для печати: ответственный за печать работает со всеми курсами. */
function print_scope_id(array $user): ?string
{
    return can_oversee($user) || has_role($user, 'printer') ? null : (string)$user['id'];
}

function user_can_manage_course(array $user, array $course): bool
{
    if (can_oversee($user)) {
        return true;
    }
    return (string)($course['manager_id'] ?? '') !== '' && (string)$course['manager_id'] === (string)$user['id'];
}

function user_can_print_course(array $user, array $course): bool
{
    return has_role($user, 'printer') || user_can_manage_course($user, $course);
}

function user_teaches_course(PDO $pdo, array $user, string $courseId): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM course_teachers WHERE course_id = ? AND teacher_id = ?
        UNION SELECT 1 FROM schedule_items WHERE course_id = ? AND teacher_id = ?');
    $stmt->execute([$courseId, $user['id'], $courseId, $user['id']]);
    return (bool)$stmt->fetchColumn();
}

function require_course_manage(PDO $pdo, array $user, string $courseId): array
{
    $course = get_course($pdo, $courseId);
    if (!$course || !user_can_manage_course($user, $course)) {
        flash_set('danger', 'Нет доступа к этому курсу');
        redirect('/?page=courses');
    }
    return $course;
}

function application_course_id(PDO $pdo, string $applicationId): string
{
    $stmt = $pdo->prepare('SELECT course_id FROM applications WHERE id = ?');
    $stmt->execute([$applicationId]);
    return (string)$stmt->fetchColumn();
}

function users_role_filter_sql(string $role): string
{
    switch ($role) {
        case 'admin':
        case 'supervisor':
        case 'printer':
            return "EXISTS(SELECT 1 FROM user_roles r WHERE r.user_id = u.id AND r.role = '{$role}')";
        case 'manager':
            return 'EXISTS(SELECT 1 FROM courses c WHERE c.manager_id = u.id)';
        case 'teacher':
            return '(EXISTS(SELECT 1 FROM course_teachers ct WHERE ct.teacher_id = u.id) OR EXISTS(SELECT 1 FROM schedule_items s WHERE s.teacher_id = u.id))';
        case 'listener':
            return 'EXISTS(SELECT 1 FROM applications a WHERE a.user_id = u.id)';
        case 'org_rep':
            return 'EXISTS(SELECT 1 FROM org_reps o WHERE o.user_id = u.id)';
        case 'multi':
            return '((SELECT COUNT(*) FROM user_roles r WHERE r.user_id = u.id)
                + EXISTS(SELECT 1 FROM courses c WHERE c.manager_id = u.id)
                + (EXISTS(SELECT 1 FROM course_teachers ct WHERE ct.teacher_id = u.id) OR EXISTS(SELECT 1 FROM schedule_items s WHERE s.teacher_id = u.id))
                + EXISTS(SELECT 1 FROM applications a WHERE a.user_id = u.id)) > 1';
        default:
            return '1=1';
    }
}

function users_filter_roles(): array
{
    return ['admin', 'supervisor', 'printer', 'manager', 'teacher', 'listener', 'org_rep', 'multi'];
}

function users_role_counts(PDO $pdo): array
{
    $out = [];
    foreach (users_filter_roles() as $r) {
        $out[$r] = (int)$pdo->query('SELECT COUNT(*) FROM users u WHERE ' . users_role_filter_sql($r))->fetchColumn();
    }
    return $out;
}

function list_users(PDO $pdo, string $role = ''): array
{
    $sql = 'SELECT u.*,
        (SELECT GROUP_CONCAT(r.role ORDER BY FIELD(r.role, \'admin\', \'supervisor\', \'printer\')) FROM user_roles r WHERE r.user_id = u.id) AS system_roles,
        (SELECT COUNT(*) FROM courses c WHERE c.manager_id = u.id) AS managed_count,
        (SELECT COUNT(*) FROM (SELECT ct.course_id, ct.teacher_id FROM course_teachers ct UNION SELECT s.course_id, s.teacher_id FROM schedule_items s) t WHERE t.teacher_id = u.id) AS teaching_count,
        (SELECT COUNT(*) FROM applications a WHERE a.user_id = u.id) AS apps_count,
        (SELECT COUNT(*) FROM org_reps o WHERE o.user_id = u.id) AS org_reps
        FROM users u WHERE ' . users_role_filter_sql($role) . '
        ORDER BY (SELECT COUNT(*) FROM user_roles r WHERE r.user_id = u.id) DESC, managed_count DESC, teaching_count DESC, u.full_name';
    $rows = $pdo->query($sql)->fetchAll();
    foreach ($rows as &$row) {
        $row['roles'] = $row['system_roles'] ? explode(',', (string)$row['system_roles']) : [];
    }
    unset($row);
    return $rows;
}

/** Сводка по руководителям для управляющего курсами. */
function manager_overview(PDO $pdo): array
{
    return $pdo->query("SELECT u.id, u.full_name,
            COUNT(c.id) AS total,
            SUM(c.status = 'планирование') AS planning,
            SUM(c.status = 'комплектование') AS staffing,
            SUM(c.status = 'текущий') AS current_cnt,
            SUM(c.status = 'завершен') AS completed,
            SUM(c.id IS NOT NULL AND c.schedule_check <> 'проверено') AS schedule_issues,
            (SELECT COUNT(*) FROM applications a JOIN courses c2 ON c2.id = a.course_id
              WHERE c2.manager_id = u.id AND a.status = 'pending') AS pending
        FROM users u JOIN courses c ON c.manager_id = u.id
        GROUP BY u.id, u.full_name
        ORDER BY total DESC, u.full_name")->fetchAll();
}

function list_managers(PDO $pdo): array
{
    return staff_users($pdo);
}

function get_course(PDO $pdo, string $id): ?array
{
    $stmt = $pdo->prepare('SELECT c.*, p.title AS program_title, p.kind AS program_kind, u.full_name AS manager_name, ut.title AS utp_name
        FROM courses c JOIN programs p ON p.id=c.program_id
        LEFT JOIN users u ON u.id=c.manager_id
        LEFT JOIN utps ut ON ut.id=c.utp_id WHERE c.id=?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function list_groups(PDO $pdo, string $courseId): array
{
    $stmt = $pdo->prepare('SELECT g.*, (SELECT COUNT(*) FROM applications a WHERE a.group_id=g.id) AS members
        FROM course_groups g WHERE g.course_id=? ORDER BY g.name');
    $stmt->execute([$courseId]);
    return $stmt->fetchAll();
}

function list_applications(PDO $pdo, string $courseId): array
{
    $stmt = $pdo->prepare('SELECT a.*, u.full_name, u.email, g.name AS group_name
        FROM applications a JOIN users u ON u.id=a.user_id
        LEFT JOIN course_groups g ON g.id=a.group_id
        WHERE a.course_id=? ORDER BY u.full_name');
    $stmt->execute([$courseId]);
    return $stmt->fetchAll();
}

function list_schedule(PDO $pdo, string $courseId): array
{
    $stmt = $pdo->prepare('SELECT s.*, u.full_name AS teacher_name, g.name AS group_name, cs.number AS session_number, cs.title AS session_title
        FROM schedule_items s
        LEFT JOIN users u ON u.id=s.teacher_id
        LEFT JOIN course_groups g ON g.id=s.group_id
        LEFT JOIN course_sessions cs ON cs.id=s.course_session_id
        WHERE s.course_id=? ORDER BY s.session_date, s.start_time');
    $stmt->execute([$courseId]);
    return $stmt->fetchAll();
}

function list_print_queue(PDO $pdo, ?string $managerId = null, ?string $courseId = null): array
{
    $params = [];
    $where = "a.status IN ('enrolled','completed')";
    if ($managerId !== null) {
        $where .= ' AND c.manager_id = ?';
        $params[] = $managerId;
    }
    if ($courseId !== null) {
        $where .= ' AND a.course_id = ?';
        $params[] = $courseId;
    }
    $stmt = $pdo->prepare("SELECT a.*, u.full_name, u.email, c.code AS course_code, p.title AS course_title, p.kind AS program_kind
        FROM applications a
        JOIN users u ON u.id=a.user_id
        JOIN courses c ON c.id=a.course_id
        JOIN programs p ON p.id=c.program_id
        WHERE {$where}
        ORDER BY " . ($courseId !== null ? 'u.full_name' : 'a.printed_at IS NOT NULL, u.full_name'));
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Курсы, по которым есть слушатели для печати документов, со счётчиками. */
function list_print_courses(PDO $pdo, ?string $managerId = null): array
{
    $stmt = $pdo->prepare("SELECT c.id, c.code, c.status, c.start_date, c.end_date, c.hours, p.title AS program_title, p.kind AS program_kind,
            m.full_name AS manager_name,
            COUNT(*) AS total,
            SUM(a.printed_at IS NULL) AS waiting,
            SUM(a.printed_at IS NOT NULL AND a.issued_at IS NULL) AS printed,
            SUM(a.issued_at IS NOT NULL) AS issued
        FROM applications a
        JOIN courses c ON c.id = a.course_id
        JOIN programs p ON p.id = c.program_id
        LEFT JOIN users m ON m.id = c.manager_id
        WHERE a.status IN ('enrolled','completed')" . ($managerId !== null ? ' AND c.manager_id = ?' : '') . "
        GROUP BY c.id, c.code, c.status, c.start_date, c.end_date, c.hours, p.title, p.kind, m.full_name
        ORDER BY SUM(a.printed_at IS NULL) = 0, c.end_date DESC, c.code");
    $stmt->execute($managerId !== null ? [$managerId] : []);
    return $stmt->fetchAll();
}

function remember_wanted_course(string $courseId): void
{
    if (preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $courseId)) {
        $_SESSION['wanted_course'] = $courseId;
    }
}

/** Куда вести после входа: слушателя, выбравшего курс на главной, — сразу к заявке на этот курс. */
function after_auth_url(array $user): string
{
    $courseId = (string)($_SESSION['wanted_course'] ?? '');
    unset($_SESSION['wanted_course']);
    global $pdo;
    if ($courseId !== '' && !empty($user['id']) && $pdo instanceof PDO) {
        $course = get_course($pdo, $courseId);
        if ($course && ((string)$course['manager_id'] === (string)$user['id'] || user_teaches_course($pdo, $user, $courseId))) {
            $courseId = '';
        }
    }
    if ($courseId !== '') {
        return '/?page=apply&course=' . urlencode($courseId) . '#c-' . rawurlencode($courseId);
    }
    return '/';
}

function print_url(string $courseId = ''): string
{
    return '/?page=print' . ($courseId !== '' ? '&course_id=' . urlencode($courseId) : '');
}

/** Курсы, открытые для записи: показываются гостям на главной и слушателям. */
function open_courses(PDO $pdo): array
{
    return $pdo->query("SELECT c.id, c.code, c.start_date, c.end_date, c.hours, c.format, c.listener_category, c.location, c.funding_type,
            p.title AS program_title, p.kind AS program_kind, p.department, p.annotation, u.full_name AS manager_name
        FROM courses c JOIN programs p ON p.id = c.program_id LEFT JOIN users u ON u.id = c.manager_id
        WHERE c.status = 'комплектование' AND c.applications_closed = 0
          AND (c.end_date IS NULL OR c.end_date >= CURDATE())
        ORDER BY c.start_date IS NULL, c.start_date, c.code")->fetchAll();
}

function open_courses_with_sessions(PDO $pdo): array
{
    $courses = open_courses($pdo);
    $byCourse = sessions_for_courses($pdo, array_column($courses, 'id'));
    foreach ($courses as &$course) {
        $course['sessions'] = $byCourse[$course['id']] ?? [];
    }
    unset($course);
    return $courses;
}

function user_applications(PDO $pdo, string $userId): array
{
    $stmt = $pdo->prepare('SELECT a.*, c.code AS course_code, p.title AS course_title, p.kind AS program_kind, c.hours, c.moodle_course_id
        FROM applications a
        JOIN courses c ON c.id=a.course_id
        JOIN programs p ON p.id=c.program_id
        WHERE a.user_id=? ORDER BY a.created_at DESC');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function teacher_courses(PDO $pdo, string $teacherId): array
{
    $stmt = $pdo->prepare('SELECT DISTINCT c.*, p.title AS program_title, u.full_name AS manager_name
        FROM courses c
        JOIN programs p ON p.id=c.program_id
        LEFT JOIN users u ON u.id=c.manager_id
        WHERE c.id IN (SELECT course_id FROM course_teachers WHERE teacher_id = ?
            UNION SELECT course_id FROM schedule_items WHERE teacher_id = ?)
        ORDER BY c.start_date DESC');
    $stmt->execute([$teacherId, $teacherId]);
    return $stmt->fetchAll();
}

function schedule_totals(array $items): array
{
    $totals = ['total' => 0, 'lecture' => 0, 'practice' => 0, 'exam' => 0, 'self' => 0];
    foreach ($items as $item) {
        $h = (float)$item['hours'];
        $totals['total'] += $h;
        $t = mb_strtolower((string)$item['session_type']);
        if (str_contains($t, 'лекц')) $totals['lecture'] += $h;
        elseif (str_contains($t, 'практ')) $totals['practice'] += $h;
        elseif (str_contains($t, 'итог') || str_contains($t, 'аттест')) $totals['exam'] += $h;
        elseif (str_contains($t, 'самост')) $totals['self'] += $h;
    }
    return $totals;
}

const SEARCH_LIMIT = 50;

function search_courses(PDO $pdo, string $q, ?string $managerId = null): array
{
    $like = '%' . $q . '%';
    $stmt = $pdo->prepare('SELECT c.*, p.title AS program_title, u.full_name AS manager_name
        FROM courses c JOIN programs p ON p.id=c.program_id
        LEFT JOIN users u ON u.id=c.manager_id
        WHERE (c.code LIKE ? OR c.utp_title LIKE ? OR p.title LIKE ?)' . ($managerId !== null ? ' AND c.manager_id = ?' : '') . '
        ORDER BY c.start_date DESC LIMIT ' . SEARCH_LIMIT);
    $stmt->execute($managerId !== null ? [$like, $like, $like, $managerId] : [$like, $like, $like]);
    return $stmt->fetchAll();
}

function search_applications(PDO $pdo, string $q, ?string $managerId = null): array
{
    $like = '%' . $q . '%';
    $scope = $managerId !== null ? ' AND c.manager_id = ?' : '';
    $stmt = $pdo->prepare('SELECT a.*, u.full_name, u.email, c.code AS course_code, p.title AS course_title
        FROM applications a
        JOIN users u ON u.id=a.user_id
        JOIN courses c ON c.id=a.course_id
        JOIN programs p ON p.id=c.program_id
        WHERE (u.full_name LIKE ? OR u.email LIKE ?)' . $scope . '
        ORDER BY u.full_name LIMIT ' . SEARCH_LIMIT);
    $stmt->execute($managerId !== null ? [$like, $like, $managerId] : [$like, $like]);
    return $stmt->fetchAll();
}
