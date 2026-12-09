import Link from "next/link";
import { redirect } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import { getCurrentUser } from "@/lib/auth";
import { listTeacherCourses } from "@/lib/courses";
import { sql } from "@/lib/db";
import { formatDate } from "@/lib/format";

export default async function TeacherSchedulePage() {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  if (user.role !== "teacher" && user.role !== "manager" && user.role !== "admin") {
    redirect("/cabinet");
  }

  const courses = await listTeacherCourses(user.id);
  const schedule = await sql<{
    id: string;
    topic: string;
    session_date: string;
    start_time: string;
    hours: number;
    course_code: string;
    program_title: string;
  }>(
    `select s.id, s.topic, s.session_date, s.start_time, s.hours, c.code as course_code, p.title as program_title
     from schedule_items s
     join courses c on c.id = s.course_id
     join programs p on p.id = c.program_id
     where s.teacher_id = $1
     order by s.session_date, s.start_time`,
    [user.id],
  );

  return (
    <AppShell user={user} title="Расписание преподавателя" activeHref="/cabinet/schedule">
      <div className="panel overflow-hidden">
        <table className="table">
          <thead>
            <tr>
              <th>Дата</th>
              <th>Время</th>
              <th>Курс</th>
              <th>Тема</th>
              <th>Часы</th>
            </tr>
          </thead>
          <tbody>
            {schedule.map((s) => (
              <tr key={s.id}>
                <td>{formatDate(s.session_date)}</td>
                <td>{s.start_time}</td>
                <td>
                  {s.course_code} — {s.program_title}
                </td>
                <td>{s.topic}</td>
                <td>{s.hours}</td>
              </tr>
            ))}
            {!schedule.length && (
              <tr>
                <td colSpan={5} className="text-[var(--muted)]">
                  Занятий пока нет.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
      <div className="flex flex-wrap gap-2">
        {courses.map((c) => (
          <Link key={c.id} className="btn btn-ghost" href={`/cabinet/courses/${c.id}/schedule`}>
            {c.code}
          </Link>
        ))}
      </div>
    </AppShell>
  );
}
