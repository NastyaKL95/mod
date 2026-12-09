import { NextRequest, NextResponse } from "next/server";
import { createSession, newId } from "@/lib/auth";
import { ensureSeeded, sql } from "@/lib/db";
import { getAppBaseUrl } from "@/lib/mail";

export async function GET(request: NextRequest) {
  await ensureSeeded();
  const base = getAppBaseUrl(request.url);
  const code = request.nextUrl.searchParams.get("code");
  if (!code) {
    return NextResponse.redirect(
      `${base}/login?error=${encodeURIComponent("Нет кода авторизации Яндекса")}`,
    );
  }

  const clientId = process.env.YANDEX_OAUTH_CLIENT_ID?.trim();
  const clientSecret = process.env.YANDEX_OAUTH_CLIENT_SECRET?.trim();
  if (!clientId || !clientSecret) {
    return NextResponse.redirect(
      `${base}/login?error=${encodeURIComponent("Яндекс OAuth не настроен")}`,
    );
  }

  const tokenRes = await fetch("https://oauth.yandex.ru/token", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: new URLSearchParams({
      grant_type: "authorization_code",
      code,
      client_id: clientId,
      client_secret: clientSecret,
    }),
  });
  if (!tokenRes.ok) {
    return NextResponse.redirect(
      `${base}/login?error=${encodeURIComponent("Не удалось получить токен Яндекса")}`,
    );
  }
  const tokenJson = (await tokenRes.json()) as { access_token?: string };
  if (!tokenJson.access_token) {
    return NextResponse.redirect(
      `${base}/login?error=${encodeURIComponent("Пустой access_token Яндекса")}`,
    );
  }

  const infoRes = await fetch("https://login.yandex.ru/info?format=json", {
    headers: { Authorization: `OAuth ${tokenJson.access_token}` },
  });
  if (!infoRes.ok) {
    return NextResponse.redirect(
      `${base}/login?error=${encodeURIComponent("Не удалось получить профиль Яндекса")}`,
    );
  }
  const info = (await infoRes.json()) as {
    id: string;
    default_email?: string;
    emails?: string[];
    real_name?: string;
    first_name?: string;
    last_name?: string;
  };

  const email = (info.default_email || info.emails?.[0] || "").toLowerCase();
  const fullName =
    info.real_name ||
    [info.last_name, info.first_name].filter(Boolean).join(" ") ||
    email ||
    "Пользователь Яндекс";

  let users = await sql<{ id: string }>(
    `select id from users where yandex_id = $1 or ($2 <> '' and lower(email) = $2)`,
    [info.id, email],
  );
  let userId = users[0]?.id;
  if (!userId) {
    userId = newId("usr_");
    await sql(
      `insert into users (id, email, full_name, role, yandex_id, email_verified)
       values ($1, $2, $3, 'listener', $4, 1)`,
      [userId, email || `${info.id}@yandex.users`, fullName, info.id],
    );
  } else {
    await sql(
      `update users set yandex_id = $1, email_verified = 1 where id = $2`,
      [info.id, userId],
    );
  }

  await createSession(userId);
  return NextResponse.redirect(`${base}/cabinet`);
}
