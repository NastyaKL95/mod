<?php
declare(strict_types=1);

if (!function_exists('str_contains')) {
    function str_contains(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) !== false;
    }
}

if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool
    {
        return strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

function h(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url_for(string $path = '/'): string
{
    global $BASE;
    if ($path === '') {
        $path = '/';
    }
    if ($path[0] !== '/') {
        $path = '/' . $path;
    }
    return ($BASE ?: '') . $path;
}

function redirect(string $path): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $path = list_return_path($path);
    }
    header('Location: ' . url_for($path));
    exit;
}

function flash_set(string $type, string $message): void
{
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    if (empty($_SESSION['_flash'])) {
        return null;
    }
    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $flash;
}

function format_date(?string $value): string
{
    if (!$value) {
        return '—';
    }
    $ts = strtotime($value);
    return $ts ? date('d.m.Y', $ts) : $value;
}

function format_datetime(?string $value): string
{
    $ts = $value ? strtotime($value) : false;
    return $ts ? date('d.m.Y H:i', $ts) : '—';
}

function role_label(string $role): string
{
    $labels = [
        'listener' => 'Слушатель',
        'manager' => 'Руководитель курсов',
        'printer' => 'Ответственный за печать',
        'teacher' => 'Преподаватель',
        'supervisor' => 'Управляющий курсами',
        'admin' => 'Администратор',
        'org_rep' => 'Ответственный от ОО',
    ];
    return $labels[$role] ?? $role;
}

function app_status_labels(): array
{
    return [
        'pending' => 'На рассмотрении',
        'accepted' => 'Подтверждена',
        'rejected' => 'Отклонена',
        'enrolled' => 'Зачислен',
        'expelled' => 'Отчислен',
        'completed' => 'Завершил',
    ];
}

function app_status_label(string $status): string
{
    $labels = app_status_labels();
    return $labels[$status] ?? $status;
}

function request_method(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function post(string $key, ?string $default = null): ?string
{
    if (!isset($_POST[$key])) {
        return $default;
    }
    return trim((string)$_POST[$key]);
}

function post_bool(string $key): int
{
    return isset($_POST[$key]) ? 1 : 0;
}

function json_decode_array($value): array
{
    if (is_array($value)) {
        return $value;
    }
    if (!is_string($value) || $value === '') {
        return [];
    }
    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : [];
}

function render(string $view, array $vars = []): void
{
    global $config, $BASE, $pdo;
    extract($vars, EXTR_SKIP);
    $flash = flash_get();
    require __DIR__ . '/../views/layout.php';
}

function render_auth(string $view, array $vars = []): void
{
    global $config, $BASE, $pdo;
    extract($vars, EXTR_SKIP);
    $flash = flash_get();
    require __DIR__ . '/../views/layout_auth.php';
}

function all_roles(): array
{
    return ['listener', 'teacher', 'printer', 'manager', 'supervisor', 'admin'];
}

function plural_ru(int $n, string $one, string $few, string $many): string
{
    $n = abs($n) % 100;
    $n1 = $n % 10;
    if ($n > 10 && $n < 20) {
        return $many;
    }
    if ($n1 > 1 && $n1 < 5) {
        return $few;
    }
    return $n1 === 1 ? $one : $many;
}

function role_badge_tone(string $role): string
{
    $tones = ['admin' => 'danger', 'supervisor' => 'warn', 'manager' => 'ok', 'teacher' => 'violet', 'printer' => 'info'];
    return $tones[$role] ?? '';
}

/** Управляющий, администратор или руководитель хотя бы одного курса. */
function can_manage(?array $user): bool
{
    return can_oversee($user) || ($user && (int)($user['manages'] ?? 0) > 0);
}

function can_oversee(?array $user): bool
{
    return has_role($user, 'admin') || has_role($user, 'supervisor');
}

function is_admin(?array $user): bool
{
    return has_role($user, 'admin');
}

function can_print(?array $user): bool
{
    return has_role($user, 'printer') || can_manage($user);
}

function can_teach(?array $user): bool
{
    return can_manage($user) || ($user && (int)($user['teaches'] ?? 0) > 0);
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $out .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $out ?: 'U';
}

function reports_list(): array
{
    return [
        'vedomost_udst' => 'Ведомость выдачи удостоверений',
        'vedomost_diplom' => 'Ведомость выдачи дипломов',
        'rasp' => 'Расписание',
        'ek_enroll' => 'Приказ о зачислении',
        'ek_expelled' => 'Приказ об отчислении',
        'ek_ending' => 'Приказ об окончании (повышение квалификации)',
        'ek_ending_pp' => 'Приказ об окончании (профессиональная переподготовка)',
        'ek_titul' => 'Журнал учета работы курсов (титульный лист)',
        'etp' => 'УТП',
        'ek_load' => 'Аудиторная нагрузка',
    ];
}

function app_status_badge(string $status): string
{
    $map = [
        'pending' => 'warn',
        'accepted' => 'info',
        'rejected' => 'danger',
        'enrolled' => 'brand',
        'expelled' => 'danger',
        'completed' => 'violet',
    ];
    return '<span class="badge ' . ($map[$status] ?? '') . '">' . h(app_status_label($status)) . '</span>';
}

function course_status_badge(string $status): string
{
    $map = [
        'планирование' => 'info',
        'комплектование' => 'warn',
        'текущий' => 'ok',
        'отменен' => 'danger',
        'завершен' => 'violet',
    ];
    return '<span class="badge ' . ($map[$status] ?? '') . '">' . h($status) . '</span>';
}

function schedule_check_badge(string $value): string
{
    $map = ['проверено' => 'ok', 'есть замечания' => 'danger', 'не проверено' => 'warn'];
    return '<span class="badge ' . ($map[$value] ?? '') . '">' . h($value) . '</span>';
}

function short_name(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    if (count($parts) < 2) {
        return $name;
    }
    $out = array_shift($parts);
    foreach (array_slice($parts, 0, 2) as $part) {
        $out .= ' ' . mb_substr($part, 0, 1) . '.';
    }
    return $out;
}

/** Размеры страницы, которые можно выбрать под списком (?per=). */
function list_page_sizes(): array
{
    return [25, 50, 100];
}

/**
 * Делит список на страницы по параметрам ?p= (номер страницы) и ?per= (строк на странице).
 * Номер за пределами списка приводится к последней странице.
 */
function paginate(array $rows, int $defaultPer = 25): array
{
    $per = (int)($_GET['per'] ?? 0);
    if (!in_array($per, list_page_sizes(), true)) {
        $per = $defaultPer;
    }
    $total = count($rows);
    $pages = max(1, (int)ceil($total / $per));
    $page = min($pages, max(1, (int)($_GET['p'] ?? 1)));
    $offset = ($page - 1) * $per;
    return [
        'rows' => array_slice(array_values($rows), $offset, $per),
        'page' => $page,
        'pages' => $pages,
        'per' => $per,
        'total' => $total,
        'from' => $total ? $offset + 1 : 0,
        'to' => min($total, $offset + $per),
    ];
}

/** Строка поиска по списку (?q=). */
function list_query(): string
{
    return trim(mb_substr((string)($_GET['q'] ?? ''), 0, 100));
}

/** Оставляет строки, где хотя бы одно из полей содержит каждое слово запроса ?q= (без учёта регистра). */
function list_filter(array $rows, array $fields): array
{
    $words = preg_split('/\s+/u', mb_strtolower(list_query()), -1, PREG_SPLIT_NO_EMPTY);
    if (!$words) {
        return $rows;
    }
    return array_values(array_filter($rows, static function ($row) use ($fields, $words) {
        $hay = '';
        foreach ($fields as $f) {
            $hay .= ' ' . mb_strtolower((string)($row[$f] ?? ''));
        }
        foreach ($words as $w) {
            if (mb_strpos($hay, $w) === false) {
                return false;
            }
        }
        return true;
    }));
}

/** Адрес текущей страницы с заменой параметров; null удаляет параметр. */
function list_url(array $changes): string
{
    $q = $_GET;
    foreach ($changes as $k => $v) {
        if ($v === null || $v === '') {
            unset($q[$k]);
        } else {
            $q[$k] = $v;
        }
    }
    if (isset($q['p']) && (int)$q['p'] <= 1) {
        unset($q['p']);
    }
    return url_for('/?' . http_build_query($q));
}

/** Параметры списка (страница, размер, поиск), которые нужно сохранить при возврате после действия. */
function list_state_keys(): array
{
    return ['p', 'per', 'q'];
}

/**
 * После POST-действия возвращает на ту же страницу списка: если форма прислала _return с тем же
 * адресом, что и $path, но с параметрами страницы/поиска, к $path добавляются эти параметры.
 */
function list_return_path(string $path): string
{
    $ret = $_POST['_return'] ?? '';
    if (!is_string($ret) || strpos($ret, '/?') !== 0 || strpos($path, '/?') !== 0) {
        return $path;
    }
    parse_str((string)substr($ret, 2), $retQuery);
    parse_str((string)substr(strtok($path, '#'), 2), $pathQuery);
    $state = array_intersect_key($retQuery, array_flip(list_state_keys()));
    $state = array_filter($state, 'is_string');
    if (!$state || array_diff_key($retQuery, array_flip(list_state_keys())) != $pathQuery) {
        return $path;
    }
    $hash = strpos($path, '#') !== false ? substr($path, strpos($path, '#')) : '';
    return strtok($path, '#') . '&' . http_build_query($state) . $hash;
}
