<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
session_write_close();
header('Content-Type: application/json; charset=utf-8');
$district = trim((string)($_GET['district'] ?? ''));
$q = trim(mb_substr((string)($_GET['q'] ?? ''), 0, 100));
echo json_encode(['items' => edu_orgs_search($pdo, $district, $q, 40)], JSON_UNESCAPED_UNICODE);
