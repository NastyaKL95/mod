<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
header('Content-Type: application/json; charset=utf-8');
if (!is_admin($user) || request_method() !== 'POST') {
    http_response_code(403);
    echo json_encode(['error' => 'Нет доступа'], JSON_UNESCAPED_UNICODE);
    exit;
}
session_write_close();
set_time_limit(300);
try {
    if ((string)post('do') === 'details') {
        $r = edu_orgs_refresh_details($pdo, 100);
        if ($r['done'] > 0) {
            audit($pdo, $user, 'dict.update', 'Образовательные организации: реквизиты из OpenAPI Сетевого Города — ' . $r['done']);
        }
        echo json_encode($r, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ((string)post('do') === 'search') {
        $r = edu_orgs_import_search($pdo);
        audit($pdo, $user, 'dict.update', sprintf('Образовательные организации из Сетевого Города: в списке %d, новых %d, обновлено %d, переименовано %d, пропало %d',
            $r['total'], $r['added'], $r['updated'], $r['renamed'], $r['missing']));
        echo json_encode($r + ['count' => edu_orgs_count($pdo)], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ((string)post('do') === 'provinces') {
        echo json_encode(['provinces' => sg_provinces()], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $pid = (int)post('pid');
    $name = trim((string)post('name'));
    if ($pid <= 0 || $name === '') {
        throw new RuntimeException('Не указан район');
    }
    $r = edu_orgs_import_province($pdo, $pid, $name);
    if ((string)post('last') === '1') {
        audit($pdo, $user, 'dict.update', 'Образовательные организации загружены из Сетевого Города, всего ' . edu_orgs_count($pdo));
    }
    echo json_encode($r + ['total' => edu_orgs_count($pdo)], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(502);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
