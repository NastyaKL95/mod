import { redirect } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import { CourseTabs } from "@/components/CourseTabs";
import { canManageCourses, getCurrentUser } from "@/lib/auth";
import { getCourse, listPrograms } from "@/lib/courses";
import { sql } from "@/lib/db";
import { toDateInput } from "@/lib/format";

export default async function CourseEditPage({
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
  const programs = await listPrograms();
  const managers = await sql<{ id: string; full_name: string }>(
    `select id, full_name from users where role in ('manager', 'admin') order by full_name`,
  );

  return (
    <AppShell user={user} title="Работа с курсом">
      <div className="panel p-4 md:p-6">
        <CourseTabs courseId={course.id} active="course" />

        <form action={`/api/courses/${course.id}`} method="post" className="space-y-8">
          <section>
            <h2 className="display mb-4 text-2xl font-semibold">Информация о курсе</h2>
            <div className="grid gap-4 md:grid-cols-2">
              <div className="field">
                <label>Код курса</label>
                <input name="code" defaultValue={course.code} required />
              </div>
              <div className="field">
                <label>Образовательная программа</label>
                <select name="program_id" defaultValue={course.program_id}>
                  {programs.map((p) => (
                    <option key={p.id} value={p.id}>
                      {p.title}
                    </option>
                  ))}
                </select>
              </div>
              <div className="field md:col-span-2">
                <label>УТП</label>
                <input name="utp_title" defaultValue={course.utp_title} required />
              </div>
              <div className="field">
                <label>Руководитель курсов</label>
                <select name="manager_id" defaultValue={course.manager_id || ""}>
                  <option value="">—</option>
                  {managers.map((m) => (
                    <option key={m.id} value={m.id}>
                      {m.full_name}
                    </option>
                  ))}
                </select>
              </div>
              <div className="field">
                <label>Учебный год</label>
                <input name="academic_year" defaultValue={course.academic_year} />
              </div>
              <div className="field">
                <label>Ориентировочные сроки</label>
                <input
                  name="estimated_period"
                  defaultValue={course.estimated_period || ""}
                />
              </div>
              <div className="field">
                <label>Дата начала курсов</label>
                <input type="date" name="start_date" defaultValue={toDateInput(course.start_date)} />
              </div>
              <div className="field">
                <label>Дата окончания курсов</label>
                <input type="date" name="end_date" defaultValue={toDateInput(course.end_date)} />
              </div>
              <div className="flex flex-wrap gap-4 md:col-span-2">
                <label className="flex items-center gap-2 text-sm">
                  <input type="checkbox" name="offsite" defaultChecked={!!course.offsite} />
                  Выездные
                </label>
                <label className="flex items-center gap-2 text-sm">
                  <input type="checkbox" name="distance" defaultChecked={!!course.distance} />
                  Дистанционные
                </label>
                <label className="flex items-center gap-2 text-sm">
                  <input
                    type="checkbox"
                    name="external_flag"
                    defaultChecked={!!course.external_flag}
                  />
                  Внешние
                </label>
              </div>
              <div className="field">
                <label>Вид финансирования</label>
                <input name="funding_type" defaultValue={course.funding_type} />
              </div>
              <div className="field">
                <label>Форма проведения</label>
                <input name="format" defaultValue={course.format} />
              </div>
              <div className="field md:col-span-2">
                <label>Категория слушателей</label>
                <textarea
                  name="listener_category"
                  rows={2}
                  defaultValue={course.listener_category || ""}
                />
              </div>
              <div className="field">
                <label>Количество групп</label>
                <input
                  type="number"
                  name="groups_planned"
                  defaultValue={course.groups_planned}
                />
              </div>
              <div className="field">
                <label>Планируемое количество слушателей</label>
                <input
                  type="number"
                  name="listeners_planned"
                  defaultValue={course.listeners_planned}
                />
              </div>
              <div className="field">
                <label>Место проведения</label>
                <input name="location" defaultValue={course.location || ""} />
              </div>
              <div className="field">
                <label>Объем, (ч.)</label>
                <input type="number" name="hours" defaultValue={course.hours} />
              </div>
            </div>
          </section>

          <section>
            <h2 className="display mb-4 text-2xl font-semibold">Текущее состояние курса</h2>
            <div className="grid gap-4 md:grid-cols-2">
              <div className="field">
                <label>Номер приказа о зачислении</label>
                <input
                  name="enroll_order_number"
                  defaultValue={course.enroll_order_number || ""}
                />
              </div>
              <div className="field">
                <label>Дата приказа о зачислении</label>
                <input
                  type="date"
                  name="enroll_order_date"
                  defaultValue={toDateInput(course.enroll_order_date)}
                />
              </div>
              <div className="field">
                <label>Номер приказа об окончании</label>
                <input
                  name="end_order_number"
                  defaultValue={course.end_order_number || ""}
                />
              </div>
              <div className="field">
                <label>Дата приказа об окончании</label>
                <input
                  type="date"
                  name="end_order_date"
                  defaultValue={toDateInput(course.end_order_date)}
                />
              </div>
              <div className="field">
                <label>Номер приказа об отчислении</label>
                <input
                  name="expel_order_number"
                  defaultValue={course.expel_order_number || ""}
                />
              </div>
              <div className="field">
                <label>Дата приказа об отчислении</label>
                <input
                  type="date"
                  name="expel_order_date"
                  defaultValue={toDateInput(course.expel_order_date)}
                />
              </div>
              <div className="field">
                <label>Статус</label>
                <select name="status" defaultValue={course.status}>
                  {[
                    "планирование",
                    "комплектование",
                    "текущий",
                    "отменен",
                    "завершен",
                  ].map((s) => (
                    <option key={s} value={s}>
                      {s}
                    </option>
                  ))}
                </select>
              </div>
              <div className="field">
                <label>Результат проверки расписания</label>
                <select name="schedule_check" defaultValue={course.schedule_check}>
                  <option value="не проверено">не проверено</option>
                  <option value="проверено">проверено</option>
                  <option value="есть замечания">есть замечания</option>
                </select>
              </div>
              <label className="flex items-center gap-2 text-sm md:col-span-2">
                <input
                  type="checkbox"
                  name="applications_closed"
                  defaultChecked={!!course.applications_closed}
                />
                Прием заявок закрыт
              </label>
              <div className="field md:col-span-2">
                <label>Примечания</label>
                <textarea name="notes" rows={3} defaultValue={course.notes || ""} />
              </div>
            </div>
          </section>

          <div className="flex flex-wrap gap-3">
            <button className="btn btn-primary" type="submit">
              Сохранить изменения
            </button>
            <a className="btn btn-ghost" href={`/cabinet/courses/${course.id}`}>
              Отменить изменения
            </a>
          </div>
        </form>
      </div>
    </AppShell>
  );
}
