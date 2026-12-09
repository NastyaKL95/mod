import { NextRequest, NextResponse } from "next/server";
import { canManageCourses, getCurrentUser } from "@/lib/auth";
import { ensureSeeded, sql } from "@/lib/db";

export async function POST(
  request: NextRequest,
  context: { params: Promise<{ id: string }> },
) {
  await ensureSeeded();
  const user = await getCurrentUser();
  const base = new URL(request.url).origin;
  if (!user || !canManageCourses(user.role)) {
    return NextResponse.redirect(`${base}/login`, 303);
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
  return NextResponse.redirect(
    `${base}/cabinet/courses/${rows[0]?.course_id}/listeners`,
    303,
  );
}
