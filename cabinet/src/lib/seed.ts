import { sql } from "./db";
import { DEMO_ACCOUNTS, hashPassword, newId } from "./auth";

export async function seedDemoData() {
  const existing = await sql<{ count: string }>(
    `select count(*)::text as count from users`,
  );
  if (Number(existing[0]?.count || 0) > 0) return;

  const userIds: Record<string, string> = {};
  for (const account of DEMO_ACCOUNTS) {
    const id = newId("usr_");
    userIds[account.role] = id;
    await sql(
      `insert into users (id, email, password_hash, full_name, role, phone, email_verified)
       values ($1, $2, $3, $4, $5, $6, 1)`,
      [
        id,
        account.email,
        hashPassword(account.password),
        account.full_name,
        account.role,
        "+7 (914) 000-00-00",
      ],
    );
  }

  const extraListeners = [
    "Кузнецова Анна Сергеевна",
    "Смирнов Дмитрий Игоревич",
    "Орлова Наталья Владимировна",
  ];
  const listenerIds: string[] = [userIds.listener];
  for (const [idx, name] of extraListeners.entries()) {
    const id = newId("usr_");
    listenerIds.push(id);
    await sql(
      `insert into users (id, email, password_hash, full_name, role, email_verified)
       values ($1, $2, $3, $4, 'listener', 1)`,
      [id, `listener${idx + 2}@iro.demo`, hashPassword("demo1234"), name],
    );
  }

  const programId = newId("prg_");
  await sql(
    `insert into programs (id, code, title, kind, hours, department)
     values ($1, $2, $3, $4, $5, $6)`,
    [
      programId,
      "ПП-ДО",
      "ПП «Дошкольное образование» (2 сессия)",
      "ПП",
      128,
      "Кафедра общего образования",
    ],
  );

  const programPkId = newId("prg_");
  await sql(
    `insert into programs (id, code, title, kind, hours, department)
     values ($1, $2, $3, 'ПК', 72, 'Кафедра общего образования')`,
    [programPkId, "ПК-ИО", "ПК «Информационные технологии в образовании»"],
  );

  const courseId = newId("crs_");
  await sql(
    `insert into courses (
      id, code, program_id, utp_title, manager_id, academic_year, estimated_period,
      start_date, end_date, funding_type, format, listener_category, groups_planned,
      listeners_planned, hours, enroll_order_number, enroll_order_date, status,
      schedule_check, applications_closed, location
    ) values (
      $1, '002989', $2, 'ДОШКОЛЬНОЕ ОБРАЗОВАНИЕ', $3, '2026', 'октябрь',
      '2026-10-19', '2026-11-20', 'госзадание', 'очная с применением ДО',
      'Работники ДОО', 1, 25, 128, '№ 5-ЛС-ПП', '2026-10-19', 'комплектование',
      'не проверено', 0, 'г. Чита, ул. Учебная, 1'
    )`,
    [courseId, programId, userIds.manager],
  );

  const currentCourseId = newId("crs_");
  await sql(
    `insert into courses (
      id, code, program_id, utp_title, manager_id, academic_year, estimated_period,
      start_date, end_date, hours, status, schedule_check, applications_closed,
      listener_category, format, funding_type
    ) values (
      $1, '003102', $2, 'ИНФОРМАЦИОННЫЕ ТЕХНОЛОГИИ В ОБРАЗОВАНИИ', $3, '2026',
      'ноябрь', '2026-11-01', '2026-11-28', 72, 'текущий', 'проверено', 1,
      'Педагоги ОО', 'очная с применением ДО', 'госзадание'
    )`,
    [currentCourseId, programPkId, userIds.manager],
  );

  const groupId = newId("grp_");
  await sql(
    `insert into course_groups (id, course_id, name, capacity) values ($1, $2, 'Группа 1', 25)`,
    [groupId, courseId],
  );

  await sql(
    `insert into course_teachers (id, course_id, teacher_id) values ($1, $2, $3)`,
    [newId("ct_"), courseId, userIds.teacher],
  );
  await sql(
    `insert into course_teachers (id, course_id, teacher_id) values ($1, $2, $3)`,
    [newId("ct_"), currentCourseId, userIds.teacher],
  );

  const schedule = [
    ["Проектирование образовательного пространства", "практическое занятие", "2026-10-22", 4, "09:00"],
    ["Нормативно-правовые основы ДОО", "лекция", "2026-10-22", 2, "13:00"],
    ["Игровая деятельность дошкольников", "практическое занятие", "2026-10-23", 4, "09:00"],
    ["Развивающая предметно-пространственная среда", "лекция", "2026-10-23", 2, "13:00"],
    ["Взаимодействие с семьями воспитанников", "практическое занятие", "2026-10-24", 4, "09:00"],
    ["Самостоятельная работа слушателей", "самостоятельная работа", "2026-10-25", 4, "09:00"],
    ["Итоговая аттестация", "итоговая аттестация", "2026-11-20", 4, "10:00"],
  ] as const;

  for (const [topic, type, date, hours, time] of schedule) {
    await sql(
      `insert into schedule_items
       (id, course_id, group_id, topic, session_type, subgroup, session_date, hours, start_time, teacher_id)
       values ($1, $2, $3, $4, $5, 'нет', $6, $7, $8, $9)`,
      [
        newId("sch_"),
        courseId,
        groupId,
        topic,
        type,
        date,
        hours,
        time,
        userIds.teacher,
      ],
    );
  }

  const statement = {
    birthdate: "1988-05-14",
    snils: "123-456-789 01",
    gender: "female",
    citizenship: "Российская Федерация",
    edu_level: "Высшее",
    edu_institution: "Забайкальский государственный университет",
    diploma_lastname: "Иванова",
    diploma_series: "ВСГ",
    diploma_number: "1234567",
    qualification: "Педагог дошкольного образования",
    diploma_date: "2010-06-30",
    workplace: "МБДОУ «Детский сад №12»",
    position: "Воспитатель",
    experience_position: "12",
    pedagogical_experience: "12",
    subjects: "Дошкольное образование",
    degree_title: "нет",
    phone: "+7 (914) 111-22-33",
    confirmaccuracy: true,
  };

  for (const [idx, listenerId] of listenerIds.entries()) {
    const status =
      idx === 0 ? "pending" : idx === 1 ? "accepted" : idx === 2 ? "enrolled" : "enrolled";
    await sql(
      `insert into applications (
        id, course_id, user_id, group_id, status, statement_data, contract_accepted,
        statement_verified, certificate_number
      ) values ($1, $2, $3, $4, $5, $6::jsonb, $7, $8, $9)`,
      [
        newId("app_"),
        courseId,
        listenerId,
        status === "enrolled" ? groupId : null,
        status,
        JSON.stringify(statement),
        status === "enrolled" || status === "accepted" ? 1 : 0,
        status === "enrolled" ? 1 : 0,
        status === "enrolled" ? `У-${2900 + idx}` : null,
      ],
    );
  }
}
