<?php
declare(strict_types=1);

if ($user['ws'] === 'learn') {
    render('dashboard_listener', [
        'user' => $user,
        'title' => 'Мои заявки',
        'subtitle' => 'Статус заявлений и договоров по курсам',
        'active' => '/',
        'hideHead' => true, 'hideCrumbs' => true, 'view' => 'dashboard_listener',
        'apps' => (static function (PDO $pdo, string $userId): array {
            $apps = user_applications($pdo, $userId);
            $byCourse = sessions_for_courses($pdo, array_values(array_unique(array_column($apps, 'course_id'))));
            foreach ($apps as &$app) {
                $app['sessions'] = $byCourse[$app['course_id']] ?? [];
            }
            unset($app);
            return $apps;
        })($pdo, $user['id']),
        'pdf' => pdf_available(),
        'openCount' => count(open_courses($pdo)),
    ]);
    return;
}

if ($user['ws'] === 'org') {
    $repOrgs = user_rep_orgs($pdo, (string)$user['id']);
    $org = $repOrgs[0] ?? null;
    foreach ($repOrgs as $ro) {
        if ($ro['id'] === (string)($_GET['org'] ?? '')) {
            $org = $ro;
        }
    }
    if ($org) {
        $orgDashboard = true;
        require __DIR__ . '/_org_controller.php';
        return;
    }
}

if ($user['ws'] === 'teach') {
    render('dashboard_teacher', [
        'user' => $user,
        'title' => 'Мои курсы',
        'active' => '/',
        'hideHead' => true, 'hideCrumbs' => true, 'view' => 'dashboard_teacher',
        'courses' => teacher_courses($pdo, $user['id']),
    ]);
    return;
}

if ($user['ws'] === 'print') {
    $queue = list_print_queue($pdo);
    $printCourses = array_values(array_filter(list_print_courses($pdo), static function ($c) { return (int)$c['waiting'] > 0; }));
    render('dashboard_printer', [
        'printCourses' => $printCourses,
        'user' => $user,
        'title' => 'Рабочий стол печати',
        'active' => '/',
        'hideHead' => true, 'hideCrumbs' => true, 'view' => 'dashboard_printer',
        'waiting' => count(array_filter($queue, static function ($q) { return empty($q['printed_at']); })),
    ]);
    return;
}

$courses = courses_for($pdo, $user);
$staffing = array_values(array_filter($courses, static function ($c) { return $c['status'] === 'комплектование'; }));
$current = array_values(array_filter($courses, static function ($c) { return in_array($c['phase'] ?? '', ['running', 'break'], true) || ($c['status'] ?? '') === 'текущий'; }));
$planning = array_values(array_filter($courses, static function ($c) { return $c['status'] === 'планирование'; }));
$completed = array_values(array_filter($courses, static function ($c) { return $c['status'] === 'завершен'; }));

$pendingApps = 0;
$unverified = 0;
foreach ($staffing as $course) {
    $apps = list_applications($pdo, $course['id']);
    foreach ($apps as $a) {
        if ($a['status'] === 'pending') $pendingApps++;
        if (!empty($a['statement_data']) && !(int)$a['statement_verified']) $unverified++;
    }
}
$scheduleIssues = count(array_filter($courses, static function ($c) { return $c['schedule_check'] !== 'проверено'; }));
$printWaiting = count(array_filter(list_print_queue($pdo, scope_manager_id($user)), static function ($q) { return empty($q['printed_at']); }));

render('dashboard_manager', [
    'user' => $user,
    'title' => 'Рабочий стол',
    'subtitle' => 'Обзор комплектования и быстрые действия',
    'active' => '/',
    'hideHead' => true, 'hideCrumbs' => true, 'view' => 'dashboard_manager',
    'courses' => $courses,
    'staffing' => $staffing,
    'current' => $current,
    'planning' => $planning,
    'completed' => $completed,
    'pendingApps' => $pendingApps,
    'unverified' => $unverified,
    'scheduleIssues' => $scheduleIssues,
    'printWaiting' => $printWaiting,
    'overview' => can_oversee($user) ? manager_overview($pdo) : [],
    'unassigned' => count(array_filter($courses, static function ($c) { return empty($c['manager_id']); })),
]);
