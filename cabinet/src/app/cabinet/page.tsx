import Link from "next/link";
import { redirect } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import { getCurrentUser } from "@/lib/auth";
import {
  getUserApplications,
  listApplications,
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
      <AppShell
        user={user}
        title="Мои заявки"
        activeHref="/cabinet"
        subtitle="Статус заявлений и договоров по курсам"
      >
        <div className="hero-card mb-1">
          <div className="relative z-10 flex flex-wrap items-end justify-between gap-4">
            <div>
              <div className="text-sm text-blue-100">Здравствуйте</div>
              <div className="display mt-1 text-3xl font-bold">{user.full_name}</div>
              <p className="mt-2 max-w-lg text-sm text-blue-50/90">
                Подайте заявку на курс, заполните заявление и примите договор.
              </p>
            </div>
            <Link className="btn btn-soft" href="/cabinet/apply">
              Подать заявку
            </Link>
          </div>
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
                    <Link href="/cabinet/apply" className="font-semibold text-blue-700">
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
        <div className="hero-card">
          <div className="relative z-10">
            <div className="text-sm text-blue-100">Преподаватель</div>
            <div className="display mt-1 text-3xl font-bold">{user.full_name}</div>
            <p className="mt-2 text-sm text-blue-50/90">
              Курсы и занятия, где вы назначены преподавателем.
            </p>
          </div>
        </div>
        <div className="grid gap-3 md:grid-cols-2">
          {courses.map((c) => (
            <Link
              key={c.id}
              href={`/cabinet/courses/${c.id}/schedule`}
              className="panel p-5 transition hover:-translate-y-0.5"
            >
              <div className="text-sm font-semibold text-blue-700">{c.code}</div>
              <div className="display mt-1 text-xl font-bold">{c.program_title}</div>
              <div className="mt-1 text-sm text-[var(--muted)]">{c.utp_title}</div>
            </Link>
          ))}
        </div>
      </AppShell>
    );
  }

  if (user.role === "printer") {
    const queue = await listPrintQueue();
    const waiting = queue.filter((q) => !q.printed_at).length;
    return (
      <AppShell user={user} title="Рабочий стол печати" activeHref="/cabinet">
        <div className="grid gap-4 md:grid-cols-3">
          <div className="metric-card">
            <div className="flex items-center justify-between">
              <div className="text-sm text-[var(--muted)]">В очереди</div>
              <div className="metric-ico bg-orange-100 text-orange-700">⎙</div>
            </div>
            <div className="display mt-2 text-3xl font-bold">{waiting}</div>
            <div className="progress mt-3">
              <span
                className="bg-orange-500"
                style={{ width: `${Math.min(100, waiting * 20)}%` }}
              />
            </div>
          </div>
          <div className="pending-card pending-orange md:col-span-2">
            <div className="flex items-start justify-between gap-3">
              <div>
                <div className="text-sm text-orange-50">Срочно</div>
                <div className="display mt-1 text-2xl font-bold">
                  Печать удостоверений
                </div>
                <p className="mt-2 text-sm text-orange-50/90">
                  {waiting} слушателей ожидают выдачи документов
                </p>
              </div>
              <span className="rounded-full bg-white/20 px-3 py-1 text-sm font-bold">
                {waiting}
              </span>
            </div>
            <Link className="btn btn-soft mt-4 inline-flex" href="/cabinet/print">
              Открыть очередь
            </Link>
          </div>
        </div>
      </AppShell>
    );
  }

  const courses = await listCourses();
  const staffing = courses.filter((c) => c.status === "комплектование");
  const current = courses.filter((c) => c.status === "текущий");
  const planning = courses.filter((c) => c.status === "планирование");
  const completed = courses.filter((c) => c.status === "завершен");

  let pendingApps = 0;
  let unverified = 0;
  for (const course of staffing) {
    const apps = await listApplications(course.id);
    pendingApps += apps.filter((a) => a.status === "pending").length;
    unverified += apps.filter((a) => a.statement_data && !a.statement_verified).length;
  }
  const scheduleIssues = courses.filter((c) => c.schedule_check !== "проверено").length;
  const printQueue = await listPrintQueue();
  const printWaiting = printQueue.filter((q) => !q.printed_at).length;

  const firstName = user.full_name.split(/\s+/)[1] || user.full_name.split(/\s+/)[0];

  return (
    <AppShell
      user={user}
      title="Рабочий стол"
      activeHref="/cabinet"
      subtitle="Обзор комплектования и быстрые действия"
    >
      <div className="hero-card">
        <div className="relative z-10 grid gap-5 lg:grid-cols-[1.4fr_1fr]">
          <div>
            <div className="text-sm text-blue-100">С возвращением</div>
            <div className="display mt-1 text-3xl font-bold md:text-4xl">
              {firstName}, сегодня в работе
            </div>
            <p className="mt-3 max-w-xl text-sm text-blue-50/90">
              Подтверждайте заявки, проверяйте расписание и формируйте отчёты по
              курсам ДПО.
            </p>
          </div>
          <div className="grid grid-cols-2 gap-3">
            <div className="rounded-2xl bg-white/12 p-3 backdrop-blur-sm">
              <div className="text-xs text-blue-100">Заявки</div>
              <div className="display mt-1 text-2xl font-bold">{pendingApps}</div>
            </div>
            <div className="rounded-2xl bg-white/12 p-3 backdrop-blur-sm">
              <div className="text-xs text-blue-100">Текущие курсы</div>
              <div className="display mt-1 text-2xl font-bold">{current.length}</div>
            </div>
          </div>
        </div>
      </div>

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {[
          {
            label: "Комплектование",
            value: staffing.length,
            href: "/cabinet/courses?status=комплектование",
            tone: "bg-blue-100 text-blue-700",
            icon: "◎",
            bar: "bg-blue-500",
            width: Math.min(100, staffing.length * 35),
          },
          {
            label: "Текущие курсы",
            value: current.length,
            href: "/cabinet/courses?status=текущий",
            tone: "bg-teal-100 text-teal-700",
            icon: "▶",
            bar: "bg-teal-500",
            width: Math.min(100, current.length * 35),
          },
          {
            label: "Планирование",
            value: planning.length,
            href: "/cabinet/planning",
            tone: "bg-orange-100 text-orange-700",
            icon: "✎",
            bar: "bg-orange-500",
            width: Math.min(100, planning.length * 35 + 20),
          },
          {
            label: "Завершённые",
            value: completed.length,
            href: "/cabinet/courses?status=завершен",
            tone: "bg-slate-100 text-slate-700",
            icon: "★",
            bar: "bg-slate-500",
            width: Math.min(100, completed.length * 35 + 10),
          },
        ].map((m) => (
          <Link key={m.label} href={m.href} className="metric-card">
            <div className="flex items-center justify-between">
              <div className="text-sm text-[var(--muted)]">{m.label}</div>
              <div className={`metric-ico ${m.tone}`}>{m.icon}</div>
            </div>
            <div className="display mt-2 text-3xl font-bold">{m.value}</div>
            <div className="progress mt-3">
              <span className={m.bar} style={{ width: `${m.width}%` }} />
            </div>
          </Link>
        ))}
      </div>

      <div className="grid gap-4 lg:grid-cols-[1.2fr_0.8fr]">
        <div className="grid gap-3 sm:grid-cols-2">
          <Link href="/cabinet/course-check" className="action-card action-blue">
            <div>
              <div className="text-sm text-blue-100">Проверка</div>
              <div className="display mt-1 text-xl font-bold">Заявки слушателей</div>
            </div>
            <div className="text-sm text-blue-50">{pendingApps} на рассмотрении</div>
          </Link>
          <Link href="/cabinet/schedule-check" className="action-card action-teal">
            <div>
              <div className="text-sm text-teal-50">Контроль</div>
              <div className="display mt-1 text-xl font-bold">Расписание</div>
            </div>
            <div className="text-sm text-teal-50">{scheduleIssues} к проверке</div>
          </Link>
          <Link href="/cabinet/reports" className="action-card action-orange">
            <div>
              <div className="text-sm text-orange-50">Документы</div>
              <div className="display mt-1 text-xl font-bold">Сформировать отчёты</div>
            </div>
            <div className="text-sm text-orange-50">Приказы, ведомости, УТП</div>
          </Link>
          <Link href="/cabinet/print" className="action-card action-slate">
            <div>
              <div className="text-sm text-slate-200">Выдача</div>
              <div className="display mt-1 text-xl font-bold">Печать удостоверений</div>
            </div>
            <div className="text-sm text-slate-200">{printWaiting} в очереди</div>
          </Link>
        </div>

        <div className="panel p-4">
          <div className="mb-3 flex items-center justify-between">
            <div className="font-semibold">Требует внимания</div>
            <span className="badge warn">{pendingApps + unverified + scheduleIssues}</span>
          </div>
          <div className="space-y-3">
            <Link
              href="/cabinet/course-check"
              className="pending-card pending-orange block"
            >
              <div className="flex items-start justify-between">
                <div>
                  <div className="font-bold">Новые заявки</div>
                  <div className="mt-1 text-sm text-orange-50">Проверить и подтвердить</div>
                </div>
                <span className="rounded-full bg-white/20 px-2.5 py-1 text-sm font-bold">
                  {pendingApps}
                </span>
              </div>
            </Link>
            <Link
              href="/cabinet/course-check"
              className="pending-card pending-blue block"
            >
              <div className="flex items-start justify-between">
                <div>
                  <div className="font-bold">Заявления без проверки</div>
                  <div className="mt-1 text-sm text-blue-50">Отметить «проверено»</div>
                </div>
                <span className="rounded-full bg-white/20 px-2.5 py-1 text-sm font-bold">
                  {unverified}
                </span>
              </div>
            </Link>
            <Link
              href="/cabinet/schedule-check"
              className="pending-card pending-red block"
            >
              <div className="flex items-start justify-between">
                <div>
                  <div className="font-bold">Расписание</div>
                  <div className="mt-1 text-sm text-rose-50">Не проверено / замечания</div>
                </div>
                <span className="rounded-full bg-white/20 px-2.5 py-1 text-sm font-bold">
                  {scheduleIssues}
                </span>
              </div>
            </Link>
          </div>
        </div>
      </div>

      <div className="panel overflow-hidden">
        <div className="flex items-center justify-between border-b border-[var(--line)] px-4 py-3">
          <div className="font-semibold">Курсы в работе</div>
          <Link className="text-sm font-semibold text-blue-700" href="/cabinet/courses">
            Все курсы →
          </Link>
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
                <td className="font-semibold text-blue-700">{c.code}</td>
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
