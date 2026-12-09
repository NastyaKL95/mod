import { NextRequest, NextResponse } from "next/server";
import { createSession, verifyPassword } from "@/lib/auth";
import { ensureSeeded, sql } from "@/lib/db";

export async function POST(request: NextRequest) {
  await ensureSeeded();
  const form = await request.formData();
  const email = String(form.get("email") || "")
    .trim()
    .toLowerCase();
  const password = String(form.get("password") || "");
  const base = new URL(request.url).origin;

  const users = await sql<{ id: string; password_hash: string | null }>(
    `select id, password_hash from users where lower(email) = $1`,
    [email],
  );
  const user = users[0];
  if (!user?.password_hash || !verifyPassword(password, user.password_hash)) {
    return NextResponse.redirect(
      `${base}/login?error=${encodeURIComponent("Неверный email или пароль")}`,
      303,
    );
  }

  await createSession(user.id);
  return NextResponse.redirect(`${base}/cabinet`, 303);
}
