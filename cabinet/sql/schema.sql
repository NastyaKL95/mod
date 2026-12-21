CREATE DATABASE IF NOT EXISTS iro_cabinet CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE iro_cabinet;

CREATE TABLE IF NOT EXISTS users (
  id VARCHAR(40) PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NULL,
  full_name VARCHAR(255) NOT NULL,
  role ENUM('listener','manager','printer','teacher','supervisor','admin') NOT NULL DEFAULT 'listener',
  phone VARCHAR(64) NULL,
  yandex_id VARCHAR(64) NULL UNIQUE,
  email_verified TINYINT NOT NULL DEFAULT 0,
  notify_email TINYINT NOT NULL DEFAULT 1,
  district VARCHAR(255) NULL,
  moodle_user_id INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_roles (
  user_id VARCHAR(40) NOT NULL,
  role ENUM('admin','supervisor','printer') NOT NULL,
  PRIMARY KEY (user_id, role),
  CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS dict_items (
  id VARCHAR(40) PRIMARY KEY,
  dict VARCHAR(32) NOT NULL,
  value VARCHAR(255) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  active TINYINT NOT NULL DEFAULT 1,
  UNIQUE KEY uq_dict_value (dict, value)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS edu_orgs (
  id VARCHAR(40) PRIMARY KEY,
  ext_id INT NULL,
  name VARCHAR(500) NOT NULL,
  district VARCHAR(255) NOT NULL DEFAULT '',
  sg_province VARCHAR(255) NOT NULL DEFAULT '',
  city VARCHAR(255) NOT NULL DEFAULT '',
  org_type VARCHAR(64) NOT NULL DEFAULT '',
  source VARCHAR(16) NOT NULL DEFAULT 'manual',
  active TINYINT NOT NULL DEFAULT 1,
  updated_at DATETIME NULL,
  inn VARCHAR(12) NOT NULL DEFAULT '',
  ogrn VARCHAR(15) NOT NULL DEFAULT '',
  kpp VARCHAR(9) NOT NULL DEFAULT '',
  full_name VARCHAR(1000) NOT NULL DEFAULT '',
  sg_status VARCHAR(40) NOT NULL DEFAULT '',
  old_names TEXT NULL,
  seen_at DATETIME NULL,
  missing_since DATE NULL,
  details_at DATETIME NULL,
  address VARCHAR(500) NOT NULL DEFAULT '',
  UNIQUE KEY uq_edu_orgs_ext (ext_id),
  KEY idx_edu_orgs_inn (inn),
  KEY idx_edu_orgs_district (district),
  KEY idx_edu_orgs_name (name(100))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS org_reps (
  user_id VARCHAR(40) NOT NULL,
  org_id VARCHAR(40) NOT NULL,
  position VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  created_by VARCHAR(40) NULL,
  PRIMARY KEY (user_id, org_id),
  KEY idx_org_reps_org (org_id),
  CONSTRAINT fk_org_reps_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_org_reps_org FOREIGN KEY (org_id) REFERENCES edu_orgs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS org_access_requests (
  id VARCHAR(40) PRIMARY KEY,
  org_id VARCHAR(40) NOT NULL,
  full_name VARCHAR(255) NOT NULL,
  position VARCHAR(255) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(32) NULL,
  district VARCHAR(255) NOT NULL DEFAULT '',
  comment VARCHAR(1000) NULL,
  password_hash VARCHAR(255) NULL,
  existing_user_id VARCHAR(40) NULL,
  email_token VARCHAR(64) NOT NULL,
  email_verified_at DATETIME NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'pending',
  decision_note VARCHAR(1000) NULL,
  created_at DATETIME NOT NULL,
  ip VARCHAR(45) NULL,
  decided_at DATETIME NULL,
  decided_by VARCHAR(40) NULL,
  user_id VARCHAR(40) NULL,
  KEY idx_oar_status (status),
  KEY idx_oar_email (email),
  UNIQUE KEY uq_oar_token (email_token),
  CONSTRAINT fk_oar_org FOREIGN KEY (org_id) REFERENCES edu_orgs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS state_task_plan (
  year SMALLINT NOT NULL,
  quarter TINYINT NOT NULL,
  kind VARCHAR(8) NOT NULL,
  listeners INT NOT NULL DEFAULT 0,
  person_hours INT NOT NULL DEFAULT 0,
  updated_at DATETIME NULL,
  updated_by VARCHAR(40) NULL,
  PRIMARY KEY (year, quarter, kind)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rector_deputies (
  id VARCHAR(40) PRIMARY KEY,
  full_name VARCHAR(255) NOT NULL,
  position VARCHAR(255) NULL,
  date_from DATE NOT NULL,
  date_to DATE NOT NULL,
  reason VARCHAR(255) NULL,
  order_number VARCHAR(64) NULL,
  order_date DATE NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_deputy_dates (date_from, date_to)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS programs (
  id VARCHAR(40) PRIMARY KEY,
  code VARCHAR(64) NOT NULL,
  title VARCHAR(255) NOT NULL,
  kind VARCHAR(32) NOT NULL DEFAULT 'ПК',
  hours INT NOT NULL DEFAULT 0,
  department VARCHAR(255) NOT NULL DEFAULT 'Кафедра общего образования',
  short_title VARCHAR(255) NULL,
  description TEXT NULL,
  annotation TEXT NULL,
  qualification VARCHAR(255) NULL,
  active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS program_topics (
  id VARCHAR(40) PRIMARY KEY,
  program_id VARCHAR(40) NOT NULL,
  title VARCHAR(500) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_topics_program FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS utps (
  id VARCHAR(40) PRIMARY KEY,
  program_id VARCHAR(40) NOT NULL,
  title VARCHAR(500) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_utps_program FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS utp_modules (
  id VARCHAR(40) PRIMARY KEY,
  utp_id VARCHAR(40) NOT NULL,
  title VARCHAR(500) NOT NULL,
  control_form VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_modules_utp FOREIGN KEY (utp_id) REFERENCES utps(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS utp_items (
  id VARCHAR(40) PRIMARY KEY,
  module_id VARCHAR(40) NOT NULL,
  topic_id VARCHAR(40) NOT NULL,
  lecture DECIMAL(5,1) NOT NULL DEFAULT 0,
  practice DECIMAL(5,1) NOT NULL DEFAULT 0,
  self_work DECIMAL(5,1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_items_module FOREIGN KEY (module_id) REFERENCES utp_modules(id) ON DELETE CASCADE,
  CONSTRAINT fk_items_topic FOREIGN KEY (topic_id) REFERENCES program_topics(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS courses (
  id VARCHAR(40) PRIMARY KEY,
  code VARCHAR(64) NOT NULL UNIQUE,
  program_id VARCHAR(40) NOT NULL,
  utp_title VARCHAR(500) NOT NULL DEFAULT '',
  utp_id VARCHAR(40) NULL,
  manager_id VARCHAR(40) NULL,
  academic_year VARCHAR(16) NOT NULL,
  estimated_period VARCHAR(64) NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  offsite TINYINT NOT NULL DEFAULT 0,
  distance TINYINT NOT NULL DEFAULT 0,
  external_flag TINYINT NOT NULL DEFAULT 0,
  funding_type VARCHAR(128) NOT NULL DEFAULT 'госзадание',
  format VARCHAR(128) NOT NULL DEFAULT 'очная с применением ДО',
  listener_category TEXT NULL,
  groups_planned INT NOT NULL DEFAULT 0,
  listeners_planned INT NOT NULL DEFAULT 0,
  location VARCHAR(255) NULL,
  hours INT NOT NULL DEFAULT 0,
  enroll_order_number VARCHAR(128) NULL,
  enroll_order_date DATE NULL,
  end_order_number VARCHAR(128) NULL,
  end_order_date DATE NULL,
  expel_order_number VARCHAR(128) NULL,
  expel_order_date DATE NULL,
  status ENUM('планирование','комплектование','текущий','отменен','завершен') NOT NULL DEFAULT 'комплектование',
  schedule_check VARCHAR(64) NOT NULL DEFAULT 'не проверено',
  schedule_check_reason VARCHAR(500) NULL,
  applications_closed TINYINT NOT NULL DEFAULT 0,
  notes TEXT NULL,
  moodle_course_id INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_courses_program FOREIGN KEY (program_id) REFERENCES programs(id),
  CONSTRAINT fk_courses_manager FOREIGN KEY (manager_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS course_sessions (
  id VARCHAR(40) PRIMARY KEY,
  course_id VARCHAR(40) NOT NULL,
  number INT NOT NULL DEFAULT 1,
  title VARCHAR(255) NOT NULL DEFAULT '',
  start_date DATE NULL,
  end_date DATE NULL,
  hours INT NOT NULL DEFAULT 0,
  status VARCHAR(32) NOT NULL DEFAULT 'планируется',
  notes TEXT NULL,
  UNIQUE KEY uq_session_course_number (course_id, number),
  CONSTRAINT fk_sessions_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS course_groups (
  id VARCHAR(40) PRIMARY KEY,
  course_id VARCHAR(40) NOT NULL,
  name VARCHAR(128) NOT NULL,
  capacity INT NOT NULL DEFAULT 25,
  moodle_group_id INT NULL,
  CONSTRAINT fk_groups_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS course_teachers (
  id VARCHAR(40) PRIMARY KEY,
  course_id VARCHAR(40) NOT NULL,
  teacher_id VARCHAR(40) NOT NULL,
  UNIQUE KEY uq_course_teacher (course_id, teacher_id),
  CONSTRAINT fk_ct_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  CONSTRAINT fk_ct_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS applications (
  id VARCHAR(40) PRIMARY KEY,
  course_id VARCHAR(40) NOT NULL,
  user_id VARCHAR(40) NOT NULL,
  group_id VARCHAR(40) NULL,
  status ENUM('pending','accepted','rejected','enrolled','expelled','completed') NOT NULL DEFAULT 'pending',
  statement_data LONGTEXT NULL,
  contract_accepted TINYINT NOT NULL DEFAULT 0,
  contract_data LONGTEXT NULL,
  statement_verified TINYINT NOT NULL DEFAULT 0,
  statement_verified_by VARCHAR(40) NULL,
  statement_verified_at DATETIME NULL,
  certificate_number VARCHAR(64) NULL,
  registration_number VARCHAR(64) NULL,
  diploma_number VARCHAR(64) NULL,
  printed_at DATETIME NULL,
  printed_by VARCHAR(40) NULL,
  issued_at DATETIME NULL,
  issued_by VARCHAR(40) NULL,
  moodle_state VARCHAR(16) NOT NULL DEFAULT '',
  moodle_group_id INT NULL,
  moodle_synced_at DATETIME NULL,
  moodle_error VARCHAR(500) NULL,
  moodle_completed_at DATETIME NULL,
  moodle_grade VARCHAR(64) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  UNIQUE KEY uq_app_course_user (course_id, user_id),
  CONSTRAINT fk_app_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  CONSTRAINT fk_app_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS schedule_items (
  id VARCHAR(40) PRIMARY KEY,
  course_id VARCHAR(40) NOT NULL,
  group_id VARCHAR(40) NULL,
  topic VARCHAR(255) NOT NULL,
  session_type VARCHAR(128) NOT NULL,
  subgroup VARCHAR(64) NOT NULL DEFAULT 'нет',
  session_date DATE NOT NULL,
  hours DECIMAL(5,1) NOT NULL DEFAULT 2,
  start_time VARCHAR(16) NOT NULL,
  teacher_id VARCHAR(40) NULL,
  room VARCHAR(100) NULL,
  course_session_id VARCHAR(40) NULL,
  CONSTRAINT fk_sch_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS doc_templates (
  id VARCHAR(64) PRIMARY KEY,
  original_name VARCHAR(255) NOT NULL,
  uploaded_by VARCHAR(40) NULL,
  uploaded_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS doc_variants (
  id VARCHAR(40) PRIMARY KEY,
  doc_id VARCHAR(64) NOT NULL,
  title VARCHAR(255) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  uploaded_by VARCHAR(40) NULL,
  uploaded_at DATETIME NOT NULL,
  KEY idx_variant_doc (doc_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS application_files (
  id VARCHAR(40) PRIMARY KEY,
  application_id VARCHAR(40) NOT NULL,
  kind VARCHAR(32) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(255) NOT NULL,
  mime VARCHAR(100) NOT NULL,
  size INT NOT NULL DEFAULT 0,
  status VARCHAR(16) NOT NULL DEFAULT 'uploaded',
  comment VARCHAR(1000) NULL,
  uploaded_by VARCHAR(40) NULL,
  uploaded_at DATETIME NOT NULL,
  reviewed_by VARCHAR(40) NULL,
  reviewed_at DATETIME NULL,
  KEY idx_files_app (application_id),
  CONSTRAINT fk_files_app FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  success TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  KEY idx_la_email (email, created_at),
  KEY idx_la_ip (ip, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_log (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  created_at DATETIME NOT NULL,
  user_id VARCHAR(40) NULL,
  user_name VARCHAR(255) NULL,
  user_role VARCHAR(32) NULL,
  action VARCHAR(64) NOT NULL,
  summary TEXT NOT NULL,
  course_id VARCHAR(40) NULL,
  entity_id VARCHAR(64) NULL,
  ip VARCHAR(45) NULL,
  KEY idx_audit_created (created_at),
  KEY idx_audit_user (user_id, created_at),
  KEY idx_audit_action (action, created_at),
  KEY idx_audit_course (course_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS app_meta (
  k VARCHAR(64) PRIMARY KEY,
  v VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mail_log (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  created_at DATETIME NOT NULL,
  event VARCHAR(64) NOT NULL,
  event_key VARCHAR(190) NULL,
  to_email VARCHAR(190) NOT NULL,
  to_name VARCHAR(255) NULL,
  subject VARCHAR(255) NOT NULL,
  body TEXT NOT NULL,
  status VARCHAR(16) NOT NULL,
  error VARCHAR(500) NULL,
  user_id VARCHAR(40) NULL,
  UNIQUE KEY uq_mail_event_key (event_key),
  KEY idx_mail_created (created_at),
  KEY idx_mail_to (to_email, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_resets (
  token_hash CHAR(64) PRIMARY KEY,
  user_id VARCHAR(40) NOT NULL,
  created_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  ip VARCHAR(45) NULL,
  KEY idx_pr_user (user_id, created_at)
) ENGINE=InnoDB;
