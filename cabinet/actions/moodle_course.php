<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$courseId = (string)(post('course_id') ?? '');
$course = require_course_manage($pdo, $user, $courseId);
$back = '/?page=course&id=' . urlencode($courseId) . '&tab=listeners';
@set_time_limit(600);

$errorsText = static function (array $errors): string {
    $out = [];
    foreach (array_slice($errors, 0, 5, true) as $who => $msg) {
        $out[] = ($who !== '' ? $who . ': ' : '') . $msg;
    }
    return implode('; ', $out) . (count($errors) > 5 ? '; … ещё ' . (count($errors) - 5) : '');
};

try {
    if (post('op') === 'pull') {
        $s = moodle_pull_results($pdo, $courseId, post('mark_completed') === '1');
        if ($s['skipped'] !== '') {
            flash_set('warn', $s['skipped']);
            redirect($back);
        }
        foreach ($s['marked_ids'] as $appId) {
            notify_application_status($pdo, $appId, 'completed');
        }
        $msg = 'Проверено в Moodle: ' . $s['checked'] . ', курс пройден: ' . $s['completed'] . ', с оценкой: ' . $s['graded']
            . ($s['marked'] ? ', переведено в «Завершил»: ' . $s['marked'] : '');
        audit($pdo, $user, 'moodle.pull', 'Курс ' . $course['code'] . ': ' . $msg, $courseId);
        flash_set($s['errors'] ? 'warn' : 'ok', $msg . ($s['errors'] ? '. ' . $errorsText($s['errors']) : ''));
    } else {
        $s = moodle_sync_course($pdo, $courseId);
        if ($s['skipped'] !== '') {
            flash_set('warn', $s['skipped']);
            redirect($back);
        }
        $msg = 'Moodle: активных записей ' . $s['active'] . ', приостановлено ' . $s['suspended'];
        audit($pdo, $user, 'moodle.sync', 'Курс ' . $course['code'] . ': ' . $msg . ($s['errors'] ? ', ошибок ' . count($s['errors']) : ''), $courseId);
        flash_set($s['errors'] ? 'warn' : 'ok', $msg . ($s['errors'] ? '. Ошибки: ' . $errorsText($s['errors']) : ''));
    }
} catch (MoodleError $e) {
    flash_set('danger', $e->getMessage());
}
redirect($back);
