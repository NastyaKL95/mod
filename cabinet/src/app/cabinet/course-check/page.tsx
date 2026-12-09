import Link from "next/link";
import { redirect } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import { canManageCourses, getCurrentUser } from "@/lib/auth";
import { listApplications, listCourses } from "@/lib/courses";

export default async function CourseCheckPage() {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  if (!canManageCourses(user.role)) redirect("/cabinet");
  const courses = await listCourses("комплектование");

  const rows = [];
  for (const course of courses) {
    const apps = await listApplications(course.id);
    rows.push({
      course,
      pending: apps.filter((a) => a.status === "pending").length,
      unverified: apps.filter((a) => a.statement_data && !a.statement_verified).length,
    });
  }

  return (
    <AppShell user={user} title="Проверка курсов" activeHref="/cabinet/course-check">
      <div className="panel overflow-hidden">
        <table className="table">
          <thead>
            <tr>
              <th>Курс</th>
              <th>Заявки на проверке</th>
              <th>Непроверенные заявления</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {rows.map((row) => (
              <tr key={row.course.id}>
                <td>
                  {row.course.code} — {row.course.program_title}
                </td>
                <td>{row.pending}</td>
                <td>{row.unverified}</td>
                <td>
                  <Link
                    className="btn btn-ghost"
                    href={`/cabinet/courses/${row.course.id}/listeners`}
                  >
                    Открыть слушателей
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
