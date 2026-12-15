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
$back = '/?page=application&id=' . urlencode($id);
$oldStatement = json_decode_array($app['statement_data']);
$data = statement_from_post($pdo, $back, (string)($oldStatement['district'] ?? ''), statement_positions($oldStatement));
$pdo->prepare('UPDATE applications SET statement_data=?, statement_verified=0, statement_verified_by=NULL, statement_verified_at=NULL WHERE id=?')
    ->execute([json_encode($data, JSON_UNESCAPED_UNICODE), $id]);
$info = audit_application($pdo, $id);
audit($pdo, $user, 'application.statement', ($info['full_name'] ?? '') . ' (курс ' . ($info['course_code'] ?? '') . '): заявление сохранено', $app['course_id'], $id);
$dupes = snils_duplicates($pdo, (string)$data['snils'], (string)$id, (string)$app['user_id']);
if ($dupes) {
    $names = array_map(static function ($d) {
        return $d['full_name'] . ' (' . $d['course_code'] . ')';
    }, array_slice($dupes, 0, 3));
    $more = count($dupes) > 3 ? ' и ещё ' . (count($dupes) - 3) : '';
    flash_set('warn', 'Заявление сохранено. Внимание: такой СНИЛС уже указан у другого слушателя — ' . implode(', ', $names) . $more . '. Проверьте, нет ли дубля.');
} else {
    flash_set('ok', 'Заявление сохранено');
}
redirect($back);
