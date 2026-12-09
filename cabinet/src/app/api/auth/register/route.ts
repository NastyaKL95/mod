import { NextRequest, NextResponse } from "next/server";
import { createSession, hashPassword, newId, newToken, sha256 } from "@/lib/auth";
import { ensureSeeded, sql } from "@/lib/db";
import { getAppBaseUrl, sendMail } from "@/lib/mail";

export async function POST(request: NextRequest) {
  await ensureSeeded();
  const form = await request.formData();
  const email = String(form.get("email") || "")
    .trim()
    .toLowerCase();
  const fullName = String(form.get("full_name") || "").trim();
  const phone = String(form.get("phone") || "").trim();
  const password = String(form.get("password") || "");
  const base = getAppBaseUrl(request.url);

  if (!email || !fullName || password.length < 8) {
    return NextResponse.redirect(
      `${base}/register?error=${encodeURIComponent("Заполните ФИО, почту и пароль (от 8 символов)")}`,
      303,
    );
  }

  const existing = await sql(`select id from users where lower(email) = $1`, [email]);
  if (existing.length) {
    return NextResponse.redirect(
      `${base}/register?error=${encodeURIComponent("Такой email уже зарегистрирован")}`,
      303,
    );
  }

  const id = newId("usr_");
  const demoMail = !process.env.YANDEX_SMTP_USER?.trim();
  await sql(
    `insert into users (id, email, password_hash, full_name, role, phone, email_verified)
     values ($1, $2, $3, $4, 'listener', $5, $6)`,
    [id, email, hashPassword(password), fullName, phone || null, demoMail ? 1 : 0],
  );

  const token = newToken();
  const expiresAt = new Date(Date.now() + 2 * 24 * 60 * 60 * 1000).toISOString();
  await sql(
    `insert into auth_tokens (id, user_id, token, purpose, expires_at)
     values ($1, $2, $3, 'verify', $4)`,
    [newId("tok_"), id, sha256(token), expiresAt],
  );

  await sendMail({
    to: email,
    subject: "Подтверждение регистрации — Кабинет комплектования",
    text: `Здравствуйте, ${fullName}!\n\nПодтвердите почту: ${base}/api/auth/verify?token=${token}\n`,
    html: `<p>Здравствуйте, ${fullName}!</p><p><a href="${base}/api/auth/verify?token=${token}">Подтвердить почту</a></p>`,
  });

  await createSession(id);
  return NextResponse.redirect(`${base}/register?ok=1`, 303);
}
