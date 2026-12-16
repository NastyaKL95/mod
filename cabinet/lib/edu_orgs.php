<?php
declare(strict_types=1);

/**
 * Справочник образовательных организаций.
 * Загружается из публичного справочника формы входа «Сетевой Город. Образование» (region.zabedu.ru/webapi/loginform):
 * район (pid) → населённый пункт (cn) → тип ОО (sft) → организации (scid). Вход не нужен.
 */

const SG_BASE_URL = 'https://region.zabedu.ru';
const SG_COUNTRY_ID = 2;
const SG_STATE_ID = 75;

function sg_base_url(): string
{
    global $config;
    return rtrim((string)($config['zabedu_url'] ?? SG_BASE_URL), '/');
}

/** GET JSON с таймаутом и повторами: сервер иногда отвечает с задержкой. */
function sg_get_json(string $path, array $query = [], int $tries = 3, int $timeout = 25)
{
    return sg_http_json(sg_base_url() . $path . ($query ? '?' . http_build_query($query) : ''), [], $tries, $timeout);
}

function sg_http_json(string $url, array $headers = [], int $tries = 3, int $timeout = 25)
{
    $headers = array_merge(['Accept: application/json', 'User-Agent: IRO-cabinet/1.0'], $headers);
    $last = '';
    for ($i = 0; $i < $tries; $i++) {
        $body = null;
        $code = 0;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_HTTPHEADER => $headers,
            ]);
            $res = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            if ($res !== false && $code === 200) {
                $body = (string)$res;
            } else {
                $last = $err !== '' ? $err : 'HTTP ' . $code;
            }
        } else {
            $ctx = stream_context_create(['http' => [
                'timeout' => $timeout,
                'header' => implode("\r\n", $headers) . "\r\n",
                'ignore_errors' => true,
            ]]);
            $res = @file_get_contents($url, false, $ctx);
            $status = isset($http_response_header[0]) ? (string)$http_response_header[0] : '';
            if (preg_match('~\s(\d{3})~', $status, $m)) {
                $code = (int)$m[1];
            }
            if ($res !== false && $code === 200) {
                $body = (string)$res;
            } else {
                $last = $status !== '' ? $status : 'нет ответа';
            }
        }
        if ($body !== null) {
            $data = json_decode($body, true);
            if (is_array($data)) {
                return $data;
            }
            $last = 'ответ не JSON';
        }
        if (in_array($code, [401, 403, 404], true)) {
            break;
        }
        if ($i + 1 < $tries) {
            usleep(400000 * ($i + 1));
        }
    }
    throw new RuntimeException('Сетевой Город не ответил (' . $last . '): ' . preg_replace('~\?.*$~', '', $url), $code);
}

/**
 * OpenAPI Сетевого Города (/api/openapi): реквизиты организации (ИНН, ОГРН, КПП, статус).
 * Требует токен, который выдаёт оператор Сетевого Города. Настройки: config.local.php → 'zabedu_openapi'
 * или переменная окружения ZABEDU_OPENAPI_TOKEN.
 */
function sg_openapi_config(): array
{
    global $config;
    $c = (array)($config['zabedu_openapi'] ?? []);
    return [
        'url' => rtrim((string)($c['url'] ?? '') ?: sg_base_url() . '/api/openapi', '/'),
        'token' => (string)($c['token'] ?? '') ?: (string)getenv('ZABEDU_OPENAPI_TOKEN'),
        'header' => (string)($c['header'] ?? '') ?: 'AccessToken',
    ];
}

function sg_openapi_enabled(): bool
{
    return sg_openapi_config()['token'] !== '';
}

function sg_openapi_get(string $path, array $query = [])
{
    $c = sg_openapi_config();
    $header = strcasecmp($c['header'], 'Authorization') === 0 ? 'Authorization: Bearer ' . $c['token'] : $c['header'] . ': ' . $c['token'];
    return sg_http_json($c['url'] . $path . ($query ? '?' . http_build_query($query) : ''), [$header], 2, 30);
}

function sg_org_status_label(string $status): string
{
    $map = [
        'Functions' => 'функционирует', 'Overhaul' => 'капремонт', 'Reconstruction' => 'реконструкция',
        'SuspendedActivities' => 'деятельность приостановлена', 'NoContingent' => 'нет контингента',
        'ExpectsOpening' => 'ожидает открытия', 'Liquidated' => 'ликвидирована', 'Closed' => 'закрыта',
        'AttachedToAnotherOrganization' => 'присоединена к другой организации',
    ];
    return $map[$status] ?? $status;
}

function sg_org_status_closed(string $status): bool
{
    return in_array($status, ['Liquidated', 'Closed', 'AttachedToAnotherOrganization'], true);
}

/** Реквизиты организации из OpenAPI: ['inn','ogrn','kpp','full_name','sg_status'] или null, если OpenAPI не настроен. */
function sg_org_details(int $extId): ?array
{
    if (!sg_openapi_enabled() || $extId <= 0) {
        return null;
    }
    $d = sg_openapi_get('/educorgs/' . $extId);
    $digits = static function ($v, int $max): string {
        return substr(preg_replace('/\D/', '', (string)$v), 0, $max);
    };
    return [
        'inn' => $digits($d['inn'] ?? '', 12),
        'ogrn' => $digits($d['ogrn'] ?? '', 15),
        'kpp' => $digits($d['kpp'] ?? '', 9),
        'full_name' => mb_substr(trim((string)($d['fullName'] ?? '')), 0, 1000),
        'sg_status' => (string)($d['status'] ?? ''),
    ];
}

/** Проверка ИНН юрлица (10 цифр) или ИП (12 цифр) по контрольным числам. */
function inn_valid(string $inn): bool
{
    if (!preg_match('/^(\d{10}|\d{12})$/', $inn)) {
        return false;
    }
    $check = static function (array $w) use ($inn): int {
        $sum = 0;
        foreach ($w as $i => $k) {
            $sum += $k * (int)$inn[$i];
        }
        return $sum % 11 % 10;
    };
    if (strlen($inn) === 10) {
        return $check([2, 4, 10, 3, 5, 9, 4, 6, 8]) === (int)$inn[9];
    }
    return $check([7, 2, 4, 10, 3, 5, 9, 4, 6, 8]) === (int)$inn[10]
        && $check([3, 7, 2, 4, 10, 3, 5, 9, 4, 6, 8]) === (int)$inn[11];
}

/** Районы (муниципалитеты) из справочника Сетевого Города: [['id' => 601, 'name' => '…'], …]. */
function sg_provinces(): array
{
    $data = sg_get_json('/webapi/prepareloginform');
    $out = [];
    foreach ((array)($data['provinces'] ?? []) as $p) {
        if (isset($p['id'], $p['name'])) {
            $out[] = ['id' => (int)$p['id'], 'name' => (string)$p['name']];
        }
    }
    return $out;
}

function sg_loginform_items(array $params, string $last): array
{
    $data = sg_get_json('/webapi/loginform', array_merge([
        'cid' => SG_COUNTRY_ID, 'sid' => SG_STATE_ID, 'pid' => -1, 'cn' => -1, 'sft' => -1, 'scid' => -1,
    ], $params, ['LASTNAME' => $last]));
    return array_values(array_filter((array)($data['items'] ?? []), static function ($i) {
        return is_array($i) && isset($i['id'], $i['name']);
    }));
}

/** «Муниципальный округ Агинский» → значение справочника районов кабинета («Агинский район»). */
function sg_district_for_province(PDO $pdo, string $provinceName): string
{
    $norm = static function (string $s): string {
        return str_replace('ё', 'е', mb_strtolower(trim($s)));
    };
    $core = trim((string)preg_replace('/^(муниципальный район|муниципальный округ|городской округ)\s+/iu', '', trim($provinceName)));
    $coreN = $norm($core);
    $values = dict_values($pdo, 'districts');
    $special = [
        'город чита' => 'Чита',
        'поселок агинское' => 'Агинское',
        'посёлок агинское' => 'Агинское',
        'горный' => 'Горный',
    ];
    if (isset($special[$coreN])) {
        $needle = $norm($special[$coreN]);
        foreach ($values as $v) {
            if (mb_strpos($norm($v), $needle) !== false) {
                return $v;
            }
        }
    }
    foreach ($values as $v) {
        if ($norm($v) === $coreN . ' район') {
            return $v;
        }
    }
    foreach ($values as $v) {
        if (mb_strpos($norm($v), $coreN) === 0) {
            return $v;
        }
    }
    return '';
}

function sg_org_type(int $sft, string $fallback = ''): string
{
    $map = [1 => 'Дошкольное образование', 2 => 'Общеобразовательная', 3 => 'Дополнительное образование детей'];
    return $map[$sft] ?? $fallback;
}

/**
 * Загружает организации одного района Сетевого Города. Ничего не удаляет и не затирает:
 * - запись ищется по коду Сетевого Города, затем по ИНН, затем по названию среди записей без кода (добавленные вручную);
 * - при смене названия прежнее сохраняется в old_names;
 * - скрытые администратором организации остаются скрытыми, ручной ИНН не стирается пустым;
 * - организации района, которых больше нет в Сетевом Городе, помечаются датой missing_since и остаются в справочнике.
 * Возвращает ['added', 'updated', 'renamed', 'missing', 'details', 'cities', 'district'].
 * @param list<int> $types типы ОО (1 — дошкольные, 2 — школы, 3 — доп. образование)
 */
function edu_orgs_import_province(PDO $pdo, int $pid, string $provinceName, array $types = [1, 2, 3]): array
{
    $district = sg_district_for_province($pdo, $provinceName);
    $found = [];
    foreach (sg_loginform_items(['pid' => $pid], 'pid') as $city) {
        $cn = (int)$city['id'];
        foreach (sg_loginform_items(['pid' => $pid, 'cn' => $cn], 'cn') as $func) {
            $sft = (int)$func['id'];
            if (!in_array($sft, $types, true)) {
                continue;
            }
            foreach (sg_loginform_items(['pid' => $pid, 'cn' => $cn, 'sft' => $sft], 'sft') as $school) {
                $ext = (int)$school['id'];
                $name = edu_org_name_normalize((string)$school['name']);
                if ($ext > 0 && $name !== '') {
                    $found[$ext] = ['name' => $name, 'city' => (string)$city['name'], 'type' => sg_org_type($sft, (string)$func['name'])];
                }
            }
        }
    }
    $stats = ['added' => 0, 'updated' => 0, 'renamed' => 0, 'missing' => 0, 'details' => 0, 'cities' => 0, 'district' => $district];
    $byExt = $pdo->prepare('SELECT * FROM edu_orgs WHERE ext_id = ?');
    $foundIds = implode(',', array_map('intval', array_keys($found))) ?: '0';
    $byInn = $pdo->prepare("SELECT * FROM edu_orgs WHERE inn = ? AND inn <> '' AND (ext_id IS NULL OR ext_id NOT IN ($foundIds)) ORDER BY ext_id IS NULL LIMIT 1");
    $byName = $pdo->prepare('SELECT * FROM edu_orgs WHERE ext_id IS NULL AND name = ? AND district = ? LIMIT 1');
    $openapiError = null;
    foreach ($found as $ext => $f) {
        $details = null;
        $byExt->execute([$ext]);
        $row = $byExt->fetch() ?: null;
        $needDetails = !$row || $row['details_at'] === null || strtotime((string)$row['details_at']) < time() - 30 * 86400;
        if ($needDetails && $openapiError === null && sg_openapi_enabled()) {
            try {
                $details = sg_org_details($ext);
                $stats['details']++;
            } catch (Throwable $e) {
                $openapiError = $e->getMessage();
            }
        }
        if (!$row && $details && $details['inn'] !== '') {
            $byInn->execute([$details['inn']]);
            $row = $byInn->fetch() ?: null;
        }
        if (!$row) {
            $byName->execute([$f['name'], $district]);
            $row = $byName->fetch() ?: null;
        }
        edu_org_save_found($pdo, $row, $ext, $f, $district, $provinceName, $details, $stats);
    }
    $mark = $pdo->prepare("UPDATE edu_orgs SET missing_since = CURDATE() WHERE source = 'zabedu' AND sg_province = ? AND missing_since IS NULL
        AND (ext_id IS NULL OR ext_id NOT IN ($foundIds))");
    $mark->execute([$provinceName]);
    $stats['missing'] = $mark->rowCount();
    $stats['cities'] = count(array_unique(array_column($found, 'city')));
    edu_orgs_retire_sample($pdo);
    if ($openapiError !== null) {
        $stats['openapi_error'] = $openapiError;
    }
    return $stats;
}

function edu_org_save_found(PDO $pdo, ?array $row, int $ext, array $f, string $district, string $provinceName, ?array $details, array &$stats, bool $fullDetails = true): void
{
    $now = date('Y-m-d H:i:s');
    if (!$row) {
        $pdo->prepare("INSERT INTO edu_orgs (id, ext_id, name, district, sg_province, city, org_type, source, active, updated_at, seen_at,
            inn, ogrn, kpp, full_name, sg_status, details_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'zabedu', ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([new_id('org_'), $ext, $f['name'], $district, $provinceName, $f['city'], $f['type'],
                $details && sg_org_status_closed($details['sg_status']) ? 0 : 1, $now, $now,
                $details['inn'] ?? '', $details['ogrn'] ?? '', $details['kpp'] ?? '', $details['full_name'] ?? '', $details['sg_status'] ?? '',
                $details && $fullDetails ? $now : null]);
        $stats['added']++;
        return;
    }
    $oldNames = (string)$row['old_names'];
    if ($row['name'] !== $f['name']) {
        $oldNames = trim($oldNames . "\n" . date('d.m.Y') . ': ' . $row['name']);
        $stats['renamed']++;
    }
    $set = [
        'ext_id' => $ext,
        'name' => $f['name'],
        'district' => $district !== '' ? $district : (string)$row['district'],
        'sg_province' => $provinceName !== '' ? $provinceName : (string)$row['sg_province'],
        'city' => $f['city'],
        'org_type' => $f['type'],
        'source' => $row['source'] === 'manual' ? 'manual' : 'zabedu',
        'old_names' => $oldNames !== '' ? $oldNames : null,
        'seen_at' => $now,
        'missing_since' => null,
        'updated_at' => $now,
    ];
    if ($details) {
        foreach (['inn', 'ogrn', 'kpp', 'full_name', 'sg_status'] as $k) {
            if ($details[$k] !== '') {
                $set[$k] = $details[$k];
            }
        }
        if ($fullDetails) {
            $set['details_at'] = $now;
        }
        if (sg_org_status_closed($details['sg_status'])) {
            $set['active'] = 0;
        }
    }
    $cols = implode(', ', array_map(static function ($k) { return "`$k` = ?"; }, array_keys($set)));
    $pdo->prepare("UPDATE edu_orgs SET $cols WHERE id = ?")->execute(array_merge(array_values($set), [$row['id']]));
    $stats['updated']++;
}

/** Встроенный пример больше не нужен после загрузки: удаляются строки, на которые не ссылается ни одно заявление. */
function edu_orgs_retire_sample(PDO $pdo): void
{
    foreach ($pdo->query("SELECT id FROM edu_orgs WHERE source = 'sample'")->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $used = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE statement_data LIKE ?");
        $used->execute(['%"org_id":"' . $id . '"%']);
        if ((int)$used->fetchColumn()) {
            $pdo->prepare("UPDATE edu_orgs SET source = 'manual' WHERE id = ?")->execute([$id]);
        } else {
            $pdo->prepare('DELETE FROM edu_orgs WHERE id = ?')->execute([$id]);
        }
    }
}

/** Обновляет ИНН и реквизиты уже загруженных организаций из OpenAPI (для тех, у кого их нет или они старше 30 дней). */
function edu_orgs_refresh_details(PDO $pdo, int $limit = 200): array
{
    if (!sg_openapi_enabled()) {
        throw new RuntimeException('OpenAPI Сетевого Города не настроен: нет токена (zabedu_openapi.token или ZABEDU_OPENAPI_TOKEN)');
    }
    $rows = $pdo->query("SELECT * FROM edu_orgs WHERE ext_id IS NOT NULL AND (details_at IS NULL OR details_at < NOW() - INTERVAL 30 DAY)
        ORDER BY details_at IS NOT NULL, details_at LIMIT " . max(1, $limit))->fetchAll();
    $done = 0;
    $errors = [];
    foreach ($rows as $row) {
        try {
            $d = sg_org_details((int)$row['ext_id']);
        } catch (Throwable $e) {
            if (in_array($e->getCode(), [404, 409], true)) {
                $pdo->prepare('UPDATE edu_orgs SET details_at = NOW() WHERE id = ?')->execute([$row['id']]);
                $done++;
                continue;
            }
            $errors[] = $row['name'] . ': ' . $e->getMessage();
            if (in_array($e->getCode(), [401, 403], true) || count($errors) >= 5) {
                break;
            }
            continue;
        }
        $set = ['details_at = NOW()'];
        $args = [];
        foreach (['inn', 'ogrn', 'kpp', 'full_name', 'sg_status'] as $k) {
            if ($d[$k] !== '') {
                $set[] = "$k = ?";
                $args[] = $d[$k];
            }
        }
        if (sg_org_status_closed($d['sg_status'])) {
            $set[] = 'active = 0';
        }
        $args[] = $row['id'];
        $pdo->prepare('UPDATE edu_orgs SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($args);
        $done++;
    }
    return ['done' => $done, 'left' => max(0, count($rows) - $done), 'errors' => $errors];
}

/**
 * Быстрая загрузка: публичный поиск Сетевого Города (/webapi/schools/search?withAddress=true) одним запросом
 * отдаёт все организации с кодом, ИНН, ОГРН и адресом. Правила те же, что и при обходе по районам: ничего не удаляется,
 * прежние названия сохраняются, ручной ИНН не стирается, пропавшие помечаются.
 * Возвращает ['total', 'added', 'updated', 'renamed', 'missing', 'with_inn'].
 */
function edu_orgs_import_search(PDO $pdo, int $minTotal = 100): array
{
    $list = sg_get_json('/webapi/schools/search', ['withAddress' => 'true'], 3, 60);
    $items = [];
    foreach ($list as $o) {
        if (is_array($o) && (int)($o['id'] ?? 0) > 0 && trim((string)($o['shortName'] ?? $o['name'] ?? '')) !== '') {
            $items[(int)$o['id']] = $o;
        }
    }
    if (count($items) < $minTotal) {
        throw new RuntimeException('Сетевой Город вернул неполный список (' . count($items) . ' организаций), справочник не изменён');
    }
    $byCity = [];
    foreach ($pdo->query("SELECT ext_id, district, sg_province, city FROM edu_orgs WHERE ext_id IS NOT NULL AND district <> ''") as $r) {
        if (isset($items[(int)$r['ext_id']])) {
            $byCity[(int)$items[(int)$r['ext_id']]['cityId']] = $r;
        }
    }
    $foundIds = implode(',', array_keys($items));
    $byExt = $pdo->prepare('SELECT * FROM edu_orgs WHERE ext_id = ?');
    $byInn = $pdo->prepare("SELECT * FROM edu_orgs WHERE inn = ? AND inn <> '' AND (ext_id IS NULL OR ext_id NOT IN ($foundIds)) ORDER BY ext_id IS NULL LIMIT 1");
    $byName = $pdo->prepare('SELECT * FROM edu_orgs WHERE ext_id IS NULL AND name = ? AND district = ? LIMIT 1');
    $stats = ['total' => count($items), 'added' => 0, 'updated' => 0, 'renamed' => 0, 'missing' => 0, 'with_inn' => 0];
    foreach ($items as $ext => $o) {
        $name = edu_org_name_normalize((string)($o['shortName'] ?? $o['name']));
        $address = mb_substr(trim((string)($o['address'] ?? '')), 0, 500);
        $inn = substr(preg_replace('/\D/', '', (string)($o['inn'] ?? '')), 0, 12);
        $ogrn = substr(preg_replace('/\D/', '', (string)($o['ogrn'] ?? '')), 0, 15);
        $known = $byCity[(int)($o['cityId'] ?? 0)] ?? null;
        $district = $known['district'] ?? sg_district_for_address($pdo, $address);
        $city = $known['city'] ?? trim((string)(explode(',', $address, 2)[1] ?? ''));
        $byExt->execute([$ext]);
        $row = $byExt->fetch() ?: null;
        if (!$row && $inn !== '') {
            $byInn->execute([$inn]);
            $row = $byInn->fetch() ?: null;
        }
        if (!$row) {
            $byName->execute([$name, $district]);
            $row = $byName->fetch() ?: null;
        }
        $f = ['name' => $name, 'city' => $row['city'] ?? $city, 'type' => ($row['org_type'] ?? '') !== '' ? $row['org_type'] : edu_org_type_guess($name)];
        $details = ['inn' => $inn, 'ogrn' => $ogrn, 'kpp' => '', 'full_name' => '', 'sg_status' => ''];
        $province = (string)($row['sg_province'] ?? $known['sg_province'] ?? '');
        edu_org_save_found($pdo, $row, $ext, $f, $row && $row['district'] !== '' ? (string)$row['district'] : $district, $province, $details, $stats, false);
        $pdo->prepare('UPDATE edu_orgs SET address = ? WHERE ext_id = ?')->execute([$address, $ext]);
        if ($inn !== '') {
            $stats['with_inn']++;
        }
    }
    $mark = $pdo->query("UPDATE edu_orgs SET missing_since = CURDATE() WHERE source = 'zabedu' AND missing_since IS NULL AND (ext_id IS NULL OR ext_id NOT IN ($foundIds))");
    $stats['missing'] = $mark->rowCount();
    edu_orgs_retire_sample($pdo);
    $pdo->prepare('REPLACE INTO app_meta (k, v) VALUES (?, ?)')->execute(['edu_orgs.search_at', date('Y-m-d H:i:s')]);
    return $stats;
}

/** «Читинский р-он, пгт. Атамановка» / «г. Чита» / «п. Горный» → район кабинета. */
function sg_district_for_address(PDO $pdo, string $address): string
{
    $head = trim((string)explode(',', $address, 2)[0]);
    if (preg_match('/^г\.\s*Чита$/u', $head)) {
        return sg_district_for_province($pdo, 'Городской округ город Чита');
    }
    if (preg_match('/Горный/u', $head)) {
        return sg_district_for_province($pdo, 'Городской округ Горный');
    }
    if (preg_match('/^(.+?)\s+р-?он$/u', $head, $m)) {
        return sg_district_for_province($pdo, 'Муниципальный район ' . $m[1]);
    }
    return '';
}

/**
 * Приводит название организации к аккуратному виду без потери смысла:
 * пробелы, латинские «с.»/«О» вместо кириллицы, пробел перед «№», частые опечатки, кавычки.
 */
function edu_org_name_normalize(string $name): string
{
    $name = trim(preg_replace('/\s+/u', ' ', $name));
    if ($name === '') {
        return '';
    }
    // Латинская c. перед названием населённого пункта → кириллическая с.
    $name = preg_replace('/(?<=^|[\s(])c\.(?=\s*\p{Cyrillic})/u', 'с.', $name);
    // Латинская O в сокращениях ООШ / СОШ / НОШ
    $name = preg_replace('/(?<=^|[^A-Za-z])O(?=ОШ)/u', 'О', $name);
    $name = preg_replace('/(?<=[СсНн])O(?=Ш)/u', 'О', $name);
    // Пробел перед № после буквы/цифры: СОШ№6 → СОШ №6
    $name = preg_replace('/(?<=\p{L}|\p{N})№/u', ' №', $name);
    // Пробел после № перед буквой: №сад → № сад
    $name = preg_replace('/№(?=\p{L})/u', '№ ', $name);
    $name = preg_replace('/\s+/u', ' ', $name);
    // Частые опечатки
    $typos = [
        'детскаий' => 'детский',
        'Детскаий' => 'Детский',
        'образовния' => 'образования',
        'общеобразовтаельная' => 'общеобразовательная',
        'общеобразовательня' => 'общеобразовательная',
    ];
    $name = strtr($name, $typos);
    // Смешение «ёлочки» и прямой кавычки в одной паре: «Текст" / "Текст»
    // Не трогаем текст, где внутри уже есть другие кавычки.
    $name = preg_replace('/«([^»"«]+)"/u', '«$1»', $name);
    $name = preg_replace('/"([^»"«]+)»/u', '«$1»', $name);
    // Вложенные прямые кавычки у прозвища сада/школы:
    // МДОУ "Судунтуйский детский сад "Ургы" → МДОУ "Судунтуйский детский сад «Ургы»"
    // Не трогаем два независимых фрагмента в кавычках («А» с/п «Б»).
    $nickOk = static function (string $s): bool {
        $s = trim($s);
        return $s !== '' && mb_strlen($s) <= 40 && preg_match('/^\p{L}/u', $s)
            && mb_strpos($s, ' с/п ') === false && !preg_match('/^[-–—]/u', $s);
    };
    if (preg_match('/^([^"]*)"([^"]+)[[:space:]]+"([^"]+)"$/u', $name, $m) && $nickOk($m[3])) {
        $name = $m[1] . '"' . rtrim($m[2]) . ' «' . trim($m[3]) . '»"';
    } elseif (preg_match('/^([^"]*)"([^"]+)[[:space:]]+"([^"]+)$/u', $name, $m) && $nickOk($m[3])) {
        $name = $m[1] . '"' . rtrim($m[2]) . ' «' . trim($m[3]) . '»"';
    } elseif ((mb_substr_count($name, '"') % 2) === 1) {
        $name .= '"';
    }
    return trim(preg_replace('/\s+/u', ' ', $name));
}

/**
 * Замечания по названию для проверки администратором.
 * Возвращает коды: quotes, reorg, short, cryptic, latin, paren, typo_hint.
 */
function edu_org_name_issues(string $name): array
{
    $issues = [];
    $n = trim($name);
    if ($n === '') {
        return ['empty'];
    }
    if ((mb_substr_count($n, '"') % 2) === 1 || (mb_substr_count($n, '«') !== mb_substr_count($n, '»'))) {
        $issues[] = 'quotes';
    }
    if (preg_match('/^Реорганизация\b/ui', $n)) {
        $issues[] = 'reorg';
    }
    if (mb_strlen($n) <= 12) {
        $issues[] = 'short';
    }
    // Только аббревиатура и номер без слов: АСОШ №5, МДОУ 6, МБОУ УООШ
    if (preg_match('/^(?:М[АБК]?[БД]?ОУ|ГОУ|ГБОУ|МАОУ|МБОУ|МОУ|МКОУ|МБУДО|ДОУ)\s*(?:[«"]?[А-ЯЁA-Z]{2,8}[»"]?)?\s*(?:№\s*)?\d{0,4}$/u', $n)
        || preg_match('/^(?:Школа|«Школа»)\s*№?\s*\d+$/u', $n)) {
        $issues[] = 'cryptic';
    }
    if (preg_match('/(?<=^|[\s(])c\.(?=\s*\p{Cyrillic})/u', $n) || preg_match('/(?<=^|[^A-Za-z])O(?=ОШ)/u', $n) || preg_match('/(?<=[СсНн])O(?=Ш)/u', $n)) {
        $issues[] = 'latin';
    }
    if (substr_count($n, '(') !== substr_count($n, ')')) {
        $issues[] = 'paren';
    }
    if (preg_match('/детскаий|образовния|общеобразовтаельная|общеобразовательня/ui', $n)) {
        $issues[] = 'typo_hint';
    }
    if (preg_match('/(?<=\p{L}|\p{N})№|№(?=\p{L})/u', $n)) {
        $issues[] = 'num_space';
    }
    return array_values(array_unique($issues));
}

function edu_org_name_issue_labels(): array
{
    return [
        'quotes' => 'кавычки',
        'reorg' => 'в названии «Реорганизация»',
        'short' => 'слишком короткое',
        'cryptic' => 'мало слов / одна аббревиатура',
        'latin' => 'латинские буквы',
        'paren' => 'скобки',
        'typo_hint' => 'возможная опечатка',
        'num_space' => 'нет пробела у №',
        'empty' => 'пустое',
    ];
}

/** Есть ли в названии то, что стоит проверить вручную (после автонормализации). */
function edu_org_name_needs_review(string $name): bool
{
    $fixed = edu_org_name_normalize($name);
    $left = edu_org_name_issues($fixed);
    foreach (['reorg', 'short', 'cryptic', 'quotes', 'paren', 'empty'] as $code) {
        if (in_array($code, $left, true)) {
            return true;
        }
    }
    return false;
}

/**
 * Исправляет очевидные ошибки в названиях. Возвращает ['fixed' => N, 'review' => N, 'samples' => [...]].
 */
function edu_orgs_fix_names(PDO $pdo): array
{
    $rows = $pdo->query('SELECT id, name, district FROM edu_orgs')->fetchAll();
    $upd = $pdo->prepare('UPDATE edu_orgs SET name = ?, old_names = CONCAT(IFNULL(old_names, \'\'), ?), updated_at = NOW() WHERE id = ?');
    $fixed = 0;
    $review = 0;
    $samples = [];
    foreach ($rows as $row) {
        $old = (string)$row['name'];
        $new = edu_org_name_normalize($old);
        if ($new !== $old) {
            $note = "\n" . date('d.m.Y') . ' автоправка: ' . $old;
            $upd->execute([$new, $note, $row['id']]);
            $fixed++;
            if (count($samples) < 25) {
                $samples[] = ['from' => $old, 'to' => $new, 'district' => $row['district']];
            }
            $old = $new;
        }
        if (edu_org_name_needs_review($old)) {
            $review++;
        }
    }
    return ['fixed' => $fixed, 'review' => $review, 'samples' => $samples];
}

function edu_org_type_guess(string $name): string
{
    $n = mb_strtolower($name);
    if (preg_match('/д\/с|детск\w* сад|доу\b|ясли/u', $n)) {
        return 'Дошкольное образование';
    }
    if (preg_match('/\bдо\b|ддт|цдт|дшт|дюсш|дом детск|дополнит|центр детск|станция юн/u', $n)) {
        return 'Дополнительное образование детей';
    }
    if (preg_match('/сош|оош|нош|школ|гимназ|лице|кадет|интернат|цо\b|центр образования/u', $n)) {
        return 'Общеобразовательная';
    }
    return '';
}

function edu_org_get(PDO $pdo, string $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM edu_orgs WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** Поиск организаций по словам названия, с ограничением по району кабинета. */
function edu_orgs_search(PDO $pdo, string $district, string $q, int $limit = 30): array
{
    $where = ['active = 1'];
    $args = [];
    if ($district !== '') {
        $where[] = 'district = ?';
        $args[] = $district;
    }
    foreach (preg_split('/\s+/u', trim($q)) ?: [] as $word) {
        $word = trim($word, " \t\"«»");
        if ($word === '') {
            continue;
        }
        if (preg_match('/^\d{10,12}$/', $word)) {
            $where[] = 'inn = ?';
            $args[] = $word;
            continue;
        }
        $where[] = 'name LIKE ?';
        $args[] = '%' . str_replace(['%', '_'], ['\%', '\_'], $word) . '%';
    }
    $stmt = $pdo->prepare('SELECT id, name, district, city, org_type, inn FROM edu_orgs WHERE ' . implode(' AND ', $where)
        . ' ORDER BY org_type = \'Общеобразовательная\' DESC, name LIMIT ' . max(1, min(100, $limit)));
    $stmt->execute($args);
    return $stmt->fetchAll();
}

function edu_orgs_count(PDO $pdo): int
{
    return (int)$pdo->query('SELECT COUNT(*) FROM edu_orgs WHERE active = 1')->fetchColumn();
}

/** Небольшой встроенный набор (школы г. Читы из Сетевого Города) — чтобы поиск работал до первой загрузки. */
function edu_orgs_seed_sample(PDO $pdo): int
{
    if (edu_orgs_count($pdo) > 0) {
        return 0;
    }
    $district = sg_district_for_province($pdo, 'Городской округ город Чита') ?: 'Чита (город)';
    $schools = [
        'МБОУ СОШ №1',
        'МБОУ СОШ № 2',
        'МБОУ "СОШ №3"',
        'МБОУ "МЯГ № 4"',
        'МБОУ "НОШИ № 4"',
        'МБОУ "СОШ №5"',
        'МБОУ "СОШ № 6"',
        'МБОУ "СОШ № 7"',
        'МБОУ "СОШ № 8"',
        'МБОУ "СОШ № 9"',
        'МБОУ "СОШ № 11"',
        'МБОУ "МГ № 12"',
        'МБОУ "СОШ № 13"',
        'МБОУ "СОШ № 15"',
        'МБОУ "СОШ № 16"',
        'МБОУ "СОШ № 17"',
        'МБОУ "СОШ № 19"',
        'МБОУ "СОШ № 20"',
        'МБОУ "Гимназия №21"',
        'МБОУ "СОШ № 22"',
        'МБОУ "СОШ № 23"',
        'МБОУ "СОШ № 24"',
        'МБОУ "СОШ № 25"',
        'МБОУ "СОШ № 26"',
        'МБОУ "СОШ № 27"',
        'МАОУ "Лицей № 28 "Вектор успеха"',
        'МБОУ "СОШ № 29"',
        'МБОУ "СОШ № 30"',
        'МБОУ "СОШ № 32"',
        'МБОУ "СОШ № 36"',
        'МБОУ "СОШ № 40"',
        'МБОУ "СОШ № 42"',
        'МБОУ "СОШ № 44"',
        'МБОУ "СОШ № 45"',
        'МБОУ "СОШ № 46"',
        'МБОУ "СОШ № 47"',
        'МБОУ "СОШ № 48"',
        'МБОУ "СОШ № 50"',
        'МБОУ СОШ № 51',
        'МБОУ "СОШ №52"',
        'МАОУ "Лицей № 54 имени Маршала Г. К. Жукова"',
        'МБОУ "СОШ №55"',
        'ГОУ "Забайкальский краевой лицей-интернат"',
        'ГОУ "Забайкальская краевая гимназия-интернат"',
        'МБОУ "Городской центр образования"',
    ];
    $ins = $pdo->prepare('INSERT INTO edu_orgs (id, name, district, sg_province, city, org_type, source, active, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, \'sample\', 1, ?)');
    $now = date('Y-m-d H:i:s');
    foreach ($schools as $name) {
        $ins->execute([new_id('org_'), $name, $district, 'Городской округ город Чита', 'Чита, г.', 'Общеобразовательная', $now]);
    }
    return count($schools);
}
