import { NextRequest, NextResponse } from "next/server";
import { redirectTo } from "@/lib/http";
import { getCurrentUser, newId } from "@/lib/auth";
import { ensureSeeded, sql } from "@/lib/db";

export async function POST(request: NextRequest) {
  await ensureSeeded();
  const user = await getCurrentUser();
    if (!user || user.role !== "listener") {
    return redirectTo(request, `/login`);
  }
  const form = await request.formData();
  const courseId = String(form.get("course_id") || "");
  if (!courseId) {
    return redirectTo(request, `/cabinet/apply`);
  }

  const existing = await sql(
    `select id from applications where course_id = $1 and user_id = $2`,
    [courseId, user.id],
  );
  if (existing.length) {
    return redirectTo(request, `/cabinet`);
  }

  const id = newId("app_");
  await sql(
    `insert into applications (id, course_id, user_id, status)
     values ($1, $2, $3, 'pending')`,
    [id, courseId, user.id],
  );
  return redirectTo(request, `/cabinet/applications/${id}`);
}
