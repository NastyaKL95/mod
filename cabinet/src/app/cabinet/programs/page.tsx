import { redirect } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import { canManageCourses, getCurrentUser } from "@/lib/auth";
import { listPrograms } from "@/lib/courses";

export default async function ProgramsPage() {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  if (!canManageCourses(user.role)) redirect("/cabinet");
  const programs = await listPrograms();

  return (
    <AppShell user={user} title="Образовательные программы" activeHref="/cabinet/programs">
      <div className="panel overflow-hidden">
        <table className="table">
          <thead>
            <tr>
              <th>Код</th>
              <th>Название</th>
              <th>Вид</th>
              <th>Часы</th>
              <th>Кафедра</th>
            </tr>
          </thead>
          <tbody>
            {programs.map((p) => (
              <tr key={p.id}>
                <td>{p.code}</td>
                <td className="font-semibold">{p.title}</td>
                <td>{p.kind}</td>
                <td>{p.hours}</td>
                <td>{p.department}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </AppShell>
  );
}
