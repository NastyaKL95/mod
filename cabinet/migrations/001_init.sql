create table if not exists users (
  id text primary key,
  email text not null unique,
  password_hash text,
  full_name text not null,
  role text not null check (role in ('listener', 'manager', 'printer', 'teacher', 'admin')),
  phone text,
  yandex_id text unique,
  email_verified integer not null default 0,
  created_at timestamptz not null default now()
);

create table if not exists auth_tokens (
  id text primary key,
  user_id text not null references users(id) on delete cascade,
  token text not null unique,
  purpose text not null,
  expires_at timestamptz not null,
  used_at timestamptz
);

create table if not exists sessions (
  id text primary key,
  user_id text not null references users(id) on delete cascade,
  token text not null unique,
  expires_at timestamptz not null,
  created_at timestamptz not null default now()
);

create table if not exists programs (
  id text primary key,
  code text not null,
  title text not null,
  kind text not null default 'ПК',
  hours integer not null default 0,
  department text not null default 'Кафедра общего образования',
  active integer not null default 1
);

create table if not exists courses (
  id text primary key,
  code text not null unique,
  program_id text not null references programs(id),
  utp_title text not null,
  manager_id text references users(id),
  academic_year text not null,
  estimated_period text,
  start_date date,
  end_date date,
  offsite integer not null default 0,
  distance integer not null default 0,
  external_flag integer not null default 0,
  funding_type text not null default 'госзадание',
  format text not null default 'очная с применением ДО',
  listener_category text,
  groups_planned integer not null default 0,
  listeners_planned integer not null default 0,
  location text,
  hours integer not null default 0,
  enroll_order_number text,
  enroll_order_date date,
  end_order_number text,
  end_order_date date,
  expel_order_number text,
  expel_order_date date,
  status text not null default 'комплектование'
    check (status in ('планирование', 'комплектование', 'текущий', 'отменен', 'завершен')),
  schedule_check text not null default 'не проверено',
  applications_closed integer not null default 0,
  notes text,
  created_at timestamptz not null default now()
);

create table if not exists course_groups (
  id text primary key,
  course_id text not null references courses(id) on delete cascade,
  name text not null,
  capacity integer not null default 25
);

create table if not exists course_teachers (
  id text primary key,
  course_id text not null references courses(id) on delete cascade,
  teacher_id text not null references users(id) on delete cascade,
  unique (course_id, teacher_id)
);

create table if not exists applications (
  id text primary key,
  course_id text not null references courses(id) on delete cascade,
  user_id text not null references users(id) on delete cascade,
  group_id text references course_groups(id),
  status text not null default 'pending'
    check (status in ('pending', 'accepted', 'rejected', 'enrolled', 'expelled', 'completed')),
  statement_data jsonb,
  contract_accepted integer not null default 0,
  contract_data jsonb,
  statement_verified integer not null default 0,
  statement_verified_by text references users(id),
  statement_verified_at timestamptz,
  certificate_number text,
  diploma_number text,
  printed_at timestamptz,
  printed_by text references users(id),
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  unique (course_id, user_id)
);

create table if not exists schedule_items (
  id text primary key,
  course_id text not null references courses(id) on delete cascade,
  group_id text references course_groups(id),
  topic text not null,
  session_type text not null,
  subgroup text not null default 'нет',
  session_date date not null,
  hours numeric(5,1) not null default 2,
  start_time text not null,
  teacher_id text references users(id)
);

create index if not exists idx_courses_status on courses(status);
create index if not exists idx_applications_course on applications(course_id);
create index if not exists idx_schedule_course on schedule_items(course_id);
