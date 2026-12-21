<?php
declare(strict_types=1);

/** Заявление демо-слушателя: фамилия в дипломе и пол по ФИО, свои СНИЛС и дата рождения. */
function demo_statement(PDO $pdo, array $base, string $userId, int $seed): array
{
    $stmt = $pdo->prepare('SELECT full_name FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $parts = preg_split('/\s+/u', trim((string)$stmt->fetchColumn()));
    $st = $base;
    $st['diploma_lastname'] = $parts[0] ?? $base['diploma_lastname'];
    $st['gender'] = preg_match('/вич$/u', $parts[2] ?? '') ? 'male' : 'female';
    $d = sprintf('%09d', 112233000 + $seed * 7919 % 100000);
    $sum = 0;
    for ($i = 0; $i < 9; $i++) {
        $sum += (int)$d[$i] * (9 - $i);
    }
    if ($sum < 100) {
        $check = $sum;
    } elseif ($sum === 100 || $sum === 101) {
        $check = 0;
    } else {
        $check = $sum % 101;
        if ($check === 100) {
            $check = 0;
        }
    }
    $st['snils'] = substr($d, 0, 3) . '-' . substr($d, 3, 3) . '-' . substr($d, 6, 3) . ' ' . sprintf('%02d', $check);
    $st['birthdate'] = date('Y-m-d', strtotime('1975-01-01 +' . ($seed * 397 % 9000) . ' days'));
    $st['diploma_number'] = (string)(1000000 + $seed * 1237 % 900000);
    if ($seed % 4 === 3) {
        $st['edu_level'] = 'Среднее профессиональное образование';
        $st['edu_institution'] = 'Читинский педагогический колледж';
        $st['diploma_series'] = '117524';
    }
    return $st;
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
    $pdo->prepare('INSERT INTO programs (id,code,title,short_title,kind,hours,department,qualification) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$programId, 'ПП-ДО', 'ПП «Дошкольное образование»', 'Дошкольное образование', 'ПП', 128, 'Кафедра общего образования', 'Воспитатель']);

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
        $pdo->prepare('INSERT INTO schedule_items (id,course_id,group_id,topic,session_type,subgroup,session_date,hours,start_time,teacher_id,room)
                       VALUES (?,?,?,?,?,\'нет\',?,?,?,?,?)')
            ->execute([new_id('sch_'), $courseId, $groupId, $row[0], $row[1], $row[2], $row[3], $row[4], $ids['teacher'], '305']);
    }

    $statement = [
        'birthdate' => '1988-05-14',
        'snils' => '123-456-789 64',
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
        $st = demo_statement($pdo, $statement, $listenerId, $idx);
        $st['workplace'] = $wp[0];
        $st['position'] = $wp[1];
        $st['district'] = $wp[2];
        $pdo->prepare('INSERT INTO applications (
            id,course_id,user_id,group_id,status,statement_data,contract_accepted,statement_verified,certificate_number,registration_number
          ) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([
                new_id('app_'),
                $courseId,
                $listenerId,
                $status === 'enrolled' ? $groupId : null,
                $status,
                json_encode($st, JSON_UNESCAPED_UNICODE),
                in_array($status, ['accepted', 'enrolled'], true) ? 1 : 0,
                $status === 'enrolled' ? 1 : 0,
                $status === 'enrolled' ? ('752417' . (290000 + $idx)) : null,
                $status === 'enrolled' ? ('ПП-2026/' . (100 + $idx)) : null,
            ]);
    }

    seed_history($pdo, $ids, $listenerIds, $statement, [
        'pk' => [$programPk, $utpPk72],
        'kr' => [$programKr, $utpKr],
        'current' => $currentId,
    ]);
}

/** Завершённые курсы, второй преподаватель и занятия с аудиториями — для статистики и календаря. */
function seed_history(PDO $pdo, array $ids, array $listenerIds, array $statement, array $refs): void
{
    $teacher2 = new_id('usr_');
    $pdo->prepare('INSERT INTO users (id,email,password_hash,full_name,role,email_verified) VALUES (?,?,?,?,\'teacher\',1)')
        ->execute([$teacher2, 'teacher2@iro.demo', hash_password('demo1234'), 'Громова Ирина Александровна']);

    $people = [
        ['Захарова Людмила Петровна', 'Агинский район', 'МБОУ «Агинская СОШ № 1»', 'Учитель информатики'],
        ['Белоусов Сергей Андреевич', 'Краснокаменский район', 'МАОУ «СОШ № 4» г. Краснокаменск', 'Учитель математики'],
        ['Новикова Елена Борисовна', 'Чита (город)', 'МБОУ «СОШ № 49»', 'Заместитель директора'],
        ['Литвинова Ольга Викторовна', 'Нерчинский район', 'МОУ «Нерчинская СОШ № 1»', 'Учитель начальных классов'],
        ['Ковалёв Артём Олегович', 'Борзинский район', 'МОУ «СОШ № 41» г. Борзя', 'Учитель физики'],
        ['Тихонова Марина Игоревна', 'Читинский район', 'МОУ «СОШ с. Смоленка»', 'Учитель русского языка'],
        ['Попова Галина Николаевна', 'Чита (город)', 'МБОУ «Лицей № 12»', 'Классный руководитель'],
        ['Фёдорова Анастасия Сергеевна', 'Петровск-Забайкальский район', 'МОУ «СОШ № 1» г. Петровск-Забайкальский', 'Классный руководитель'],
    ];
    $peopleIds = [];
    foreach ($people as $i => $p) {
        $id = new_id('usr_');
        $peopleIds[] = [$id, $p];
        $pdo->prepare('INSERT INTO users (id,email,password_hash,full_name,role,email_verified) VALUES (?,?,?,?,\'listener\',1)')
            ->execute([$id, 'listener' . ($i + 10) . '@iro.demo', hash_password('demo1234'), $p[0]]);
    }

    $finished = [
        ['002801', $refs['pk'], 'Информационные технологии в образовании (72 ч.)', $ids['manager'], 'март', '2026-03-02', '2026-03-27', 72, 'госзадание', [0, 1, 2, 3, 4], [4]],
        ['002855', $refs['kr'], 'Актуальные направления деятельности классного руководителя', $ids['manager2'], 'май', '2026-05-18', '2026-05-22', 16, 'договор', [5, 6, 7], []],
    ];
    $insertSchedule = $pdo->prepare('INSERT INTO schedule_items (id,course_id,group_id,topic,session_type,subgroup,session_date,hours,start_time,teacher_id,room)
        VALUES (?,?,?,?,?,\'нет\',?,?,?,?,?)');
    foreach ($finished as $n => [$code, [$programId, $utpId], $utpTitle, $managerId, $month, $start, $end, $hours, $funding, $who, $expelled]) {
        $courseId = new_id('crs_');
        $pdo->prepare('INSERT INTO courses (id,code,program_id,utp_id,utp_title,manager_id,academic_year,estimated_period,start_date,end_date,
            hours,status,schedule_check,applications_closed,listener_category,format,funding_type,location)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$courseId, $code, $programId, $utpId, $utpTitle, $managerId, '2026', $month, $start, $end, $hours, 'завершен', 'проверено', 1,
                'Педагоги ОО', 'очная', $funding, 'г. Чита, ул. Учебная, 1']);
        $groupId = new_id('grp_');
        $pdo->prepare('INSERT INTO course_groups (id,course_id,name,capacity) VALUES (?,?,?,25)')->execute([$groupId, $courseId, 'Группа 1']);
        $pdo->prepare('INSERT INTO course_teachers (id,course_id,teacher_id) VALUES (?,?,?)')->execute([new_id('ct_'), $courseId, $teacher2]);

        $days = $n === 0
            ? [['Нормативные основы цифровой трансформации образования', 'лекция', 4], ['Сервисы ФГИС «Моя школа»', 'практическое занятие', 6],
               ['Интерактивные задания и онлайн-тесты', 'практическое занятие', 6], ['Видеоуроки и дистанционные занятия', 'лекция', 4],
               ['Самостоятельная работа слушателей', 'самостоятельная работа', 4], ['Итоговая аттестация', 'итоговая аттестация', 4]]
            : [['Федеральная рабочая программа воспитания', 'лекция', 4], ['План воспитательной работы класса', 'практическое занятие', 4],
               ['Воспитательные технологии в работе с родителями', 'практическое занятие', 4], ['Итоговая аттестация', 'итоговая аттестация', 2]];
        foreach ($days as $d => [$topic, $type, $h]) {
            $date = date('Y-m-d', strtotime($start . ' +' . $d . ' days'));
            $insertSchedule->execute([new_id('sch_'), $courseId, $groupId, $topic, $type, $date, $h, '09:00', $d % 2 ? $ids['teacher'] : $teacher2, $n === 0 ? '214' : '108']);
        }

        $members = [];
        foreach ($who as $k) {
            $members[] = $peopleIds[$k];
        }
        if ($n === 0) {
            $members[] = [$listenerIds[0], ['Иванова Мария Петровна', 'Чита (город)', 'МБДОУ «Детский сад №12»', 'Воспитатель']];
        }
        foreach ($members as $m => [$userId, $p]) {
            $st = demo_statement($pdo, $statement, $userId, $n * 10 + $m + 1);
            $st['district'] = $p[1];
            $st['workplace'] = $p[2];
            $st['position'] = $p[3];
            $isExpelled = in_array($who[$m] ?? -1, $expelled, true);
            $isMain = $userId === $listenerIds[0];
            $printedAt = $isExpelled ? null : date('Y-m-d H:i:s', strtotime($end . ' 15:00'));
            $issuedAt = ($isExpelled || $isMain || $m === 1) ? null : date('Y-m-d H:i:s', strtotime($end . ' +3 days 11:00'));
            $pdo->prepare('INSERT INTO applications (id,course_id,user_id,group_id,status,statement_data,contract_accepted,statement_verified,
                certificate_number,registration_number,printed_at,printed_by,issued_at,issued_by) VALUES (?,?,?,?,?,?,1,1,?,?,?,?,?,?)')
                ->execute([new_id('app_'), $courseId, $userId, $groupId, $isExpelled ? 'expelled' : 'completed', json_encode($st, JSON_UNESCAPED_UNICODE),
                    $isExpelled ? null : ('7524' . (2026000 + $n * 100 + $m)), $isExpelled ? null : ('ПК-2026/' . ($n * 100 + $m + 1)),
                    $printedAt, $printedAt ? $ids['printer'] : null, $issuedAt, $issuedAt ? $ids['printer'] : null]);
        }
    }

    $current = [
        ['Нормативные основы цифровой трансформации образования', 'лекция', '2026-11-16', 4, '09:00', $teacher2, '214'],
        ['Сервисы ФГИС «Моя школа»', 'практическое занятие', '2026-11-17', 6, '09:00', $teacher2, '214'],
        ['Интерактивные задания и онлайн-тесты', 'практическое занятие', '2026-11-18', 4, '13:00', $ids['teacher'], '214'],
        ['Видеоуроки и дистанционные занятия', 'практическое занятие', '2026-11-20', 4, '09:00', $ids['teacher'], '214'],
        ['Самостоятельная работа слушателей', 'самостоятельная работа', '2026-11-24', 4, '09:00', $teacher2, ''],
    ];
    $groupStmt = $pdo->prepare('SELECT id FROM course_groups WHERE course_id = ? LIMIT 1');
    $groupStmt->execute([$refs['current']]);
    $currentGroup = $groupStmt->fetchColumn() ?: null;
    $pdo->prepare('INSERT INTO course_teachers (id,course_id,teacher_id) VALUES (?,?,?)')->execute([new_id('ct_'), $refs['current'], $teacher2]);
    foreach ($current as [$topic, $type, $date, $h, $time, $teacher, $room]) {
        $insertSchedule->execute([new_id('sch_'), $refs['current'], $currentGroup, $topic, $type, $date, $h, $time, $teacher, $room !== '' ? $room : null]);
    }

    // Несколько ролей у одного человека: Лазарева руководит 002855, руководит и преподаёт на 003150,
    // только преподаёт на 003102 и учится на 002989; Громова ещё и отвечает за печать.
    $codeId = $pdo->prepare('SELECT id FROM courses WHERE code = ?');
    $courseByCode = static function (string $code) use ($codeId): string {
        $codeId->execute([$code]);
        return (string)$codeId->fetchColumn();
    };
    foreach (['003150', '003102'] as $code) {
        $pdo->prepare('INSERT INTO course_teachers (id,course_id,teacher_id) VALUES (?,?,?)')->execute([new_id('ct_'), $courseByCode($code), $ids['manager2']]);
    }
    $pdo->prepare("INSERT INTO applications (id,course_id,user_id,status,statement_data) VALUES (?,?,?,'pending',?)")
        ->execute([new_id('app_'), $courseByCode('002989'), $ids['manager2'], json_encode(array_merge(demo_statement($pdo, $statement, $ids['manager2'], 77),
            ['workplace' => 'ГУ ДПО «ИРО Забайкальского края»', 'position' => 'Методист', 'district' => 'Чита (город)']), JSON_UNESCAPED_UNICODE)]);
    $pdo->prepare("INSERT INTO user_roles (user_id, role) VALUES (?, 'printer')")->execute([$teacher2]);
}

/** Удаляет все таблицы базы и создаёт схему заново. */
function seed_reset(PDO $pdo): void
{
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $pdo->exec('DROP TABLE IF EXISTS `' . str_replace('`', '', (string)$table) . '`');
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    apply_schema($pdo);
}

/**
 * Загружает демо-набор (учётные записи *@iro.demo, пароль demo1234), а при $bulk > 0 — ещё
 * $bulk слушателей с курсами и заявками для проверки длинных списков. База должна быть пустой.
 */
function seed_run(PDO $pdo, int $bulk = 0): array
{
    if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
        throw new RuntimeException('В базе уже есть пользователи. Тестовые данные загружаются только в пустую базу — включите очистку базы.');
    }
    seed_demo($pdo);
    $pdo->exec("INSERT IGNORE INTO user_roles (user_id, role) SELECT id, role FROM users WHERE role IN ('admin','supervisor','printer')");
    $pdo->exec("UPDATE users u SET district = COALESCE((SELECT JSON_UNQUOTE(JSON_EXTRACT(a.statement_data, '$.district')) FROM applications a
        WHERE a.user_id = u.id AND a.statement_data IS NOT NULL ORDER BY a.created_at DESC LIMIT 1), 'Чита (город)')");
    $pdo->prepare('INSERT INTO rector_deputies (id, full_name, position, date_from, date_to, reason, order_number, order_date) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([new_id('dep_'), 'Кузьмина Елена Анатольевна', 'проректор по учебной работе', '2026-10-12', '2026-10-25', 'ежегодный отпуск', '112-к', '2026-10-09']);
    $stats = $bulk > 0 ? seed_bulk($pdo, $bulk) : [];
    dict_add_missing_used($pdo);
    require_once __DIR__ . '/sessions.php';
    sessions_backfill($pdo);
    $pdo->prepare('REPLACE INTO app_meta (k, v) VALUES (?, ?)')->execute(['demo_data', '1']);
    return $stats;
}

/** Большой объём: сотрудники, программы, курсы за несколько лет, слушатели, заявки, журналы. */
function seed_bulk(PDO $pdo, int $listenerCount): array
{
    mt_srand(2026);
    $pick = static function (array $list) {
        return $list[mt_rand(0, count($list) - 1)];
    };
    $hash = hash_password('demo1234');
    $districts = dict_defaults()['districts'];
    $departments = dict_defaults()['departments'];
    $categories = dict_defaults()['listener_categories'];
    $formats = dict_defaults()['formats'];
    $maleLast = ['Иванов', 'Смирнов', 'Кузнецов', 'Попов', 'Васильев', 'Петров', 'Соколов', 'Михайлов', 'Новиков', 'Фёдоров', 'Морозов', 'Волков',
        'Алексеев', 'Лебедев', 'Семёнов', 'Егоров', 'Павлов', 'Козлов', 'Степанов', 'Николаев', 'Орлов', 'Андреев', 'Макаров', 'Никитин', 'Захаров',
        'Зайцев', 'Соловьёв', 'Борисов', 'Яковлев', 'Григорьев', 'Романов', 'Воробьёв', 'Сергеев', 'Кириллов', 'Беляев', 'Тарасов', 'Белов', 'Комаров'];
    $maleFirst = ['Александр', 'Алексей', 'Андрей', 'Сергей', 'Дмитрий', 'Иван', 'Михаил', 'Николай', 'Владимир', 'Евгений', 'Павел', 'Роман', 'Олег', 'Игорь'];
    $femaleFirst = ['Анна', 'Мария', 'Елена', 'Ольга', 'Наталья', 'Татьяна', 'Ирина', 'Светлана', 'Екатерина', 'Юлия', 'Галина', 'Людмила', 'Марина', 'Оксана', 'Дарья'];
    $patr = ['Александров', 'Сергеев', 'Иванов', 'Николаев', 'Владимиров', 'Михайлов', 'Петров', 'Андреев', 'Викторов', 'Юрьев', 'Геннадьев', 'Борисов'];
    $person = static function () use ($pick, $maleLast, $maleFirst, $femaleFirst, $patr): array {
        $female = mt_rand(0, 99) < 82;
        $last = $pick($maleLast) . ($female ? 'а' : '');
        $first = $pick($female ? $femaleFirst : $maleFirst);
        $middle = $pick($patr) . ($female ? 'на' : 'ич');
        return [$last . ' ' . $first . ' ' . $middle, $female];
    };

    $pdo->beginTransaction();
    $insertUser = $pdo->prepare('INSERT INTO users (id,email,password_hash,full_name,role,phone,email_verified,district,created_at) VALUES (?,?,?,?,?,?,1,?,?)');
    $insertRole = $pdo->prepare('INSERT INTO user_roles (user_id, role) VALUES (?, ?)');
    $managers = [];
    $teachers = [];
    for ($i = 1; $i <= 12; $i++) {
        $id = new_id('usr_');
        $insertUser->execute([$id, 'staff' . $i . '@iro.demo', $hash, $person()[0], 'manager', null, 'Чита (город)', '2025-01-15 09:00:00']);
        $managers[] = $id;
    }
    for ($i = 1; $i <= 20; $i++) {
        $id = new_id('usr_');
        $insertUser->execute([$id, 'lecturer' . $i . '@iro.demo', $hash, $person()[0], 'teacher', null, 'Чита (город)', '2025-01-15 09:00:00']);
        $teachers[] = $id;
        if ($i <= 2) {
            $insertRole->execute([$id, 'printer']);
        }
    }

    $listeners = [];
    $base = strtotime('2024-06-01');
    for ($i = 1; $i <= $listenerCount; $i++) {
        $id = new_id('usr_');
        [$name] = $person();
        $listeners[] = [$id, $name];
        $insertUser->execute([$id, 'bulk' . $i . '@iro.demo', $hash, $name, 'listener', sprintf('+7 (914) %03d-%02d-%02d', mt_rand(100, 999), mt_rand(10, 99), mt_rand(10, 99)),
            $pick($districts), date('Y-m-d H:i:s', $base + mt_rand(0, 900) * 86400)]);
    }

    $themes = ['Функциональная грамотность обучающихся', 'Цифровая образовательная среда школы', 'Инклюзивное образование детей с ОВЗ',
        'Обновлённые ФГОС: требования и практика', 'Наставничество в образовательной организации', 'Профилактика деструктивного поведения',
        'Проектная деятельность на уроке', 'Формирующее оценивание', 'Финансовая грамотность школьников', 'Подготовка к ГИА по математике',
        'Подготовка к ГИА по русскому языку', 'Методика преподавания истории', 'Современный урок физической культуры', 'Робототехника в школе',
        'Управление качеством образования', 'Работа с одарёнными детьми', 'Психолого-педагогическое сопровождение', 'Школьная медиация',
        'Преподавание родного языка', 'Экологическое воспитание дошкольников'];
    $insertProgram = $pdo->prepare('INSERT INTO programs (id,code,title,short_title,kind,hours,department) VALUES (?,?,?,?,?,?,?)');
    $programs = [];
    foreach ($themes as $ti => $theme) {
        foreach (['ПК', 'ПК', 'ПП'] as $vi => $kind) {
            if ($kind === 'ПП' && $ti % 4 !== 0) {
                continue;
            }
            $hours = $kind === 'ПП' ? $pick([250, 280, 520]) : $pick([16, 24, 36, 72]);
            $id = new_id('prg_');
            $title = ($kind === 'ПП' ? 'ПП' : 'ПК') . ' «' . $theme . ($vi === 1 ? ' (углублённый уровень)' : '') . '»';
            $insertProgram->execute([$id, $kind . '-' . ($ti + 1) . '-' . ($vi + 1), $title, $theme, $kind, $hours, $pick($departments)]);
            $programs[] = ['id' => $id, 'title' => $title, 'hours' => $hours, 'kind' => $kind];
        }
    }

    $insertCourse = $pdo->prepare('INSERT INTO courses (id,code,program_id,utp_title,manager_id,academic_year,start_date,end_date,hours,status,schedule_check,
        applications_closed,listener_category,format,funding_type,listeners_planned,enroll_order_number,enroll_order_date,end_order_number,end_order_date)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $insertTeacher = $pdo->prepare('INSERT INTO course_teachers (id,course_id,teacher_id) VALUES (?,?,?)');
    $insertApp = $pdo->prepare('INSERT INTO applications (id,course_id,user_id,status,statement_data,statement_verified,certificate_number,registration_number,
        printed_at,issued_at,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    $today = strtotime(date('Y-m-d'));
    $courseCount = 0;
    $appCount = 0;
    $regNo = 0;
    for ($i = 1; $i <= 240; $i++) {
        $program = $pick($programs);
        $start = strtotime('2025-01-13') + mt_rand(0, 820) * 86400;
        $days = $program['hours'] >= 250 ? 60 : max(3, (int)ceil($program['hours'] / 6));
        $end = $start + $days * 86400;
        if ($i % 37 === 0) {
            $status = 'отменен';
        } elseif ($end < $today) {
            $status = 'завершен';
        } elseif ($start <= $today) {
            $status = 'текущий';
        } else {
            $status = $start - $today > 45 * 86400 ? 'планирование' : 'комплектование';
        }
        $courseId = new_id('crs_');
        $code = sprintf('%06d', 100000 + $i);
        $ended = $status === 'завершен';
        $started = $ended || $status === 'текущий';
        $insertCourse->execute([$courseId, $code, $program['id'], $program['title'] . ' (' . $program['hours'] . ' ч.)', $pick($managers), date('Y', $start),
            date('Y-m-d', $start), date('Y-m-d', $end), $program['hours'], $status, $started ? 'проверено' : 'не проверено', $started ? 1 : 0,
            $pick($categories), $pick($formats), mt_rand(0, 5) ? 'госзадание' : 'внебюджет', 25,
            $started ? '№ ' . $i . '-ЛС' : null, $started ? date('Y-m-d', $start) : null,
            $ended ? '№ ' . $i . '-ОК' : null, $ended ? date('Y-m-d', $end) : null]);
        $insertTeacher->execute([new_id('ct_'), $courseId, $pick($teachers)]);
        $courseCount++;
        if ($status === 'планирование') {
            continue;
        }
        $size = $i % 10 === 0 ? mt_rand(60, 90) : mt_rand(8, 30);
        $chosen = array_rand($listeners, min($size, count($listeners)));
        foreach ((array)$chosen as $k) {
            [$userId] = $listeners[$k];
            if ($status === 'завершен') {
                $appStatus = mt_rand(0, 19) ? 'completed' : 'expelled';
            } elseif ($status === 'текущий') {
                $appStatus = 'enrolled';
            } elseif ($status === 'отменен') {
                $appStatus = 'rejected';
            } else {
                $appStatus = $pick(['pending', 'pending', 'accepted']);
            }
            $done = $appStatus === 'completed';
            $issued = $done && mt_rand(0, 9) > 1;
            $statement = json_encode(['district' => $pick($districts), 'workplace' => 'МОУ СОШ № ' . mt_rand(1, 52), 'position' => $pick(['учитель', 'воспитатель', 'методист', 'заместитель директора']),
                'edu_level' => 'Высшее образование'], JSON_UNESCAPED_UNICODE);
            $kind = $program['kind'] === 'ПП' ? 'ПП' : 'ПК';
            $insertApp->execute([new_id('app_'), $courseId, $userId, $appStatus, $statement, $appStatus === 'pending' ? 0 : 1,
                $done ? sprintf('75%04d%06d', 2400 + (int)date('y', $end), 100000 + $regNo) : null,
                $done ? $kind . '-' . date('Y', $end) . '/' . sprintf('%05d', ++$regNo) : null,
                $done ? date('Y-m-d H:i:s', $end + 86400) : null, $issued ? date('Y-m-d H:i:s', $end + 3 * 86400) : null,
                date('Y-m-d H:i:s', $start - mt_rand(5, 40) * 86400)]);
            $appCount++;
        }
    }

    $insertAudit = $pdo->prepare('INSERT INTO audit_log (created_at, user_id, user_name, user_role, action, summary, ip) VALUES (?,?,?,?,?,?,?)');
    $actions = [['auth.login', 'Вход в кабинет'], ['course.update', 'Изменены сведения о курсе'], ['application.status', 'Изменён статус заявки'],
        ['schedule.add', 'Добавлено занятие в расписание'], ['print.number', 'Присвоены номера удостоверений']];
    for ($i = 0; $i < 800; $i++) {
        [$action, $summary] = $pick($actions);
        $insertAudit->execute([date('Y-m-d H:i:s', $today - mt_rand(1, 400) * 86400 + mt_rand(0, 86000)), $pick($managers), 'Сотрудник ИРО', 'manager', $action, $summary, '10.0.0.' . mt_rand(2, 250)]);
    }
    $insertMail = $pdo->prepare('INSERT INTO mail_log (created_at, event, to_email, to_name, subject, body, status) VALUES (?,?,?,?,?,?,?)');
    for ($i = 0; $i < 300; $i++) {
        [, $name] = $pick($listeners);
        $insertMail->execute([date('Y-m-d H:i:s', $today - mt_rand(1, 200) * 86400), 'application_status', 'bulk' . mt_rand(1, $listenerCount) . '@iro.demo', $name,
            'Статус вашей заявки изменён', 'Тестовое письмо', $pick(['sent', 'sent', 'sent', 'logged', 'failed'])]);
    }
    $pdo->commit();
    return ['users' => $listenerCount + 32, 'programs' => count($programs), 'courses' => $courseCount, 'applications' => $appCount];
}
