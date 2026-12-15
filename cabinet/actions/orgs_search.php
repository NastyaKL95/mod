<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
// Без входа — только для формы заявки на доступ ответственного от ОО: короче выдача, нужен район или запрос.
$user = current_user($pdo);
session_write_close();
header('Content-Type: application/json; charset=utf-8');
$district = trim((string)($_GET['district'] ?? ''));
$q = trim(mb_substr((string)($_GET['q'] ?? ''), 0, 100));
if (!$user && $district === '' && mb_strlen($q) < 3) {
    echo json_encode(['items' => []]);
    exit;
}
echo json_encode(['items' => edu_orgs_search($pdo, $district, $q, $user ? 40 : 20)], JSON_UNESCAPED_UNICODE);
