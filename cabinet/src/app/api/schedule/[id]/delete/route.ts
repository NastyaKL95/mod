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
    `select course_id from schedule_items where id = $1`,
    [id],
  );
  await sql(`delete from schedule_items where id = $1`, [id]);
  const courseId = rows[0]?.course_id;
  return NextResponse.redirect(
    `${base}/cabinet/courses/${courseId || ""}/schedule`,
    303,
  );
}
