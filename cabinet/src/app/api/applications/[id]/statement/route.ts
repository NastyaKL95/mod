import { NextRequest, NextResponse } from "next/server";
import { getCurrentUser } from "@/lib/auth";
import { ensureSeeded, sql } from "@/lib/db";

export async function POST(
  request: NextRequest,
  context: { params: Promise<{ id: string }> },
) {
  await ensureSeeded();
  const user = await getCurrentUser();
  const base = new URL(request.url).origin;
  if (!user) return NextResponse.redirect(`${base}/login`, 303);
  const { id } = await context.params;

  const apps = await sql<{ user_id: string }>(
    `select user_id from applications where id = $1`,
    [id],
  );
  const app = apps[0];
  if (!app || (user.role === "listener" && app.user_id !== user.id)) {
    return NextResponse.redirect(`${base}/cabinet`, 303);
  }

  const form = await request.formData();
  const data = {
    birthdate: String(form.get("birthdate") || ""),
    snils: String(form.get("snils") || ""),
    gender: String(form.get("gender") || "female"),
    citizenship: String(form.get("citizenship") || ""),
    edu_level: String(form.get("edu_level") || ""),
    edu_institution: String(form.get("edu_institution") || ""),
    diploma_lastname: String(form.get("diploma_lastname") || ""),
    diploma_series: String(form.get("diploma_series") || ""),
    diploma_number: String(form.get("diploma_number") || ""),
    qualification: String(form.get("qualification") || ""),
    diploma_date: String(form.get("diploma_date") || ""),
    workplace: String(form.get("workplace") || ""),
    position: String(form.get("position") || ""),
    experience_position: String(form.get("experience_position") || ""),
    pedagogical_experience: String(form.get("pedagogical_experience") || ""),
    subjects: String(form.get("subjects") || ""),
    degree_title: String(form.get("degree_title") || ""),
    phone: String(form.get("phone") || ""),
    confirmaccuracy: Boolean(form.get("confirmaccuracy")),
  };

  await sql(
    `update applications
     set statement_data = $1::jsonb,
         statement_verified = 0,
         statement_verified_by = null,
         statement_verified_at = null,
         updated_at = now()
     where id = $2`,
    [JSON.stringify(data), id],
  );

  return NextResponse.redirect(`${base}/cabinet/applications/${id}`, 303);
}
