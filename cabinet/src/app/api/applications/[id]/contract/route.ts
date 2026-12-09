import { NextRequest, NextResponse } from "next/server";
import { redirectTo } from "@/lib/http";
import { getCurrentUser } from "@/lib/auth";
import { ensureSeeded, sql } from "@/lib/db";

export async function POST(
  request: NextRequest,
  context: { params: Promise<{ id: string }> },
) {
  await ensureSeeded();
  const user = await getCurrentUser();
    if (!user) return redirectTo(request, `/login`);
  const { id } = await context.params;

  const apps = await sql<{ user_id: string }>(
    `select user_id from applications where id = $1`,
    [id],
  );
  const app = apps[0];
  if (!app || (user.role === "listener" && app.user_id !== user.id)) {
    return redirectTo(request, `/cabinet`);
  }

  const form = await request.formData();
  const accepted = form.get("accepted") ? 1 : 0;
  await sql(
    `update applications
     set contract_accepted = $1,
         contract_data = $2::jsonb,
         updated_at = now()
     where id = $3`,
    [
      accepted,
      JSON.stringify({ accepted: !!accepted, accepted_at: new Date().toISOString() }),
      id,
    ],
  );

  return redirectTo(request, `/cabinet/applications/${id}`);
}
