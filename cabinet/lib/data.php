<?php
declare(strict_types=1);

function list_programs(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM programs ORDER BY title')->fetchAll();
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
    $stmt = $pdo->prepare('SELECT c.*, p.title AS program_title, u.full_name AS manager_name
        FROM courses c JOIN programs p ON p.id=c.program_id
        LEFT JOIN users u ON u.id=c.manager_id WHERE c.id=?');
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
