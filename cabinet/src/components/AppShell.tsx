import Link from "next/link";
import type { User } from "@/lib/types";
import { ROLE_LABELS } from "@/lib/types";

const MANAGER_NAV = [
  { href: "/cabinet/programs", label: "Образовательные программы" },
  { href: "/cabinet", label: "Рабочий стол" },
  { href: "/cabinet/schedule-check", label: "Проверка расписания" },
  { href: "/cabinet/course-check", label: "Проверка курсов" },
  { href: "/cabinet/reports", label: "Отчеты" },
  { href: "/cabinet/planning", label: "Планирование" },
  { href: "/cabinet/courses?status=текущий", label: "Текущие курсы" },
  { href: "/cabinet/courses?status=отменен", label: "Отмененные курсы" },
  { href: "/cabinet/courses?status=завершен", label: "Завершенные курсы" },
  { href: "/cabinet/print", label: "Печать удостоверений" },
];

export function AppShell({
  user,
  title,
  children,
  activeHref,
}: {
  user: User;
  title: string;
  children: React.ReactNode;
  activeHref?: string;
}) {
  const showManagerNav =
    user.role === "manager" || user.role === "admin" || user.role === "printer";

  return (
    <div className="min-h-screen">
      <header className="border-b border-[var(--line)] bg-[color-mix(in_srgb,var(--panel)_88%,white)] backdrop-blur">
        <div className="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 md:px-6">
          <div>
            <div className="text-xs font-bold uppercase tracking-[0.18em] text-[var(--brand)]">
              ИРО Забайкальского края
            </div>
            <div className="display text-xl font-semibold tracking-tight">
              Кабинет комплектования
            </div>
          </div>
          <div className="flex items-center gap-3 text-sm">
            <div className="hidden text-right sm:block">
              <div className="font-semibold">{user.full_name}</div>
              <div className="text-[var(--muted)]">{ROLE_LABELS[user.role]}</div>
            </div>
            <form action="/api/auth/logout" method="post">
              <button className="btn btn-ghost" type="submit">
                Выйти
              </button>
            </form>
          </div>
        </div>
      </header>

      <div className="mx-auto grid max-w-7xl gap-5 px-4 py-5 md:grid-cols-[260px_1fr] md:px-6">
        <aside className="panel fade-slide h-fit p-3">
          <div className="mb-2 rounded-xl bg-[#4a5560] px-3 py-2 text-sm font-semibold text-white">
            Кабинет
          </div>
          <nav className="space-y-0.5">
            {user.role === "listener" && (
              <>
                <Link className="nav-link" href="/cabinet">
                  Мои заявки
                </Link>
                <Link className="nav-link" href="/cabinet/apply">
                  Подать заявку
                </Link>
              </>
            )}
            {user.role === "teacher" && (
              <>
                <Link className="nav-link" href="/cabinet">
                  Мои курсы
                </Link>
                <Link className="nav-link" href="/cabinet/schedule">
                  Расписание
                </Link>
              </>
            )}
            {showManagerNav &&
              MANAGER_NAV.filter((item) =>
                user.role === "printer" ? item.href.includes("print") || item.href === "/cabinet" : true,
              ).map((item) => (
                <Link
                  key={item.href}
                  className={`nav-link ${activeHref === item.href ? "active" : ""}`}
                  href={item.href}
                >
                  Комплектование. {item.label}
                </Link>
              ))}
          </nav>
        </aside>

        <main className="rise space-y-4">
          <div className="flex flex-wrap items-end justify-between gap-3">
            <h1 className="display text-3xl font-semibold tracking-tight">{title}</h1>
          </div>
          {children}
        </main>
      </div>
    </div>
  );
}
