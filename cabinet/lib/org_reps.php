<?php
declare(strict_types=1);

/**
 * Ответственные от образовательных организаций: видят, как сотрудники их организации проходят курсы.
 * Сотрудник относится к организации, если в заявлении выбрал её из справочника (statement_data.org_id).
 * Доступ выдаёт ИРО: по заявке, которую школа подаёт сама, или вручную в карточке организации.
 */

const ORG_ACCESS_TOKEN_TTL_DAYS = 7;

function org_access_statuses(): array
{
    return ['pending' => 'На рассмотрении', 'approved' => 'Доступ выдан', 'rejected' => 'Отклонена'];
}

function org_reps_list(PDO $pdo, string $orgId): array
{
    $stmt = $pdo->prepare('SELECT u.id, u.full_name, u.email, u.phone, r.position, r.created_at, b.full_name AS created_by_name
        FROM org_reps r JOIN users u ON u.id = r.user_id LEFT JOIN users b ON b.id = r.created_by
        WHERE r.org_id = ? ORDER BY u.full_name');
    $stmt->execute([$orgId]);
    return $stmt->fetchAll();
}

/** Организации, за которые отвечает пользователь. */
function user_rep_orgs(PDO $pdo, string $userId): array
{
    $stmt = $pdo->prepare('SELECT o.*, r.position AS rep_position FROM org_reps r JOIN edu_orgs o ON o.id = r.org_id WHERE r.user_id = ? ORDER BY o.name');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function user_is_org_rep(PDO $pdo, string $userId, string $orgId): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM org_reps WHERE user_id = ? AND org_id = ?');
    $stmt->execute([$userId, $orgId]);
    return (bool)$stmt->fetchColumn();
}

/** Карточку организации видят сотрудники ИРО, управляющие курсами, и её ответственные. */
function user_can_view_org(PDO $pdo, array $user, string $orgId): bool
{
    return can_manage($user) || user_is_org_rep($pdo, (string)$user['id'], $orgId);
}

function org_rep_assign(PDO $pdo, string $userId, string $orgId, string $position, ?string $byId): bool
{
    $stmt = $pdo->prepare('INSERT IGNORE INTO org_reps (user_id, org_id, position, created_at, created_by) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $orgId, mb_substr($position, 0, 255), date('Y-m-d H:i:s'), $byId]);
    return $stmt->rowCount() > 0;
}

function org_rep_remove(PDO $pdo, string $userId, string $orgId): bool
{
    $stmt = $pdo->prepare('DELETE FROM org_reps WHERE user_id = ? AND org_id = ?');
    $stmt->execute([$userId, $orgId]);
    return $stmt->rowCount() > 0;
}

/** Кому из ИРО приходят заявки на доступ: администраторам. */
function org_access_reviewers(PDO $pdo): array
{
    return $pdo->query("SELECT u.id, u.email, u.full_name AS name, u.notify_email FROM users u
        WHERE EXISTS(SELECT 1 FROM user_roles r WHERE r.user_id = u.id AND r.role = 'admin') ORDER BY u.full_name")->fetchAll();
}

function org_access_find(PDO $pdo, string $id): ?array
{
    $stmt = $pdo->prepare('SELECT q.*, o.name AS org_name, o.district AS org_district, o.inn AS org_inn, o.active AS org_active,
            u.full_name AS user_name, d.full_name AS decided_by_name
        FROM org_access_requests q JOIN edu_orgs o ON o.id = q.org_id
        LEFT JOIN users u ON u.id = q.existing_user_id LEFT JOIN users d ON d.id = q.decided_by
        WHERE q.id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function org_access_list(PDO $pdo, string $status): array
{
    $where = $status === 'pending' ? "q.status = 'pending'" : "q.status <> 'pending'";
    return $pdo->query("SELECT q.*, o.name AS org_name, o.district AS org_district, o.inn AS org_inn, o.ext_id AS org_ext,
            u.full_name AS user_name, d.full_name AS decided_by_name,
            (SELECT COUNT(*) FROM org_reps r WHERE r.org_id = q.org_id) AS org_reps_count
        FROM org_access_requests q JOIN edu_orgs o ON o.id = q.org_id
        LEFT JOIN users u ON u.id = q.existing_user_id LEFT JOIN users d ON d.id = q.decided_by
        WHERE $where ORDER BY " . ($status === 'pending' ? 'q.created_at' : 'q.decided_at DESC') . ' LIMIT 300')->fetchAll();
}

function org_access_pending_count(PDO $pdo): int
{
    return (int)$pdo->query("SELECT COUNT(*) FROM org_access_requests WHERE status = 'pending'")->fetchColumn();
}

/**
 * Создаёт заявку. Заявка с публичной формы ждёт подтверждения почты по ссылке из письма;
 * заявка из кабинета ('verified' => true) подана владельцем учётной записи и сразу уходит на рассмотрение.
 * Возвращает id заявки.
 */
function org_access_create(PDO $pdo, array $d): string
{
    $id = new_id('oar_');
    $token = bin2hex(random_bytes(24));
    $now = date('Y-m-d H:i:s');
    $verified = !empty($d['verified']);
    $pdo->prepare('INSERT INTO org_access_requests (id, org_id, full_name, position, email, phone, district, comment, password_hash, existing_user_id,
            email_token, email_verified_at, status, created_at, ip) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'pending\', ?, ?)')
        ->execute([$id, $d['org_id'], $d['full_name'], $d['position'], $d['email'], $d['phone'] !== '' ? $d['phone'] : null, $d['district'],
            $d['comment'] !== '' ? $d['comment'] : null, $d['password_hash'], $d['existing_user_id'], $token, $verified ? $now : null, $now, client_ip()]);
    if ($verified) {
        $req = org_access_find($pdo, $id);
        if ($req) {
            org_access_notify_reviewers($pdo, $req);
        }
        return $id;
    }
    $url = site_url('/?page=org-access-confirm&token=' . $token);
    mail_send($pdo, 'org_access_confirm', ['email' => $d['email'], 'name' => $d['full_name']], 'Подтвердите почту: доступ для образовательной организации',
        "Здравствуйте, {$d['full_name']}!\n\nВы подали заявку на доступ к кабинету комплектования ИРО Забайкальского края как ответственный от организации «{$d['org_name']}».\n\n"
        . "Чтобы подтвердить, что почта ваша, перейдите по ссылке (действует " . ORG_ACCESS_TOKEN_TTL_DAYS . " дней):\n{$url}\n\n"
        . "После подтверждения заявку проверят сотрудники института, и вы получите письмо о решении. Если вы не подавали заявку, просто проигнорируйте это письмо.",
        ['button' => ['Подтвердить почту', $url], 'key' => 'org_access_confirm:' . $id]);
    return $id;
}

function org_access_notify_reviewers(PDO $pdo, array $req): void
{
    $url = site_url('/?page=org-requests');
    foreach (org_access_reviewers($pdo) as $admin) {
        $msg = org_access_mail_new($req, $url);
        mail_send($pdo, 'org_access_new', $admin, $msg['subject'], $msg['text'], ['button' => $msg['button'], 'key' => 'org_access_new:' . $req['id'] . ':' . $admin['id']]);
    }
}

/** Заявки пользователя на доступ ответственного — для его кабинета. */
function org_access_user_requests(PDO $pdo, string $userId): array
{
    $stmt = $pdo->prepare('SELECT q.*, o.name AS org_name, o.district AS org_district, o.inn AS org_inn
        FROM org_access_requests q JOIN edu_orgs o ON o.id = q.org_id
        WHERE q.existing_user_id = ? OR q.user_id = ? ORDER BY q.created_at DESC LIMIT 50');
    $stmt->execute([$userId, $userId]);
    return $stmt->fetchAll();
}

function org_access_mail_new(array $req, string $url): array
{
    return [
        'subject' => 'Заявка на доступ от образовательной организации',
        'text' => "Поступила заявка на доступ ответственного от образовательной организации.\n\nОрганизация: {$req['org_name']}" . ($req['org_inn'] ? " (ИНН {$req['org_inn']})" : '')
            . "\nРайон: {$req['org_district']}\nФИО: {$req['full_name']}\nДолжность: {$req['position']}\nПочта: {$req['email']} (подтверждена)\n"
            . ($req['phone'] ? "Телефон: {$req['phone']}\n" : '') . ($req['comment'] ? "Комментарий: {$req['comment']}\n" : '')
            . "\nРассмотреть заявку: {$url}",
        'button' => ['Рассмотреть заявку', $url],
    ];
}

function org_access_mail_approved(array $req, bool $created, string $note, string $url): array
{
    return [
        'subject' => 'Доступ для образовательной организации открыт',
        'text' => "Здравствуйте, {$req['full_name']}!\n\nИРО Забайкальского края подтвердил вашу заявку: вы назначены ответственным от организации «{$req['org_name']}».\n\n"
            . 'Войдите в кабинет по своей почте и паролю, который ' . ($created ? 'указали в заявке' : 'используете для входа') . '. В разделе «Моя организация» видно, кто из сотрудников подал заявки на курсы, зачислен, завершил обучение и получил удостоверение.'
            . ($note !== '' ? "\n\nКомментарий института: {$note}" : '') . "\n\n{$url}",
        'button' => ['Войти в кабинет', $url],
    ];
}

/** Подтверждение почты по ссылке из письма. Возвращает заявку или null, если ссылка неверна или устарела. */
function org_access_confirm(PDO $pdo, string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{48}$/', $token)) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT id FROM org_access_requests WHERE email_token = ?');
    $stmt->execute([$token]);
    $id = $stmt->fetchColumn();
    $req = $id ? org_access_find($pdo, (string)$id) : null;
    if (!$req) {
        return null;
    }
    if ($req['email_verified_at'] !== null) {
        return $req;
    }
    if ($req['status'] !== 'pending' || strtotime((string)$req['created_at']) < time() - ORG_ACCESS_TOKEN_TTL_DAYS * 86400) {
        return null;
    }
    $pdo->prepare('UPDATE org_access_requests SET email_verified_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s'), $req['id']]);
    $req['email_verified_at'] = date('Y-m-d H:i:s');
    org_access_notify_reviewers($pdo, $req);
    return $req;
}

/**
 * Выдаёт доступ по заявке: создаёт пользователя с паролем, который заявитель указал в заявке,
 * или добавляет организацию уже зарегистрированному. Возвращает id пользователя.
 */
function org_access_approve(PDO $pdo, array $req, array $by, string $note): string
{
    if ($req['status'] !== 'pending') {
        throw new RuntimeException('Заявка уже рассмотрена');
    }
    $pdo->beginTransaction();
    try {
        $userId = '';
        if ($req['existing_user_id']) {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE id = ?');
            $stmt->execute([$req['existing_user_id']]);
            $userId = (string)$stmt->fetchColumn();
        }
        $created = false;
        if ($userId === '') {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ?');
            $stmt->execute([mb_strtolower((string)$req['email'])]);
            $userId = (string)$stmt->fetchColumn();
            if ($userId !== '' && $req['email_verified_at'] === null) {
                throw new RuntimeException('С этой почтой уже зарегистрирован другой пользователь, а заявитель почту не подтвердил. Попросите подтвердить почту по ссылке из письма.');
            }
            if ($userId === '') {
                if (!$req['password_hash']) {
                    throw new RuntimeException('В заявке нет пароля для нового пользователя');
                }
                $userId = new_id('usr_');
                $district = trim((string)$req['org_district']) !== '' ? (string)$req['org_district'] : (string)$req['district'];
                $pdo->prepare("INSERT INTO users (id, email, password_hash, full_name, role, phone, district, email_verified) VALUES (?, ?, ?, ?, 'listener', ?, ?, ?)")
                    ->execute([$userId, $req['email'], $req['password_hash'], $req['full_name'], $req['phone'], $district !== '' ? $district : null,
                        $req['email_verified_at'] !== null ? 1 : 0]);
                $created = true;
            }
        }
        org_rep_assign($pdo, $userId, (string)$req['org_id'], (string)$req['position'], (string)$by['id']);
        $pdo->prepare("UPDATE org_access_requests SET status = 'approved', decision_note = ?, decided_at = ?, decided_by = ?, user_id = ?, password_hash = NULL WHERE id = ?")
            ->execute([$note !== '' ? mb_substr($note, 0, 1000) : null, date('Y-m-d H:i:s'), $by['id'], $userId, $req['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    $url = site_url('/?page=login');
    $msg = org_access_mail_approved($req, $created, $note, $url);
    mail_send($pdo, 'org_access_decision', ['email' => $req['email'], 'name' => $req['full_name'], 'id' => $userId], $msg['subject'], $msg['text'],
        ['button' => $msg['button'], 'key' => 'org_access_decision:' . $req['id']]);
    audit($pdo, $by, 'org.access', 'Доступ выдан: ' . $req['full_name'] . ' (' . $req['email'] . ') — ответственный от «' . $req['org_name'] . '»' . ($created ? ', создан пользователь' : ''));
    return $userId;
}

function org_access_reject(PDO $pdo, array $req, array $by, string $note): void
{
    if ($req['status'] !== 'pending') {
        throw new RuntimeException('Заявка уже рассмотрена');
    }
    $pdo->prepare("UPDATE org_access_requests SET status = 'rejected', decision_note = ?, decided_at = ?, decided_by = ?, password_hash = NULL WHERE id = ?")
        ->execute([mb_substr($note, 0, 1000), date('Y-m-d H:i:s'), $by['id'], $req['id']]);
    if ($req['email_verified_at'] !== null) {
        mail_send($pdo, 'org_access_decision', ['email' => $req['email'], 'name' => $req['full_name']], 'Заявка на доступ отклонена',
            "Здравствуйте, {$req['full_name']}!\n\nИРО Забайкальского края отклонил вашу заявку на доступ ответственного от организации «{$req['org_name']}».\n\nПричина: {$note}\n\n"
            . 'Если это ошибка, подайте заявку повторно или свяжитесь с институтом.',
            ['key' => 'org_access_decision:' . $req['id']]);
    }
    audit($pdo, $by, 'org.access', 'Заявка на доступ отклонена: ' . $req['full_name'] . ' (' . $req['email'] . '), «' . $req['org_name'] . '»: ' . $note);
}

/** Годы, в которые у сотрудников организаций были курсы, — для фильтра. */
function org_staff_years(PDO $pdo, array $orgIds): array
{
    if (!$orgIds) {
        return [];
    }
    $in = implode(',', array_fill(0, count($orgIds), '?'));
    $stmt = $pdo->prepare("SELECT DISTINCT YEAR(c.start_date) FROM applications a JOIN courses c ON c.id = a.course_id
        WHERE JSON_UNQUOTE(JSON_EXTRACT(a.statement_data, '$.org_id')) IN ($in) AND c.start_date IS NOT NULL ORDER BY 1 DESC");
    $stmt->execute(array_values($orgIds));
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Обучение сотрудников организаций: по одной строке на заявку.
 * Фильтры: year, status (pending, accepted, enrolled, completed, rejected, expelled, issued), q (ФИО или курс).
 */
function org_staff_applications(PDO $pdo, array $orgIds, array $f = []): array
{
    if (!$orgIds) {
        return [];
    }
    $in = implode(',', array_fill(0, count($orgIds), '?'));
    $where = ["JSON_UNQUOTE(JSON_EXTRACT(a.statement_data, '$.org_id')) IN ($in)"];
    $params = array_values($orgIds);
    if (!empty($f['year'])) {
        $where[] = 'YEAR(c.start_date) = ?';
        $params[] = (int)$f['year'];
    }
    $status = (string)($f['status'] ?? '');
    if ($status === 'issued') {
        $where[] = 'a.issued_at IS NOT NULL';
    } elseif (isset(app_status_labels()[$status])) {
        $where[] = 'a.status = ?';
        $params[] = $status;
    }
    $q = trim((string)($f['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(u.full_name LIKE ? OR c.code LIKE ? OR p.title LIKE ?)';
        array_push($params, "%$q%", "%$q%", "%$q%");
    }
    $stmt = $pdo->prepare("SELECT a.id, a.status, a.statement_data, a.statement_verified, a.created_at, a.certificate_number, a.registration_number,
            a.diploma_number, a.printed_at, a.issued_at, u.full_name, u.email, u.phone,
            c.id AS course_id, c.code AS course_code, c.start_date, c.end_date, c.status AS course_status,
            p.title AS program_title, p.hours, p.kind AS program_kind,
            (SELECT COUNT(*) FROM application_files f WHERE f.application_id = a.id AND f.status = 'accepted') AS files_ok,
            (SELECT COUNT(*) FROM application_files f WHERE f.application_id = a.id AND f.status = 'rejected') AS files_bad
        FROM applications a JOIN users u ON u.id = a.user_id JOIN courses c ON c.id = a.course_id JOIN programs p ON p.id = c.program_id
        WHERE " . implode(' AND ', $where) . ' ORDER BY c.start_date DESC, u.full_name LIMIT 2000');
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $sd = json_decode((string)$r['statement_data'], true) ?: [];
        $r['position'] = trim((string)($sd['position'] ?? ''));
        $r['org_id'] = (string)($sd['org_id'] ?? '');
        $r['doc_number'] = (string)($r['diploma_number'] ?: $r['certificate_number']);
        unset($r['statement_data']);
    }
    unset($r);
    return $rows;
}

/** Сводка: людей, заявок и по этапам. */
function org_staff_summary(array $rows): array
{
    $s = ['people' => [], 'apps' => count($rows), 'pending' => 0, 'learning' => 0, 'completed' => 0, 'issued' => 0, 'rejected' => 0];
    foreach ($rows as $r) {
        $s['people'][mb_strtolower($r['email'])] = true;
        if (in_array($r['status'], ['pending', 'accepted'], true)) {
            $s['pending']++;
        } elseif ($r['status'] === 'enrolled') {
            $s['learning']++;
        } elseif ($r['status'] === 'completed') {
            $s['completed']++;
        } elseif (in_array($r['status'], ['rejected', 'expelled'], true)) {
            $s['rejected']++;
        }
        if ($r['issued_at']) {
            $s['issued']++;
        }
    }
    $s['people'] = count($s['people']);
    return $s;
}

function org_staff_filters_from_request(): array
{
    $status = (string)($_GET['status'] ?? '');
    return [
        'year' => preg_match('/^\d{4}$/', (string)($_GET['year'] ?? '')) ? (int)$_GET['year'] : 0,
        'status' => isset(app_status_labels()[$status]) || $status === 'issued' ? $status : '',
        'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100),
    ];
}
