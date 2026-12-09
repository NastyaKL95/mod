import { createHash, randomBytes, scryptSync, timingSafeEqual } from "node:crypto";
import { cookies } from "next/headers";
import { sql, ensureSeeded } from "./db";
import type { Role, User } from "./types";

const SESSION_COOKIE = "cabinet_session";
const SESSION_DAYS = 14;

export function hashPassword(password: string): string {
  const salt = randomBytes(16).toString("hex");
  const hash = scryptSync(password, salt, 64).toString("hex");
  return `${salt}:${hash}`;
}

export function verifyPassword(password: string, stored: string): boolean {
  const [salt, hash] = stored.split(":");
  if (!salt || !hash) return false;
  const next = scryptSync(password, salt, 64);
  const prev = Buffer.from(hash, "hex");
  if (next.length !== prev.length) return false;
  return timingSafeEqual(next, prev);
}

export function newId(prefix = ""): string {
  return `${prefix}${randomBytes(12).toString("hex")}`;
}

export function newToken(): string {
  return randomBytes(32).toString("hex");
}

export function sha256(value: string): string {
  return createHash("sha256").update(value).digest("hex");
}

export async function createSession(userId: string): Promise<string> {
  const token = newToken();
  const id = newId("ses_");
  const expiresAt = new Date(
    Date.now() + SESSION_DAYS * 24 * 60 * 60 * 1000,
  ).toISOString();
  await sql(
    `insert into sessions (id, user_id, token, expires_at)
     values ($1, $2, $3, $4)`,
    [id, userId, sha256(token), expiresAt],
  );
  const jar = await cookies();
  jar.set(SESSION_COOKIE, token, {
    httpOnly: true,
    sameSite: "lax",
    secure: process.env.NODE_ENV === "production",
    path: "/",
    maxAge: SESSION_DAYS * 24 * 60 * 60,
  });
  return token;
}

export async function destroySession() {
  const jar = await cookies();
  const token = jar.get(SESSION_COOKIE)?.value;
  if (token) {
    await sql(`delete from sessions where token = $1`, [sha256(token)]);
  }
  jar.delete(SESSION_COOKIE);
}

export async function getCurrentUser(): Promise<User | null> {
  const jar = await cookies();
  const token = jar.get(SESSION_COOKIE)?.value;
  if (!token) return null;
  await ensureSeeded();
  const rows = await sql<User & { session_id: string }>(
    `select u.id, u.email, u.full_name, u.role, u.phone, u.yandex_id, u.email_verified,
            s.id as session_id
     from sessions s
     join users u on u.id = s.user_id
     where s.token = $1 and s.expires_at > now()`,
    [sha256(token)],
  );
  return rows[0] ?? null;
}

export function canManageCourses(role: Role): boolean {
  return role === "manager" || role === "admin";
}

export function canPrintCertificates(role: Role): boolean {
  return role === "printer" || role === "manager" || role === "admin";
}

export function canTeach(role: Role): boolean {
  return role === "teacher" || role === "manager" || role === "admin";
}

export const DEMO_ACCOUNTS: Array<{
  email: string;
  password: string;
  role: Role;
  full_name: string;
}> = [
  {
    email: "manager@iro.demo",
    password: "demo1234",
    role: "manager",
    full_name: "Москвина Светлана Валерьевна",
  },
  {
    email: "listener@iro.demo",
    password: "demo1234",
    role: "listener",
    full_name: "Иванова Мария Петровна",
  },
  {
    email: "teacher@iro.demo",
    password: "demo1234",
    role: "teacher",
    full_name: "Петров Алексей Николаевич",
  },
  {
    email: "printer@iro.demo",
    password: "demo1234",
    role: "printer",
    full_name: "Сидорова Елена Викторовна",
  },
];
