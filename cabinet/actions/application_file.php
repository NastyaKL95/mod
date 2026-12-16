<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
$stmt = $pdo->prepare('SELECT * FROM application_files WHERE id = ?');
$stmt->execute([(string)($_GET['id'] ?? '')]);
$file = $stmt->fetch();
$app = $file ? find_application($pdo, (string)$file['application_id']) : null;
if (!$file || !$app || !user_can_view_application($pdo, $user, $app)) {
    http_response_code(404);
    exit('Файл не найден');
}
$path = scans_storage_dir() . '/' . basename((string)$file['stored_name']);
if (!is_file($path)) {
    http_response_code(404);
    exit('Файл не найден на диске');
}
header('Content-Type: ' . $file['mime']);
header('X-Content-Type-Options: nosniff');
$name = application_file_kinds()[$file['kind']] . ' — ' . $app['full_name'] . '.' . pathinfo($path, PATHINFO_EXTENSION);
header((isset($_GET['download']) ? 'Content-Disposition: attachment' : 'Content-Disposition: inline') . "; filename=\"scan\"; filename*=UTF-8''" . rawurlencode($name));
header('Content-Length: ' . filesize($path));
readfile($path);
exit;
