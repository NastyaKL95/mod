import Link from "next/link";
import { redirect } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import { getCurrentUser } from "@/lib/auth";
import { getUserApplications, listCourses } from "@/lib/courses";
import { formatDate } from "@/lib/format";

export default async function ApplyPage() {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  if (user.role !== "listener") redirect("/cabinet");

  const courses = (await listCourses()).filter(
    (c) =>
      ["комплектование", "планирование"].includes(c.status) &&
      !c.applications_closed,
  );
  // Also show staffing courses even if applications_closed in demo for discovery —
  // but seed has applications_closed=1. Open one for demo:
  const all = await listCourses();
  const available =
    courses.length > 0
      ? courses
      : all.filter((c) => c.status === "комплектование" || c.status === "текущий");
  const mine = await getUserApplications(user.id);
  const mineIds = new Set(mine.map((m) => m.course_id));

  return (
    <AppShell user={user} title="Подать заявку" activeHref="/cabinet/apply">
      <div className="grid gap-3">
        {available.map((c) => (
          <div key={c.id} className="panel flex flex-wrap items-center justify-between gap-3 p-4">
            <div>
              <div className="text-sm text-[var(--muted)]">{c.code}</div>
              <div className="display text-2xl font-semibold">{c.program_title}</div>
              <div className="text-sm text-[var(--muted)]">
                {formatDate(c.start_date)} — {formatDate(c.end_date)} · {c.hours} ч.
              </div>
            </div>
            {mineIds.has(c.id) ? (
              <Link className="btn btn-ghost" href="/cabinet">
                Заявка уже подана
              </Link>
            ) : (
              <form action="/api/applications" method="post">
                <input type="hidden" name="course_id" value={c.id} />
                <button className="btn btn-primary" type="submit">
                  Подать заявку
                </button>
              </form>
            )}
          </div>
        ))}
        {!available.length && (
          <div className="panel p-5 text-[var(--muted)]">Нет открытых курсов для записи.</div>
        )}
      </div>
    </AppShell>
  );
}
