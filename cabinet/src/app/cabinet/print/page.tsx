import { redirect } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import { canPrintCertificates, getCurrentUser } from "@/lib/auth";
import { listPrintQueue } from "@/lib/courses";

export default async function PrintPage() {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  if (!canPrintCertificates(user.role)) redirect("/cabinet");
  const queue = await listPrintQueue();

  return (
    <AppShell user={user} title="Печать удостоверений" activeHref="/cabinet/print">
      <div className="panel overflow-hidden">
        <table className="table">
          <thead>
            <tr>
              <th>Слушатель</th>
              <th>Курс</th>
              <th>№ удостоверения</th>
              <th>Статус печати</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {queue.map((item) => (
              <tr key={item.id}>
                <td>
                  <div className="font-semibold">{item.full_name}</div>
                  <div className="text-sm text-[var(--muted)]">{item.email}</div>
                </td>
                <td>
                  <div>{item.course_code}</div>
                  <div className="text-sm text-[var(--muted)]">{item.course_title}</div>
                </td>
                <td>{item.certificate_number || "—"}</td>
                <td>
                  {item.printed_at ? (
                    <span className="badge ok">напечатано</span>
                  ) : (
                    <span className="badge warn">ожидает</span>
                  )}
                </td>
                <td>
                  {!item.printed_at && (
                    <form action={`/api/applications/${item.id}/print`} method="post" className="flex flex-wrap gap-2">
                      <input
                        name="certificate_number"
                        placeholder="№ удостоверения"
                        defaultValue={item.certificate_number || ""}
                        className="rounded-lg border border-[var(--line)] px-2 py-1 text-sm"
                        required
                      />
                      <button className="btn btn-primary" type="submit">
                        Отметить печать
                      </button>
                    </form>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </AppShell>
  );
}
