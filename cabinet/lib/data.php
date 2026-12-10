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

function list_courses(PDO $pdo, ?string $status = null): array
{
    if ($status) {
        $stmt = $pdo->prepare('SELECT c.*, p.title AS program_title, u.full_name AS manager_name
            FROM courses c JOIN programs p ON p.id=c.program_id
            LEFT JOIN users u ON u.id=c.manager_id
            WHERE c.status=? ORDER BY c.start_date DESC, c.code');
        $stmt->execute([$status]);
        return $stmt->fetchAll();
    }
    return $pdo->query('SELECT c.*, p.title AS program_title, u.full_name AS manager_name
        FROM courses c JOIN programs p ON p.id=c.program_id
        LEFT JOIN users u ON u.id=c.manager_id
        ORDER BY c.start_date DESC, c.code')->fetchAll();
}

function get_course(PDO $pdo, string $id): ?array
{
    $stmt = $pdo->prepare('SELECT c.*, p.title AS program_title, u.full_name AS manager_name, ut.title AS utp_name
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
    $stmt = $pdo->prepare('SELECT s.*, u.full_name AS teacher_name, g.name AS group_name
        FROM schedule_items s
        LEFT JOIN users u ON u.id=s.teacher_id
        LEFT JOIN course_groups g ON g.id=s.group_id
        WHERE s.course_id=? ORDER BY s.session_date, s.start_time');
    $stmt->execute([$courseId]);
    return $stmt->fetchAll();
}

function list_print_queue(PDO $pdo): array
{
    return $pdo->query("SELECT a.*, u.full_name, u.email, c.code AS course_code, p.title AS course_title
        FROM applications a
        JOIN users u ON u.id=a.user_id
        JOIN courses c ON c.id=a.course_id
        JOIN programs p ON p.id=c.program_id
        WHERE a.status IN ('enrolled','completed')
        ORDER BY a.printed_at IS NOT NULL, u.full_name")->fetchAll();
}

function user_applications(PDO $pdo, string $userId): array
{
    $stmt = $pdo->prepare('SELECT a.*, c.code AS course_code, p.title AS course_title, c.hours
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
        JOIN course_teachers ct ON ct.course_id=c.id
        WHERE ct.teacher_id=? ORDER BY c.start_date DESC');
    $stmt->execute([$teacherId]);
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

function search_courses(PDO $pdo, string $q): array
{
    $like = '%' . $q . '%';
    $stmt = $pdo->prepare('SELECT c.*, p.title AS program_title, u.full_name AS manager_name
        FROM courses c JOIN programs p ON p.id=c.program_id
        LEFT JOIN users u ON u.id=c.manager_id
        WHERE c.code LIKE ? OR c.utp_title LIKE ? OR p.title LIKE ?
        ORDER BY c.start_date DESC LIMIT 50');
    $stmt->execute([$like, $like, $like]);
    return $stmt->fetchAll();
}

function search_applications(PDO $pdo, string $q): array
{
    $like = '%' . $q . '%';
    $stmt = $pdo->prepare('SELECT a.*, u.full_name, u.email, c.code AS course_code, p.title AS course_title
        FROM applications a
        JOIN users u ON u.id=a.user_id
        JOIN courses c ON c.id=a.course_id
        JOIN programs p ON p.id=c.program_id
        WHERE u.full_name LIKE ? OR u.email LIKE ?
        ORDER BY u.full_name LIMIT 50');
    $stmt->execute([$like, $like]);
    return $stmt->fetchAll();
}
