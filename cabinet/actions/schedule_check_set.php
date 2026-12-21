<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user) || request_method() !== 'POST') redirect('/');
$courseId = post('course_id') ?? '';
require_course_manage($pdo, $user, $courseId);
$value = post('schedule_check') ?? '';
$back = post('back') === 'course' ? '/?page=course&id=' . urlencode($courseId) . '&tab=schedule' : '/?page=schedule-check';
if (!in_array($value, ['не проверено', 'проверено', 'есть замечания'], true)) redirect('/?page=schedule-check');
$reason = trim((string)(post('schedule_check_reason') ?? ''));
if ($value === 'есть замечания' && $reason === '') {
    flash_set('danger', 'Укажите причину замечания к расписанию');
    redirect($back);
}
$reason = $value === 'есть замечания' ? mb_substr($reason, 0, 500) : null;
$pdo->prepare('UPDATE courses SET schedule_check=?, schedule_check_reason=? WHERE id=?')->execute([$value, $reason, $courseId]);
audit($pdo, $user, 'course.schedule_check', 'Курс ' . course_code_of($pdo, $courseId) . ': расписание — ' . $value . ($reason ? '. ' . $reason : ''), $courseId);
flash_set('ok', 'Результат проверки расписания сохранён');
redirect($back);
