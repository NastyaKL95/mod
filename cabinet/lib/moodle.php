<?php
declare(strict_types=1);

/**
 * Связь с дистанционной системой Moodle (4.5) через веб-сервисы REST:
 * учётные записи слушателей, зачисление на курс и в группу, итоги обучения, вход без второго пароля.
 */

final class MoodleError extends RuntimeException
{
    /** @var string */
    public $errorcode;

    public function __construct(string $message, string $errorcode = '')
    {
        parent::__construct($message);
        $this->errorcode = $errorcode;
    }
}

/** Функции, которые нужно добавить во внешний сервис Moodle. */
function moodle_required_functions(): array
{
    return [
        'core_webservice_get_site_info' => 'проверка подключения',
        'core_course_get_courses_by_field' => 'проверка ID курса',
        'core_user_get_users_by_field' => 'поиск слушателя по email',
        'core_user_create_users' => 'создание учётной записи слушателя',
        'enrol_manual_enrol_users' => 'зачисление и приостановка',
        'core_group_get_course_groups' => 'группы курса',
        'core_group_create_groups' => 'создание группы',
        'core_group_add_group_members' => 'добавление в группу',
        'core_group_delete_group_members' => 'перевод в другую группу',
        'core_completion_get_course_completion_status' => 'завершение курса',
        'gradereport_user_get_grade_items' => 'итоговая оценка',
    ];
}

/** Функция плагина auth_userkey — нужна только для входа без пароля. */
function moodle_sso_function(): string
{
    return 'auth_userkey_request_login_url';
}

function moodle_config(): array
{
    global $config;
    $c = is_array($config['moodle'] ?? null) ? $config['moodle'] : [];
    $sso = (string)($c['sso'] ?? 'none');
    return [
        'url' => rtrim(trim((string)($c['url'] ?? '')), '/'),
        'token' => trim((string)($c['token'] ?? '')),
        'student_role_id' => (int)($c['student_role_id'] ?? 5) ?: 5,
        'user_auth' => trim((string)($c['user_auth'] ?? '')) ?: ($sso === 'userkey' ? 'userkey' : 'manual'),
        'send_password' => (bool)($c['send_password'] ?? true),
        'sso' => in_array($sso, ['none', 'userkey'], true) ? $sso : 'none',
        'timeout' => max(5, (int)($c['timeout'] ?? 20)),
    ];
}

function moodle_configured(): bool
{
    $c = moodle_config();
    return $c['url'] !== '' && $c['token'] !== '';
}

function moodle_course_url(int $moodleCourseId): string
{
    return moodle_config()['url'] . '/course/view.php?id=' . $moodleCourseId;
}

/**
 * Вызов функции веб-сервиса. Массивы передаются в формате Moodle: users[0][email]=...
 *
 * @return mixed
 */
function moodle_call(string $function, array $params = [])
{
    $c = moodle_config();
    if ($c['url'] === '' || $c['token'] === '') {
        throw new MoodleError('Moodle не настроен: укажите url и token в config/config.local.php');
    }
    $endpoint = $c['url'] . '/webservice/rest/server.php';
    $body = http_build_query(array_merge($params, [
        'wstoken' => $c['token'],
        'wsfunction' => $function,
        'moodlewsrestformat' => 'json',
    ]), '', '&');
    $raw = moodle_http_post($endpoint, $body, $c['timeout']);
    $data = json_decode($raw, true);
    if ($data === null && trim($raw) !== 'null') {
        throw new MoodleError('Moodle вернул не JSON (' . $function . '): ' . mb_substr(trim(strip_tags($raw)), 0, 200));
    }
    if (is_array($data) && isset($data['exception'])) {
        $msg = (string)($data['message'] ?? $data['errorcode'] ?? 'ошибка');
        if (!empty($data['debuginfo'])) {
            $msg .= ' (' . mb_substr((string)$data['debuginfo'], 0, 200) . ')';
        }
        throw new MoodleError($function . ': ' . $msg, (string)($data['errorcode'] ?? ''));
    }
    return $data;
}

function moodle_http_post(string $url, string $body, int $timeout): string
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(10, $timeout),
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded', 'Accept: application/json'],
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($raw === false) {
            throw new MoodleError('Нет связи с Moodle: ' . $err);
        }
        if ($code >= 400) {
            throw new MoodleError('Moodle ответил HTTP ' . $code);
        }
        return (string)$raw;
    }
    $ctx = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/x-www-form-urlencoded\r\nAccept: application/json\r\n",
        'content' => $body,
        'timeout' => $timeout,
        'ignore_errors' => true,
    ]]);
    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false) {
        $e = error_get_last();
        throw new MoodleError('Нет связи с Moodle: ' . ($e['message'] ?? 'запрос не выполнен'));
    }
    return $raw;
}

/** Проверка подключения: сайт, версия и каких функций не хватает во внешнем сервисе. */
function moodle_check(): array
{
    $info = moodle_call('core_webservice_get_site_info');
    $available = [];
    foreach ((array)($info['functions'] ?? []) as $f) {
        $available[(string)($f['name'] ?? '')] = true;
    }
    $missing = array_values(array_filter(array_keys(moodle_required_functions()), static function ($fn) use ($available) {
        return !isset($available[$fn]);
    }));
    $sso = moodle_config()['sso'] === 'userkey';
    return [
        'sitename' => (string)($info['sitename'] ?? ''),
        'release' => (string)($info['release'] ?? ''),
        'username' => (string)($info['username'] ?? ''),
        'missing' => $missing,
        'sso_missing' => $sso && !isset($available[moodle_sso_function()]),
    ];
}

/** Название курса в Moodle или null, если курса с таким ID нет. */
function moodle_course_name(int $moodleCourseId): ?string
{
    $r = moodle_call('core_course_get_courses_by_field', ['field' => 'id', 'value' => $moodleCourseId]);
    $course = $r['courses'][0] ?? null;
    return $course ? (string)($course['fullname'] ?? $course['shortname'] ?? '') : null;
}

/** Найти пользователя Moodle по email или создать его. Возвращает id в Moodle. */
function moodle_ensure_user(PDO $pdo, array $row): int
{
    if ((int)($row['moodle_user_id'] ?? 0) > 0) {
        return (int)$row['moodle_user_id'];
    }
    $email = mb_strtolower(trim((string)$row['email']));
    if ($email === '') {
        throw new MoodleError('У слушателя не указан email');
    }
    $found = moodle_call('core_user_get_users_by_field', ['field' => 'email', 'values' => [$email]]);
    $id = 0;
    foreach ((array)$found as $u) {
        if (empty($u['deleted']) && (int)($u['id'] ?? 0) > 0) {
            $id = (int)$u['id'];
            break;
        }
    }
    if (!$id) {
        $c = moodle_config();
        [$last, $first, $middle] = split_fio((string)$row['full_name']);
        $newUser = [
            'username' => $email,
            'auth' => $c['user_auth'],
            'firstname' => trim($first . ' ' . $middle) ?: '-',
            'lastname' => $last ?: '-',
            'email' => $email,
        ];
        if ($c['user_auth'] === 'manual' && $c['send_password']) {
            $newUser['createpassword'] = 1;
        } else {
            $newUser['password'] = 'Kb-' . bin2hex(random_bytes(10)) . '!9';
        }
        $created = moodle_call('core_user_create_users', ['users' => [$newUser]]);
        $id = (int)($created[0]['id'] ?? 0);
        if (!$id) {
            throw new MoodleError('Moodle не вернул id созданного пользователя');
        }
    }
    $pdo->prepare('UPDATE users SET moodle_user_id = ? WHERE id = ?')->execute([$id, $row['user_id']]);
    return $id;
}

/** Группа Moodle для группы кабинета: по сохранённому id, по названию или новая. */
function moodle_ensure_group(PDO $pdo, int $moodleCourseId, array $group, array &$courseGroups): int
{
    $known = (int)($group['moodle_group_id'] ?? 0);
    if ($known > 0 && isset($courseGroups['id'][$known])) {
        return $known;
    }
    $name = trim((string)$group['name']);
    $id = $courseGroups['name'][mb_strtolower($name)] ?? 0;
    if (!$id) {
        $r = moodle_call('core_group_create_groups', ['groups' => [[
            'courseid' => $moodleCourseId,
            'name' => $name,
            'description' => 'Группа из кабинета комплектования',
        ]]]);
        $id = (int)($r[0]['id'] ?? 0);
        if (!$id) {
            throw new MoodleError('Moodle не создал группу «' . $name . '»');
        }
        $courseGroups['id'][$id] = true;
        $courseGroups['name'][mb_strtolower($name)] = $id;
    }
    $pdo->prepare('UPDATE course_groups SET moodle_group_id = ? WHERE id = ?')->execute([$id, $group['id']]);
    return $id;
}

function moodle_app_wants_access(string $status): bool
{
    return in_array($status, ['enrolled', 'completed'], true);
}

/**
 * Привести зачисление в Moodle в соответствие со статусами заявок курса.
 * Зачислен / завершил — активная запись и группа; отчислен (или снят с зачисления) — запись приостанавливается,
 * данные и оценки в Moodle сохраняются.
 *
 * @param list<string>|null $appIds только эти заявки; null — все заявки курса
 */
function moodle_sync_course(PDO $pdo, string $courseId, ?array $appIds = null): array
{
    $summary = ['active' => 0, 'suspended' => 0, 'errors' => [], 'skipped' => ''];
    if (!moodle_configured()) {
        $summary['skipped'] = 'Moodle не настроен';
        return $summary;
    }
    $course = get_course($pdo, $courseId);
    $mid = (int)($course['moodle_course_id'] ?? 0);
    if (!$course || $mid <= 0) {
        $summary['skipped'] = 'Курс не связан с курсом Moodle';
        return $summary;
    }
    $sql = 'SELECT a.id, a.user_id, a.status, a.group_id, a.moodle_state, a.moodle_group_id,
            u.full_name, u.email, u.moodle_user_id, g.name AS group_name, g.moodle_group_id AS group_moodle_id
        FROM applications a JOIN users u ON u.id = a.user_id LEFT JOIN course_groups g ON g.id = a.group_id
        WHERE a.course_id = ?';
    $args = [$courseId];
    if ($appIds !== null) {
        if (!$appIds) {
            return $summary;
        }
        $sql .= ' AND a.id IN (' . implode(',', array_fill(0, count($appIds), '?')) . ')';
        $args = array_merge($args, array_values($appIds));
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($args);

    $result = [];
    $enrol = [];
    foreach ($stmt->fetchAll() as $row) {
        $want = moodle_app_wants_access((string)$row['status']) ? 'active'
            : (($row['moodle_state'] === 'active' || $row['status'] === 'expelled') ? 'suspended' : '');
        if ($want === '' || ($want === 'suspended' && (int)$row['moodle_user_id'] <= 0)) {
            continue;
        }
        $result[$row['id']] = ['row' => $row, 'want' => $want, 'uid' => 0, 'error' => null, 'group' => $row['moodle_group_id']];
        try {
            $uid = moodle_ensure_user($pdo, $row);
            $result[$row['id']]['uid'] = $uid;
            $enrol[$row['id']] = [
                'roleid' => moodle_config()['student_role_id'],
                'userid' => $uid,
                'courseid' => $mid,
                'suspend' => $want === 'suspended' ? 1 : 0,
            ];
        } catch (MoodleError $e) {
            $result[$row['id']]['error'] = $e->getMessage();
        }
    }

    if ($enrol) {
        try {
            moodle_call('enrol_manual_enrol_users', ['enrolments' => array_values($enrol)]);
        } catch (MoodleError $e) {
            foreach ($enrol as $appId => $one) {
                try {
                    moodle_call('enrol_manual_enrol_users', ['enrolments' => [$one]]);
                } catch (MoodleError $e2) {
                    $result[$appId]['error'] = $e2->getMessage();
                }
            }
        }
    }

    $courseGroups = null;
    foreach ($result as $appId => &$r) {
        if ($r['error'] !== null || $r['want'] !== 'active') {
            continue;
        }
        $row = $r['row'];
        $target = null;
        try {
            if ($row['group_id']) {
                if ($courseGroups === null) {
                    $courseGroups = ['id' => [], 'name' => []];
                    foreach ((array)moodle_call('core_group_get_course_groups', ['courseid' => $mid]) as $g) {
                        $courseGroups['id'][(int)$g['id']] = true;
                        $courseGroups['name'][mb_strtolower(trim((string)$g['name']))] = (int)$g['id'];
                    }
                }
                $target = moodle_ensure_group($pdo, $mid, [
                    'id' => $row['group_id'], 'name' => $row['group_name'], 'moodle_group_id' => $row['group_moodle_id'],
                ], $courseGroups);
            }
            $old = (int)($row['moodle_group_id'] ?? 0);
            if ($old > 0 && $old !== (int)$target) {
                moodle_call('core_group_delete_group_members', ['members' => [['groupid' => $old, 'userid' => $r['uid']]]]);
            }
            if ($target && $old !== $target) {
                moodle_call('core_group_add_group_members', ['members' => [['groupid' => $target, 'userid' => $r['uid']]]]);
            }
            $r['group'] = $target;
        } catch (MoodleError $e) {
            $r['error'] = $e->getMessage();
        }
    }
    unset($r);

    $upd = $pdo->prepare('UPDATE applications SET moodle_state = ?, moodle_group_id = ?, moodle_synced_at = NOW(), moodle_error = ? WHERE id = ?');
    foreach ($result as $appId => $r) {
        if ($r['error'] !== null) {
            $state = $r['row']['moodle_state'] === 'active' || $r['row']['moodle_state'] === 'suspended' ? $r['row']['moodle_state'] : 'error';
            $upd->execute([$state, $r['row']['moodle_group_id'], mb_substr($r['error'], 0, 500), $appId]);
            $summary['errors'][(string)$r['row']['full_name']] = $r['error'];
            continue;
        }
        $upd->execute([$r['want'], $r['want'] === 'active' ? $r['group'] : $r['row']['moodle_group_id'], null, $appId]);
        $summary[$r['want']]++;
    }
    return $summary;
}

/** Синхронизация после смены статуса или группы: ошибки сохраняются в заявке и не мешают работе кабинета. */
function moodle_sync_after_change(PDO $pdo, string $courseId, array $appIds): ?array
{
    if (!moodle_configured() || !$appIds) {
        return null;
    }
    try {
        $s = moodle_sync_course($pdo, $courseId, $appIds);
    } catch (Throwable $e) {
        return ['active' => 0, 'suspended' => 0, 'errors' => ['' => $e->getMessage()], 'skipped' => ''];
    }
    return $s['skipped'] !== '' ? null : $s;
}

/** Короткая фраза для flash-сообщения о результате синхронизации. */
function moodle_summary_text(?array $s): string
{
    if ($s === null) {
        return '';
    }
    $parts = [];
    if ($s['active']) {
        $parts[] = 'в Moodle зачислено ' . $s['active'];
    }
    if ($s['suspended']) {
        $parts[] = 'приостановлено ' . $s['suspended'];
    }
    if ($s['errors']) {
        $parts[] = 'ошибок Moodle: ' . count($s['errors']);
    }
    return implode(', ', $parts);
}

/**
 * Забрать из Moodle завершение курса и итоговую оценку зачисленных слушателей.
 * $markCompleted — перевести завершивших в Moodle в статус «Завершил».
 */
function moodle_pull_results(PDO $pdo, string $courseId, bool $markCompleted): array
{
    $summary = ['checked' => 0, 'completed' => 0, 'marked' => 0, 'graded' => 0, 'errors' => [], 'skipped' => '', 'marked_ids' => []];
    if (!moodle_configured()) {
        $summary['skipped'] = 'Moodle не настроен';
        return $summary;
    }
    $course = get_course($pdo, $courseId);
    $mid = (int)($course['moodle_course_id'] ?? 0);
    if (!$course || $mid <= 0) {
        $summary['skipped'] = 'Курс не связан с курсом Moodle';
        return $summary;
    }
    $stmt = $pdo->prepare("SELECT a.id, a.status, a.moodle_completed_at, u.full_name, u.moodle_user_id
        FROM applications a JOIN users u ON u.id = a.user_id
        WHERE a.course_id = ? AND a.status IN ('enrolled','completed') AND a.moodle_state = 'active' AND u.moodle_user_id IS NOT NULL");
    $stmt->execute([$courseId]);
    $completionOff = false;
    $upd = $pdo->prepare('UPDATE applications SET moodle_completed_at = ?, moodle_grade = ?, moodle_error = ? WHERE id = ?');
    foreach ($stmt->fetchAll() as $row) {
        $summary['checked']++;
        $uid = (int)$row['moodle_user_id'];
        $completedAt = $row['moodle_completed_at'];
        $grade = null;
        $error = null;
        if (!$completionOff) {
            try {
                $c = moodle_call('core_completion_get_course_completion_status', ['courseid' => $mid, 'userid' => $uid]);
                if (!empty($c['completionstatus']['completed'])) {
                    $completedAt = $completedAt ?: date('Y-m-d H:i:s');
                }
            } catch (MoodleError $e) {
                if (in_array($e->errorcode, ['completionnotenabled', 'nocriteriaset'], true)) {
                    $completionOff = true;
                    $summary['errors']['Отслеживание завершения'] = 'В курсе Moodle не включено отслеживание завершения или не заданы условия — завершение не проверяется, забирается только оценка.';
                } else {
                    $error = $e->getMessage();
                }
            }
        }
        try {
            $g = moodle_call('gradereport_user_get_grade_items', ['courseid' => $mid, 'userid' => $uid]);
            foreach ((array)($g['usergrades'][0]['gradeitems'] ?? []) as $item) {
                if (($item['itemtype'] ?? '') === 'course') {
                    $formatted = trim((string)($item['gradeformatted'] ?? ''));
                    $grade = ($formatted !== '' && $formatted !== '-') ? $formatted : null;
                    break;
                }
            }
        } catch (MoodleError $e) {
            $error = $error ?? $e->getMessage();
        }
        $upd->execute([$completedAt, $grade, $error ? mb_substr($error, 0, 500) : null, $row['id']]);
        if ($grade !== null) {
            $summary['graded']++;
        }
        if ($error) {
            $summary['errors'][(string)$row['full_name']] = $error;
        }
        if ($completedAt) {
            $summary['completed']++;
            if ($markCompleted && $row['status'] === 'enrolled') {
                $pdo->prepare("UPDATE applications SET status = 'completed' WHERE id = ?")->execute([$row['id']]);
                $summary['marked']++;
                $summary['marked_ids'][] = (string)$row['id'];
            }
        }
    }
    return $summary;
}

/** Ссылка, по которой слушатель попадает в курс Moodle (с автоматическим входом, если настроен auth_userkey). */
function moodle_login_url(array $user, int $moodleCourseId): string
{
    $courseUrl = moodle_course_url($moodleCourseId);
    if (moodle_config()['sso'] !== 'userkey') {
        return $courseUrl;
    }
    $r = moodle_call(moodle_sso_function(), ['user' => ['email' => mb_strtolower(trim((string)$user['email']))]]);
    $login = (string)($r['loginurl'] ?? '');
    if ($login === '') {
        throw new MoodleError('auth_userkey не вернул ссылку входа');
    }
    return $login . (strpos($login, '?') === false ? '?' : '&') . 'wantsurl=' . rawurlencode($courseUrl);
}

/** Подпись состояния в Moodle для таблицы слушателей. */
function moodle_state_badge(array $a): string
{
    $state = (string)($a['moodle_state'] ?? '');
    $html = '';
    if ($state === 'active') {
        $html = '<span class="badge ok">зачислен</span>';
    } elseif ($state === 'suspended') {
        $html = '<span class="badge">приостановлен</span>';
    } elseif ($state === 'error') {
        $html = '<span class="badge danger">ошибка</span>';
    } else {
        $html = '<span class="muted">—</span>';
    }
    if (!empty($a['moodle_completed_at'])) {
        $html .= ' <span class="badge violet" title="Завершение в Moodle: ' . h(format_date((string)$a['moodle_completed_at'])) . '">курс пройден</span>';
    }
    if (!empty($a['moodle_grade'])) {
        $html .= '<div class="hint">оценка: ' . h((string)$a['moodle_grade']) . '</div>';
    }
    if (!empty($a['moodle_error'])) {
        $html .= '<div class="hint" style="color:var(--danger,#b91c1c)" title="' . h((string)$a['moodle_error']) . '">' . h(mb_substr((string)$a['moodle_error'], 0, 80)) . '</div>';
    }
    return $html;
}

/** Последние ошибки синхронизации для страницы администратора. */
function moodle_recent_errors(PDO $pdo, int $limit = 50): array
{
    $stmt = $pdo->prepare('SELECT a.id, a.course_id, a.moodle_error, a.moodle_synced_at, u.full_name, c.code AS course_code
        FROM applications a JOIN users u ON u.id = a.user_id JOIN courses c ON c.id = a.course_id
        WHERE a.moodle_error IS NOT NULL ORDER BY a.moodle_synced_at DESC LIMIT ' . max(1, $limit));
    $stmt->execute();
    return $stmt->fetchAll();
}
