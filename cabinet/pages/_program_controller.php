<?php
declare(strict_types=1);

if (!can_oversee($user)) redirect('/');

$program = get_program($pdo, (string)($_GET['id'] ?? ''));
if (!$program) {
    flash_set('danger', 'Программа не найдена');
    redirect('/?page=programs');
}
$tab = (string)($_GET['tab'] ?? 'program');
$vars = [
    'user' => $user,
    'title' => program_name($program),
    'subtitle' => 'Работа с образовательной программой · ' . program_kind_label($program['kind']) . ' · ' . (int)$program['hours'] . ' ч.',
    'active' => '/?page=programs',
    'crumbs' => [['/?page=programs', 'Программы'], [null, program_name($program)]],
    'program' => $program,
    'tab' => $tab,
];

switch ($tab) {
    case 'topics':
        $vars['topics'] = list_topics($pdo, $program['id']);
        $vars['view'] = 'program_topics';
        break;
    case 'utp':
        $utpId = (string)($_GET['utp'] ?? '');
        $utp = $utpId !== '' ? get_utp($pdo, $utpId) : null;
        if ($utp && $utp['program_id'] === $program['id']) {
            $vars['utp'] = $utp;
            $vars['structure'] = utp_structure($pdo, $utp['id']);
            $vars['topics'] = list_topics($pdo, $program['id']);
            $vars['crumbs'] = [['/?page=programs', 'Программы'], ['/?page=program&id=' . urlencode($program['id']) . '&tab=utp', program_name($program)], [null, 'УТП']];
            $vars['view'] = 'program_utp';
        } else {
            $vars['utps'] = list_utps($pdo, $program['id']);
            $vars['view'] = 'program_utps';
        }
        break;
    default:
        $vars['tab'] = 'program';
        $vars['view'] = 'program_main';
}
render($vars['view'], $vars);
