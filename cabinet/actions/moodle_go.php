<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
$appId = (string)($_GET['app_id'] ?? '');
$stmt = $pdo->prepare('SELECT a.id, a.course_id, a.status, a.moodle_state, c.moodle_course_id
    FROM applications a JOIN courses c ON c.id = a.course_id WHERE a.id = ? AND a.user_id = ?');
$stmt->execute([$appId, $user['id']]);
$app = $stmt->fetch();
$mid = (int)($app['moodle_course_id'] ?? 0);
if (!$app || $mid <= 0 || !moodle_configured() || !moodle_app_wants_access((string)$app['status'])) {
    flash_set('warn', 'Дистанционный курс для этой заявки недоступен');
    redirect('/');
}

if ($app['moodle_state'] !== 'active') {
    $s = moodle_sync_after_change($pdo, (string)$app['course_id'], [(string)$app['id']]);
    if ($s && $s['errors']) {
        flash_set('danger', 'Не удалось открыть доступ к курсу в Moodle. Сообщите руководителю курса: ' . implode('; ', array_values($s['errors'])));
        redirect('/');
    }
}

try {
    $target = moodle_login_url($user, $mid);
} catch (MoodleError $e) {
    $target = moodle_course_url($mid);
}
header('Location: ' . $target);
exit;
