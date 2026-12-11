<?php
declare(strict_types=1);
require __DIR__ . '/../lib/bootstrap.php';
$user = require_login($pdo);
if (request_method() !== 'POST') redirect('/');
$id = post('id') ?? '';
$stmt = $pdo->prepare('SELECT * FROM applications WHERE id=?');
$stmt->execute([$id]);
$app = $stmt->fetch();
if (!$app) redirect('/');
if (!is_own_application($user, $app)) {
    require_course_manage($pdo, $user, $app['course_id']);
}
$oldStatement = json_decode_array($app['statement_data']);
$district = dict_require($pdo, 'districts', (string)post('district'), (string)($oldStatement['district'] ?? ''), '/?page=application&id=' . urlencode($id));
$data = [
    'birthdate' => post('birthdate'),
    'snils' => post('snils'),
    'gender' => post('gender'),
    'citizenship' => post('citizenship'),
    'edu_level' => post('edu_level'),
    'edu_institution' => post('edu_institution'),
    'diploma_lastname' => post('diploma_lastname'),
    'diploma_series' => post('diploma_series'),
    'diploma_number' => post('diploma_number'),
    'qualification' => post('qualification'),
    'diploma_date' => post('diploma_date'),
    'workplace' => post('workplace'),
    'position' => post('position'),
    'district' => $district,
    'experience_position' => post('experience_position'),
    'pedagogical_experience' => post('pedagogical_experience'),
    'subjects' => post('subjects'),
    'degree_title' => post('degree_title'),
    'phone' => post('phone'),
    'confirmaccuracy' => (bool)post_bool('confirmaccuracy'),
];
$pdo->prepare('UPDATE applications SET statement_data=?, statement_verified=0, statement_verified_by=NULL, statement_verified_at=NULL WHERE id=?')
    ->execute([json_encode($data, JSON_UNESCAPED_UNICODE), $id]);
$info = audit_application($pdo, $id);
audit($pdo, $user, 'application.statement', ($info['full_name'] ?? '') . ' (курс ' . ($info['course_code'] ?? '') . '): заявление сохранено', $app['course_id'], $id);
flash_set('ok', 'Заявление сохранено');
redirect('/?page=application&id=' . urlencode($id));
