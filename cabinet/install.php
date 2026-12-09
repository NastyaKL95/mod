<?php
declare(strict_types=1);

$config = require __DIR__ . '/config/config.php';
if (is_file(__DIR__ . "/config/config.local.php")) {
    $config = array_replace_recursive($config, require __DIR__ . "/config/config.local.php");
}
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/helpers.php';

$messages = [];
$error = null;

$missing = array_values(array_filter(['pdo_mysql', 'mbstring', 'zip'], static function ($ext) {
    return !extension_loaded($ext);
}));

try {
    if (version_compare(PHP_VERSION, '7.1.0', '<')) {
        throw new RuntimeException('Нужен PHP 7.1 или новее, сейчас ' . PHP_VERSION . '. Выберите другую версию PHP в настройках OpenServer.');
    }
    if ($missing) {
        throw new RuntimeException('Включите расширения PHP: ' . implode(', ', $missing));
    }
    $server = db_connect_server($config['db']);
    $dbName = $config['db']['name'];
    $server->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $server->exec("USE `{$dbName}`");

    $schema = file_get_contents(__DIR__ . '/sql/schema.sql');
    // Skip CREATE DATABASE / USE lines already handled
    $schema = preg_replace('/^CREATE DATABASE.*?;\s*/mi', '', $schema);
    $schema = preg_replace('/^USE\s+\w+\s*;\s*/mi', '', $schema);
    foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) {
        if ($statement !== '') {
            $server->exec($statement);
        }
    }
    $messages[] = 'PHP ' . PHP_VERSION . ', MySQL ' . $server->query('SELECT VERSION()')->fetchColumn() . ' — ок.';
    $messages[] = 'Таблицы созданы.';

    $pdo = db_connect($config['db']);
    $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count === 0) {
        seed_demo($pdo);
        $messages[] = 'Демо-данные загружены.';
    } else {
        $messages[] = 'Пользователи уже есть, seed пропущен.';
    }
    $messages[] = 'Готово. Откройте главную страницу.';
} catch (Throwable $e) {
    $error = $e->getMessage();
}

function seed_demo(PDO $pdo): void
{
    $ids = [];
    foreach (demo_accounts() as $account) {
        $id = new_id('usr_');
        $ids[$account['role']] = $id;
        $stmt = $pdo->prepare('INSERT INTO users (id,email,password_hash,full_name,role,phone,email_verified) VALUES (?,?,?,?,?,?,1)');
        $stmt->execute([
            $id,
            $account['email'],
            hash_password($account['password']),
            $account['full_name'],
            $account['role'],
            '+7 (914) 000-00-00',
        ]);
    }

    $extra = ['Кузнецова Анна Сергеевна', 'Смирнов Дмитрий Игоревич', 'Орлова Наталья Владимировна'];
    $listenerIds = [$ids['listener']];
    foreach ($extra as $i => $name) {
        $id = new_id('usr_');
        $listenerIds[] = $id;
        $pdo->prepare('INSERT INTO users (id,email,password_hash,full_name,role,email_verified) VALUES (?,?,?,?,\'listener\',1)')
            ->execute([$id, 'listener' . ($i + 2) . '@iro.demo', hash_password('demo1234'), $name]);
    }

    $programId = new_id('prg_');
    $pdo->prepare('INSERT INTO programs (id,code,title,kind,hours,department) VALUES (?,?,?,?,?,?)')
        ->execute([$programId, 'ПП-ДО', 'ПП «Дошкольное образование» (2 сессия)', 'ПП', 128, 'Кафедра общего образования']);

    $programPk = new_id('prg_');
    $pdo->prepare('INSERT INTO programs (id,code,title,kind,hours,department) VALUES (?,?,?,?,72,?)')
        ->execute([$programPk, 'ПК-ИО', 'ПК «Информационные технологии в образовании»', 'ПК', 'Кафедра общего образования']);

    $courseId = new_id('crs_');
    $pdo->prepare('INSERT INTO courses (
        id,code,program_id,utp_title,manager_id,academic_year,estimated_period,start_date,end_date,
        funding_type,format,listener_category,groups_planned,listeners_planned,hours,
        enroll_order_number,enroll_order_date,status,schedule_check,applications_closed,location
      ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            $courseId, '002989', $programId, 'ДОШКОЛЬНОЕ ОБРАЗОВАНИЕ', $ids['manager'], '2026', 'октябрь',
            '2026-10-19', '2026-11-20', 'госзадание', 'очная с применением ДО', 'Работники ДОО',
            1, 25, 128, '№ 5-ЛС-ПП', '2026-10-19', 'комплектование', 'не проверено', 0, 'г. Чита, ул. Учебная, 1',
        ]);

    $currentId = new_id('crs_');
    $pdo->prepare('INSERT INTO courses (
        id,code,program_id,utp_title,manager_id,academic_year,estimated_period,start_date,end_date,
        hours,status,schedule_check,applications_closed,listener_category,format,funding_type
      ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            $currentId, '003102', $programPk, 'ИНФОРМАЦИОННЫЕ ТЕХНОЛОГИИ В ОБРАЗОВАНИИ', $ids['manager'],
            '2026', 'ноябрь', '2026-11-01', '2026-11-28', 72, 'текущий', 'проверено', 1,
            'Педагоги ОО', 'очная с применением ДО', 'госзадание',
        ]);

    $groupId = new_id('grp_');
    $pdo->prepare('INSERT INTO course_groups (id,course_id,name,capacity) VALUES (?,?,?,25)')
        ->execute([$groupId, $courseId, 'Группа 1']);

    $pdo->prepare('INSERT INTO course_teachers (id,course_id,teacher_id) VALUES (?,?,?)')
        ->execute([new_id('ct_'), $courseId, $ids['teacher']]);
    $pdo->prepare('INSERT INTO course_teachers (id,course_id,teacher_id) VALUES (?,?,?)')
        ->execute([new_id('ct_'), $currentId, $ids['teacher']]);

    $schedule = [
        ['Проектирование образовательного пространства', 'практическое занятие', '2026-10-22', 4, '09:00'],
        ['Нормативно-правовые основы ДОО', 'лекция', '2026-10-22', 2, '13:00'],
        ['Игровая деятельность дошкольников', 'практическое занятие', '2026-10-23', 4, '09:00'],
        ['Развивающая предметно-пространственная среда', 'лекция', '2026-10-23', 2, '13:00'],
        ['Взаимодействие с семьями воспитанников', 'практическое занятие', '2026-10-24', 4, '09:00'],
        ['Самостоятельная работа слушателей', 'самостоятельная работа', '2026-10-25', 4, '09:00'],
        ['Итоговая аттестация', 'итоговая аттестация', '2026-11-20', 4, '10:00'],
    ];
    foreach ($schedule as $row) {
        $pdo->prepare('INSERT INTO schedule_items (id,course_id,group_id,topic,session_type,subgroup,session_date,hours,start_time,teacher_id)
                       VALUES (?,?,?,?,?,\'нет\',?,?,?,?)')
            ->execute([new_id('sch_'), $courseId, $groupId, $row[0], $row[1], $row[2], $row[3], $row[4], $ids['teacher']]);
    }

    $statement = [
        'birthdate' => '1988-05-14',
        'snils' => '123-456-789 01',
        'gender' => 'female',
        'citizenship' => 'Российская Федерация',
        'edu_level' => 'Высшее',
        'edu_institution' => 'Забайкальский государственный университет',
        'diploma_lastname' => 'Иванова',
        'diploma_series' => 'ВСГ',
        'diploma_number' => '1234567',
        'qualification' => 'Педагог дошкольного образования',
        'diploma_date' => '2010-06-30',
        'workplace' => 'МБДОУ «Детский сад №12»',
        'position' => 'Воспитатель',
        'experience_position' => '12',
        'pedagogical_experience' => '12',
        'subjects' => 'Дошкольное образование',
        'degree_title' => 'нет',
        'phone' => '+7 (914) 111-22-33',
        'confirmaccuracy' => true,
    ];

    foreach ($listenerIds as $idx => $listenerId) {
        $status = $idx === 0 ? 'pending' : ($idx === 1 ? 'accepted' : 'enrolled');
        $pdo->prepare('INSERT INTO applications (
            id,course_id,user_id,group_id,status,statement_data,contract_accepted,statement_verified,certificate_number
          ) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([
                new_id('app_'),
                $courseId,
                $listenerId,
                $status === 'enrolled' ? $groupId : null,
                $status,
                json_encode($statement, JSON_UNESCAPED_UNICODE),
                in_array($status, ['accepted', 'enrolled'], true) ? 1 : 0,
                $status === 'enrolled' ? 1 : 0,
                $status === 'enrolled' ? ('У-' . (2900 + $idx)) : null,
            ]);
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>Установка кабинета</title>
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="landing-hero">
  <div class="panel" style="max-width:720px;margin:3rem auto;padding:2rem">
    <h1 class="display">Установка PHP-кабинета</h1>
    <?php if ($error): ?>
      <p class="badge danger">Ошибка: <?= h($error) ?></p>
      <p>Проверьте MySQL в OpenServer и настройки в <code>config/config.php</code>.</p>
    <?php else: ?>
      <?php foreach ($messages as $m): ?>
        <p class="badge ok"><?= h($m) ?></p>
      <?php endforeach; ?>
      <p><a class="btn btn-primary" href="index.php">Открыть сайт</a></p>
      <p>Демо: <code>manager@iro.demo</code> / <code>demo1234</code></p>
    <?php endif; ?>
  </div>
</body>
</html>
