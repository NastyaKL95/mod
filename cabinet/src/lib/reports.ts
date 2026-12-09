import { Document, Packer, Paragraph, TextRun, HeadingLevel, AlignmentType, Table, TableRow, TableCell, WidthType, BorderStyle } from "docx";
import type { Application, Course, ScheduleItem } from "./types";
import { REPORTS } from "./types";

function p(text: string, opts: { bold?: boolean; center?: boolean; size?: number } = {}) {
  return new Paragraph({
    alignment: opts.center ? AlignmentType.CENTER : AlignmentType.LEFT,
    children: [
      new TextRun({
        text,
        bold: opts.bold,
        size: opts.size ?? 22,
        font: "Times New Roman",
      }),
    ],
  });
}

function cell(text: string, width = 2000) {
  return new TableCell({
    width: { size: width, type: WidthType.DXA },
    borders: {
      top: { style: BorderStyle.SINGLE, size: 1, color: "000000" },
      bottom: { style: BorderStyle.SINGLE, size: 1, color: "000000" },
      left: { style: BorderStyle.SINGLE, size: 1, color: "000000" },
      right: { style: BorderStyle.SINGLE, size: 1, color: "000000" },
    },
    children: [p(text, { size: 18 })],
  });
}

function orgHeader() {
  return [
    p("МИНИСТЕРСТВО ОБРАЗОВАНИЯ ЗАБАЙКАЛЬСКОГО КРАЯ", { center: true, bold: true, size: 20 }),
    p("Государственное учреждение дополнительного профессионального образования", {
      center: true,
      size: 20,
    }),
    p("«ИНСТИТУТ РАЗВИТИЯ ОБРАЗОВАНИЯ ЗАБАЙКАЛЬСКОГО КРАЯ»", {
      center: true,
      bold: true,
      size: 20,
    }),
    new Paragraph({ children: [] }),
  ];
}

function formatDate(value?: string | null) {
  if (!value) return "—";
  const d = new Date(value);
  if (Number.isNaN(d.getTime())) return value;
  return d.toLocaleDateString("ru-RU");
}

export function reportMeta(id: string) {
  return REPORTS.find((r) => r.id === id);
}

export async function buildReportDocx(options: {
  reportId: string;
  course: Course;
  applications: Application[];
  schedule: ScheduleItem[];
  department?: string;
}): Promise<Buffer> {
  const { reportId, course, applications, schedule } = options;
  const department = options.department || "Кафедра общего образования";
  const enrolled = applications.filter((a) =>
    ["accepted", "enrolled", "completed"].includes(a.status),
  );
  const children: Paragraph[] = [...orgHeader()];

  if (reportId === "vedomost_udst" || reportId === "vedomost_diplom") {
    children.push(p(department, { center: true }));
    children.push(
      p(
        reportId === "vedomost_udst"
          ? "Ведомость выдачи удостоверений"
          : "Ведомость выдачи дипломов",
        { center: true, bold: true, size: 28 },
      ),
    );
    children.push(
      p(
        `по программе: ${course.program_title || course.utp_title}`,
        { center: true },
      ),
    );
    children.push(
      p(
        `курс ${course.code}, сроки: ${formatDate(course.start_date)} — ${formatDate(course.end_date)}`,
        { center: true },
      ),
    );
    children.push(new Paragraph({ children: [] }));

    const rows = [
      new TableRow({
        children: [
          cell("№", 600),
          cell("ФИО", 3500),
          cell(reportId === "vedomost_udst" ? "№ удостоверения" : "№ диплома", 2500),
          cell("Дата выдачи", 1800),
          cell("Подпись", 1600),
        ],
      }),
      ...enrolled.map(
        (a, i) =>
          new TableRow({
            children: [
              cell(String(i + 1), 600),
              cell(a.full_name || "—", 3500),
              cell(
                reportId === "vedomost_udst"
                  ? a.certificate_number || "—"
                  : a.diploma_number || "—",
                2500,
              ),
              cell(formatDate(a.printed_at || course.end_date), 1800),
              cell("", 1600),
            ],
          }),
      ),
    ];
    const table = new Table({
      width: { size: 10000, type: WidthType.DXA },
      rows,
    });
    return Packer.toBuffer(
      new Document({
        sections: [{ children: [...children, table as unknown as Paragraph] }],
      }),
    );
  }

  if (reportId === "rasp") {
    children.push(p("РАСПИСАНИЕ", { center: true, bold: true, size: 28 }));
    children.push(p(`Курс ${course.code}: ${course.program_title || course.utp_title}`, { center: true }));
    children.push(new Paragraph({ children: [] }));
    const rows = [
      new TableRow({
        children: [
          cell("Дата", 1600),
          cell("Время", 1200),
          cell("Тема", 4200),
          cell("Вид", 1800),
          cell("Часы", 800),
        ],
      }),
      ...schedule.map(
        (s) =>
          new TableRow({
            children: [
              cell(formatDate(s.session_date), 1600),
              cell(s.start_time, 1200),
              cell(s.topic, 4200),
              cell(s.session_type, 1800),
              cell(String(s.hours), 800),
            ],
          }),
      ),
    ];
    const table = new Table({
      width: { size: 10000, type: WidthType.DXA },
      rows,
    });
    return Packer.toBuffer(
      new Document({
        sections: [{ children: [...children, table as unknown as Paragraph] }],
      }),
    );
  }

  if (reportId.startsWith("ek_")) {
    const titles: Record<string, string> = {
      ek_enroll: "ПРИКАЗ о зачислении",
      ek_expelled: "ПРИКАЗ об отчислении",
      ek_ending: "ПРИКАЗ об окончании (повышение квалификации)",
      ek_ending_pp: "ПРИКАЗ об окончании (профессиональная переподготовка)",
      ek_titul: "Журнал учета работы курсов — титульный лист",
      ek_load: "Аудиторная нагрузка",
    };
    children.push(p(titles[reportId] || "ПРИКАЗ", { center: true, bold: true, size: 28 }));
    children.push(new Paragraph({ children: [] }));
    children.push(
      p(
        `По образовательной программе «${course.program_title || course.utp_title}»`,
      ),
    );
    children.push(p(`Код курса: ${course.code}`));
    children.push(
      p(
        `Сроки проведения: ${formatDate(course.start_date)} — ${formatDate(course.end_date)}`,
      ),
    );
    children.push(p(`Руководитель курсов: ${course.manager_name || "—"}`));
    if (reportId === "ek_enroll") {
      children.push(p(`Номер приказа: ${course.enroll_order_number || "—"}`));
      children.push(p(`Дата приказа: ${formatDate(course.enroll_order_date)}`));
    }
    if (reportId === "ek_ending" || reportId === "ek_ending_pp") {
      children.push(p(`Номер приказа: ${course.end_order_number || "—"}`));
      children.push(p(`Дата приказа: ${formatDate(course.end_order_date)}`));
    }
    if (reportId === "ek_expelled") {
      children.push(p(`Номер приказа: ${course.expel_order_number || "—"}`));
      children.push(p(`Дата приказа: ${formatDate(course.expel_order_date)}`));
    }
    children.push(new Paragraph({ children: [] }));
    children.push(p("Список слушателей:", { bold: true }));
    enrolled.forEach((a, i) => {
      children.push(p(`${i + 1}. ${a.full_name || "—"}`));
    });
    if (reportId === "ek_load") {
      const total = schedule.reduce((sum, s) => sum + Number(s.hours), 0);
      const byType = schedule.reduce<Record<string, number>>((acc, s) => {
        acc[s.session_type] = (acc[s.session_type] || 0) + Number(s.hours);
        return acc;
      }, {});
      children.push(new Paragraph({ children: [] }));
      children.push(p(`Итого часов: ${total}`, { bold: true }));
      Object.entries(byType).forEach(([type, hours]) => {
        children.push(p(`${type}: ${hours} ч.`));
      });
    }
    if (reportId === "ek_titul") {
      children.push(new Paragraph({ children: [] }));
      children.push(p(department, { center: true }));
      children.push(p(`УТП: ${course.utp_title}`, { center: true }));
      children.push(p(`Объем программы: ${course.hours} ч.`, { center: true }));
      children.push(p(`Место проведения: ${course.location || "—"}`, { center: true }));
    }
    return Packer.toBuffer(new Document({ sections: [{ children }] }));
  }

  if (reportId === "etp") {
    children.push(p("УЧЕБНО-ТЕМАТИЧЕСКИЙ ПЛАН", { center: true, bold: true, size: 28 }));
    children.push(p(course.utp_title, { center: true, bold: true }));
    children.push(p(`Программа: ${course.program_title || "—"}`, { center: true }));
    children.push(new Paragraph({ children: [] }));
    const rows = [
      new TableRow({
        children: [
          cell("№", 600),
          cell("Тема", 5000),
          cell("Вид занятия", 2200),
          cell("Часы", 1000),
        ],
      }),
      ...schedule.map(
        (s, i) =>
          new TableRow({
            children: [
              cell(String(i + 1), 600),
              cell(s.topic, 5000),
              cell(s.session_type, 2200),
              cell(String(s.hours), 1000),
            ],
          }),
      ),
    ];
    const table = new Table({
      width: { size: 10000, type: WidthType.DXA },
      rows,
    });
    return Packer.toBuffer(
      new Document({
        sections: [{ children: [...children, table as unknown as Paragraph] }],
      }),
    );
  }

  children.push(
    new Paragraph({
      heading: HeadingLevel.HEADING_1,
      children: [new TextRun({ text: "Отчет", bold: true })],
    }),
  );
  children.push(p(`Курс ${course.code}`));
  return Packer.toBuffer(new Document({ sections: [{ children }] }));
}
