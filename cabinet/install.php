<?php
declare(strict_types=1);

$config = require __DIR__ . '/config/config.php';
if (is_file(__DIR__ . "/config/config.local.php")) {
    $config = array_replace_recursive($config, require __DIR__ . "/config/config.local.php");
}
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/auth.php';
require_once __DIR__ . '/lib/helpers.php';
require_once __DIR__ . '/lib/migrate.php';

$messages = [];
$error = null;

$missing = array_values(array_filter(['pdo_mysql', 'mbstring', 'zip', 'dom'], static function ($ext) {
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

    apply_schema($server);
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

function seed_utp(PDO $pdo, string $programId, string $title, array $modules): string
{
    static $topicIds = [];
    $utpId = new_id('utp_');
    $pdo->prepare('INSERT INTO utps (id, program_id, title) VALUES (?, ?, ?)')->execute([$utpId, $programId, $title]);
    foreach ($modules as $mi => [$moduleTitle, $control, $items]) {
        $moduleId = new_id('mod_');
        $pdo->prepare('INSERT INTO utp_modules (id, utp_id, title, control_form, sort_order) VALUES (?, ?, ?, ?, ?)')
            ->execute([$moduleId, $utpId, $moduleTitle, $control, $mi + 1]);
        foreach ($items as $ii => [$topic, $lecture, $practice, $self]) {
            $key = $programId . '|' . $topic;
            if (!isset($topicIds[$key])) {
                $topicIds[$key] = new_id('top_');
                $pdo->prepare('INSERT INTO program_topics (id, program_id, title) VALUES (?, ?, ?)')->execute([$topicIds[$key], $programId, $topic]);
            }
            $pdo->prepare('INSERT INTO utp_items (id, module_id, topic_id, lecture, practice, self_work, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([new_id('itm_'), $moduleId, $topicIds[$key], $lecture, $practice, $self, $ii + 1]);
        }
    }
    return $utpId;
}

function seed_demo(PDO $pdo): void
{
    $ids = [];
    foreach (demo_accounts() as $account) {
        $id = new_id('usr_');
        $ids[$account['key'] ?? $account['role']] = $id;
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
    $pdo->prepare('INSERT INTO programs (id,code,title,short_title,kind,hours,department) VALUES (?,?,?,?,?,?,?)')
        ->execute([$programId, 'ПП-ДО', 'ПП «Дошкольное образование» (2 сессия)', 'Дошкольное образование', 'ПП', 128, 'Кафедра общего образования']);

    $programPk = new_id('prg_');
    $pdo->prepare('INSERT INTO programs (id,code,title,short_title,kind,hours,department) VALUES (?,?,?,?,?,72,?)')
        ->execute([$programPk, 'ПК-ИО', 'ПК «Информационные технологии в образовании»', 'Информационные технологии в образовании', 'ПК', 'Кафедра общего образования']);

    $programKr = new_id('prg_');
    $pdo->prepare('INSERT INTO programs (id,code,title,short_title,kind,hours,department,description,annotation) VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute([$programKr, 'ПК-КР', 'Актуальные направления деятельности классного руководителя', 'Актуальные направления деятельности классного руководителя',
            'ПК', 16, 'Кафедра воспитания и дополнительного образования',
            'Программа представляет собой структурированный план действий для достижения конкретных целей. Она включает ключевые этапы работы, необходимые ресурсы и критерии оценки результатов.',
            'Совершенствование профессиональных компетенций педагогических работников в области актуальных направлений деятельности классного руководителя']);

    $utpKr = seed_utp($pdo, $programKr, 'Актуальные направления деятельности классного руководителя', [
        ['Модуль 3. Программно-методическое обеспечение деятельности классного руководителя', 'Практическое задание', [
            ['Федеральная рабочая программа воспитания: структура и содержание', 2, 1, 0],
            ['Требования к проектированию плана воспитательной работы и анализа воспитательных мероприятий в современной школе', 0, 2, 0],
            ['Разработка плана воспитательной работы класса и составление технологической карты', 0, 2, 0],
        ]],
        ['Модуль 4. Технологическое обеспечение деятельности классного руководителя', 'Практическое задание', [
            ['Использование современных воспитательных технологий в работе с родителями', 0, 2, 0],
            ['Использование современных воспитательных технологий органов ученического самоуправления', 0, 2, 0],
            ['Применение сервисов государственных информационных систем в работе классного руководителя', 0, 3, 0],
            ['Итоговая аттестация', 0, 2, 0],
        ]],
    ]);

    $utpPk72 = seed_utp($pdo, $programPk, 'Информационные технологии в образовании (72 ч.)', [
        ['Модуль 1. Цифровая образовательная среда', 'Тест', [
            ['Нормативные основы цифровой трансформации образования', 4, 4, 4],
            ['Сервисы ФГИС «Моя школа»', 4, 8, 4],
        ]],
        ['Модуль 2. Цифровые инструменты педагога', 'Практическое задание', [
            ['Интерактивные задания и онлайн-тесты', 4, 10, 6],
            ['Видеоуроки и дистанционные занятия', 4, 10, 6],
            ['Итоговая аттестация', 0, 4, 0],
        ]],
    ]);
    seed_utp($pdo, $programPk, 'Информационные технологии в образовании (36 ч.)', [
        ['Модуль 1. Цифровая образовательная среда', 'Тест', [
            ['Сервисы ФГИС «Моя школа»', 2, 6, 2],
        ]],
        ['Модуль 2. Цифровые инструменты педагога', 'Практическое задание', [
            ['Интерактивные задания и онлайн-тесты', 2, 8, 4],
            ['Видеоуроки и дистанционные занятия', 2, 6, 2],
            ['Итоговая аттестация', 0, 2, 0],
        ]],
    ]);
    $utpDo = seed_utp($pdo, $programId, 'Дошкольное образование (128 ч.)', [
        ['Модуль 1. Нормативно-правовые основы', 'Зачёт', [
            ['Нормативно-правовые основы ДОО', 10, 6, 8],
            ['Развивающая предметно-пространственная среда', 10, 8, 8],
        ]],
        ['Модуль 2. Психолого-педагогические технологии', 'Практическое задание', [
            ['Проектирование образовательного пространства', 6, 12, 8],
            ['Игровая деятельность дошкольников', 6, 12, 8],
            ['Взаимодействие с семьями воспитанников', 4, 10, 8],
            ['Итоговая аттестация', 0, 4, 0],
        ]],
    ]);

    $courseId = new_id('crs_');
    $pdo->prepare('INSERT INTO courses (
        id,code,program_id,utp_id,utp_title,manager_id,academic_year,estimated_period,start_date,end_date,
        funding_type,format,listener_category,groups_planned,listeners_planned,hours,
        enroll_order_number,enroll_order_date,status,schedule_check,applications_closed,location
      ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            $courseId, '002989', $programId, $utpDo, 'Дошкольное образование (128 ч.)', $ids['manager'], '2026', 'октябрь',
            '2026-10-19', '2026-11-20', 'госзадание', 'очная с применением ДО', 'Работники ДОО',
            1, 25, 128, '№ 5-ЛС-ПП', '2026-10-19', 'комплектование', 'не проверено', 0, 'г. Чита, ул. Учебная, 1',
        ]);

    $currentId = new_id('crs_');
    $pdo->prepare('INSERT INTO courses (
        id,code,program_id,utp_id,utp_title,manager_id,academic_year,estimated_period,start_date,end_date,
        hours,status,schedule_check,applications_closed,listener_category,format,funding_type
      ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            $currentId, '003102', $programPk, $utpPk72, 'Информационные технологии в образовании (72 ч.)', $ids['manager'],
            '2026', 'ноябрь', '2026-11-01', '2026-11-28', 72, 'текущий', 'проверено', 1,
            'Педагоги ОО', 'очная с применением ДО', 'госзадание',
        ]);

    $plannedId = new_id('crs_');
    $pdo->prepare('INSERT INTO courses (id,code,program_id,utp_id,utp_title,manager_id,academic_year,estimated_period,start_date,end_date,hours,status,listener_category)
      VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$plannedId, '003150', $programKr, $utpKr, 'Актуальные направления деятельности классного руководителя', $ids['manager2'],
            '2026', 'декабрь', '2026-12-14', '2026-12-18', 16, 'планирование', 'Классные руководители ОО']);
    $pdo->prepare('INSERT INTO course_groups (id,course_id,name,capacity) VALUES (?,?,?,25)')
        ->execute([new_id('grp_'), $plannedId, 'Группа 1']);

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

    $workplaces = [
        ['МБДОУ «Детский сад №12»', 'Воспитатель', 'Чита (город)'],
        ['МДОУ детский сад «Чебурашка» с. Угдан', 'Воспитатель', 'Читинский район'],
        ['МДОУ ЦРР детский сад № 7 «Алёнушка» п. Первомайский', 'Педагог-психолог', 'Шилкинский район'],
        ['МБДОУ «Детский сад № 83»', 'Старший воспитатель', 'Чита (город)'],
    ];
    foreach ($listenerIds as $idx => $listenerId) {
        $status = $idx === 0 ? 'pending' : ($idx === 1 ? 'accepted' : 'enrolled');
        $wp = $workplaces[$idx % count($workplaces)];
        $statement['workplace'] = $wp[0];
        $statement['position'] = $wp[1];
        $statement['district'] = $wp[2];
        $pdo->prepare('INSERT INTO applications (
            id,course_id,user_id,group_id,status,statement_data,contract_accepted,statement_verified,certificate_number,registration_number
          ) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([
                new_id('app_'),
                $courseId,
                $listenerId,
                $status === 'enrolled' ? $groupId : null,
                $status,
                json_encode($statement, JSON_UNESCAPED_UNICODE),
                in_array($status, ['accepted', 'enrolled'], true) ? 1 : 0,
                $status === 'enrolled' ? 1 : 0,
                $status === 'enrolled' ? ('752417' . (290000 + $idx)) : null,
                $status === 'enrolled' ? ('ПП-2026/' . (100 + $idx)) : null,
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
      <p>Демо (пароль <code>demo1234</code>): администратор <code>admin@iro.demo</code>, управляющий курсами <code>head@iro.demo</code>, руководитель <code>manager@iro.demo</code></p>
    <?php endif; ?>
  </div>
</body>
</html>
