<?php
declare(strict_types=1);
/** @var array $org */
/** @var array $user */
/** @var PDO $pdo */

$repOrgs = $repOrgs ?? [];
$isRep = user_is_org_rep($pdo, (string)$user['id'], (string)$org['id']);
$staffFilters = org_staff_filters_from_request();
$staff = org_staff_applications($pdo, [(string)$org['id']], $staffFilters);
$staffAll = $staffFilters['status'] === '' && $staffFilters['q'] === '' ? $staff : org_staff_applications($pdo, [(string)$org['id']], ['year' => $staffFilters['year']]);

if ($isRep && !can_manage($user)) {
    $seenKey = $org['id'] . ':' . date('Y-m-d');
    if (empty($_SESSION['org_viewed'][$seenKey])) {
        $_SESSION['org_viewed'][$seenKey] = 1;
        audit($pdo, $user, 'org.view', 'Просмотр обучения сотрудников «' . $org['name'] . '»', null, (string)$org['id']);
    }
}

$base = !empty($orgDashboard) ? '/' : '/?page=org&id=' . urlencode((string)$org['id']);
if (!empty($orgDashboard) && count($repOrgs) > 1) {
    $base = '/?org=' . urlencode((string)$org['id']);
}
render('org', [
    'user' => $user,
    'title' => $org['name'],
    'subtitle' => trim(implode(' · ', array_filter([$org['org_type'], $org['district'], $org['city']]))),
    'active' => !empty($orgDashboard) ? '/' : (is_admin($user) ? '/?page=dicts' : '/?page=stats'),
    'crumbs' => !empty($orgDashboard) ? [[null, 'Моя организация']]
        : (is_admin($user) ? [[url_for('/?page=orgs'), 'Организации'], [null, $org['name']]] : [[null, $org['name']]]),
    'view' => 'org',
    'hideHead' => !empty($orgDashboard),
    'org' => $org,
    'orgBase' => $base,
    'repOrgs' => $repOrgs,
    'isRep' => $isRep,
    'reps' => org_reps_list($pdo, (string)$org['id']),
    'staff' => $staff,
    'staffSummary' => org_staff_summary($staffAll),
    'staffFilters' => $staffFilters,
    'staffYears' => org_staff_years($pdo, [(string)$org['id']]),
    'orgDashboard' => !empty($orgDashboard),
]);
