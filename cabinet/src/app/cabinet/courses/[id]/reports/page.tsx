import Link from "next/link";
import { redirect } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import { CourseTabs } from "@/components/CourseTabs";
import { canManageCourses, getCurrentUser } from "@/lib/auth";
import { getCourse } from "@/lib/courses";
import { REPORTS } from "@/lib/types";

export default async function CourseReportsPage({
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

  return (
    <AppShell user={user} title="Работа с курсом">
      <div className="panel p-4 md:p-6">
        <CourseTabs courseId={id} active="reports" />
        <ul className="space-y-2">
          {REPORTS.map((report) => (
            <li key={report.id}>
              <Link
                className="text-[#1d4f91] underline-offset-2 hover:underline"
                href={`/api/courses/${id}/reports/${report.id}`}
              >
                {report.title}
              </Link>
            </li>
          ))}
        </ul>
        <p className="mt-6 text-sm text-[var(--muted)]">
          Документы формируются по данным курса, слушателей и расписания. Шаблоны из
          Moodle-контура сохранены в <code>public/templates</code>.
        </p>
      </div>
    </AppShell>
  );
}
