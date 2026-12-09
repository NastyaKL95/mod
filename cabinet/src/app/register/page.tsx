import Link from "next/link";
import { redirect } from "next/navigation";
import { getCurrentUser } from "@/lib/auth";

export const dynamic = "force-dynamic";

export default async function RegisterPage({
  searchParams,
}: {
  searchParams: Promise<{ error?: string; ok?: string }>;
}) {
  const user = await getCurrentUser();
  if (user) redirect("/cabinet");
  const params = await searchParams;

  return (
    <div className="auth-shell">
      <section className="auth-hero">
        <div className="relative z-10">
          <div className="mb-8 inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 text-lg font-bold">
            ИР
          </div>
          <p className="text-sm font-semibold uppercase tracking-[0.18em] text-blue-100">
            Регистрация слушателя
          </p>
          <h1 className="display mt-3 max-w-md text-4xl font-bold leading-tight">
            Создайте аккаунт для подачи заявки на курс
          </h1>
          <p className="mt-4 max-w-md text-blue-50/90">
            После регистрации заполните заявление и договор — руководитель
            курсов проверит документы.
          </p>
        </div>
        <div className="relative z-10 text-sm text-blue-100">
          Письмо подтверждения уходит через SMTP Яндекса.
        </div>
      </section>

      <section className="flex items-center bg-slate-50 px-4 py-10 md:px-10">
        <div className="panel rise mx-auto w-full max-w-md p-6 md:p-8">
          <h2 className="display text-3xl font-bold text-slate-900">
            Новый аккаунт
          </h2>

          {params.error && (
            <div className="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
              {params.error}
            </div>
          )}
          {params.ok && (
            <div className="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700">
              Аккаунт создан. В демо-режиме подтверждение уже активировано.
            </div>
          )}

          <form className="mt-6 space-y-4" action="/api/auth/register" method="post">
            <div className="field">
              <label htmlFor="full_name">ФИО</label>
              <input id="full_name" name="full_name" required />
            </div>
            <div className="field">
              <label htmlFor="email">Электронная почта</label>
              <input id="email" name="email" type="email" required />
            </div>
            <div className="field">
              <label htmlFor="phone">Телефон</label>
              <input id="phone" name="phone" placeholder="+7 (XXX) XXX-XX-XX" />
            </div>
            <div className="field">
              <label htmlFor="password">Пароль</label>
              <input
                id="password"
                name="password"
                type="password"
                minLength={8}
                required
              />
            </div>
            <button className="btn btn-primary w-full" type="submit">
              Зарегистрироваться
            </button>
          </form>

          <Link className="btn btn-ghost mt-4 w-full" href="/login">
            Уже есть аккаунт
          </Link>
        </div>
      </section>
    </div>
  );
}
