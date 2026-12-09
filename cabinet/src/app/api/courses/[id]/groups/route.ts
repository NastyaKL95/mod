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
  await sql(
    `insert into course_groups (id, course_id, name, capacity) values ($1, $2, $3, $4)`,
    [
      newId("grp_"),
      id,
      String(form.get("name") || "Группа"),
      Number(form.get("capacity") || 25),
    ],
  );
  return NextResponse.redirect(`${base}/cabinet/courses/${id}/groups`, 303);
}
