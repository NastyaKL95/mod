import { redirect } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import { CourseTabs } from "@/components/CourseTabs";
import { canManageCourses, canTeach, getCurrentUser } from "@/lib/auth";
import { getCourse, listGroups, listSchedule, scheduleTotals } from "@/lib/courses";
import { sql } from "@/lib/db";
import { formatDate } from "@/lib/format";

export default async function CourseSchedulePage({
  params,
}: {
  params: Promise<{ id: string }>;
}) {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  if (!canManageCourses(user.role) && !canTeach(user.role)) redirect("/cabinet");

  const { id } = await params;
  const course = await getCourse(id);
  if (!course) redirect("/cabinet/courses");
  const items = await listSchedule(id);
  const groups = await listGroups(id);
  const totals = scheduleTotals(items);
  const teachers = await sql<{ id: string; full_name: string }>(
    `select id, full_name from users where role in ('teacher', 'manager') order by full_name`,
  );

  return (
    <AppShell user={user} title="Работа с курсом">
      <div className="panel p-4 md:p-6">
        <CourseTabs courseId={id} active="schedule" />

        <p className="mb-4 text-sm text-[var(--muted)]">
          Итого <strong>{totals.total}</strong> час. лекции: {totals.lecture}, практические:{" "}
          {totals.practice}, итоговая аттестация: {totals.exam}, самостоятельная работа:{" "}
          {totals.self}
        </p>

        {canManageCourses(user.role) && (
          <form
            action={`/api/courses/${id}/schedule`}
            method="post"
            className="mb-6 grid gap-3 rounded-xl border border-[var(--line)] bg-white/70 p-4 md:grid-cols-3"
          >
            <div className="field md:col-span-2">
              <label>Тема</label>
              <input name="topic" required />
            </div>
            <div className="field">
              <label>Вид занятия</label>
              <select name="session_type" defaultValue="лекция">
                <option>лекция</option>
                <option>практическое занятие</option>
                <option>самостоятельная работа</option>
                <option>итоговая аттестация</option>
              </select>
            </div>
            <div className="field">
              <label>Группа</label>
              <select name="group_id" defaultValue="">
                <option value="">—</option>
                {groups.map((g) => (
                  <option key={g.id} value={g.id}>
                    {g.name}
                  </option>
                ))}
              </select>
            </div>
            <div className="field">
              <label>Дата</label>
              <input type="date" name="session_date" required />
            </div>
            <div className="field">
              <label>Часы</label>
              <input type="number" step="0.5" name="hours" defaultValue={2} />
            </div>
            <div className="field">
              <label>Время начала</label>
              <input name="start_time" defaultValue="09:00" required />
            </div>
            <div className="field">
              <label>Преподаватель</label>
              <select name="teacher_id" defaultValue="">
                <option value="">—</option>
                {teachers.map((t) => (
                  <option key={t.id} value={t.id}>
                    {t.full_name}
                  </option>
                ))}
              </select>
            </div>
            <div className="flex items-end md:col-span-2">
              <button className="btn btn-primary" type="submit">
                Добавить занятие
              </button>
            </div>
          </form>
        )}

        <div className="overflow-x-auto">
          <table className="table">
            <thead>
              <tr>
                <th>Тема</th>
                <th>Вид занятия</th>
                <th>Группа</th>
                <th>Подгруппа</th>
                <th>Дата</th>
                <th>Часы</th>
                <th>Время</th>
                <th>Преподаватель</th>
                {canManageCourses(user.role) && <th></th>}
              </tr>
            </thead>
            <tbody>
              {items.map((item) => (
                <tr key={item.id}>
                  <td className="font-medium text-[#1d4f91]">{item.topic}</td>
                  <td>{item.session_type}</td>
                  <td>{item.group_name || ""}</td>
                  <td>{item.subgroup}</td>
                  <td>{formatDate(item.session_date)}</td>
                  <td>{item.hours}</td>
                  <td>{item.start_time}</td>
                  <td>{item.teacher_name || "—"}</td>
                  {canManageCourses(user.role) && (
                    <td>
                      <form action={`/api/schedule/${item.id}/delete`} method="post">
                        <button className="btn btn-danger" type="submit" aria-label="Удалить">
                          ✕
                        </button>
                      </form>
                    </td>
                  )}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </AppShell>
  );
}
