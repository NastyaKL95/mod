import { NextRequest, NextResponse } from "next/server";
import { canManageCourses, getCurrentUser } from "@/lib/auth";
import {
  getCourse,
  listApplications,
  listSchedule,
} from "@/lib/courses";
import { ensureSeeded } from "@/lib/db";
import { redirectTo } from "@/lib/http";
import { buildReportDocx, reportMeta } from "@/lib/reports";

export async function GET(
  request: NextRequest,
  context: { params: Promise<{ id: string; reportId: string }> },
) {
  await ensureSeeded();
  const user = await getCurrentUser();
  if (!user || !canManageCourses(user.role)) {
    return redirectTo(request, "/login");
  }
  const { id, reportId } = await context.params;
  const meta = reportMeta(reportId);
  if (!meta) {
    return new NextResponse("Отчет не найден", { status: 404 });
  }
  const course = await getCourse(id);
  if (!course) {
    return new NextResponse("Курс не найден", { status: 404 });
  }
  const applications = await listApplications(id);
  const schedule = await listSchedule(id);
  const buffer = await buildReportDocx({
    reportId,
    course,
    applications,
    schedule,
  });

  return new NextResponse(new Uint8Array(buffer), {
    headers: {
      "Content-Type":
        "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
      "Content-Disposition": `attachment; filename="${meta.id}-${course.code}.docx"`,
    },
  });
}
