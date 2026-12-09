import Link from "next/link";
import type { User } from "@/lib/types";
import { ROLE_LABELS } from "@/lib/types";

type NavItem = { href: string; label: string; icon: string };

const MANAGER_NAV: NavItem[] = [
  { href: "/cabinet", label: "Рабочий стол", icon: "⌂" },
  { href: "/cabinet/programs", label: "Программы", icon: "▣" },
  { href: "/cabinet/schedule-check", label: "Проверка расписания", icon: "◷" },
  { href: "/cabinet/course-check", label: "Проверка курсов", icon: "✓" },
  { href: "/cabinet/reports", label: "Отчеты", icon: "▦" },
  { href: "/cabinet/planning", label: "Планирование", icon: "✎" },
  { href: "/cabinet/courses?status=текущий", label: "Текущие курсы", icon: "▶" },
  { href: "/cabinet/courses?status=отменен", label: "Отмененные", icon: "✕" },
  { href: "/cabinet/courses?status=завершен", label: "Завершенные", icon: "★" },
  { href: "/cabinet/print", label: "Печать удостоверений", icon: "⎙" },
];

const LISTENER_NAV: NavItem[] = [
  { href: "/cabinet", label: "Мои заявки", icon: "☰" },
  { href: "/cabinet/apply", label: "Подать заявку", icon: "+" },
];

const TEACHER_NAV: NavItem[] = [
  { href: "/cabinet", label: "Мои курсы", icon: "▣" },
  { href: "/cabinet/schedule", label: "Расписание", icon: "◷" },
];

function initials(name: string) {
  return name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((p) => p[0]?.toUpperCase() || "")
    .join("");
}

export function AppShell({
  user,
  title,
  children,
  activeHref,
  subtitle,
}: {
  user: User;
  title: string;
  children: React.ReactNode;
  activeHref?: string;
  subtitle?: string;
}) {
  const nav =
    user.role === "listener"
      ? LISTENER_NAV
      : user.role === "teacher"
        ? TEACHER_NAV
        : user.role === "printer"
          ? MANAGER_NAV.filter(
              (item) => item.href.includes("print") || item.href === "/cabinet",
            )
          : MANAGER_NAV;

  return (
    <div className="shell">
      <aside className="sidebar fade-slide">
        <div className="sidebar-brand">
          <div className="sidebar-logo">ИР</div>
          <div>
            <div className="text-[11px] font-semibold uppercase tracking-[0.14em] text-blue-200/90">
              ИРО Забайкалья
            </div>
            <div className="display text-[15px] font-semibold leading-tight text-white">
              Кабинет комплектования
            </div>
          </div>
        </div>

        <nav className="sidebar-nav">
          {nav.map((item) => {
            const active =
              activeHref === item.href ||
              (!activeHref && item.href === "/cabinet");
            return (
              <Link
                key={item.href}
                className={`nav-link ${active ? "active" : ""}`}
                href={item.href}
              >
                <span className="nav-ico">{item.icon}</span>
                <span>{item.label}</span>
              </Link>
            );
          })}
        </nav>

        <div className="sidebar-user min-w-0 overflow-hidden">
          <div className="flex min-w-0 items-center gap-3">
            <div className="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white/15 text-sm font-bold text-white">
              {initials(user.full_name)}
            </div>
            <div className="min-w-0 flex-1 overflow-hidden">
              <div className="truncate text-sm font-semibold text-white" title={user.full_name}>
                {user.full_name}
              </div>
              <div className="truncate text-xs text-blue-100/80">
                {ROLE_LABELS[user.role]}
              </div>
            </div>
          </div>
          <form action="/api/auth/logout" method="post" className="min-w-0">
            <button className="btn btn-soft w-full max-w-full" type="submit">
              Выйти
            </button>
          </form>
        </div>
      </aside>

      <div className="content">
        <div className="topbar">
          <div>
            <h1 className="display text-3xl font-bold tracking-tight text-slate-900">
              {title}
            </h1>
            {subtitle ? (
              <p className="mt-1 text-sm text-[var(--muted)]">{subtitle}</p>
            ) : (
              <p className="mt-1 text-sm text-[var(--muted)]">
                ГУ ДПО «ИРО Забайкальского края»
              </p>
            )}
          </div>
          <div className="search-pill">
            <span aria-hidden>⌕</span>
            <span className="text-sm">Поиск по курсам и слушателям…</span>
          </div>
        </div>
        <main className="rise space-y-4">{children}</main>
      </div>
    </div>
  );
}
