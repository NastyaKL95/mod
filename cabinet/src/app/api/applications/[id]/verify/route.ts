import { NextRequest } from "next/server";
import { canManageCourses, getCurrentUser } from "@/lib/auth";
import { ensureSeeded, sql } from "@/lib/db";
import { redirectTo } from "@/lib/http";

export async function POST(
  request: NextRequest,
  context: { params: Promise<{ id: string }> },
) {
  await ensureSeeded();
  const user = await getCurrentUser();
  if (!user || !canManageCourses(user.role)) {
    return redirectTo(request, "/login");
  }
  const { id } = await context.params;
  const rows = await sql<{ course_id: string }>(
    `select course_id from applications where id = $1`,
    [id],
  );
  await sql(
    `update applications
     set statement_verified = 1,
         statement_verified_by = $1,
         statement_verified_at = now(),
         status = case when status = 'pending' then 'accepted' else status end,
         updated_at = now()
     where id = $2`,
    [user.id, id],
  );
  return redirectTo(request, `/cabinet/courses/${rows[0]?.course_id}/listeners`);
}
