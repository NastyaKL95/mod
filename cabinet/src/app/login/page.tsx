import Link from "next/link";
import { redirect } from "next/navigation";
import { DEMO_ACCOUNTS, getCurrentUser } from "@/lib/auth";
import { yandexOAuthConfigured } from "@/lib/mail";

export const dynamic = "force-dynamic";

export default async function LoginPage({
  searchParams,
}: {
  searchParams: Promise<{ error?: string; demo?: string }>;
}) {
  const user = await getCurrentUser();
  if (user) redirect("/cabinet");
  const params = await searchParams;
  const yandexReady = yandexOAuthConfigured();

  return (
    <div className="auth-shell">
      <section className="auth-hero">
        <div className="relative z-10">
          <div className="mb-8 inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 text-lg font-bold">
            ИР
          </div>
          <p className="text-sm font-semibold uppercase tracking-[0.18em] text-blue-100">
            ИРО Забайкальского края
          </p>
          <h1 className="display mt-3 max-w-md text-4xl font-bold leading-tight">
            Добро пожаловать в кабинет комплектования
          </h1>
          <p className="mt-4 max-w-md text-blue-50/90">
            Управляйте заявками, расписанием, отчётами и печатью удостоверений в
            едином рабочем пространстве.
          </p>
        </div>
        <div className="relative z-10 grid gap-3 sm:grid-cols-3">
          {[
            ["4", "роли"],
            ["10+", "отчётов"],
            ["1", "контур"],
          ].map(([value, label]) => (
            <div
              key={label}
              className="rounded-2xl bg-white/10 px-4 py-3 backdrop-blur-sm"
            >
              <div className="display text-2xl font-bold">{value}</div>
              <div className="text-sm text-blue-100">{label}</div>
            </div>
          ))}
        </div>
      </section>

      <section className="flex items-center bg-slate-50 px-4 py-10 md:px-10">
        <div className="panel rise mx-auto w-full max-w-md p-6 md:p-8">
          <p className="text-xs font-bold uppercase tracking-[0.18em] text-blue-700">
            Вход
          </p>
          <h2 className="display mt-2 text-3xl font-bold text-slate-900">
            Войти в систему
          </h2>
          <p className="mt-2 text-sm text-slate-500">
            Почта (SMTP Яндекса) или авторизация через Яндекс ID.
          </p>

          {params.error && (
            <div className="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
              {params.error}
            </div>
          )}

          <form className="mt-6 space-y-4" action="/api/auth/login" method="post">
            <div className="field">
              <label htmlFor="email">Электронная почта</label>
              <input
                id="email"
                name="email"
                type="email"
                required
                placeholder="name@yandex.ru"
              />
            </div>
            <div className="field">
              <label htmlFor="password">Пароль</label>
              <input id="password" name="password" type="password" required />
            </div>
            <button className="btn btn-primary w-full" type="submit">
              Войти
            </button>
          </form>

          <div className="mt-4 grid gap-2">
            {yandexReady ? (
              <a className="btn btn-ghost w-full" href="/api/auth/yandex">
                Войти через Яндекс
              </a>
            ) : (
              <div className="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-500">
                Яндекс OAuth в демо-режиме: задайте{" "}
                <code>YANDEX_OAUTH_CLIENT_ID</code> и{" "}
                <code>YANDEX_OAUTH_CLIENT_SECRET</code>.
              </div>
            )}
            <Link className="btn btn-ghost w-full" href="/register">
              Регистрация слушателя
            </Link>
          </div>

          <div className="mt-6 rounded-2xl bg-blue-50 p-3 text-sm">
            <div className="font-semibold text-blue-900">
              Демо-аккаунты · пароль demo1234
            </div>
            <ul className="mt-2 space-y-1 text-slate-600">
              {DEMO_ACCOUNTS.map((a) => (
                <li key={a.email}>
                  {a.full_name}: <code>{a.email}</code>
                </li>
              ))}
            </ul>
          </div>
        </div>
      </section>
    </div>
  );
}
