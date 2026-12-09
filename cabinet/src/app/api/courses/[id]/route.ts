import { NextRequest, NextResponse } from "next/server";
import { canManageCourses, getCurrentUser } from "@/lib/auth";
import { ensureSeeded, sql } from "@/lib/db";

function flag(form: FormData, name: string) {
  return form.get(name) ? 1 : 0;
}

function emptyToNull(value: FormDataEntryValue | null) {
  const v = String(value ?? "").trim();
  return v === "" ? null : v;
}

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
    `update courses set
      code = $1, program_id = $2, utp_title = $3, manager_id = $4, academic_year = $5,
      estimated_period = $6, start_date = $7, end_date = $8, offsite = $9, distance = $10,
      external_flag = $11, funding_type = $12, format = $13, listener_category = $14,
      groups_planned = $15, listeners_planned = $16, location = $17, hours = $18,
      enroll_order_number = $19, enroll_order_date = $20, end_order_number = $21,
      end_order_date = $22, expel_order_number = $23, expel_order_date = $24,
      status = $25, schedule_check = $26, applications_closed = $27, notes = $28
     where id = $29`,
    [
      String(form.get("code") || ""),
      String(form.get("program_id") || ""),
      String(form.get("utp_title") || ""),
      emptyToNull(form.get("manager_id")),
      String(form.get("academic_year") || ""),
      emptyToNull(form.get("estimated_period")),
      emptyToNull(form.get("start_date")),
      emptyToNull(form.get("end_date")),
      flag(form, "offsite"),
      flag(form, "distance"),
      flag(form, "external_flag"),
      String(form.get("funding_type") || ""),
      String(form.get("format") || ""),
      emptyToNull(form.get("listener_category")),
      Number(form.get("groups_planned") || 0),
      Number(form.get("listeners_planned") || 0),
      emptyToNull(form.get("location")),
      Number(form.get("hours") || 0),
      emptyToNull(form.get("enroll_order_number")),
      emptyToNull(form.get("enroll_order_date")),
      emptyToNull(form.get("end_order_number")),
      emptyToNull(form.get("end_order_date")),
      emptyToNull(form.get("expel_order_number")),
      emptyToNull(form.get("expel_order_date")),
      String(form.get("status") || "комплектование"),
      String(form.get("schedule_check") || "не проверено"),
      flag(form, "applications_closed"),
      emptyToNull(form.get("notes")),
      id,
    ],
  );

  return NextResponse.redirect(`${base}/cabinet/courses/${id}`, 303);
}
