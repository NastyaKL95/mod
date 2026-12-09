import { NextRequest, NextResponse } from "next/server";
import { redirectTo } from "@/lib/http";
import { canManageCourses, getCurrentUser, newId } from "@/lib/auth";
import { ensureSeeded, sql } from "@/lib/db";

export async function POST(
  request: NextRequest,
  context: { params: Promise<{ id: string }> },
) {
  await ensureSeeded();
  const user = await getCurrentUser();
    if (!user || !canManageCourses(user.role)) {
    return redirectTo(request, `/login`);
  }
  const { id } = await context.params;
  const form = await request.formData();
  const groupId = String(form.get("group_id") || "").trim() || null;
  const teacherId = String(form.get("teacher_id") || "").trim() || null;

  await sql(
    `insert into schedule_items
     (id, course_id, group_id, topic, session_type, subgroup, session_date, hours, start_time, teacher_id)
     values ($1,$2,$3,$4,$5,'нет',$6,$7,$8,$9)`,
    [
      newId("sch_"),
      id,
      groupId,
      String(form.get("topic") || ""),
      String(form.get("session_type") || "лекция"),
      String(form.get("session_date") || ""),
      Number(form.get("hours") || 2),
      String(form.get("start_time") || "09:00"),
      teacherId,
    ],
  );
  return redirectTo(request, `/cabinet/courses/${id}/schedule`);
}
