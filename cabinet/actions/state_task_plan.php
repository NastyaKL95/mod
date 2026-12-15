<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_oversee($user) || request_method() !== 'POST') redirect('/');
$year = (int)post('year');
$ret = (string)post('_return');
$back = (str_starts_with($ret, '/?page=state-task') ? $ret : '/?page=state-task&year=' . $year) . '#plan';
if ($year < 2000 || $year > 2100) {
    fail_input('Неверный год', '/?page=state-task');
}
if ((string)post('do') === 'copy') {
    $data = [];
    foreach (state_task_plan($pdo, $year - 1) as $k => $qs) {
        foreach ($qs as $q => $v) {
            $data[$k][$q] = $v;
        }
    }
} else {
    $data = is_array($_POST['plan'] ?? null) ? $_POST['plan'] : [];
}
$sum = state_task_plan_save($pdo, $year, $data, (string)$user['id']);
$parts = [];
foreach (state_task_plan($pdo, $year) as $k => $qs) {
    $parts[] = $k . ': ' . array_sum(array_column($qs, 'listeners')) . ' слуш., ' . array_sum(array_column($qs, 'person_hours')) . ' чел.-ч';
}
audit($pdo, $user, 'report.state_task_plan', 'План госзадания на ' . $year . ' год' . ((string)post('do') === 'copy' ? ' (взят план ' . ($year - 1) . ' года)' : '') . ': ' . implode('; ', $parts));
flash_set('ok', 'План на ' . $year . ' год сохранён: ' . $sum['listeners'] . ' слушателей, ' . $sum['person_hours'] . ' человеко-часов');
redirect($back);
