<?php
declare(strict_types=1);

/** Настройки почты: раздел 'mail' в config, со старыми ключами раздела 'yandex' как запасным вариантом. */
function mail_config(): array
{
    global $config;
    $legacy = $config['yandex'] ?? [];
    $m = $config['mail'] ?? [];
    $port = (int)($m['port'] ?? ($legacy['smtp_port'] ?? 465));
    $cfg = [
        'host' => (string)($m['host'] ?? ($legacy['smtp_host'] ?? '')),
        'port' => $port,
        'secure' => (string)($m['secure'] ?? ($port === 465 ? 'ssl' : ($port === 587 ? 'tls' : ''))),
        'user' => (string)($m['user'] ?? ($legacy['smtp_user'] ?? '')),
        'pass' => (string)($m['pass'] ?? ($legacy['smtp_pass'] ?? '')),
        'from' => (string)($m['from'] ?? ($legacy['smtp_from'] ?? '')),
        'from_name' => (string)($m['from_name'] ?? 'ИРО Забайкальского края'),
        'verify_peer' => (bool)($m['verify_peer'] ?? true),
        'timeout' => (int)($m['timeout'] ?? 15),
    ];
    if ($cfg['from'] === '' && $cfg['user'] !== '' && str_contains($cfg['user'], '@')) {
        $cfg['from'] = $cfg['user'];
    }
    return $cfg;
}

function mail_configured(): bool
{
    $c = mail_config();
    return $c['host'] !== '' && $c['from'] !== '';
}

/** Адрес сайта для ссылок в письмах: config site_url или адрес текущего запроса. */
function site_url(string $path = '/'): string
{
    global $config;
    $root = rtrim((string)($config['site_url'] ?? ''), '/');
    if ($root === '') {
        $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
        $root = (request_is_https() ? 'https' : 'http') . '://' . $host;
        return $root . url_for($path);
    }
    return $root . $path;
}

function mail_events(): array
{
    return [
        'application_new' => ['Новая заявка', 'руководителю курса, когда слушатель подал заявку'],
        'application_accepted' => ['Заявка подтверждена', 'слушателю, когда руководитель проверил заявление'],
        'application_enrolled' => ['Зачисление на курс', 'слушателю, когда его зачислили'],
        'application_rejected' => ['Заявка отклонена', 'слушателю, когда заявку отклонили'],
        'scan_rejected' => ['Скан не принят', 'слушателю, когда загруженный скан вернули на доработку'],
        'document_ready' => ['Документ готов', 'слушателю, когда удостоверение или диплом напечатаны'],
        'course_reminder' => ['Напоминание о начале курса', 'зачисленным слушателям за несколько дней до начала курса и каждой следующей сессии'],
        'org_access_new' => ['Заявка на доступ от организации', 'администраторам, когда ответственный от ОО подтвердил почту в заявке'],
        'org_access_decision' => ['Решение по доступу для организации', 'заявителю, когда ИРО выдал доступ или отклонил заявку'],
    ];
}

function mail_settings(PDO $pdo): array
{
    $rows = $pdo->query("SELECT k, v FROM app_meta WHERE k LIKE 'mail.%'")->fetchAll(PDO::FETCH_KEY_PAIR);
    $events = [];
    foreach (array_keys(mail_events()) as $e) {
        $events[$e] = ($rows['mail.event.' . $e] ?? '1') === '1';
    }
    return [
        'events' => $events,
        'remind_days' => max(1, min(30, (int)($rows['mail.remind_days'] ?? 3))),
    ];
}

function mail_settings_save(PDO $pdo, array $events, int $remindDays): void
{
    $stmt = $pdo->prepare('REPLACE INTO app_meta (k, v) VALUES (?, ?)');
    foreach (array_keys(mail_events()) as $e) {
        $stmt->execute(['mail.event.' . $e, !empty($events[$e]) ? '1' : '0']);
    }
    $stmt->execute(['mail.remind_days', (string)max(1, min(30, $remindDays))]);
}

/**
 * Отправляет письмо и записывает его в журнал. Никогда не бросает исключений.
 * Если SMTP не настроен, письмо только записывается в журнал (статус «logged»).
 * $key — ключ события: письмо с тем же ключом повторно не отправляется.
 * Возвращает статус: sent, failed, logged, skipped.
 */
function mail_send(PDO $pdo, string $event, array $to, string $subject, string $text, array $opts = []): string
{
    try {
        $email = trim((string)($to['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'skipped';
        }
        if (!in_array($event, ['password_reset', 'test', 'org_access_confirm'], true)) {
            if (!(mail_settings($pdo)['events'][$event] ?? true)) {
                return 'skipped';
            }
            if (array_key_exists('notify_email', $to) && !(int)$to['notify_email']) {
                return 'skipped';
            }
        }
        $key = isset($opts['key']) ? mb_substr((string)$opts['key'], 0, 190) : null;
        $ins = $pdo->prepare('INSERT IGNORE INTO mail_log (created_at, event, event_key, to_email, to_name, subject, body, status, user_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $ins->execute([date('Y-m-d H:i:s'), $event, $key, $email, $to['name'] ?? null, mb_substr($subject, 0, 255), $text, 'sending', $to['id'] ?? null]);
        if ($ins->rowCount() === 0) {
            return 'skipped';
        }
        $logId = (int)$pdo->lastInsertId();
        $status = 'logged';
        $error = null;
        if (mail_configured()) {
            try {
                smtp_send(mail_config(), $email, (string)($to['name'] ?? ''), $subject, $text, mail_html($subject, $text, $opts['button'] ?? null));
                $status = 'sent';
            } catch (Throwable $e) {
                $status = 'failed';
                $error = mb_substr($e->getMessage(), 0, 500);
            }
        }
        $pdo->prepare('UPDATE mail_log SET status = ?, error = ? WHERE id = ?')->execute([$status, $error, $logId]);
        return $status;
    } catch (Throwable $e) {
        return 'failed';
    }
}

function mail_html(string $subject, string $text, ?array $button): string
{
    $paragraphs = '';
    foreach (preg_split("/\n{2,}/", trim($text)) as $p) {
        $paragraphs .= '<p style="margin:0 0 14px;line-height:1.55">' . nl2br(htmlspecialchars($p, ENT_QUOTES, 'UTF-8')) . '</p>';
    }
    $btn = '';
    if ($button) {
        $btn = '<p style="margin:22px 0"><a href="' . htmlspecialchars((string)$button[1], ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#5f8a78;color:#fff;text-decoration:none;padding:11px 22px;border-radius:999px;font-weight:600">'
            . htmlspecialchars((string)$button[0], ENT_QUOTES, 'UTF-8') . '</a></p>';
    }
    return '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><title>' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '</title></head>'
        . '<body style="margin:0;background:#f4f2ee;font-family:Arial,Helvetica,sans-serif;color:#2c3a35">'
        . '<div style="max-width:560px;margin:0 auto;padding:28px 16px">'
        . '<div style="font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#7b8a84;margin-bottom:10px">ИРО Забайкальского края · Кабинет комплектования</div>'
        . '<div style="background:#fff;border-radius:16px;padding:26px 26px 12px;border:1px solid #e6e2da">'
        . '<h1 style="font-size:20px;margin:0 0 16px;color:#24433a">' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '</h1>'
        . $paragraphs . $btn . '</div>'
        . '<div style="font-size:12px;color:#8a958f;margin-top:14px">Письмо отправлено автоматически, отвечать на него не нужно. Отключить уведомления можно в профиле кабинета.</div>'
        . '</div></body></html>';
}

function mail_header_encode(string $s): string
{
    return preg_match('/[^\x20-\x7E]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
}

/** Минимальный SMTP-клиент: SSL (465), STARTTLS (587) или без шифрования, AUTH LOGIN. */
function smtp_send(array $c, string $toEmail, string $toName, string $subject, string $text, string $html): void
{
    foreach ([$toEmail, $c['from']] as $addr) {
        if (preg_match('/[\r\n<>]/', $addr)) {
            throw new RuntimeException('Недопустимый адрес');
        }
    }
    $ctx = stream_context_create(['ssl' => [
        'verify_peer' => $c['verify_peer'],
        'verify_peer_name' => $c['verify_peer'],
        'allow_self_signed' => !$c['verify_peer'],
        'SNI_enabled' => true,
        'peer_name' => $c['host'],
    ]]);
    $remote = ($c['secure'] === 'ssl' ? 'ssl://' : 'tcp://') . $c['host'] . ':' . $c['port'];
    $fp = @stream_socket_client($remote, $errno, $errstr, $c['timeout'], STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        throw new RuntimeException('Нет соединения с ' . $c['host'] . ':' . $c['port'] . ' — ' . ($errstr ?: 'ошибка ' . $errno));
    }
    stream_set_timeout($fp, $c['timeout']);
    $read = static function () use ($fp): array {
        $data = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        if ($data === '') {
            throw new RuntimeException('SMTP-сервер не ответил');
        }
        return [(int)substr($data, 0, 3), trim($data)];
    };
    $cmd = static function (string $line, array $expect) use ($fp, $read): string {
        fwrite($fp, $line . "\r\n");
        [$code, $resp] = $read();
        if (!in_array($code, $expect, true)) {
            $shown = stripos($line, 'AUTH') === 0 || !preg_match('/^[A-Z]{4}/', $line) ? '***' : $line;
            throw new RuntimeException('SMTP ' . $shown . ': ' . $resp);
        }
        return $resp;
    };
    try {
        [$code, $resp] = $read();
        if ($code !== 220) {
            throw new RuntimeException('SMTP: ' . $resp);
        }
        $helo = preg_replace('/[^A-Za-z0-9.\-]/', '', (string)($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
        $ehlo = $cmd('EHLO ' . $helo, [250]);
        if ($c['secure'] === 'tls') {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('Не удалось включить TLS');
            }
            $ehlo = $cmd('EHLO ' . $helo, [250]);
        }
        if ($c['user'] !== '') {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode($c['user']), [334]);
            $cmd(base64_encode($c['pass']), [235]);
        }
        $cmd('MAIL FROM:<' . $c['from'] . '>', [250]);
        $cmd('RCPT TO:<' . $toEmail . '>', [250, 251]);
        $cmd('DATA', [354]);
        $boundary = 'b' . bin2hex(random_bytes(12));
        $domain = substr(strrchr($c['from'], '@') ?: '@localhost', 1);
        $headers = [
            'Date: ' . date('r'),
            'From: ' . mail_header_encode($c['from_name']) . ' <' . $c['from'] . '>',
            'To: ' . ($toName !== '' ? mail_header_encode(str_replace(["\r", "\n", '"'], '', $toName)) . ' ' : '') . '<' . $toEmail . '>',
            'Subject: ' . mail_header_encode(str_replace(["\r", "\n"], ' ', $subject)),
            'Message-ID: <' . bin2hex(random_bytes(10)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];
        $body = '--' . $boundary . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($text)) . '--' . $boundary . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html)) . '--' . $boundary . "--\r\n";
        fwrite($fp, implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.\r\n");
        [$code, $resp] = $read();
        if ($code !== 250) {
            throw new RuntimeException('SMTP DATA: ' . $resp);
        }
        @fwrite($fp, "QUIT\r\n");
    } finally {
        fclose($fp);
    }
}

/* ---------- уведомления ---------- */

function notify_app_context(PDO $pdo, string $appId): ?array
{
    $stmt = $pdo->prepare('SELECT a.id, a.status, a.course_id, a.certificate_number, a.diploma_number, a.registration_number,
            u.id AS user_id, u.email, u.full_name, u.notify_email,
            c.code AS course_code, c.start_date, c.end_date, c.location, c.format, c.manager_id,
            p.title AS course_title, p.kind AS program_kind,
            m.email AS manager_email, m.full_name AS manager_name, m.notify_email AS manager_notify
        FROM applications a JOIN users u ON u.id = a.user_id JOIN courses c ON c.id = a.course_id
        JOIN programs p ON p.id = c.program_id LEFT JOIN users m ON m.id = c.manager_id WHERE a.id = ?');
    $stmt->execute([$appId]);
    $row = $stmt->fetch() ?: null;
    if ($row) {
        $sessions = list_course_sessions($pdo, (string)$row['course_id']);
        $active = array_values(array_filter($sessions, static function ($s) { return ($s['status'] ?? '') !== 'отменена'; }));
        $row['sessions_period'] = count($active) > 1 ? course_sessions_period_text($active) : '';
    }
    return $row;
}

function notify_listener_to(array $a): array
{
    return ['email' => $a['email'], 'name' => $a['full_name'], 'id' => $a['user_id'], 'notify_email' => $a['notify_email']];
}

function notify_course_line(array $a): string
{
    if (!empty($a['sessions_period'])) {
        $dates = ' (' . $a['sessions_period'] . ')';
    } else {
        $dates = $a['start_date'] ? ' (' . format_date($a['start_date']) . ' — ' . format_date($a['end_date']) . ')' : '';
    }
    return '«' . $a['course_title'] . '», курс ' . $a['course_code'] . $dates;
}

/** Пример контекста для превью писем в админке. */
function mail_preview_sample(): array
{
    $start = date('Y-m-d', strtotime('+5 days'));
    $end = date('Y-m-d', strtotime('+19 days'));
    return [
        'id' => 'app_preview',
        'user_id' => 'usr_preview',
        'email' => 'listener@example.ru',
        'full_name' => 'Иванова Мария Петровна',
        'notify_email' => 1,
        'course_id' => 'crs_preview',
        'course_code' => '003200',
        'course_title' => 'Современные подходы к оценке качества образования',
        'start_date' => $start,
        'end_date' => $end,
        'location' => 'г. Чита, ул. Бабушкина, 108',
        'format' => 'очная',
        'program_kind' => 'ПП',
        'session_label' => '2 сессия · итоговая',
        'session_count' => 2,
        'session_start' => $start,
        'sessions_period' => '1 сессия ' . format_date($start) . ' — ' . format_date(date('Y-m-d', strtotime($start . ' +5 days'))) . '; 2 сессия ' . format_date(date('Y-m-d', strtotime($start . ' +10 days'))) . ' — ' . format_date($end),
        'manager_id' => 'usr_mgr',
        'manager_email' => 'manager@iro.demo',
        'manager_name' => 'Петров Иван Сергеевич',
        'manager_notify' => 1,
        'certificate_number' => '1234',
        'diploma_number' => '',
        'registration_number' => '56',
        'file_title' => 'Подписанное заявление',
        'comment' => 'Скан размыт, загрузите более чёткую копию',
        'file_id' => 'fil_preview',
    ];
}

/**
 * Текст письма по событию. Возвращает subject, text, button[label,url] или null.
 * @param array $a контекст заявки (notify_app_context / mail_preview_sample)
 */
function mail_compose_event(string $event, array $a, array $extra = []): ?array
{
    $appUrl = site_url('/?page=application&id=' . urlencode((string)$a['id']));
    $listenersUrl = site_url('/?page=course&id=' . urlencode((string)$a['course_id']) . '&tab=listeners');
    $course = notify_course_line($a);
    $helloListener = "Здравствуйте, {$a['full_name']}!\n\n";
    if ($event === 'org_access_new' || $event === 'org_access_decision') {
        $req = ['org_name' => 'МОУ СОШ № 1', 'org_inn' => '7536000000', 'org_district' => 'Чита (город)', 'full_name' => $a['full_name'],
            'position' => 'Заместитель директора по УВР', 'email' => $a['email'], 'phone' => '+7 (914) 000-00-00', 'comment' => ''];
        $msg = $event === 'org_access_new'
            ? org_access_mail_new($req, site_url('/?page=org-requests')) + ['to_name' => (string)$a['manager_name'], 'to_email' => (string)$a['manager_email']]
            : org_access_mail_approved($req, true, '', site_url('/?page=login')) + ['to_name' => $a['full_name'], 'to_email' => $a['email']];
        return $msg;
    }
    if ($event === 'application_new') {
        return [
            'subject' => 'Новая заявка: ' . $a['full_name'],
            'text' => "Здравствуйте, {$a['manager_name']}!\n\nНа курс {$course} подана новая заявка от слушателя {$a['full_name']} ({$a['email']}).\n\nЗаявка ждёт рассмотрения в кабинете.\n\n{$listenersUrl}",
            'button' => ['Открыть слушателей курса', $listenersUrl],
            'to_name' => (string)$a['manager_name'],
            'to_email' => (string)$a['manager_email'],
        ];
    }
    if ($event === 'application_accepted') {
        $text = $helloListener . "Ваша заявка на курс {$course} подтверждена руководителем курса.\n\nПроверьте в кабинете, что договор принят и все документы загружены.\n\n{$appUrl}";
        return ['subject' => 'Заявка подтверждена', 'text' => $text, 'button' => ['Открыть заявку', $appUrl], 'to_name' => $a['full_name'], 'to_email' => $a['email']];
    }
    if ($event === 'application_enrolled') {
        $text = $helloListener . "Вы зачислены на курс {$course}."
            . (!empty($a['location']) ? "\n\nМесто проведения: {$a['location']}." : '')
            . (!empty($a['format']) ? "\nФорма обучения: {$a['format']}." : '')
            . "\n\nРасписание занятий — в кабинете.\n\n{$appUrl}";
        return ['subject' => 'Вы зачислены на курс', 'text' => $text, 'button' => ['Открыть заявку', $appUrl], 'to_name' => $a['full_name'], 'to_email' => $a['email']];
    }
    if ($event === 'application_rejected') {
        $comment = (string)($extra['comment'] ?? ($a['comment'] ?? ''));
        $text = $helloListener . "К сожалению, ваша заявка на курс {$course} отклонена."
            . ($comment !== '' ? "\n\nКомментарий: {$comment}" : '')
            . "\n\nЕсли есть вопросы, свяжитесь с руководителем курса"
            . (!empty($a['manager_name']) ? " ({$a['manager_name']})" : '') . ".\n\n{$appUrl}";
        return ['subject' => 'Заявка отклонена', 'text' => $text, 'button' => ['Открыть заявку', $appUrl], 'to_name' => $a['full_name'], 'to_email' => $a['email']];
    }
    if ($event === 'scan_rejected') {
        $fileTitle = (string)($extra['file_title'] ?? ($a['file_title'] ?? 'Документ'));
        $comment = (string)($extra['comment'] ?? ($a['comment'] ?? ''));
        $text = $helloListener . "Скан «{$fileTitle}» по курсу {$course} не принят."
            . ($comment !== '' ? "\n\nПричина: {$comment}" : '')
            . "\n\nЗагрузите, пожалуйста, исправленный скан в кабинете.\n\n{$appUrl}";
        return ['subject' => 'Скан не принят: ' . $fileTitle, 'text' => $text, 'button' => ['Загрузить скан', $appUrl], 'to_name' => $a['full_name'], 'to_email' => $a['email']];
    }
    if ($event === 'document_ready') {
        $isPp = ($a['program_kind'] ?? '') === 'ПП';
        $doc = $isPp ? 'Диплом о профессиональной переподготовке' : 'Удостоверение о повышении квалификации';
        $num = $isPp ? ($a['diploma_number'] ?: $a['certificate_number']) : $a['certificate_number'];
        $text = $helloListener . "{$doc} по курсу {$course} готов"
            . ($num ? " (№ {$num}" . (!empty($a['registration_number']) ? ", рег. № {$a['registration_number']}" : '') . ')' : '')
            . ".\n\nПолучить документ можно " . issue_place() . ".\n\nЭлектронная копия доступна в кабинете.\n\n{$appUrl}";
        return [
            'subject' => ($isPp ? 'Диплом' : 'Удостоверение') . ' готов — можно забрать',
            'text' => $text,
            'button' => ['Скачать электронную копию', $appUrl],
            'to_name' => $a['full_name'],
            'to_email' => $a['email'],
        ];
    }
    if ($event === 'course_reminder') {
        $start = (string)($a['session_start'] ?? $a['start_date'] ?? '');
        $days = $start !== '' ? (int)floor((strtotime($start) - strtotime(date('Y-m-d'))) / 86400) : 5;
        $when = $days <= 0 ? 'сегодня' : ($days === 1 ? 'завтра' : 'через ' . $days . ' ' . plural_ru($days, 'день', 'дня', 'дней'));
        $multi = (int)($a['session_count'] ?? 0) > 1 && !empty($a['session_label']);
        $what = $multi ? ((string)$a['session_label'] . ' курса ' . $course) : ('курс ' . $course);
        $text = $helloListener . 'Напоминаем: ' . $what . ' начинается ' . $when . ', ' . format_date($start) . '.'
            . (!empty($a['location']) ? "\n\nМесто проведения: {$a['location']}." : '')
            . "\n\nРасписание и документы — в кабинете.\n\n{$appUrl}";
        $subject = ($multi ? (string)$a['session_label'] . ' начинается ' : 'Курс начинается ') . $when;
        return ['subject' => $subject, 'text' => $text, 'button' => ['Открыть кабинет', $appUrl], 'to_name' => $a['full_name'], 'to_email' => $a['email']];
    }
    return null;
}

function notify_application_new(PDO $pdo, string $appId): void
{
    $a = notify_app_context($pdo, $appId);
    if (!$a || !$a['manager_email']) {
        return;
    }
    $msg = mail_compose_event('application_new', $a);
    if (!$msg) {
        return;
    }
    mail_send($pdo, 'application_new', ['email' => $a['manager_email'], 'name' => $a['manager_name'], 'id' => $a['manager_id'], 'notify_email' => $a['manager_notify']],
        $msg['subject'], $msg['text'], ['key' => 'application_new:' . $appId, 'button' => $msg['button']]);
}

/** Письмо слушателю при смене статуса заявки (подтверждена, зачислен, отклонена). */
function notify_application_status(PDO $pdo, string $appId, string $status, string $comment = ''): void
{
    $a = notify_app_context($pdo, $appId);
    if (!$a) {
        return;
    }
    $map = ['accepted' => 'application_accepted', 'enrolled' => 'application_enrolled', 'rejected' => 'application_rejected'];
    if (!isset($map[$status])) {
        return;
    }
    $event = $map[$status];
    $msg = mail_compose_event($event, $a, ['comment' => $comment]);
    if (!$msg) {
        return;
    }
    mail_send($pdo, $event, notify_listener_to($a), $msg['subject'], $msg['text'], ['key' => $event . ':' . $appId, 'button' => $msg['button']]);
}

function notify_scan_rejected(PDO $pdo, string $appId, string $fileTitle, string $comment, string $fileId): void
{
    $a = notify_app_context($pdo, $appId);
    if (!$a) {
        return;
    }
    $msg = mail_compose_event('scan_rejected', $a, ['file_title' => $fileTitle, 'comment' => $comment]);
    if (!$msg) {
        return;
    }
    mail_send($pdo, 'scan_rejected', notify_listener_to($a), $msg['subject'], $msg['text'], ['key' => 'scan_rejected:' . $fileId, 'button' => $msg['button']]);
}

function notify_document_ready(PDO $pdo, string $appId): void
{
    $a = notify_app_context($pdo, $appId);
    if (!$a) {
        return;
    }
    $msg = mail_compose_event('document_ready', $a);
    if (!$msg) {
        return;
    }
    mail_send($pdo, 'document_ready', notify_listener_to($a), $msg['subject'], $msg['text'], ['key' => 'document_ready:' . $appId, 'button' => $msg['button']]);
}

/** Напоминания о начале курса. Запускается не чаще раза в час с любой страницы или из планировщика (cli/mail_reminders.php). */
function mail_reminders_run(PDO $pdo, bool $force = false): int
{
    try {
        $last = (int)$pdo->query("SELECT v FROM app_meta WHERE k = 'mail.reminders_last'")->fetchColumn();
        if (!$force && $last > time() - 3600) {
            return 0;
        }
        $pdo->prepare('REPLACE INTO app_meta (k, v) VALUES (?, ?)')->execute(['mail.reminders_last', (string)time()]);
        $settings = mail_settings($pdo);
        if (!$settings['events']['course_reminder']) {
            return 0;
        }
        $stmt = $pdo->prepare("SELECT a.id AS app_id, s.id AS session_id, s.number, s.title, s.start_date,
                (SELECT COUNT(*) FROM course_sessions x WHERE x.course_id = c.id AND x.status <> 'отменена') AS session_count
            FROM applications a
            JOIN courses c ON c.id = a.course_id
            JOIN course_sessions s ON s.course_id = c.id
            WHERE a.status IN ('accepted','enrolled') AND c.status NOT IN ('отменен','завершен')
              AND s.status <> 'отменена'
              AND s.start_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)");
        $stmt->execute([$settings['remind_days']]);
        $sent = 0;
        $seen = [];
        foreach ($stmt->fetchAll() as $row) {
            $appId = (string)$row['app_id'];
            $a = notify_app_context($pdo, $appId);
            if (!$a) {
                continue;
            }
            $a['session_start'] = $row['start_date'];
            $a['session_label'] = course_session_label($row);
            $a['session_count'] = (int)$row['session_count'];
            $msg = mail_compose_event('course_reminder', $a);
            if (!$msg) {
                continue;
            }
            $seen[$appId] = true;
            $status = mail_send($pdo, 'course_reminder', notify_listener_to($a), $msg['subject'], $msg['text'],
                ['key' => 'course_reminder:' . $appId . ':' . $row['session_id'] . ':' . $row['start_date'], 'button' => $msg['button']]);
            if ($status === 'failed') {
                break;
            }
            if (in_array($status, ['sent', 'logged'], true)) {
                $sent++;
            }
        }
        $fallback = $pdo->prepare("SELECT a.id FROM applications a JOIN courses c ON c.id = a.course_id
            WHERE a.status IN ('accepted','enrolled') AND c.status NOT IN ('отменен','завершен')
              AND c.start_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
              AND NOT EXISTS (SELECT 1 FROM course_sessions s WHERE s.course_id = c.id)");
        $fallback->execute([$settings['remind_days']]);
        foreach ($fallback->fetchAll(PDO::FETCH_COLUMN) as $appId) {
            if (isset($seen[(string)$appId])) {
                continue;
            }
            $a = notify_app_context($pdo, (string)$appId);
            if (!$a) {
                continue;
            }
            $msg = mail_compose_event('course_reminder', $a);
            if (!$msg) {
                continue;
            }
            $status = mail_send($pdo, 'course_reminder', notify_listener_to($a), $msg['subject'], $msg['text'],
                ['key' => 'course_reminder:' . $appId . ':' . $a['start_date'], 'button' => $msg['button']]);
            if ($status === 'failed') {
                break;
            }
            if (in_array($status, ['sent', 'logged'], true)) {
                $sent++;
            }
        }
        return $sent;
    } catch (Throwable $e) {
        return 0;
    }
}

const MAIL_LOG_SHOWN = 2000;

function mail_log_recent(PDO $pdo, int $limit = 100, string $status = ''): array
{
    $sql = 'SELECT * FROM mail_log' . ($status !== '' ? ' WHERE status = ?' : '') . ' ORDER BY id DESC LIMIT ' . (int)$limit;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($status !== '' ? [$status] : []);
    return $stmt->fetchAll();
}
