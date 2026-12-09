import { sql } from "./db";
import type { Application, Course, CourseGroup, Program, ScheduleItem } from "./types";

export async function listPrograms(): Promise<Program[]> {
  return sql<Program>(`select * from programs order by title`);
}

export async function listCourses(status?: string): Promise<Course[]> {
  if (status) {
    return sql<Course>(
      `select c.*, p.title as program_title, u.full_name as manager_name
       from courses c
       join programs p on p.id = c.program_id
       left join users u on u.id = c.manager_id
       where c.status = $1
       order by c.start_date desc nulls last, c.code`,
      [status],
    );
  }
  return sql<Course>(
    `select c.*, p.title as program_title, u.full_name as manager_name
     from courses c
     join programs p on p.id = c.program_id
     left join users u on u.id = c.manager_id
     order by c.start_date desc nulls last, c.code`,
  );
}

export async function getCourse(id: string): Promise<Course | null> {
  const rows = await sql<Course>(
    `select c.*, p.title as program_title, u.full_name as manager_name
     from courses c
     join programs p on p.id = c.program_id
     left join users u on u.id = c.manager_id
     where c.id = $1`,
    [id],
  );
  return rows[0] ?? null;
}

export async function listGroups(courseId: string): Promise<CourseGroup[]> {
  return sql<CourseGroup>(
    `select * from course_groups where course_id = $1 order by name`,
    [courseId],
  );
}

export async function listApplications(courseId: string): Promise<Application[]> {
  const rows = await sql<Application & { statement_data: unknown; contract_data: unknown }>(
    `select a.*, u.full_name, u.email, g.name as group_name
     from applications a
     join users u on u.id = a.user_id
     left join course_groups g on g.id = a.group_id
     where a.course_id = $1
     order by u.full_name`,
    [courseId],
  );
  return rows.map(normalizeApplication);
}

export async function listSchedule(courseId: string): Promise<ScheduleItem[]> {
  return sql<ScheduleItem>(
    `select s.*, u.full_name as teacher_name, g.name as group_name
     from schedule_items s
     left join users u on u.id = s.teacher_id
     left join course_groups g on g.id = s.group_id
     where s.course_id = $1
     order by s.session_date, s.start_time`,
    [courseId],
  );
}

export async function listPrintQueue(): Promise<Application[]> {
  const rows = await sql<Application & { statement_data: unknown; contract_data: unknown }>(
    `select a.*, u.full_name, u.email, c.code as course_code, p.title as course_title
     from applications a
     join users u on u.id = a.user_id
     join courses c on c.id = a.course_id
     join programs p on p.id = c.program_id
     where a.status in ('enrolled', 'completed')
     order by a.printed_at nulls first, u.full_name`,
  );
  return rows.map(normalizeApplication);
}

export async function listOpenCoursesForListener(): Promise<Course[]> {
  return sql<Course>(
    `select c.*, p.title as program_title, u.full_name as manager_name
     from courses c
     join programs p on p.id = c.program_id
     left join users u on u.id = c.manager_id
     where c.status in ('комплектование', 'текущий', 'планирование')
       and c.applications_closed = 0
     order by c.start_date nulls last`,
  );
}

export async function getUserApplications(userId: string): Promise<Application[]> {
  const rows = await sql<Application & { statement_data: unknown; contract_data: unknown }>(
    `select a.*, c.code as course_code, p.title as course_title
     from applications a
     join courses c on c.id = a.course_id
     join programs p on p.id = c.program_id
     where a.user_id = $1
     order by a.created_at desc`,
    [userId],
  );
  return rows.map(normalizeApplication);
}

export async function listTeacherCourses(teacherId: string): Promise<Course[]> {
  return sql<Course>(
    `select distinct c.*, p.title as program_title, u.full_name as manager_name
     from courses c
     join programs p on p.id = c.program_id
     left join users u on u.id = c.manager_id
     join course_teachers ct on ct.course_id = c.id
     where ct.teacher_id = $1
     order by c.start_date desc nulls last`,
    [teacherId],
  );
}

function normalizeApplication(
  row: Application & { statement_data: unknown; contract_data: unknown },
): Application {
  return {
    ...row,
    statement_data:
      typeof row.statement_data === "string"
        ? JSON.parse(row.statement_data)
        : (row.statement_data as Application["statement_data"]),
    contract_data:
      typeof row.contract_data === "string"
        ? JSON.parse(row.contract_data)
        : (row.contract_data as Application["contract_data"]),
  };
}

export function scheduleTotals(items: ScheduleItem[]) {
  const totals = {
    total: 0,
    lecture: 0,
    practice: 0,
    exam: 0,
    self: 0,
  };
  for (const item of items) {
    const h = Number(item.hours) || 0;
    totals.total += h;
    const t = item.session_type.toLowerCase();
    if (t.includes("лекц")) totals.lecture += h;
    else if (t.includes("практ")) totals.practice += h;
    else if (t.includes("итов") || t.includes("аттест")) totals.exam += h;
    else if (t.includes("самост")) totals.self += h;
  }
  return totals;
}
