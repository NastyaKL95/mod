import Link from "next/link";
import { redirect } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import { canManageCourses, getCurrentUser } from "@/lib/auth";
import { listCourses } from "@/lib/courses";
import type { CourseStatus } from "@/lib/types";

export default async function CoursesPage({
  searchParams,
}: {
  searchParams: Promise<{ status?: string }>;
}) {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  if (!canManageCourses(user.role) && user.role !== "printer") redirect("/cabinet");

  const params = await searchParams;
  const status = params.status as CourseStatus | undefined;
  const courses = await listCourses(status);

  const title = status
    ? status === "текущий"
      ? "Текущие курсы"
      : status === "отменен"
        ? "Отмененные курсы"
        : status === "завершен"
          ? "Завершенные курсы"
          : status === "комплектование"
            ? "Комплектование"
            : "Курсы"
    : "Все курсы";

  return (
    <AppShell
      user={user}
      title={title}
      activeHref={status ? `/cabinet/courses?status=${status}` : "/cabinet/courses"}
    >
      <div className="panel overflow-hidden">
        <table className="table">
          <thead>
            <tr>
              <th>Код</th>
              <th>Программа / УТП</th>
              <th>Руководитель</th>
              <th>Статус</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {courses.map((c) => (
              <tr key={c.id}>
                <td className="font-semibold">{c.code}</td>
                <td>
                  <div>{c.program_title}</div>
                  <div className="text-sm text-[var(--muted)]">{c.utp_title}</div>
                </td>
                <td>{c.manager_name || "—"}</td>
                <td>
                  <span className="badge">{c.status}</span>
                </td>
                <td>
                  <Link className="btn btn-ghost" href={`/cabinet/courses/${c.id}`}>
                    Работа с курсом
                  </Link>
                </td>
              </tr>
            ))}
            {!courses.length && (
              <tr>
                <td colSpan={5} className="text-[var(--muted)]">
                  Курсов в этом разделе пока нет.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </AppShell>
  );
}
