import { redirect } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import { CourseTabs } from "@/components/CourseTabs";
import { canManageCourses, getCurrentUser } from "@/lib/auth";
import { getCourse, listGroups } from "@/lib/courses";

export default async function CourseGroupsPage({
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
  const groups = await listGroups(id);

  return (
    <AppShell user={user} title="Работа с курсом">
      <div className="panel p-4 md:p-6">
        <CourseTabs courseId={id} active="groups" />
        <form action={`/api/courses/${id}/groups`} method="post" className="mb-6 grid gap-3 md:grid-cols-[1fr_140px_auto]">
          <div className="field">
            <label>Название группы</label>
            <input name="name" required placeholder="Группа 2" />
          </div>
          <div className="field">
            <label>Вместимость</label>
            <input name="capacity" type="number" defaultValue={25} />
          </div>
          <div className="flex items-end">
            <button className="btn btn-primary" type="submit">
              Добавить
            </button>
          </div>
        </form>
        <table className="table">
          <thead>
            <tr>
              <th>Группа</th>
              <th>Вместимость</th>
            </tr>
          </thead>
          <tbody>
            {groups.map((g) => (
              <tr key={g.id}>
                <td>{g.name}</td>
                <td>{g.capacity}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </AppShell>
  );
}
