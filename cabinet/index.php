<?php
declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/data.php';

$page = $_GET['page'] ?? 'home';
$user = current_user($pdo);

if ($page === 'home' && !$user) {
    render_auth('landing', ['title' => 'Кабинет комплектования']);
    exit;
}

if (in_array($page, ['login', 'register'], true)) {
    if ($user) {
        redirect('/');
    }
    render_auth($page, ['title' => $page === 'login' ? 'Вход' : 'Регистрация']);
    exit;
}

$user = require_login($pdo);

switch ($page) {
    case 'home':
        require __DIR__ . '/pages/_dashboard_controller.php';
        break;
    case 'programs':
        if (!can_manage($user)) redirect('/');
        render('programs', [
            'user' => $user,
            'title' => 'Образовательные программы',
            'subtitle' => 'Программы повышения квалификации и профессиональной переподготовки',
            'active' => '/?page=programs',
            'view' => 'programs',
            'programs' => list_programs($pdo),
        ]);
        break;
    case 'courses':
        if (!can_manage($user) && $user['role'] !== 'printer') redirect('/');
        $status = $_GET['status'] ?? null;
        $titles = [
            'текущий' => 'Текущие курсы',
            'отменен' => 'Отмененные курсы',
            'завершен' => 'Завершенные курсы',
            'комплектование' => 'Комплектование',
        ];
        $title = $titles[(string)$status] ?? 'Все курсы';
        render('courses', [
            'user' => $user,
            'title' => $title,
            'active' => $status ? '/?page=courses&status=' . urlencode($status) : '/?page=courses',
            'view' => 'courses',
            'courses' => list_courses($pdo, $status),
            'programs' => list_programs($pdo),
            'utps' => all_utps($pdo),
            'filterStatus' => $status,
        ]);
        break;
    case 'course':
        require __DIR__ . '/pages/_course_controller.php';
        break;
    case 'program':
        require __DIR__ . '/pages/_program_controller.php';
        break;
    case 'search':
        if (!can_manage($user)) redirect('/');
        $q = trim((string)($_GET['q'] ?? ''));
        render('search', [
            'user' => $user,
            'title' => 'Поиск',
            'subtitle' => $q === '' ? 'Введите запрос' : '«' . $q . '»',
            'active' => '',
            'view' => 'search',
            'q' => $q,
            'foundCourses' => $q === '' ? [] : search_courses($pdo, $q),
            'foundApps' => $q === '' ? [] : search_applications($pdo, $q),
        ]);
        break;
    case 'planning':
    case 'schedule-check':
    case 'course-check':
    case 'reports':
    case 'print':
    case 'apply':
    case 'application':
    case 'my-schedule':
        require __DIR__ . '/pages/_misc_controller.php';
        break;
    default:
        http_response_code(404);
        echo 'Страница не найдена';
}
