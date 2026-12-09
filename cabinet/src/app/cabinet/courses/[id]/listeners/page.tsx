import { redirect } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import { CourseTabs } from "@/components/CourseTabs";
import { canManageCourses, getCurrentUser } from "@/lib/auth";
import { getCourse, listApplications, listGroups } from "@/lib/courses";
import { APP_STATUS_LABELS } from "@/lib/types";
import { sql } from "@/lib/db";

export default async function CourseListenersPage({
  params,
}: {
  params: Promise<{ id: string }>;
}) {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  if (!canManageCourses(user.role)) redirect("/cabinet");
  const { id } = await params;
  const course = await getCourse(id);
  if (!course) redirect("/cabinet/courses");
  const apps = await listApplications(id);
  const groups = await listGroups(id);
  const teachers = await sql<{ id: string; full_name: string }>(
    `select u.id, u.full_name from users u
     join course_teachers ct on ct.teacher_id = u.id
     where ct.course_id = $1`,
    [id],
  );
  const allTeachers = await sql<{ id: string; full_name: string }>(
    `select id, full_name from users where role = 'teacher' order by full_name`,
  );

  return (
    <AppShell user={user} title="Работа с курсом">
      <div className="panel p-4 md:p-6">
        <CourseTabs courseId={id} active="listeners" />

        <div className="mb-6 rounded-xl bg-[var(--sky)]/50 p-4">
          <h3 className="font-semibold">Назначение преподавателей</h3>
          <form
            action={`/api/courses/${id}/teachers`}
            method="post"
            className="mt-3 flex flex-wrap gap-3"
          >
            <select name="teacher_id" className="rounded-xl border border-[var(--line)] px-3 py-2">
              {allTeachers.map((t) => (
                <option key={t.id} value={t.id}>
                  {t.full_name}
                </option>
              ))}
            </select>
            <button className="btn btn-primary" type="submit">
              Назначить
            </button>
          </form>
          <div className="mt-2 text-sm text-[var(--muted)]">
            Сейчас: {teachers.map((t) => t.full_name).join(", ") || "не назначены"}
          </div>
        </div>

        <table className="table">
          <thead>
            <tr>
              <th>Слушатель</th>
              <th>Заявление</th>
              <th>Статус</th>
              <th>Группа</th>
              <th>Действия</th>
            </tr>
          </thead>
          <tbody>
            {apps.map((a) => (
              <tr key={a.id}>
                <td>
                  <div className="font-semibold">{a.full_name}</div>
                  <div className="text-sm text-[var(--muted)]">{a.email}</div>
                </td>
                <td>
                  {a.statement_verified ? (
                    <span className="badge ok">проверено</span>
                  ) : a.statement_data ? (
                    <span className="badge warn">заполнено</span>
                  ) : (
                    <span className="badge">нет</span>
                  )}
                </td>
                <td>
                  <span className="badge">{APP_STATUS_LABELS[a.status]}</span>
                </td>
                <td>{a.group_name || "—"}</td>
                <td>
                  <div className="flex flex-col gap-2">
                    <form action={`/api/applications/${a.id}/status`} method="post" className="flex flex-wrap gap-2">
                      <select
                        name="status"
                        defaultValue={a.status}
                        className="rounded-lg border border-[var(--line)] px-2 py-1 text-sm"
                      >
                        {Object.entries(APP_STATUS_LABELS).map(([value, label]) => (
                          <option key={value} value={value}>
                            {label}
                          </option>
                        ))}
                      </select>
                      <select
                        name="group_id"
                        defaultValue={a.group_id || ""}
                        className="rounded-lg border border-[var(--line)] px-2 py-1 text-sm"
                      >
                        <option value="">Без группы</option>
                        {groups.map((g) => (
                          <option key={g.id} value={g.id}>
                            {g.name}
                          </option>
                        ))}
                      </select>
                      <button className="btn btn-ghost" type="submit">
                        Сохранить
                      </button>
                    </form>
                    {a.statement_data && !a.statement_verified && (
                      <form action={`/api/applications/${a.id}/verify`} method="post">
                        <button className="btn btn-primary" type="submit">
                          Проверить заявление
                        </button>
                      </form>
                    )}
                  </div>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </AppShell>
  );
}
