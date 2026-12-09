import { NextRequest, NextResponse } from "next/server";
import { canManageCourses, getCurrentUser, newId } from "@/lib/auth";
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
  const teacherId = String(form.get("teacher_id") || "");
  if (teacherId) {
    await sql(
      `insert into course_teachers (id, course_id, teacher_id)
       values ($1, $2, $3)
       on conflict (course_id, teacher_id) do nothing`,
      [newId("ct_"), id, teacherId],
    );
  }
  return NextResponse.redirect(`${base}/cabinet/courses/${id}/listeners`, 303);
}
