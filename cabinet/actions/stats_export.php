<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_manage($user)) redirect('/');
$filters = stats_filters_from_request($user);
$stats = stats_collect($pdo, $filters, scope_manager_id($user));
$name = 'Статистика ' . format_date($filters['from']) . '–' . format_date($filters['to']);
audit($pdo, $user, 'report.stats', 'Выгрузка статистики за ' . format_date($filters['from']) . ' — ' . format_date($filters['to'])
    . ($filters['kind'] !== '' ? ', ' . $filters['kind'] : '') . ': ' . $stats['totals']['trained'] . ' обученных');
send_xlsx(stats_xlsx($stats, $filters), $name . '.xlsx');
