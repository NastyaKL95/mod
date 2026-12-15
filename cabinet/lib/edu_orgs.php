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
    $url = sg_base_url() . $path . ($query ? '?' . http_build_query($query) : '');
    $last = '';
    for ($i = 0; $i < $tries; $i++) {
        $body = null;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
                CURLOPT_USERAGENT => 'IRO-cabinet/1.0',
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
                'header' => "Accept: application/json\r\nUser-Agent: IRO-cabinet/1.0\r\n",
                'ignore_errors' => true,
            ]]);
            $res = @file_get_contents($url, false, $ctx);
            $status = isset($http_response_header[0]) ? (string)$http_response_header[0] : '';
            if ($res !== false && strpos($status, ' 200') !== false) {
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
        if ($i + 1 < $tries) {
            usleep(400000 * ($i + 1));
        }
    }
    throw new RuntimeException('Сетевой Город не ответил (' . $last . '): ' . $url);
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
 * Загружает организации одного района Сетевого Города. Возвращает ['added' => n, 'updated' => n, 'cities' => n].
 * @param list<int> $types типы ОО (1 — дошкольные, 2 — школы, 3 — доп. образование)
 */
function edu_orgs_import_province(PDO $pdo, int $pid, string $provinceName, array $types = [1, 2, 3]): array
{
    $district = sg_district_for_province($pdo, $provinceName);
    $cities = sg_loginform_items(['pid' => $pid], 'pid');
    $find = $pdo->prepare('SELECT id FROM edu_orgs WHERE ext_id = ?');
    $ins = $pdo->prepare('INSERT INTO edu_orgs (id, ext_id, name, district, sg_province, city, org_type, source, active, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, \'zabedu\', 1, ?)');
    $upd = $pdo->prepare('UPDATE edu_orgs SET name = ?, district = ?, sg_province = ?, city = ?, org_type = ?, source = \'zabedu\', active = 1, updated_at = ? WHERE id = ?');
    $pdo->exec("DELETE FROM edu_orgs WHERE source = 'sample'");
    $added = $updated = 0;
    $now = date('Y-m-d H:i:s');
    foreach ($cities as $city) {
        $cn = (int)$city['id'];
        $funcs = sg_loginform_items(['pid' => $pid, 'cn' => $cn], 'cn');
        foreach ($funcs as $func) {
            $sft = (int)$func['id'];
            if (!in_array($sft, $types, true)) {
                continue;
            }
            foreach (sg_loginform_items(['pid' => $pid, 'cn' => $cn, 'sft' => $sft], 'sft') as $school) {
                $ext = (int)$school['id'];
                $name = trim(preg_replace('/\s+/u', ' ', (string)$school['name']));
                if ($ext <= 0 || $name === '') {
                    continue;
                }
                $find->execute([$ext]);
                $id = $find->fetchColumn();
                $type = sg_org_type($sft, (string)$func['name']);
                if ($id) {
                    $upd->execute([$name, $district, $provinceName, (string)$city['name'], $type, $now, $id]);
                    $updated++;
                } else {
                    $ins->execute([new_id('org_'), $ext, $name, $district, $provinceName, (string)$city['name'], $type, $now]);
                    $added++;
                }
            }
        }
    }
    return ['added' => $added, 'updated' => $updated, 'cities' => count($cities), 'district' => $district];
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
        $where[] = 'name LIKE ?';
        $args[] = '%' . str_replace(['%', '_'], ['\%', '\_'], $word) . '%';
    }
    $stmt = $pdo->prepare('SELECT id, name, district, city, org_type FROM edu_orgs WHERE ' . implode(' AND ', $where)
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
