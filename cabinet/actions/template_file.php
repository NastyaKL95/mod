<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!is_admin($user)) redirect('/');
$docId = (string)($_GET['doc'] ?? '');
$kind = (string)($_GET['kind'] ?? 'current');
$docs = document_types();
if (!isset($docs[$docId])) {
    http_response_code(404);
    exit;
}
$variantId = (string)($_GET['variant'] ?? '');
if ($kind === 'variant' || $kind === 'variant_bg') {
    if (!valid_variant_id($variantId)) {
        http_response_code(404);
        exit;
    }
}
if ($kind === 'bg' || $kind === 'sample' || $kind === 'variant_bg') {
    $path = $kind === 'bg' ? background_path($docId) : ($kind === 'variant_bg' ? variant_background_path($docId, $variantId) : sample_background_path($docId));
    if (!$path || !is_file($path)) {
        http_response_code(404);
        exit;
    }
    $info = getimagesize($path);
    header('Content-Type: ' . ($info['mime'] ?? 'image/png'));
    if ($kind === 'sample' || isset($_GET['download'])) {
        header("Content-Disposition: attachment; filename=\"background.png\"; filename*=UTF-8''" . rawurlencode('Фон — ' . $docs[$docId]['title'] . '.' . pathinfo($path, PATHINFO_EXTENSION)));
    }
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}
$path = $kind === 'default' ? default_template_path($docId) : ($kind === 'variant' ? variant_template_path($docId, $variantId) : template_path($docId));
if (!is_file($path)) {
    http_response_code(404);
    exit;
}
send_docx((string)file_get_contents($path), 'Шаблон — ' . $docs[$docId]['title'] . ($kind === 'default' ? ' (стандартный)' : '') . '.docx');
