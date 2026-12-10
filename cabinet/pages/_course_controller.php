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
if (!$canEdit && !($user['role'] === 'teacher' && user_teaches_course($pdo, $user, $course['id']))) {
    flash_set('danger', 'Нет доступа к этому курсу');
    redirect('/');
}
if (!$canEdit && $tab !== 'schedule') {
    $tab = 'schedule';
}

$vars = [
    'user' => $user,
    'title' => $course['program_title'],
    'subtitle' => 'Курс ' . $course['code'] . ($course['utp_name'] ? ' · УТП: ' . $course['utp_name'] : ' · УТП не выбран'),
    'active' => '/?page=courses',
    'canEdit' => $canEdit,
    'crumbs' => can_manage($user)
        ? [['/?page=courses', 'Курсы'], [null, 'Курс ' . $course['code']]]
        : [['/', 'Мои курсы'], [null, 'Курс ' . $course['code']]],
    'course' => $course,
    'tab' => $tab,
];

switch ($tab) {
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
        $vars['allTeachers'] = $pdo->query("SELECT id, full_name FROM users WHERE role='teacher' ORDER BY full_name")->fetchAll();
        render('course_listeners', $vars);
        break;
    case 'schedule':
        $vars['view'] = 'course_schedule';
        $vars['items'] = list_schedule($pdo, $id);
        $vars['groups'] = list_groups($pdo, $id);
        $vars['totals'] = schedule_totals($vars['items']);
        $vars['conflicts'] = course_schedule_conflicts($pdo, $vars['items']);
        $vars['rooms'] = $pdo->query("SELECT DISTINCT room FROM schedule_items WHERE room IS NOT NULL AND room <> '' ORDER BY room")->fetchAll(PDO::FETCH_COLUMN);
        $vars['utpStructure'] = !empty($course['utp_id']) ? utp_structure($pdo, $course['utp_id']) : null;
        $vars['teachers'] = $pdo->query("SELECT id, full_name FROM users WHERE role IN ('teacher','manager') ORDER BY full_name")->fetchAll();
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
