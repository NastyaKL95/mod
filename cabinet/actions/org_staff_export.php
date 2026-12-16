<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
$org = edu_org_get($pdo, (string)($_GET['id'] ?? ''));
if (!$org || !user_can_view_org($pdo, $user, (string)$org['id'])) {
    flash_set('danger', 'Нет доступа');
    redirect('/');
}
$f = org_staff_filters_from_request();
$rows = org_staff_applications($pdo, [(string)$org['id']], $f);
$sheet = [['Сотрудник', 'Должность', 'Код курса', 'Программа', 'Вид', 'Часов', 'Начало', 'Окончание', 'Этап', 'Заявление проверено',
    'Сканов принято', 'Сканов на доработку', 'Номер документа', 'Рег. номер', 'Документ выдан']];
foreach ($rows as $r) {
    $sheet[] = [$r['full_name'], $r['position'], $r['course_code'], $r['program_title'], $r['program_kind'], (int)$r['hours'],
        format_date($r['start_date']), format_date($r['end_date']), app_status_label($r['status']), (int)$r['statement_verified'] ? 'да' : 'нет',
        (int)$r['files_ok'], (int)$r['files_bad'], $r['doc_number'], (string)$r['registration_number'], $r['issued_at'] ? format_date($r['issued_at']) : ''];
}
$about = [['Организация', $org['name']], ['ИНН', $org['inn']], ['Район', $org['district']],
    ['Год начала курса', $f['year'] ?: 'все'], ['Этап', $f['status'] !== '' ? ($f['status'] === 'issued' ? 'Документ выдан' : app_status_label($f['status'])) : 'все'],
    ['Поиск', $f['q'] !== '' ? $f['q'] : '—'], ['Сформировано', date('d.m.Y H:i')], ['Заявок', count($rows)]];
audit($pdo, $user, 'org.export', 'Выгрузка обучения сотрудников «' . $org['name'] . '»: ' . count($rows) . ' заявок', null, (string)$org['id']);
send_xlsx(xlsx_build([
    ['title' => 'Обучение сотрудников', 'rows' => $sheet, 'widths' => [32, 26, 10, 50, 8, 7, 11, 11, 16, 10, 9, 9, 14, 10, 12], 'header_rows' => 1],
    ['title' => 'Параметры', 'rows' => $about, 'widths' => [22, 60], 'header_rows' => 0],
]), 'Обучение сотрудников ' . mb_substr(preg_replace('/[\\\\\/:*?"<>|]+/u', '', $org['name']), 0, 60) . '.xlsx');
