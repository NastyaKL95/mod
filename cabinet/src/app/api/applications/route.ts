import { NextRequest, NextResponse } from "next/server";
import { getCurrentUser, newId } from "@/lib/auth";
import { ensureSeeded, sql } from "@/lib/db";

export async function POST(request: NextRequest) {
  await ensureSeeded();
  const user = await getCurrentUser();
  const base = new URL(request.url).origin;
  if (!user || user.role !== "listener") {
    return NextResponse.redirect(`${base}/login`, 303);
  }
  const form = await request.formData();
  const courseId = String(form.get("course_id") || "");
  if (!courseId) {
    return NextResponse.redirect(`${base}/cabinet/apply`, 303);
  }

  const existing = await sql(
    `select id from applications where course_id = $1 and user_id = $2`,
    [courseId, user.id],
  );
  if (existing.length) {
    return NextResponse.redirect(`${base}/cabinet`, 303);
  }

  const id = newId("app_");
  await sql(
    `insert into applications (id, course_id, user_id, status)
     values ($1, $2, $3, 'pending')`,
    [id, courseId, user.id],
  );
  return NextResponse.redirect(`${base}/cabinet/applications/${id}`, 303);
}
