import { NextRequest } from "next/server";
import { createSession, verifyPassword } from "@/lib/auth";
import { ensureSeeded, sql } from "@/lib/db";
import { redirectTo } from "@/lib/http";

export async function POST(request: NextRequest) {
  await ensureSeeded();
  const form = await request.formData();
  const email = String(form.get("email") || "")
    .trim()
    .toLowerCase();
  const password = String(form.get("password") || "");

  const users = await sql<{ id: string; password_hash: string | null }>(
    `select id, password_hash from users where lower(email) = $1`,
    [email],
  );
  const user = users[0];
  if (!user?.password_hash || !verifyPassword(password, user.password_hash)) {
    return redirectTo(
      request,
      `/login?error=${encodeURIComponent("Неверный email или пароль")}`,
    );
  }

  await createSession(user.id);
  return redirectTo(request, "/cabinet");
}
