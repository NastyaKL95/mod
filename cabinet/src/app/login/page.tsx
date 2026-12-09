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
    <div className="mx-auto flex min-h-screen max-w-lg items-center px-4 py-10">
      <div className="panel rise w-full p-6 md:p-8">
        <p className="text-xs font-bold uppercase tracking-[0.18em] text-[var(--brand)]">
          Вход
        </p>
        <h1 className="display mt-2 text-3xl font-semibold">Кабинет комплектования</h1>
        <p className="mt-2 text-sm text-[var(--muted)]">
          Почта (SMTP Яндекса) или авторизация через Яндекс ID.
        </p>

        {params.error && (
          <div className="mt-4 rounded-xl border border-[#f3c1c1] bg-[#fff5f5] px-3 py-2 text-sm text-[var(--danger)]">
            {params.error}
          </div>
        )}

        <form className="mt-6 space-y-4" action="/api/auth/login" method="post">
          <div className="field">
            <label htmlFor="email">Электронная почта</label>
            <input id="email" name="email" type="email" required placeholder="name@yandex.ru" />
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
            <div className="rounded-xl border border-dashed border-[var(--line)] px-3 py-2 text-sm text-[var(--muted)]">
              Яндекс OAuth пока в демо-режиме: задайте секреты{" "}
              <code>YANDEX_OAUTH_CLIENT_ID</code> и{" "}
              <code>YANDEX_OAUTH_CLIENT_SECRET</code>.
            </div>
          )}
          <Link className="btn btn-ghost w-full" href="/register">
            Регистрация слушателя
          </Link>
        </div>

        <div className="mt-6 rounded-xl bg-[var(--sky)]/60 p-3 text-sm">
          <div className="font-semibold">Демо-аккаунты (пароль demo1234)</div>
          <ul className="mt-2 space-y-1 text-[var(--muted)]">
            {DEMO_ACCOUNTS.map((a) => (
              <li key={a.email}>
                {a.full_name}: <code>{a.email}</code>
              </li>
            ))}
          </ul>
        </div>
      </div>
    </div>
  );
}
