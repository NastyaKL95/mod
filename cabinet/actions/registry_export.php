<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_print($user)) redirect('/');
$filters = registry_filters_from_request();
[$rows, $total] = registry_search($pdo, $filters, scope_manager_id($user), null);
audit($pdo, $user, 'report.registry', 'Выгрузка реестра документов: ' . $total . ($filters['q'] !== '' ? ', поиск «' . $filters['q'] . '»' : '') . ($filters['year'] !== '' ? ', ' . $filters['year'] . ' год' : ''));
send_xlsx(registry_xlsx($rows), 'Реестр документов' . ($filters['year'] !== '' ? ' ' . $filters['year'] : '') . '.xlsx');
