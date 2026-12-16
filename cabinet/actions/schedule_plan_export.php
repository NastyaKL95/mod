<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';

$years = schedule_plan_years($pdo);
$year = (string)($_GET['year'] ?? '');
if ($year === '' || !in_array($year, $years, true)) {
    $year = schedule_plan_default_year($years);
}
$filters = schedule_plan_filters_from_request();
$courses = schedule_plan_courses($pdo, $year, $filters);
$format = (string)($_GET['format'] ?? 'xlsx');
$user = current_user($pdo);
$who = $user ?: ['id' => null, 'full_name' => 'гость', 'role' => 'guest'];

if ($format === 'pdf') {
    if (!pdf_available()) {
        flash_set('warn', 'PDF на этом сервере недоступен — скачайте Excel или распечатайте страницу плана-графика из браузера');
        redirect('/?page=schedule-plan&' . http_build_query(array_filter(['year' => $year] + $filters)));
    }
    try {
        $summary = schedule_plan_summary($courses);
        $pdf = html_to_pdf(schedule_plan_html($courses, $year, $summary));
        audit($pdo, $who, 'report.schedule_plan', 'План-график курсов ' . $year . ' (PDF): ' . count($courses) . ' ' . plural_ru(count($courses), 'курс', 'курса', 'курсов'));
        send_pdf_download($pdf, 'План-график курсов ' . $year . '.pdf');
    } catch (Throwable $e) {
        flash_set('danger', 'Не удалось сделать PDF: ' . $e->getMessage());
        redirect('/?page=schedule-plan&' . http_build_query(array_filter(['year' => $year] + $filters)));
    }
}

audit($pdo, $who, 'report.schedule_plan', 'План-график курсов ' . $year . ' (Excel): ' . count($courses) . ' ' . plural_ru(count($courses), 'курс', 'курса', 'курсов'));
send_xlsx(schedule_plan_xlsx($courses, $year), 'План-график курсов ' . $year . '.xlsx');
