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
    <div className="mx-auto flex min-h-screen max-w-lg items-center px-4 py-10">
      <div className="panel rise w-full p-6 md:p-8">
        <p className="text-xs font-bold uppercase tracking-[0.18em] text-[var(--brand)]">
          Регистрация
        </p>
        <h1 className="display mt-2 text-3xl font-semibold">Аккаунт слушателя</h1>
        <p className="mt-2 text-sm text-[var(--muted)]">
          Письмо с подтверждением уходит через SMTP Яндекса (или в лог в демо-режиме).
        </p>

        {params.error && (
          <div className="mt-4 rounded-xl border border-[#f3c1c1] bg-[#fff5f5] px-3 py-2 text-sm text-[var(--danger)]">
            {params.error}
          </div>
        )}
        {params.ok && (
          <div className="mt-4 rounded-xl border border-[#b7e4c7] bg-[#e8f8ef] px-3 py-2 text-sm text-[var(--ok)]">
            Аккаунт создан. Проверьте почту или войдите — в демо-режиме подтверждение
            уже активировано для удобства проверки.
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
            <input id="password" name="password" type="password" minLength={8} required />
          </div>
          <button className="btn btn-primary w-full" type="submit">
            Зарегистрироваться
          </button>
        </form>

        <Link className="btn btn-ghost mt-4 w-full" href="/login">
          Уже есть аккаунт
        </Link>
      </div>
    </div>
  );
}
