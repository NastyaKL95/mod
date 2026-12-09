import Link from "next/link";
import { redirect } from "next/navigation";
import { getCurrentUser } from "@/lib/auth";

export const dynamic = "force-dynamic";

export default async function HomePage() {
  const user = await getCurrentUser();
  if (user) redirect("/cabinet");

  return (
    <div className="relative min-h-screen overflow-hidden">
      <div
        className="absolute inset-0 opacity-40"
        style={{
          backgroundImage:
            "url(\"data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%230f5c4c' fill-opacity='0.08'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E\")",
        }}
      />
      <div className="relative mx-auto flex min-h-screen max-w-6xl flex-col justify-center gap-10 px-5 py-16 md:px-8">
        <div className="rise max-w-3xl">
          <p className="mb-3 text-sm font-bold uppercase tracking-[0.22em] text-[var(--brand)]">
            ГУ ДПО «ИРО Забайкальского края»
          </p>
          <h1 className="display text-5xl font-semibold leading-[1.05] tracking-tight md:text-6xl">
            Кабинет комплектования курсов
          </h1>
          <p className="mt-5 max-w-xl text-lg text-[var(--muted)]">
            Заявки слушателей, подтверждение руководителем, расписание,
            назначение преподавателей, отчёты и печать удостоверений — в одном
            контуре.
          </p>
          <div className="mt-8 flex flex-wrap gap-3">
            <Link className="btn btn-primary" href="/login">
              Войти
            </Link>
            <Link className="btn btn-ghost" href="/register">
              Регистрация
            </Link>
          </div>
        </div>

        <div className="grid gap-4 md:grid-cols-3">
          {[
            ["Слушатели", "Подают заявку, заполняют заявление и договор"],
            ["Руководитель", "Подтверждает заявки, ведёт курс и формирует отчёты"],
            ["Печать / преподаватели", "Выдают удостоверения и ведут занятия"],
          ].map(([title, text], i) => (
            <div
              key={title}
              className="panel p-5"
              style={{ animationDelay: `${0.08 * (i + 1)}s` }}
            >
              <div className="display text-2xl font-semibold">{title}</div>
              <p className="mt-2 text-sm text-[var(--muted)]">{text}</p>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
