<?php
declare(strict_types=1);

$id = $_GET['id'] ?? '';
$tab = $_GET['tab'] ?? 'course';
$course = get_course($pdo, $id);
if (!$course) {
    flash_set('danger', 'Курс не найден');
    redirect('/?page=courses');
}

$canEdit = user_can_manage_course($user, $course);
if (!$canEdit && !user_teaches_course($pdo, $user, $course['id'])) {
    flash_set('danger', 'Нет доступа к этому курсу');
    redirect('/');
}
if (!$canEdit && $tab !== 'schedule') {
    $tab = 'schedule';
}

$showSessions = $canEdit && course_shows_sessions($pdo, $course);
if ($tab === 'sessions' && !$showSessions) {
    $tab = 'course';
}

$vars = [
    'user' => $user,
    'title' => $course['program_title'],
    'subtitle' => 'Курс ' . $course['code'] . ($course['utp_name'] ? ' · УТП: ' . $course['utp_name'] : ' · УТП не выбран'),
    'active' => '/?page=courses',
    'canEdit' => $canEdit,
    'showSessions' => $showSessions,
    'crumbs' => $canEdit
        ? [['/?page=courses', 'Курсы'], [null, 'Курс ' . $course['code']]]
        : [['/', 'Мои курсы'], [null, 'Курс ' . $course['code']]],
    'course' => $course,
    'tab' => $tab,
];

switch ($tab) {
    case 'sessions':
        $sessions = list_course_sessions($pdo, $id);
        $counts = $pdo->prepare('SELECT course_session_id, COUNT(*) AS n FROM schedule_items WHERE course_id = ? AND course_session_id IS NOT NULL GROUP BY course_session_id');
        $counts->execute([$id]);
        $lessonMap = [];
        foreach ($counts->fetchAll() as $row) {
            $lessonMap[$row['course_session_id']] = (int)$row['n'];
        }
        foreach ($sessions as &$sessionRow) {
            $sessionRow['lessons'] = $lessonMap[$sessionRow['id']] ?? 0;
        }
        unset($sessionRow);
        $editId = (string)($_GET['session'] ?? '');
        $editSession = null;
        foreach ($sessions as $sessionRow) {
            if ($sessionRow['id'] === $editId) {
                $editSession = $sessionRow;
                break;
            }
        }
        $vars['view'] = 'course_sessions';
        $vars['sessions'] = $sessions;
        $vars['editSession'] = $editSession;
        $vars['nextNumber'] = course_session_next_number($pdo, $id);
        render('course_sessions', $vars);
        break;
    case 'groups':
        $vars['view'] = 'course_groups';
        $vars['groups'] = list_groups($pdo, $id);
        render('course_groups', $vars);
        break;
    case 'listeners':
        $vars['view'] = 'course_listeners';
        $vars['apps'] = list_applications($pdo, $id);
        $vars['groups'] = list_groups($pdo, $id);
        $vars['scans'] = course_file_summary($pdo, $id);
        $stmt = $pdo->prepare("SELECT u.id, u.full_name FROM users u JOIN course_teachers ct ON ct.teacher_id=u.id WHERE ct.course_id=?");
        $stmt->execute([$id]);
        $vars['assignedTeachers'] = $stmt->fetchAll();
        $vars['allTeachers'] = staff_users($pdo);
        render('course_listeners', $vars);
        break;
    case 'schedule':
        $allItems = list_schedule($pdo, $id);
        $sessions = list_course_sessions($pdo, $id);
        $filterSession = (string)($_GET['session'] ?? '');
        $sessionIds = array_column($sessions, 'id');
        if ($filterSession !== '' && !in_array($filterSession, $sessionIds, true)) {
            $filterSession = '';
        }
        $items = $filterSession === '' ? $allItems : array_values(array_filter($allItems, static function ($item) use ($filterSession) {
            return (string)($item['course_session_id'] ?? '') === $filterSession;
        }));
        $editId = (string)($_GET['lesson'] ?? '');
        $editItem = null;
        foreach ($allItems as $item) {
            if ($item['id'] === $editId) {
                $editItem = $item;
                break;
            }
        }
        $vars['view'] = 'course_schedule';
        $vars['items'] = $items;
        $vars['filterSession'] = $filterSession;
        $vars['editItem'] = $editItem;
        $vars['groups'] = list_groups($pdo, $id);
        $vars['totals'] = schedule_totals($allItems);
        $vars['conflicts'] = course_schedule_conflicts($pdo, $allItems);
        $vars['rooms'] = $pdo->query("SELECT DISTINCT room FROM schedule_items WHERE room IS NOT NULL AND room <> '' ORDER BY room")->fetchAll(PDO::FETCH_COLUMN);
        $vars['utpStructure'] = !empty($course['utp_id']) ? utp_structure($pdo, $course['utp_id']) : null;
        $vars['teachers'] = staff_users($pdo);
        $vars['sessions'] = $sessions;
        render('course_schedule', $vars);
        break;
    case 'reports':
        $vars['view'] = 'course_reports';
        $vars['reports'] = reports_list();
        $vars['printDoc'] = print_doc_for_course($pdo, $course);
        $vars['printTitle'] = $vars['printDoc'] === 'diploma' ? 'Дипломы слушателей' : 'Удостоверения слушателей';
        $vars['variants'] = doc_variants($pdo);
        $vars['pdf'] = pdf_available();
        render('course_reports', $vars);
        break;
    default:
        $vars['view'] = 'course_edit';
        $vars['programs'] = list_programs($pdo);
        $vars['utps'] = all_utps($pdo);
        $vars['managers'] = list_managers($pdo);
        render('course_edit', $vars);
}
