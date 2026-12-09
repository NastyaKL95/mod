import { redirect } from "next/navigation";
import { AppShell } from "@/components/AppShell";
import { getCurrentUser } from "@/lib/auth";
import { sql } from "@/lib/db";
import { APP_STATUS_LABELS, type Application, type StatementData } from "@/lib/types";

export default async function ApplicationPage({
  params,
}: {
  params: Promise<{ id: string }>;
}) {
  const user = await getCurrentUser();
  if (!user) redirect("/login");
  const { id } = await params;

  const rows = await sql<
    Application & {
      statement_data: StatementData | string | null;
      course_code: string;
      course_title: string;
      hours: number;
    }
  >(
    `select a.*, c.code as course_code, p.title as course_title, c.hours
     from applications a
     join courses c on c.id = a.course_id
     join programs p on p.id = c.program_id
     where a.id = $1`,
    [id],
  );
  const app = rows[0];
  if (!app) redirect("/cabinet");
  if (user.role === "listener" && app.user_id !== user.id) redirect("/cabinet");

  const statement =
    typeof app.statement_data === "string"
      ? (JSON.parse(app.statement_data) as StatementData)
      : app.statement_data || {};

  return (
    <AppShell user={user} title="Заявка на курс">
      <div className="panel space-y-6 p-5">
        <div>
          <div className="text-sm text-[var(--muted)]">{app.course_code}</div>
          <h2 className="display text-3xl font-semibold">{app.course_title}</h2>
          <div className="mt-2">
            <span className="badge">{APP_STATUS_LABELS[app.status]}</span>
          </div>
        </div>

        <section>
          <h3 className="mb-3 text-lg font-semibold">Заявление (как в Moodle userstatement)</h3>
          <form action={`/api/applications/${app.id}/statement`} method="post" className="grid gap-4 md:grid-cols-2">
            <div className="field">
              <label>Дата рождения</label>
              <input type="date" name="birthdate" defaultValue={statement.birthdate || ""} required />
            </div>
            <div className="field">
              <label>СНИЛС</label>
              <input name="snils" defaultValue={statement.snils || ""} placeholder="000-000-000 00" required />
            </div>
            <div className="field">
              <label>Пол</label>
              <select name="gender" defaultValue={statement.gender || "female"}>
                <option value="female">женский</option>
                <option value="male">мужской</option>
              </select>
            </div>
            <div className="field">
              <label>Гражданство</label>
              <input name="citizenship" defaultValue={statement.citizenship || "Российская Федерация"} required />
            </div>
            <div className="field">
              <label>Уровень образования</label>
              <input name="edu_level" defaultValue={statement.edu_level || ""} required />
            </div>
            <div className="field">
              <label>Учебное заведение</label>
              <input name="edu_institution" defaultValue={statement.edu_institution || ""} required />
            </div>
            <div className="field">
              <label>Фамилия в дипломе</label>
              <input name="diploma_lastname" defaultValue={statement.diploma_lastname || ""} required />
            </div>
            <div className="field">
              <label>Серия диплома</label>
              <input name="diploma_series" defaultValue={statement.diploma_series || ""} required />
            </div>
            <div className="field">
              <label>Номер диплома</label>
              <input name="diploma_number" defaultValue={statement.diploma_number || ""} required />
            </div>
            <div className="field">
              <label>Квалификация</label>
              <input name="qualification" defaultValue={statement.qualification || ""} required />
            </div>
            <div className="field">
              <label>Дата выдачи диплома</label>
              <input type="date" name="diploma_date" defaultValue={statement.diploma_date || ""} required />
            </div>
            <div className="field">
              <label>Место работы</label>
              <input name="workplace" defaultValue={statement.workplace || ""} required />
            </div>
            <div className="field">
              <label>Должность</label>
              <input name="position" defaultValue={statement.position || ""} required />
            </div>
            <div className="field">
              <label>Стаж в должности</label>
              <input name="experience_position" defaultValue={statement.experience_position || ""} required />
            </div>
            <div className="field">
              <label>Педагогический стаж</label>
              <input
                name="pedagogical_experience"
                defaultValue={statement.pedagogical_experience || ""}
                required
              />
            </div>
            <div className="field">
              <label>Преподаваемые предметы</label>
              <input name="subjects" defaultValue={statement.subjects || ""} required />
            </div>
            <div className="field">
              <label>Ученая степень / звание</label>
              <input name="degree_title" defaultValue={statement.degree_title || "нет"} required />
            </div>
            <div className="field">
              <label>Телефон</label>
              <input name="phone" defaultValue={statement.phone || ""} required />
            </div>
            <label className="flex items-center gap-2 text-sm md:col-span-2">
              <input type="checkbox" name="confirmaccuracy" defaultChecked={!!statement.confirmaccuracy} required />
              Достоверность представленных сведений подтверждаю
            </label>
            <div className="md:col-span-2">
              <button className="btn btn-primary" type="submit">
                Сохранить заявление
              </button>
            </div>
          </form>
        </section>

        <section className="border-t border-[var(--line)] pt-6">
          <h3 className="mb-3 text-lg font-semibold">Договор (как в Moodle usercontract)</h3>
          <div className="rounded-xl bg-white/70 p-4 text-sm leading-relaxed text-[var(--muted)]">
            Слушатель принимает условия договора на обучение по программе ДПО объёмом{" "}
            {app.hours} академических часов в ГУ ДПО «ИРО Забайкальского края».
          </div>
          <form action={`/api/applications/${app.id}/contract`} method="post" className="mt-4">
            <label className="mb-3 flex items-center gap-2 text-sm">
              <input type="checkbox" name="accepted" defaultChecked={!!app.contract_accepted} required />
              С условиями договора ознакомлен(а) и согласен(на)
            </label>
            <button className="btn btn-primary" type="submit">
              Принять договор
            </button>
          </form>
        </section>
      </div>
    </AppShell>
  );
}
