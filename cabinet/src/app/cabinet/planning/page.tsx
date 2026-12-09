import Link from "next/link";
import { redirect } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import { canManageCourses, getCurrentUser } from "@/lib/auth";
import { listCourses } from "@/lib/courses";

export default async function PlanningPage() {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  if (!canManageCourses(user.role)) redirect("/cabinet");
  const courses = await listCourses("планирование");
  const staffing = await listCourses("комплектование");

  return (
    <AppShell user={user} title="Планирование" activeHref="/cabinet/planning">
      <div className="panel p-5">
        <p className="text-[var(--muted)]">
          Курсы на этапе планирования и комплектования. Заполните расписание и назначьте
          преподавателей до открытия приёма заявок.
        </p>
      </div>
      <div className="panel overflow-hidden">
        <table className="table">
          <thead>
            <tr>
              <th>Код</th>
              <th>Программа</th>
              <th>Статус</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {[...courses, ...staffing].map((c) => (
              <tr key={c.id}>
                <td>{c.code}</td>
                <td>{c.program_title}</td>
                <td>
                  <span className="badge">{c.status}</span>
                </td>
                <td>
                  <Link className="btn btn-ghost" href={`/cabinet/courses/${c.id}`}>
                    Открыть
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
