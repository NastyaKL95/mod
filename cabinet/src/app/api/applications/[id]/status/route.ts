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
  const form = await request.formData();
  const status = String(form.get("status") || "pending");
  const groupId = String(form.get("group_id") || "").trim() || null;

  const rows = await sql<{ course_id: string }>(
    `select course_id from applications where id = $1`,
    [id],
  );
  await sql(
    `update applications set status = $1, group_id = $2, updated_at = now() where id = $3`,
    [status, groupId, id],
  );
  return NextResponse.redirect(
    `${base}/cabinet/courses/${rows[0]?.course_id}/listeners`,
    303,
  );
}
