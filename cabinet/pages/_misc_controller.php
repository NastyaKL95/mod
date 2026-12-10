<?php
declare(strict_types=1);

switch ($page) {
    case 'planning':
        if (!can_manage($user)) redirect('/');
        render('courses', [
            'user' => $user,
            'title' => 'Планирование',
            'active' => '/?page=planning',
            'view' => 'courses',
            'courses' => array_merge(list_courses($pdo, 'планирование'), list_courses($pdo, 'комплектование')),
            'programs' => list_programs($pdo),
            'utps' => all_utps($pdo),
            'filterStatus' => 'планирование',
        ]);
        break;

    case 'schedule-check':
        if (!can_manage($user)) redirect('/');
        $courses = array_values(array_filter(list_courses($pdo), static function ($c) { return $c['schedule_check'] !== 'проверено'; }));
        render('schedule_check', [
            'user' => $user,
            'title' => 'Проверка расписания',
            'subtitle' => 'Курсы, где расписание ещё не проверено или есть замечания',
            'active' => '/?page=schedule-check',
            'view' => 'schedule_check',
            'courses' => $courses,
        ]);
        break;

    case 'course-check':
        if (!can_manage($user)) redirect('/');
        $rows = [];
        foreach (list_courses($pdo, 'комплектование') as $course) {
            $apps = list_applications($pdo, $course['id']);
            $rows[] = [
                'course' => $course,
                'pending' => count(array_filter($apps, static function ($a) { return $a['status'] === 'pending'; })),
                'unverified' => count(array_filter($apps, static function ($a) { return !empty($a['statement_data']) && !(int)$a['statement_verified']; })),
            ];
        }
        render('course_check', [
            'user' => $user,
            'title' => 'Заявки слушателей',
            'subtitle' => 'Курсы в комплектовании: новые заявки и непроверенные заявления',
            'active' => '/?page=course-check',
            'view' => 'course_check',
            'rows' => $rows,
        ]);
        break;

    case 'reports':
        if (!can_manage($user)) redirect('/');
        render('reports_hub', [
            'user' => $user,
            'title' => 'Отчёты',
            'subtitle' => 'Выберите курс, чтобы сформировать приказы, ведомости, УТП и расписание',
            'active' => '/?page=reports',
            'view' => 'reports_hub',
            'courses' => list_courses($pdo),
        ]);
        break;

    case 'print':
        if (!can_print($user)) redirect('/');
        render('print', [
            'user' => $user,
            'title' => 'Печать удостоверений',
            'subtitle' => 'Зачисленные слушатели, которым нужно выдать документ',
            'active' => '/?page=print',
            'view' => 'print',
            'queue' => list_print_queue($pdo),
        ]);
        break;

    case 'apply':
        if ($user['role'] !== 'listener') redirect('/');
        $available = array_values(array_filter(
            list_courses($pdo),
            static function ($c) { return in_array($c['status'], ['комплектование', 'планирование', 'текущий'], true); }));
        $mine = user_applications($pdo, $user['id']);
        $mineIds = array_column($mine, 'course_id');
        render('apply', [
            'user' => $user,
            'title' => 'Подать заявку',
            'subtitle' => 'Курсы, открытые для записи',
            'active' => '/?page=apply',
            'view' => 'apply',
            'courses' => $available,
            'mineIds' => $mineIds,
        ]);
        break;

    case 'application':
        $id = $_GET['id'] ?? '';
        $stmt = $pdo->prepare('SELECT a.*, c.code AS course_code, p.title AS course_title, c.hours
            FROM applications a JOIN courses c ON c.id=a.course_id JOIN programs p ON p.id=c.program_id WHERE a.id=?');
        $stmt->execute([$id]);
        $app = $stmt->fetch();
        if (!$app || ($user['role'] === 'listener' && $app['user_id'] !== $user['id'])) {
            redirect('/');
        }
        render('application', [
            'user' => $user,
            'title' => 'Заявка на курс',
            'subtitle' => $app['course_code'] . ' · ' . $app['course_title'],
            'active' => $user['role'] === 'listener' ? '/' : '/?page=course-check',
            'crumbs' => $user['role'] === 'listener'
                ? [['/', 'Мои заявки'], [null, 'Заявка']]
                : [['/?page=course&id=' . urlencode($app['course_id']) . '&tab=listeners', 'Курс ' . $app['course_code']], [null, 'Заявка']],
            'view' => 'application',
            'app' => $app,
            'statement' => json_decode_array($app['statement_data']),
        ]);
        break;

    case 'my-schedule':
        if (!can_teach($user)) redirect('/');
        $stmt = $pdo->prepare('SELECT s.*, c.code AS course_code, p.title AS program_title
            FROM schedule_items s JOIN courses c ON c.id=s.course_id JOIN programs p ON p.id=c.program_id
            WHERE s.teacher_id=? ORDER BY s.session_date, s.start_time');
        $stmt->execute([$user['id']]);
        render('my_schedule', [
            'user' => $user,
            'title' => 'Расписание преподавателя',
            'active' => '/?page=my-schedule',
            'view' => 'my_schedule',
            'items' => $stmt->fetchAll(),
        ]);
        break;
}
