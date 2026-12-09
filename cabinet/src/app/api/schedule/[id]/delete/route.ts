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
    `select course_id from schedule_items where id = $1`,
    [id],
  );
  await sql(`delete from schedule_items where id = $1`, [id]);
  const courseId = rows[0]?.course_id;
  return redirectTo(request, `/cabinet/courses/${courseId || ""}/schedule`);
}
