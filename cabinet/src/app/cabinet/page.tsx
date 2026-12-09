import Link from "next/link";
import { redirect } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import { getCurrentUser } from "@/lib/auth";
import {
  getUserApplications,
  listCourses,
  listPrintQueue,
  listTeacherCourses,
} from "@/lib/courses";
import { formatDate } from "@/lib/format";
import { APP_STATUS_LABELS } from "@/lib/types";

export default async function CabinetHomePage() {
  const user = await getCurrentUser();
  if (!user) redirect("/login");

  if (user.role === "listener") {
    const apps = await getUserApplications(user.id);
    return (
      <AppShell user={user} title="Мои заявки" activeHref="/cabinet">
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
              {apps.map((a) => (
                <tr key={a.id}>
                  <td>
                    <div className="font-semibold">{a.course_title}</div>
                    <div className="text-sm text-[var(--muted)]">код {a.course_code}</div>
                  </td>
                  <td>
                    <span className="badge">{APP_STATUS_LABELS[a.status]}</span>
                  </td>
                  <td>
                    <Link className="btn btn-ghost" href={`/cabinet/applications/${a.id}`}>
                      Открыть
                    </Link>
                  </td>
                </tr>
              ))}
              {!apps.length && (
                <tr>
                  <td colSpan={3} className="text-[var(--muted)]">
                    Заявок пока нет.{" "}
                    <Link href="/cabinet/apply" className="underline">
                      Подать заявку
                    </Link>
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </AppShell>
    );
  }

  if (user.role === "teacher") {
    const courses = await listTeacherCourses(user.id);
    return (
      <AppShell user={user} title="Мои курсы" activeHref="/cabinet">
        <div className="grid gap-3">
          {courses.map((c) => (
            <Link key={c.id} href={`/cabinet/courses/${c.id}/schedule`} className="panel p-4">
              <div className="text-sm text-[var(--muted)]">{c.code}</div>
              <div className="display text-2xl font-semibold">{c.program_title}</div>
              <div className="mt-1 text-sm text-[var(--muted)]">{c.utp_title}</div>
            </Link>
          ))}
        </div>
      </AppShell>
    );
  }

  if (user.role === "printer") {
    const queue = await listPrintQueue();
    return (
      <AppShell user={user} title="Рабочий стол печати" activeHref="/cabinet">
        <div className="panel p-4">
          <p className="text-[var(--muted)]">
            В очереди на печать:{" "}
            <strong>{queue.filter((q) => !q.printed_at).length}</strong>
          </p>
          <Link className="btn btn-primary mt-4" href="/cabinet/print">
            Перейти к печати удостоверений
          </Link>
        </div>
      </AppShell>
    );
  }

  const courses = await listCourses();
  const staffing = courses.filter((c) => c.status === "комплектование");
  const current = courses.filter((c) => c.status === "текущий");
  const planning = courses.filter((c) => c.status === "планирование");

  return (
    <AppShell user={user} title="Рабочий стол" activeHref="/cabinet">
      <div className="grid gap-4 md:grid-cols-3">
        {[
          ["Комплектование", staffing.length, "/cabinet/courses?status=комплектование"],
          ["Текущие", current.length, "/cabinet/courses?status=текущий"],
          ["Планирование", planning.length, "/cabinet/planning"],
        ].map(([label, count, href]) => (
          <Link key={label as string} href={href as string} className="panel p-5">
            <div className="text-sm text-[var(--muted)]">{label}</div>
            <div className="display mt-1 text-4xl font-semibold">{count as number}</div>
          </Link>
        ))}
      </div>

      <div className="panel overflow-hidden">
        <div className="border-b border-[var(--line)] px-4 py-3 font-semibold">
          Курсы в работе
        </div>
        <table className="table">
          <thead>
            <tr>
              <th>Код</th>
              <th>Программа</th>
              <th>Статус</th>
              <th>Сроки</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {courses.slice(0, 10).map((c) => (
              <tr key={c.id}>
                <td>{c.code}</td>
                <td>
                  <div className="font-semibold">{c.program_title}</div>
                  <div className="text-sm text-[var(--muted)]">{c.utp_title}</div>
                </td>
                <td>
                  <span className="badge">{c.status}</span>
                </td>
                <td className="text-sm">
                  {formatDate(c.start_date)} — {formatDate(c.end_date)}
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
