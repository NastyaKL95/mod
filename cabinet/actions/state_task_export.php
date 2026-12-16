<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_oversee($user)) redirect('/');
$year = (int)($_GET['year'] ?? date('Y'));
if ($year < 2000 || $year > 2100) {
    $year = (int)date('Y');
}
$kind = (string)($_GET['kind'] ?? '');
$kind = isset(state_task_kinds()[$kind]) ? $kind : '';
$st = state_task_collect($pdo, $year, $kind);
audit($pdo, $user, 'report.state_task', 'Выгрузка выполнения госзадания за ' . $year . ' год' . ($kind !== '' ? ', ' . $kind : '')
    . ': факт ' . $st['total']['fact_l'] . ' слуш., ' . $st['total']['fact_h'] . ' чел.-ч');
send_xlsx(state_task_xlsx($st), 'Госзадание ' . $year . ($kind !== '' ? ' ' . $kind : '') . '.xlsx');
