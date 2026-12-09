import Link from "next/link";
import { redirect } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import { canManageCourses, getCurrentUser } from "@/lib/auth";
import { listCourses } from "@/lib/courses";

export default async function ReportsHubPage() {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  if (!canManageCourses(user.role)) redirect("/cabinet");
  const courses = await listCourses();

  return (
    <AppShell user={user} title="Отчеты" activeHref="/cabinet/reports">
      <div className="panel p-5">
        <p className="text-[var(--muted)]">
          Выберите курс, чтобы сформировать приказы, ведомости, УТП, расписание и нагрузку.
        </p>
      </div>
      <div className="panel overflow-hidden">
        <table className="table">
          <thead>
            <tr>
              <th>Курс</th>
              <th>Статус</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {courses.map((c) => (
              <tr key={c.id}>
                <td>
                  {c.code} — {c.program_title}
                </td>
                <td>
                  <span className="badge">{c.status}</span>
                </td>
                <td>
                  <Link className="btn btn-ghost" href={`/cabinet/courses/${c.id}/reports`}>
                    Отчеты курса
                  </Link>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </AppShell>
  );
}
