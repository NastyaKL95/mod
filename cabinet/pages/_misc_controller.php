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
            'courses' => array_merge(courses_for($pdo, $user, 'планирование'), courses_for($pdo, $user, 'комплектование')),
            'managers' => can_oversee($user) ? list_managers($pdo) : [],
            'programs' => list_programs($pdo),
            'utps' => all_utps($pdo),
            'filterStatus' => 'планирование',
        ]);
        break;

    case 'schedule-check':
        if (!can_manage($user)) redirect('/');
        $courses = array_values(array_filter(courses_for($pdo, $user), static function ($c) { return $c['schedule_check'] !== 'проверено'; }));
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
        foreach (courses_for($pdo, $user, 'комплектование') as $course) {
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
            'courses' => courses_for($pdo, $user),
        ]);
        break;

    case 'stats':
        if (!can_manage($user)) redirect('/');
        $filters = stats_filters_from_request($user);
        render('stats', [
            'user' => $user,
            'title' => 'Статистика',
            'subtitle' => 'Курсы и обученные: очно и дистант, финансирование, районы и образовательные организации, нагрузка преподавателей',
            'active' => '/?page=stats',
            'view' => 'stats',
            'filters' => $filters,
            'stats' => stats_collect($pdo, $filters, scope_manager_id($user)),
            'managers' => can_oversee($user) ? list_managers($pdo) : [],
        ]);
        break;

    case 'state-task':
        if (!can_oversee($user)) redirect('/');
        $years = state_task_years($pdo);
        $stYear = (int)($_GET['year'] ?? date('Y'));
        if ($stYear < 2000 || $stYear > 2100) {
            $stYear = (int)date('Y');
        }
        if (!in_array($stYear, $years, true)) {
            $years[] = $stYear;
            rsort($years);
        }
        $stKind = (string)($_GET['kind'] ?? '');
        $prevPlan = state_task_plan($pdo, $stYear - 1);
        render('state_task', [
            'user' => $user,
            'title' => 'Выполнение госзадания',
            'subtitle' => 'План и факт по слушателям и человеко-часам: курсы с финансированием «госзадание»',
            'active' => '/?page=state-task',
            'view' => 'state_task',
            'years' => $years,
            'metric' => ($_GET['metric'] ?? '') === 'h' ? 'h' : 'l',
            'st' => state_task_collect($pdo, $stYear, isset(state_task_kinds()[$stKind]) ? $stKind : ''),
            'plan' => state_task_plan($pdo, $stYear),
            'planMeta' => state_task_plan_meta($pdo, $stYear),
            'prevHasPlan' => (bool)array_filter(array_merge(...array_values(array_map('array_values', $prevPlan))), static function ($c) { return $c['listeners'] || $c['person_hours']; }),
            'canEditPlan' => can_oversee($user),
        ]);
        break;

    case 'registry':
        if (!can_print($user)) redirect('/');
        $filters = registry_filters_from_request();
        [$entries, $total] = registry_search($pdo, $filters, print_scope_id($user), 50);
        $years = $pdo->query('SELECT DISTINCT YEAR(printed_at) FROM applications WHERE printed_at IS NOT NULL ORDER BY 1 DESC')->fetchAll(PDO::FETCH_COLUMN);
        render('registry', [
            'user' => $user,
            'title' => 'Реестр выданных документов',
            'subtitle' => 'Напечатанные удостоверения и дипломы: поиск по номеру бланка, регистрационному номеру и ФИО',
            'active' => '/?page=registry',
            'view' => 'registry',
            'filters' => $filters,
            'entries' => $entries,
            'total' => $total,
            'perPage' => 50,
            'years' => $years,
            'duplicates' => number_duplicates($pdo),
        ]);
        break;

    case 'frdo':
        if (!can_print($user)) redirect('/');
        $filters = frdo_filters_from_request();
        $scope = print_scope_id($user);
        $rows = frdo_rows($pdo, $filters, $scope);
        $allRows = $filters['problems'] ? frdo_rows($pdo, array_merge($filters, ['problems' => false]), $scope) : $rows;
        render('frdo', [
            'user' => $user,
            'title' => 'Выгрузка в ФИС ФРДО',
            'subtitle' => 'Сведения о выданных удостоверениях и дипломах в формате шаблона ФРДО для ДПО',
            'active' => '/?page=frdo',
            'view' => 'frdo',
            'filters' => $filters,
            'rows' => $rows,
            'totalCount' => count($allRows),
            'problemCount' => count(array_filter($allRows, static function ($r) { return (bool)$r['problems']; })),
            'courses' => list_print_courses($pdo, $scope),
            'settings' => frdo_settings($pdo),
        ]);
        break;

    case 'numbering':
        if (!can_oversee($user)) redirect('/');
        $settings = numbering_settings($pdo);
        $preview = [];
        foreach (['certificate', 'diploma'] as $doc) {
            foreach (['blank', 'reg'] as $field) {
                $reserved = [];
                $preview[$doc][$field] = numbering_next($pdo, $settings, $doc, $field, $reserved);
            }
        }
        render('numbering', [
            'user' => $user,
            'title' => 'Нумерация документов',
            'subtitle' => 'Маски номера бланка и регистрационного номера для автоматической подстановки при печати',
            'active' => '/?page=numbering',
            'view' => 'numbering',
            'settings' => $settings,
            'preview' => $preview,
        ]);
        break;

    case 'print':
        if (!can_print($user)) redirect('/');
        $scope = print_scope_id($user);
        $courseId = (string)($_GET['course_id'] ?? '');
        $printCourse = null;
        if ($courseId !== '') {
            $printCourse = get_course($pdo, $courseId);
            if (!$printCourse || ($scope !== null && (string)$printCourse['manager_id'] !== $scope)) {
                flash_set('danger', 'Курс не найден или нет доступа');
                redirect(print_url());
            }
        }
        if (!$printCourse) {
            $printCourses = list_print_courses($pdo, $scope);
            render('print_courses', [
                'user' => $user,
                'title' => 'Печать удостоверений',
                'subtitle' => 'Выберите курс, чтобы присвоить номера и напечатать документы',
                'active' => '/?page=print',
                'view' => 'print_courses',
                'printCourses' => $printCourses,
            ]);
            break;
        }
        $queue = list_print_queue($pdo, $scope, $courseId);
        $settings = numbering_settings($pdo);
        $takenBlank = numbering_taken($pdo, 'blank');
        $takenReg = numbering_taken($pdo, 'reg');
        $resBlank = [];
        $resReg = [];
        $suggest = [];
        foreach ($queue as $item) {
            if ($item['printed_at']) {
                continue;
            }
            $kind = $item['program_kind'] === 'ПП' ? 'diploma' : 'certificate';
            $suggest[$item['id']] = [
                'blank' => app_doc_number($item) === '' ? numbering_next($pdo, $settings, $kind, 'blank', $resBlank, $takenBlank) : null,
                'reg' => trim((string)$item['registration_number']) === '' ? numbering_next($pdo, $settings, $kind, 'reg', $resReg, $takenReg) : null,
            ];
        }
        $docKind = print_doc_for_course($pdo, $printCourse);
        $variants = doc_variants($pdo);
        render('print', [
            'user' => $user,
            'title' => 'Курс ' . $printCourse['code'],
            'subtitle' => $printCourse['program_title'],
            'active' => '/?page=print',
            'view' => 'print',
            'crumbs' => [[print_url(), 'Печать удостоверений'], [null, 'Курс ' . $printCourse['code']]],
            'course' => $printCourse,
            'docKind' => $docKind,
            'queue' => $queue,
            'suggest' => $suggest,
            'variants' => $variants[$docKind] ?? [],
            'pdf' => pdf_available(),
        ]);
        break;

    case 'apply':
        $available = array_values(array_filter(
            list_courses($pdo),
            static function ($c) { return in_array($c['status'], ['комплектование', 'планирование', 'текущий'], true); }));
        $wanted = (string)($_GET['course'] ?? '');
        usort($available, static function ($a, $b) use ($wanted) { return ($b['id'] === $wanted) <=> ($a['id'] === $wanted); });
        $mine = user_applications($pdo, $user['id']);
        $mineIds = array_column($mine, 'course_id');
        $available = array_values(array_filter($available, static function ($c) use ($pdo, $user) {
            return (string)$c['manager_id'] !== (string)$user['id'] && !user_teaches_course($pdo, $user, $c['id']);
        }));
        $filters = course_filters_from_request(['q', 'kind', 'category', 'format', 'department', 'funding', 'hours', 'from', 'to']);
        $filterOptions = course_filter_options($available);
        $available = course_filter_apply($available, $filters);
        $byCourse = sessions_for_courses($pdo, array_column($available, 'id'));
        foreach ($available as &$courseRow) {
            $courseRow['sessions'] = $byCourse[$courseRow['id']] ?? [];
        }
        unset($courseRow);
        render('apply', [
            'filters' => $filters,
            'filterOptions' => $filterOptions,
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
        $stmt = $pdo->prepare('SELECT a.*, c.code AS course_code, p.title AS course_title, p.kind AS program_kind, c.hours
            FROM applications a JOIN courses c ON c.id=a.course_id JOIN programs p ON p.id=c.program_id WHERE a.id=?');
        $stmt->execute([$id]);
        $app = $stmt->fetch();
        if (!$app) {
            redirect('/');
        }
        $ownApp = is_own_application($user, $app);
        $appCourse = get_course($pdo, $app['course_id']);
        $canManageApp = $appCourse && user_can_manage_course($user, $appCourse);
        if (!$ownApp && !$canManageApp) {
            flash_set('danger', 'Нет доступа к этой заявке');
            redirect('/');
        }
        $ownerStmt = $pdo->prepare('SELECT id, full_name, phone, district, email FROM users WHERE id = ?');
        $ownerStmt->execute([(string)$app['user_id']]);
        $owner = $ownerStmt->fetch() ?: ['id' => $app['user_id'], 'full_name' => '', 'phone' => '', 'district' => '', 'email' => ''];
        $statementRaw = json_decode_array($app['statement_data']);
        $statement = statement_prefill($statementRaw, $owner);
        $prefilled = empty($statementRaw) && (
            trim((string)($statement['phone'] ?? '')) !== ''
            || trim((string)($statement['district'] ?? '')) !== ''
            || trim((string)($statement['diploma_lastname'] ?? '')) !== ''
        );
        $snilsDupes = [];
        if (!empty($statement['snils'])) {
            $snilsDupes = snils_duplicates($pdo, (string)$statement['snils'], (string)$app['id'], (string)$app['user_id']);
        }
        $files = application_files($pdo, $app['id']);
        $appSessions = (($app['program_kind'] ?? '') === 'ПП') ? list_course_sessions($pdo, (string)$app['course_id']) : [];
        render('application', [
            'user' => $user,
            'title' => 'Заявка на курс',
            'subtitle' => $app['course_code'] . ' · ' . $app['course_title'],
            'active' => $ownApp ? '/' : '/?page=course-check',
            'ownApp' => $ownApp,
            'ownerDistrict' => (string)($owner['district'] ?? ''),
            'ownerProfile' => $owner,
            'statementPrefilled' => $prefilled,
            'snilsDupes' => $snilsDupes,
            'canManageApp' => $canManageApp,
            'crumbs' => $ownApp
                ? [['/', 'Мои заявки'], [null, 'Заявка']]
                : [['/?page=course&id=' . urlencode($app['course_id']) . '&tab=listeners', 'Курс ' . $app['course_code']], [null, 'Заявка']],
            'view' => 'application',
            'app' => $app,
            'appSessions' => $appSessions,
            'statement' => $statement,
            'files' => $files,
            'steps' => listener_steps($app, $files),
            'docKind' => print_doc_for_course($pdo, get_course($pdo, $app['course_id'])),
            'pdf' => pdf_available(),
        ]);
        break;

    case 'my-schedule':
        $learn = ($user['ws'] ?? '') === 'learn';
        if (!$learn && !can_teach($user)) redirect('/');
        if ($learn) {
            $stmt = $pdo->prepare("SELECT s.*, c.code AS course_code, p.title AS program_title, p.kind AS program_kind,
                    u.full_name AS teacher_name, cs.number AS session_number, cs.title AS session_title
                FROM applications a
                JOIN schedule_items s ON s.course_id = a.course_id
                JOIN courses c ON c.id = s.course_id
                JOIN programs p ON p.id = c.program_id
                LEFT JOIN users u ON u.id = s.teacher_id
                LEFT JOIN course_sessions cs ON cs.id = s.course_session_id
                WHERE a.user_id = ? AND a.status IN ('accepted','enrolled','completed')
                  AND (s.group_id IS NULL OR a.group_id IS NULL OR s.group_id = a.group_id)
                ORDER BY s.session_date, s.start_time");
            $stmt->execute([$user['id']]);
            render('my_schedule', [
                'user' => $user,
                'title' => 'Моё расписание',
                'subtitle' => 'Занятия курсов, на которые вы записаны: дата, время, аудитория и сессия',
                'active' => '/?page=my-schedule',
                'view' => 'my_schedule',
                'items' => $stmt->fetchAll(),
                'listenerSchedule' => true,
            ]);
            break;
        }
        $stmt = $pdo->prepare('SELECT s.*, c.code AS course_code, p.title AS program_title,
                cs.number AS session_number, cs.title AS session_title
            FROM schedule_items s JOIN courses c ON c.id=s.course_id JOIN programs p ON p.id=c.program_id
            LEFT JOIN course_sessions cs ON cs.id = s.course_session_id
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

    case 'calendar':
        if (!can_teach($user)) redirect('/');
        $mode = ($_GET['view'] ?? 'week') === 'month' ? 'month' : 'week';
        $date = (string)($_GET['date'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) {
            $date = date('Y-m-d');
        }
        if ($mode === 'week') {
            $from = week_start($date);
            $to = date('Y-m-d', strtotime($from . ' +6 days'));
            $gridFrom = $from;
            $gridTo = $to;
            $prev = date('Y-m-d', strtotime($from . ' -7 days'));
            $next = date('Y-m-d', strtotime($from . ' +7 days'));
        } else {
            $from = date('Y-m-01', strtotime($date));
            $to = date('Y-m-t', strtotime($date));
            $gridFrom = week_start($from);
            $gridTo = date('Y-m-d', strtotime(week_start($to) . ' +6 days'));
            $prev = date('Y-m-d', strtotime($from . ' -1 month'));
            $next = date('Y-m-d', strtotime($from . ' +1 month'));
        }
        $all = schedule_between($pdo, $gridFrom, $gridTo);
        $conflicts = schedule_conflicts($all);
        if (can_manage($user)) {
            $scope = scope_manager_id($user);
            $visible = array_values(array_filter($all, static function ($s) use ($scope, $user) {
                return $scope === null || (string)$s['manager_id'] === $scope || (string)$s['teacher_id'] === (string)$user['id'];
            }));
        } else {
            $visible = array_values(array_filter($all, static function ($s) use ($user) {
                return (string)$s['teacher_id'] === (string)$user['id'];
            }));
        }
        $filters = [
            'course' => (string)($_GET['course'] ?? ''),
            'teacher' => (string)($_GET['teacher'] ?? ''),
            'room' => trim((string)($_GET['room'] ?? '')),
            'conflicts' => ($_GET['conflicts'] ?? '') === '1',
        ];
        $courseOpts = [];
        $teacherOpts = [];
        $roomOpts = [];
        foreach ($visible as $s) {
            $courseOpts[$s['course_code']] = $s['course_code'] . ' · ' . $s['program_title'];
            if (!empty($s['teacher_id'])) {
                $teacherOpts[$s['teacher_id']] = (string)$s['teacher_name'];
            }
            if (trim((string)$s['room']) !== '') {
                $roomOpts[normalize_room($s['room'])] = trim((string)$s['room']);
            }
        }
        ksort($courseOpts);
        asort($teacherOpts);
        asort($roomOpts);
        $shown = array_values(array_filter($visible, static function ($s) use ($filters, $conflicts) {
            return ($filters['course'] === '' || $s['course_code'] === $filters['course'])
                && ($filters['teacher'] === '' || (string)$s['teacher_id'] === $filters['teacher'])
                && ($filters['room'] === '' || normalize_room($s['room']) === normalize_room($filters['room']))
                && (!$filters['conflicts'] || isset($conflicts[$s['id']]));
        }));
        $byDay = [];
        foreach ($shown as $i => $s) {
            $shown[$i]['_b'] = session_bounds($s['start_time'], $s['hours']);
            $byDay[$s['session_date']][] = $shown[$i];
        }
        $conflictList = array_values(array_filter($shown, static function ($s) use ($conflicts, $from, $to) {
            return isset($conflicts[$s['id']]) && $s['session_date'] >= $from && $s['session_date'] <= $to;
        }));
        $periodLabel = $mode === 'week'
            ? format_date($from) . ' — ' . format_date($to)
            : month_name_ru((int)date('n', strtotime($from))) . ' ' . date('Y', strtotime($from));
        render('calendar', [
            'user' => $user,
            'title' => 'Расписание',
            'subtitle' => can_manage($user) ? 'Календарь занятий и проверка накладок по преподавателям и аудиториям' : 'Ваши занятия по всем курсам',
            'active' => '/?page=calendar',
            'view' => 'calendar',
            'mode' => $mode,
            'date' => $date,
            'from' => $from,
            'to' => $to,
            'gridFrom' => $gridFrom,
            'gridTo' => $gridTo,
            'prev' => $prev,
            'next' => $next,
            'periodLabel' => $periodLabel,
            'byDay' => $byDay,
            'conflicts' => $conflicts,
            'conflictList' => $conflictList,
            'filters' => $filters,
            'courseOpts' => $courseOpts,
            'teacherOpts' => $teacherOpts,
            'roomOpts' => $roomOpts,
            'shownCount' => count($shown),
        ]);
        break;
}
