import Link from "next/link";
import { redirect } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import { canManageCourses, getCurrentUser } from "@/lib/auth";
import { listCourses } from "@/lib/courses";

export default async function ScheduleCheckPage() {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  if (!canManageCourses(user.role)) redirect("/cabinet");
  const courses = (await listCourses()).filter((c) => c.schedule_check !== "проверено");

  return (
    <AppShell
      user={user}
      title="Проверка расписания"
      activeHref="/cabinet/schedule-check"
    >
      <div className="panel overflow-hidden">
        <table className="table">
          <thead>
            <tr>
              <th>Курс</th>
              <th>Результат проверки</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {courses.map((c) => (
              <tr key={c.id}>
                <td>
                  <div className="font-semibold">
                    {c.code} — {c.program_title}
                  </div>
                </td>
                <td>
                  <span className="badge warn">{c.schedule_check}</span>
                </td>
                <td>
                  <Link className="btn btn-ghost" href={`/cabinet/courses/${c.id}/schedule`}>
                    Проверить
                  </Link>
                </td>
              </tr>
            ))}
            {!courses.length && (
              <tr>
                <td colSpan={3} className="text-[var(--muted)]">
                  Все расписания проверены.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </AppShell>
  );
}
