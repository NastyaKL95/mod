<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (!can_print($user)) redirect('/');
$filters = frdo_filters_from_request();
$rows = frdo_rows($pdo, $filters, scope_manager_id($user));
if (!$rows) {
    flash_set('warn', 'За выбранный период нет напечатанных документов');
    redirect('/?page=frdo&' . http_build_query($_GET));
}
$problems = count(array_filter($rows, static function ($r) { return (bool)$r['problems']; }));
audit($pdo, $user, 'report.frdo', 'Выгрузка ФРДО за ' . format_date($filters['from']) . ' — ' . format_date($filters['to']) . ': ' . count($rows) . ' ' . plural_ru(count($rows), 'документ', 'документа', 'документов') . ($problems ? ', с незаполненными сведениями: ' . $problems : ''));
send_xlsx(frdo_xlsx($rows), 'ФРДО ДПО ' . format_date($filters['from']) . '-' . format_date($filters['to']) . '.xlsx');
