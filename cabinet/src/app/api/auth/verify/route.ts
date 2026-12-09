import { NextRequest, NextResponse } from "next/server";
import { createSession, sha256 } from "@/lib/auth";
import { ensureSeeded, sql } from "@/lib/db";

export async function GET(request: NextRequest) {
  await ensureSeeded();
  const token = request.nextUrl.searchParams.get("token") || "";
  const rows = await sql<{ id: string; user_id: string }>(
    `select id, user_id from auth_tokens
     where token = $1 and purpose = 'verify' and used_at is null and expires_at > now()`,
    [sha256(token)],
  );
  const row = rows[0];
  if (!row) {
    return NextResponse.redirect(
      new URL(`/login?error=${encodeURIComponent("Ссылка подтверждения недействительна")}`, request.url),
    );
  }
  await sql(`update auth_tokens set used_at = now() where id = $1`, [row.id]);
  await sql(`update users set email_verified = 1 where id = $1`, [row.user_id]);
  await createSession(row.user_id);
  return NextResponse.redirect(new URL("/cabinet", request.url));
}
