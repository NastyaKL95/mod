export type Role = "listener" | "manager" | "printer" | "teacher" | "admin";

export type CourseStatus =
  | "планирование"
  | "комплектование"
  | "текущий"
  | "отменен"
  | "завершен";

export type ApplicationStatus =
  | "pending"
  | "accepted"
  | "rejected"
  | "enrolled"
  | "expelled"
  | "completed";

export interface User {
  id: string;
  email: string;
  full_name: string;
  role: Role;
  phone?: string | null;
  yandex_id?: string | null;
  email_verified: number;
}

export interface Program {
  id: string;
  code: string;
  title: string;
  kind: string;
  hours: number;
  department: string;
  active: number;
}

export interface Course {
  id: string;
  code: string;
  program_id: string;
  program_title?: string;
  utp_title: string;
  manager_id?: string | null;
  manager_name?: string | null;
  academic_year: string;
  estimated_period?: string | null;
  start_date?: string | null;
  end_date?: string | null;
  offsite: number;
  distance: number;
  external_flag: number;
  funding_type: string;
  format: string;
  listener_category?: string | null;
  groups_planned: number;
  listeners_planned: number;
  location?: string | null;
  hours: number;
  enroll_order_number?: string | null;
  enroll_order_date?: string | null;
  end_order_number?: string | null;
  end_order_date?: string | null;
  expel_order_number?: string | null;
  expel_order_date?: string | null;
  status: CourseStatus;
  schedule_check: string;
  applications_closed: number;
  notes?: string | null;
}

export interface CourseGroup {
  id: string;
  course_id: string;
  name: string;
  capacity: number;
}

export interface Application {
  id: string;
  course_id: string;
  user_id: string;
  group_id?: string | null;
  status: ApplicationStatus;
  statement_data?: StatementData | null;
  contract_accepted: number;
  contract_data?: Record<string, unknown> | null;
  statement_verified: number;
  certificate_number?: string | null;
  diploma_number?: string | null;
  printed_at?: string | null;
  full_name?: string;
  email?: string;
  group_name?: string | null;
  course_code?: string;
  course_title?: string;
}

export interface ScheduleItem {
  id: string;
  course_id: string;
  group_id?: string | null;
  topic: string;
  session_type: string;
  subgroup: string;
  session_date: string;
  hours: number;
  start_time: string;
  teacher_id?: string | null;
  teacher_name?: string | null;
  group_name?: string | null;
}

export interface StatementData {
  birthdate?: string;
  snils?: string;
  gender?: "female" | "male";
  citizenship?: string;
  edu_level?: string;
  edu_institution?: string;
  diploma_lastname?: string;
  diploma_series?: string;
  diploma_number?: string;
  qualification?: string;
  diploma_date?: string;
  workplace?: string;
  position?: string;
  experience_position?: string;
  pedagogical_experience?: string;
  subjects?: string;
  degree_title?: string;
  phone?: string;
  confirmaccuracy?: boolean;
}

export const ROLE_LABELS: Record<Role, string> = {
  listener: "Слушатель",
  manager: "Руководитель курсов",
  printer: "Сотрудник печати",
  teacher: "Преподаватель",
  admin: "Администратор",
};

export const APP_STATUS_LABELS: Record<ApplicationStatus, string> = {
  pending: "На рассмотрении",
  accepted: "Подтверждена",
  rejected: "Отклонена",
  enrolled: "Зачислен",
  expelled: "Отчислен",
  completed: "Завершил",
};

export const REPORTS = [
  {
    id: "vedomost_udst",
    title: "Ведомость выдачи удостоверений",
    file: "vedomost_udst.docx",
  },
  {
    id: "vedomost_diplom",
    title: "Ведомость выдачи дипломов",
    file: "vedomost_diplom.docx",
  },
  { id: "rasp", title: "Расписание", file: "rasp.docx" },
  { id: "ek_enroll", title: "Приказ о зачислении", file: "ek_enroll.docx" },
  { id: "ek_expelled", title: "Приказ об отчислении", file: "ek_expelled.docx" },
  {
    id: "ek_ending",
    title: "Приказ об окончании (повышение квалификации)",
    file: "ek_ending.docx",
  },
  {
    id: "ek_ending_pp",
    title: "Приказ об окончании (профессиональная переподготовка)",
    file: "ek_ending_pp.docx",
  },
  {
    id: "ek_titul",
    title: "Журнал учета работы курсов (титульный лист)",
    file: "ek_titul.docx",
  },
  { id: "etp", title: "УТП", file: "etp.docx" },
  { id: "ek_load", title: "Аудиторная нагрузка", file: "ek_load.docx" },
] as const;
