import { NextRequest, NextResponse } from "next/server";
import { canPrintCertificates, getCurrentUser } from "@/lib/auth";
import { ensureSeeded, sql } from "@/lib/db";

export async function POST(
  request: NextRequest,
  context: { params: Promise<{ id: string }> },
) {
  await ensureSeeded();
  const user = await getCurrentUser();
  const base = new URL(request.url).origin;
  if (!user || !canPrintCertificates(user.role)) {
    return NextResponse.redirect(`${base}/login`, 303);
  }
  const { id } = await context.params;
  const form = await request.formData();
  const certificateNumber = String(form.get("certificate_number") || "").trim();
  await sql(
    `update applications
     set certificate_number = $1,
         printed_at = now(),
         printed_by = $2,
         status = case when status = 'enrolled' then 'completed' else status end,
         updated_at = now()
     where id = $3`,
    [certificateNumber, user.id, id],
  );
  return NextResponse.redirect(`${base}/cabinet/print`, 303);
}
