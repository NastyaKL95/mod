<?php
declare(strict_types=1);

const SCAN_MAX_BYTES = 10 * 1024 * 1024;

function scans_storage_dir(): string
{
    return dirname(documents_storage_dir()) . '/scans';
}

function application_file_kinds(): array
{
    return [
        'statement' => 'Подписанное заявление',
        'contract' => 'Подписанный договор',
    ];
}

function application_file_status_badge(string $status): string
{
    $map = [
        'uploaded' => ['info', 'на проверке'],
        'accepted' => ['ok', 'принят'],
        'rejected' => ['danger', 'нужно переделать'],
    ];
    [$tone, $label] = $map[$status] ?? ['', $status];
    return '<span class="badge ' . $tone . '">' . h($label) . '</span>';
}

/** Сканы заявки: [kind => row]. */
function application_files(PDO $pdo, string $appId): array
{
    $stmt = $pdo->prepare('SELECT f.*, u.full_name AS reviewed_by_name FROM application_files f
        LEFT JOIN users u ON u.id = f.reviewed_by WHERE f.application_id = ? ORDER BY f.uploaded_at');
    $stmt->execute([$appId]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[$row['kind']] = $row;
    }
    return $out;
}

/** Сводка по сканам для списка заявок курса: [appId => ['total' => n, 'accepted' => n, 'waiting' => n, 'rejected' => n]]. */
function course_file_summary(PDO $pdo, string $courseId): array
{
    $stmt = $pdo->prepare('SELECT f.application_id, f.status, COUNT(*) AS n FROM application_files f
        JOIN applications a ON a.id = f.application_id WHERE a.course_id = ? GROUP BY f.application_id, f.status');
    $stmt->execute([$courseId]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $s = &$out[$row['application_id']];
        $s = $s ?? ['total' => 0, 'accepted' => 0, 'uploaded' => 0, 'rejected' => 0];
        $s[$row['status']] = (int)$row['n'];
        $s['total'] += (int)$row['n'];
        unset($s);
    }
    return $out;
}

/** Определяет тип загруженного скана по содержимому: pdf, jpg или png. */
function detect_scan_type(string $path): ?string
{
    $head = (string)@file_get_contents($path, false, null, 0, 8);
    if (strncmp($head, '%PDF', 4) === 0) {
        return 'pdf';
    }
    if (strncmp($head, "\x89PNG", 4) === 0) {
        return 'png';
    }
    if (strncmp($head, "\xFF\xD8\xFF", 3) === 0) {
        return 'jpg';
    }
    return null;
}

function scan_mime(string $type): string
{
    return ['pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg'][$type] ?? 'application/octet-stream';
}

function issue_place(): string
{
    global $config;
    return (string)($config['issue_place'] ?? 'в учебном отделе ГУ ДПО «ИРО Забайкальского края» (г. Чита, ул. Бабушкина, 108), при себе иметь паспорт');
}

/** Может ли пользователь видеть заявку (слушатель — свою, сотрудники — по доступу к курсу). */
function user_can_view_application(PDO $pdo, array $user, array $app): bool
{
    if (is_own_application($user, $app) || has_role($user, 'printer')) {
        return true;
    }
    $course = get_course($pdo, (string)$app['course_id']);
    return $course && user_can_manage_course($user, $course);
}

function is_own_application(array $user, array $app): bool
{
    return (string)$app['user_id'] === (string)$user['id'];
}

function find_application(PDO $pdo, string $id): ?array
{
    $stmt = $pdo->prepare('SELECT a.*, u.full_name, u.email, c.code AS course_code, g.name AS group_name
        FROM applications a JOIN users u ON u.id = a.user_id JOIN courses c ON c.id = a.course_id
        LEFT JOIN course_groups g ON g.id = a.group_id WHERE a.id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** Этапы прохождения курса для слушателя: [[label, state(done|current|todo|fail), hint], ...]. */
function listener_steps(array $app, array $files): array
{
    $status = (string)$app['status'];
    $statementFilled = !empty($app['statement_data']);
    $scansOk = isset($files['statement'], $files['contract'])
        && $files['statement']['status'] === 'accepted' && $files['contract']['status'] === 'accepted';
    $scansSent = isset($files['statement'], $files['contract']);
    $enrolled = in_array($status, ['enrolled', 'completed'], true);
    $steps = [
        ['Заявка подана', 'done', ''],
        ['Заявление', $statementFilled ? ((int)$app['statement_verified'] ? 'done' : 'current') : 'current',
            $statementFilled ? ((int)$app['statement_verified'] ? 'проверено' : 'на проверке') : 'заполните'],
        ['Договор', (int)$app['contract_accepted'] ? 'done' : 'current', (int)$app['contract_accepted'] ? 'принят' : 'примите условия'],
        ['Подписанные документы', $scansOk ? 'done' : ($scansSent ? 'current' : 'todo'),
            $scansOk ? 'приняты' : ($scansSent ? 'на проверке' : 'загрузите сканы')],
        ['Зачисление', $enrolled ? 'done' : ($status === 'rejected' ? 'fail' : 'todo'),
            $enrolled ? 'зачислен(а)' : ($status === 'rejected' ? 'заявка отклонена' : '')],
        ['Документ об обучении', !empty($app['issued_at']) ? 'done' : (!empty($app['printed_at']) ? 'current' : ($status === 'expelled' ? 'fail' : 'todo')),
            !empty($app['issued_at']) ? 'выдан ' . format_date($app['issued_at']) : (!empty($app['printed_at']) ? 'готов, можно забрать' : ($status === 'expelled' ? 'отчислен(а)' : ''))],
    ];
    return $steps;
}
