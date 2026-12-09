import { NextRequest } from "next/server";
import { createSession, hashPassword, newId, newToken, sha256 } from "@/lib/auth";
import { ensureSeeded, sql } from "@/lib/db";
import { redirectTo, requestOrigin } from "@/lib/http";
import { sendMail } from "@/lib/mail";

export async function POST(request: NextRequest) {
  await ensureSeeded();
  const form = await request.formData();
  const email = String(form.get("email") || "")
    .trim()
    .toLowerCase();
  const fullName = String(form.get("full_name") || "").trim();
  const phone = String(form.get("phone") || "").trim();
  const password = String(form.get("password") || "");
  const origin = requestOrigin(request);

  if (!email || !fullName || password.length < 8) {
    return redirectTo(
      request,
      `/register?error=${encodeURIComponent("Заполните ФИО, почту и пароль (от 8 символов)")}`,
    );
  }

  const existing = await sql(`select id from users where lower(email) = $1`, [email]);
  if (existing.length) {
    return redirectTo(
      request,
      `/register?error=${encodeURIComponent("Такой email уже зарегистрирован")}`,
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
    text: `Здравствуйте, ${fullName}!\n\nПодтвердите почту: ${origin}/api/auth/verify?token=${token}\n`,
    html: `<p>Здравствуйте, ${fullName}!</p><p><a href="${origin}/api/auth/verify?token=${token}">Подтвердить почту</a></p>`,
  });

  await createSession(id);
  return redirectTo(request, "/register?ok=1");
}
