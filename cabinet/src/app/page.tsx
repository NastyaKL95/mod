import Link from "next/link";
import { redirect } from "next/navigation";
import { getCurrentUser } from "@/lib/auth";

export const dynamic = "force-dynamic";

export default async function HomePage() {
  const user = await getCurrentUser();
  if (user) redirect("/cabinet");

  return (
    <div className="landing-hero relative overflow-hidden">
      <div className="relative mx-auto flex min-h-screen max-w-6xl flex-col justify-center gap-10 px-5 py-16 md:px-8">
        <div className="rise max-w-3xl">
          <div className="mb-5 inline-flex items-center gap-2 rounded-full border border-blue-200 bg-white/80 px-3 py-1 text-xs font-bold uppercase tracking-[0.16em] text-blue-700 shadow-sm">
            <span className="h-2 w-2 rounded-full bg-teal-500" />
            ГУ ДПО «ИРО Забайкальского края»
          </div>
          <h1 className="display text-5xl font-bold leading-[1.05] tracking-tight text-slate-900 md:text-6xl">
            Кабинет комплектования курсов
          </h1>
          <p className="mt-5 max-w-xl text-lg text-slate-600">
            Заявки слушателей, подтверждение руководителем, расписание,
            назначение преподавателей, отчёты и печать удостоверений — в одном
            контуре.
          </p>
          <div className="mt-8 flex flex-wrap gap-3">
            <Link className="btn btn-primary" href="/login">
              Войти в кабинет
            </Link>
            <Link className="btn btn-ghost" href="/register">
              Регистрация слушателя
            </Link>
          </div>
        </div>

        <div className="grid gap-4 md:grid-cols-3">
          {[
            {
              title: "Слушатели",
              text: "Подают заявку, заполняют заявление и договор",
              tone: "from-blue-500 to-blue-700",
            },
            {
              title: "Руководитель",
              text: "Подтверждает заявки, ведёт курс и формирует отчёты",
              tone: "from-teal-500 to-teal-700",
            },
            {
              title: "Печать и преподаватели",
              text: "Выдают удостоверения и ведут занятия",
              tone: "from-orange-400 to-orange-600",
            },
          ].map((item, i) => (
            <div
              key={item.title}
              className="panel overflow-hidden"
              style={{ animationDelay: `${0.08 * (i + 1)}s` }}
            >
              <div className={`h-1.5 bg-gradient-to-r ${item.tone}`} />
              <div className="p-5">
                <div className="display text-xl font-bold text-slate-900">
                  {item.title}
                </div>
                <p className="mt-2 text-sm text-slate-500">{item.text}</p>
              </div>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
