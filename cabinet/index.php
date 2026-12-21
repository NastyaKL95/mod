<?php
declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/data.php';

$page = $_GET['page'] ?? 'home';
$user = current_user($pdo);

if (isset($_GET['course']) && in_array($page, ['login', 'register', 'open-courses'], true)) {
    remember_wanted_course((string)$_GET['course']);
}

if ($page === 'home' && !$user) {
    render_auth('landing', ['title' => 'Кабинет комплектования', 'openCourses' => open_courses_with_sessions($pdo)]);
    exit;
}

if ($page === 'schedule-plan') {
    $years = schedule_plan_years($pdo);
    $year = (string)($_GET['year'] ?? '');
    if ($year === '' || !in_array($year, $years, true)) {
        $year = schedule_plan_default_year($years);
    }
    $filters = schedule_plan_filters_from_request();
    $courses = schedule_plan_courses($pdo, $year, $filters);
    $viewMode = (string)($_GET['view'] ?? 'list');
    if (!in_array($viewMode, ['list', 'calendar'], true)) {
        $viewMode = 'list';
    }
    $calMode = (string)($_GET['cal'] ?? 'year');
    if (!in_array($calMode, ['year', 'month'], true)) {
        $calMode = 'year';
    }
    $calDate = (string)($_GET['date'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $calDate)) {
        $calDate = schedule_plan_calendar_year($year, $courses) . date('-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $calDate)) {
            $calDate = date('Y-m-d');
        }
    }
    $planVars = [
        'title' => 'План-график курсов на ' . $year . ' год',
        'subtitle' => 'Сроки, формы и категории слушателей по курсам учебного года',
        'year' => $year,
        'years' => $years,
        'filters' => $filters,
        'filterOptions' => schedule_plan_filter_options($pdo, $year),
        'courses' => $courses,
        'summary' => schedule_plan_summary($courses),
        'pdf' => pdf_available(),
        'viewMode' => $viewMode,
        'calMode' => $calMode,
        'calDate' => $calDate,
        'view' => 'schedule_plan',
        'active' => '/?page=schedule-plan',
    ];
    if ($user) {
        render('schedule_plan', $planVars + ['user' => $user]);
    } else {
        render_auth('schedule_plan', $planVars);
    }
    exit;
}

if ($page === 'open-courses') {
    $searchQuery = array_diff_key($_GET, ['page' => 1, 'course' => 1, 'when' => 1, 'view' => 1, 'cal' => 1, 'date' => 1]);
    if ($user) {
        redirect(can_manage($user)
            ? '/?' . http_build_query(['page' => 'courses', 'status' => 'комплектование'] + $searchQuery)
            : '/?' . http_build_query(['page' => 'apply'] + $searchQuery));
    }
    $catalog = public_courses($pdo);
    $filters = course_filters_from_request(['q', 'when', 'kind', 'category', 'format', 'department', 'funding', 'hours', 'from', 'to']);
    $viewMode = (string)($_GET['view'] ?? 'list');
    if (!in_array($viewMode, ['list', 'calendar'], true)) {
        $viewMode = 'list';
    }
    $calMode = (string)($_GET['cal'] ?? 'month');
    if (!in_array($calMode, ['week', 'month'], true)) {
        $calMode = 'month';
    }
    $calDate = (string)($_GET['date'] ?? date('Y-m-d'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $calDate)) {
        $calDate = date('Y-m-d');
    }
    render_auth('open_courses', [
        'title' => 'Курсы ИРО Забайкальского края',
        'filters' => $filters,
        'filterOptions' => course_filter_options($catalog),
        'found' => course_filter_apply($catalog, $filters),
        'viewMode' => $viewMode,
        'calMode' => $calMode,
        'calDate' => $calDate,
    ]);
    exit;
}

if (in_array($page, ['login', 'register'], true)) {
    if ($user) {
        redirect(after_auth_url($user));
    }
    render_auth($page, ['title' => $page === 'login' ? 'Вход' : 'Регистрация']);
    exit;
}

if ($page === 'org-access') {
    if ($user) {
        redirect((int)$user['org_reps'] > 0 && !isset($_GET['more']) ? '/?ws=org' : '/?page=org-request');
    }
    render_auth('org_access', ['title' => 'Доступ для образовательных организаций']);
    exit;
}

if ($page === 'org-access-sent') {
    $sent = $_SESSION['org_access_sent'] ?? null;
    if (!$sent) {
        redirect('/?page=org-access');
    }
    render_auth('org_access_done', ['title' => 'Заявка отправлена', 'doneTitle' => 'Заявка отправлена', 'doneOk' => true, 'doneText' => [
        'Мы отправили письмо на ' . $sent['email'] . '. Перейдите по ссылке из письма, чтобы подтвердить почту — без этого заявка не попадёт к сотрудникам ИРО.',
        'После проверки вы получите письмо о решении и сможете входить в кабинет по почте и паролю, раздел «Моя организация» (' . $sent['org'] . ').',
        'Письмо не пришло? Проверьте папку «Спам».',
    ]]);
    exit;
}

if ($page === 'org-access-confirm') {
    $req = org_access_confirm($pdo, (string)($_GET['token'] ?? ''));
    render_auth('org_access_done', $req ? ['title' => 'Почта подтверждена', 'doneTitle' => 'Почта подтверждена', 'doneOk' => true, 'doneText' => $req['status'] === 'approved'
        ? ['Доступ уже выдан: войдите в кабинет по почте ' . $req['email'] . ' и паролю.']
        : ['Заявка на доступ ответственного от организации «' . $req['org_name'] . '» передана сотрудникам ИРО.', 'Когда её рассмотрят, на ' . $req['email'] . ' придёт письмо с решением.']]
        : ['title' => 'Ссылка недействительна', 'doneTitle' => 'Ссылка недействительна', 'doneOk' => false, 'doneText' => [
            'Ссылка устарела, уже использована для отклонённой заявки или скопирована не полностью.',
            'Подайте заявку повторно — это займёт пару минут.',
        ]]);
    exit;
}

if ($page === 'forgot') {
    render_auth('forgot', ['title' => 'Восстановление пароля']);
    exit;
}

if ($page === 'reset') {
    $token = (string)($_GET['token'] ?? '');
    render_auth('reset', ['title' => 'Новый пароль', 'token' => $token, 'resetUser' => password_reset_user($pdo, $token)]);
    exit;
}

$user = require_login($pdo);

if (isset($_GET['ws'])) {
    $ws = (string)$_GET['ws'];
    if (in_array($ws, $user['workspaces'], true)) {
        $_SESSION['ws'] = $ws;
    }
    redirect('/');
}

if (trim((string)($user['district'] ?? '')) === '' && $page !== 'profile') {
    flash_set('warn', 'Укажите ваш район (городской округ) — это обязательное поле профиля.');
    redirect('/?page=profile');
}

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
        if (!can_manage($user) && !has_role($user, 'printer')) redirect('/');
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
            'courses' => courses_for($pdo, $user, $status),
            'managers' => can_oversee($user) ? list_managers($pdo) : [],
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
            'foundCourses' => $q === '' ? [] : search_courses($pdo, $q, scope_manager_id($user)),
            'foundApps' => $q === '' ? [] : search_applications($pdo, $q, scope_manager_id($user)),
        ]);
        break;
    case 'users':
        if (!is_admin($user)) redirect('/');
        $roleFilter = (string)($_GET['role'] ?? '');
        if (!in_array($roleFilter, users_filter_roles(), true)) {
            $roleFilter = '';
        }
        $roleCounts = users_role_counts($pdo);
        render('users', [
            'user' => $user,
            'title' => 'Пользователи',
            'subtitle' => 'Учётные записи и роли сотрудников и слушателей',
            'active' => '/?page=users',
            'view' => 'users',
            'roleFilter' => $roleFilter,
            'roleCounts' => $roleCounts,
            'users' => list_users($pdo, $roleFilter),
            'locked' => locked_emails($pdo),
        ]);
        break;
    case 'signers':
        if (!is_admin($user)) redirect('/');
        $checkDate = (string)($_GET['date'] ?? '');
        render('signers', [
            'user' => $user,
            'title' => 'Ректор и замещения',
            'subtitle' => 'Кто подписывает документы: ректор или исполняющий обязанности на время отпуска, командировки, отгула',
            'active' => '/?page=signers',
            'view' => 'signers',
            'settings' => rector_settings($pdo),
            'deputies' => list_rector_deputies($pdo),
            'todaySigner' => document_signer($pdo, null),
            'checkSigner' => document_signer($pdo, preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkDate) ? $checkDate : null),
            'staffNames' => array_column(staff_users($pdo), 'full_name'),
        ]);
        break;
    case 'orgs':
        if (!is_admin($user)) redirect('/');
        $orgDistrict = (string)($_GET['district'] ?? '');
        $orgType = (string)($_GET['type'] ?? '');
        $where = ['1=1'];
        $args = [];
        if ($orgDistrict !== '') {
            $where[] = 'district = ?';
            $args[] = $orgDistrict;
        }
        if ($orgType !== '') {
            $where[] = 'org_type = ?';
            $args[] = $orgType;
        }
        $orgFlag = (string)($_GET['flag'] ?? '');
        if ($orgFlag === 'noinn') {
            $where[] = "inn = ''";
        } elseif ($orgFlag === 'missing') {
            $where[] = 'missing_since IS NOT NULL';
        } elseif ($orgFlag === 'reps') {
            $where[] = 'EXISTS(SELECT 1 FROM org_reps r WHERE r.org_id = edu_orgs.id)';
        }
        $stmt = $pdo->prepare('SELECT edu_orgs.*, (SELECT COUNT(*) FROM org_reps r WHERE r.org_id = edu_orgs.id) AS reps FROM edu_orgs WHERE ' . implode(' AND ', $where) . ' ORDER BY active DESC, district, name');
        $stmt->execute($args);
        $unmatched = $pdo->query("SELECT MIN(id) AS id, sg_province, COUNT(*) AS n FROM edu_orgs WHERE district = '' AND sg_province <> '' GROUP BY sg_province ORDER BY sg_province")->fetchAll();
        render('orgs', [
            'user' => $user,
            'title' => 'Образовательные организации',
            'subtitle' => 'Справочник мест работы слушателей: выбор в заявлении и статистика по организациям',
            'active' => '/?page=dicts',
            'view' => 'orgs',
            'pg' => paginate(list_filter($stmt->fetchAll(), ['name', 'city', 'sg_province', 'inn', 'full_name', 'old_names']), 50),
            'openapiOn' => sg_openapi_enabled(),
            'orgNoInn' => (int)$pdo->query("SELECT COUNT(*) FROM edu_orgs WHERE active = 1 AND inn = ''")->fetchColumn(),
            'orgMissing' => (int)$pdo->query('SELECT COUNT(*) FROM edu_orgs WHERE missing_since IS NOT NULL')->fetchColumn(),
            'orgWithReps' => (int)$pdo->query('SELECT COUNT(DISTINCT org_id) FROM org_reps')->fetchColumn(),
            'orgSearchAt' => $pdo->query("SELECT v FROM app_meta WHERE k = 'edu_orgs.search_at'")->fetchColumn() ?: null,
            'orgDistrict' => $orgDistrict,
            'orgType' => $orgType,
            'orgFlag' => $orgFlag,
            'orgTotal' => edu_orgs_count($pdo),
            'orgSample' => (int)$pdo->query("SELECT COUNT(*) FROM edu_orgs WHERE source = 'sample'")->fetchColumn() > 0,
            'orgUpdated' => $pdo->query("SELECT MAX(updated_at) FROM edu_orgs WHERE source = 'zabedu'")->fetchColumn() ?: null,
            'unmatched' => $unmatched,
        ]);
        break;
    case 'org-requests':
        if (!is_admin($user)) redirect('/');
        $oarTab = ($_GET['tab'] ?? '') === 'done' ? 'done' : 'pending';
        render('org_requests', [
            'user' => $user,
            'title' => 'Доступ образовательных организаций',
            'subtitle' => 'Заявки ответственных от ОО: после подтверждения ответственный видит обучение сотрудников своей организации',
            'active' => '/?page=dicts',
            'view' => 'org_requests',
            'oarTab' => $oarTab,
            'requests' => org_access_list($pdo, $oarTab),
        ]);
        break;
    case 'org':
        $org = edu_org_get($pdo, (string)($_GET['id'] ?? ''));
        if (!$org || !user_can_view_org($pdo, $user, (string)$org['id'])) {
            flash_set('danger', 'Организация не найдена или нет доступа');
            redirect('/');
        }
        require __DIR__ . '/pages/_org_controller.php';
        break;
    case 'dicts':
        if (!is_admin($user)) redirect('/');
        $catalog = dict_catalog();
        $dict = (string)($_GET['dict'] ?? 'districts');
        if (!isset($catalog[$dict])) {
            $dict = 'districts';
        }
        $items = dict_items($pdo, $dict);
        foreach ($items as &$item) {
            $item['used'] = dict_usage_count($pdo, $dict, (string)$item['value']);
        }
        unset($item);
        $counts = [];
        foreach ($pdo->query('SELECT dict, COUNT(*) AS n, SUM(active) AS a FROM dict_items GROUP BY dict') as $row) {
            $counts[$row['dict']] = [(int)$row['n'], (int)$row['a']];
        }
        $have = array_column($items, 'value');
        render('dicts', [
            'user' => $user,
            'title' => 'Справочники',
            'subtitle' => 'Списки значений, из которых выбирают в формах кабинета',
            'active' => '/?page=dicts',
            'view' => 'dicts',
            'catalog' => $catalog,
            'dict' => $dict,
            'items' => $items,
            'counts' => $counts,
            'unlisted' => array_values(array_filter(dict_used_values($pdo, $dict), static function ($v) use ($have) { return !in_array($v, $have, true); })),
        ]);
        break;
    case 'user':
        if (!is_admin($user)) redirect('/');
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([(string)($_GET['id'] ?? '')]);
        $target = $stmt->fetch();
        if (!$target) {
            flash_set('danger', 'Пользователь не найден');
            redirect('/?page=users');
        }
        $target['roles'] = user_system_roles($pdo, (string)$target['id']);
        $target = array_merge($target, user_course_counts($pdo, (string)$target['id']));
        render('user', [
            'user' => $user,
            'title' => $target['full_name'],
            'subtitle' => 'Роли в системе и на курсах',
            'active' => '/?page=users',
            'crumbs' => [['/?page=users', 'Пользователи'], [null, $target['full_name']]],
            'view' => 'user',
            'target' => $target,
            'self' => $target['id'] === $user['id'],
            'courseRoles' => user_course_roles($pdo, (string)$target['id']),
            'allCourses' => array_values(array_filter(list_courses($pdo), static function ($c) { return !in_array($c['status'], ['завершен', 'отменен'], true); })),
        ]);
        break;
    case 'audit':
        if (!is_admin($user)) redirect('/');
        $filters = audit_filters_from_request();
        [$entries, $total] = audit_search($pdo, $filters, 50);
        render('audit', [
            'user' => $user,
            'title' => 'Журнал действий',
            'subtitle' => 'Кто, когда и что изменил в кабинете',
            'active' => '/?page=audit',
            'view' => 'audit',
            'filters' => $filters,
            'entries' => $entries,
            'total' => $total,
            'perPage' => 50,
            'auditUsers' => $pdo->query('SELECT DISTINCT user_id, user_name FROM audit_log WHERE user_id IS NOT NULL ORDER BY user_name')->fetchAll(),
            'auditCourse' => $filters['course_id'] !== '' ? get_course($pdo, $filters['course_id']) : null,
        ]);
        break;
    case 'templates':
        if (!is_admin($user)) redirect('/');
        $docs = document_types();
        $placeholders = [];
        foreach (array_keys($docs) as $docId) {
            try {
                $placeholders[$docId] = docx_template_placeholders(template_path($docId));
            } catch (Throwable $e) {
                $placeholders[$docId] = null;
            }
        }
        $storageDir = documents_storage_dir();
        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0775, true);
        }
        render('templates', [
            'user' => $user,
            'title' => 'Шаблоны документов',
            'subtitle' => 'Приказы, ведомости, удостоверения и дипломы формируются из этих шаблонов Word',
            'active' => '/?page=templates',
            'view' => 'templates',
            'docs' => $docs,
            'records' => doc_template_records($pdo),
            'placeholders' => $placeholders,
            'courses' => list_courses($pdo),
            'storageDir' => $storageDir,
            'storageWritable' => is_dir($storageDir) && is_writable($storageDir),
            'variants' => doc_variants($pdo),
            'pdf' => pdf_available(),
        ]);
        break;
    case 'moodle':
        if (!is_admin($user)) redirect('/');
        $linked = $pdo->query('SELECT c.id, c.code, c.status, c.moodle_course_id, p.title AS program_title,
            (SELECT COUNT(*) FROM applications a WHERE a.course_id = c.id AND a.moodle_state = \'active\') AS active_cnt,
            (SELECT COUNT(*) FROM applications a WHERE a.course_id = c.id AND a.moodle_error IS NOT NULL) AS error_cnt
            FROM courses c JOIN programs p ON p.id = c.program_id WHERE c.moodle_course_id IS NOT NULL ORDER BY c.start_date DESC, c.code LIMIT 200')->fetchAll();
        render('moodle', [
            'user' => $user,
            'title' => 'Дистанционное обучение (Moodle)',
            'subtitle' => 'Зачисление слушателей в Moodle, итоги обучения и вход без второго пароля',
            'active' => '/?page=moodle',
            'view' => 'moodle',
            'moodleCfg' => moodle_config(),
            'configured' => moodle_configured(),
            'check' => $_SESSION['_moodle_check'] ?? null,
            'linked' => $linked,
            'errors' => moodle_recent_errors($pdo),
        ]);
        unset($_SESSION['_moodle_check']);
        break;
    case 'mail':
        if (!is_admin($user)) redirect('/');
        $mailStatus = (string)($_GET['status'] ?? '');
        if (!in_array($mailStatus, ['', 'sent', 'failed', 'logged', 'sending'], true)) {
            $mailStatus = '';
        }
        $previewEvent = (string)($_GET['preview'] ?? 'course_reminder');
        if (!isset(mail_events()[$previewEvent])) {
            $previewEvent = 'course_reminder';
        }
        $previewMsg = mail_compose_event($previewEvent, mail_preview_sample());
        $counts = $pdo->query('SELECT status, COUNT(*) FROM mail_log GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
        render('mail', [
            'user' => $user,
            'title' => 'Почта и уведомления',
            'subtitle' => 'Письма слушателям и руководителям, восстановление пароля',
            'active' => '/?page=mail',
            'view' => 'mail',
            'mailCfg' => mail_config(),
            'configured' => mail_configured(),
            'settings' => mail_settings($pdo),
            'log' => mail_log_recent($pdo, MAIL_LOG_SHOWN, $mailStatus),
            'mailStatus' => $mailStatus,
            'counts' => $counts,
            'previewEvent' => $previewEvent,
            'previewMsg' => $previewMsg,
        ]);
        break;
    case 'org-request':
        render('org_request', [
            'user' => $user,
            'title' => 'Доступ ответственного от ОО',
            'subtitle' => 'Видеть, как сотрудники вашей школы или детского сада проходят курсы ИРО',
            'active' => '/?page=org-request',
            'view' => 'org_request',
            'repOrgs' => user_rep_orgs($pdo, (string)$user['id']),
            'myRequests' => org_access_user_requests($pdo, (string)$user['id']),
        ]);
        break;
    case 'profile':
        render('profile', [
            'user' => $user,
            'title' => 'Профиль',
            'subtitle' => role_label($user['role']) . ' · ' . $user['email'],
            'active' => '/?page=profile',
            'view' => 'profile',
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
    case 'calendar':
    case 'stats':
    case 'state-task':
    case 'registry':
    case 'numbering':
    case 'frdo':
        require __DIR__ . '/pages/_misc_controller.php';
        break;
    default:
        http_response_code(404);
        echo 'Страница не найдена';
}
