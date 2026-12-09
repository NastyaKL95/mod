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
  await sql(
    `insert into course_groups (id, course_id, name, capacity) values ($1, $2, $3, $4)`,
    [
      newId("grp_"),
      id,
      String(form.get("name") || "Группа"),
      Number(form.get("capacity") || 25),
    ],
  );
  return redirectTo(request, `/cabinet/courses/${id}/groups`);
}
