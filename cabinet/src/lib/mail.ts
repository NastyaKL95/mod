import nodemailer from "nodemailer";

/**
 * Письма уходят через SMTP Яндекса, когда заданы секреты.
 * Без секретов письмо логируется в консоль (демо-режим).
 */
export async function sendMail(options: {
  to: string;
  subject: string;
  text: string;
  html?: string;
}) {
  const user = process.env.YANDEX_SMTP_USER?.trim();
  const pass = process.env.YANDEX_SMTP_PASS?.trim();

  if (!user || !pass) {
    console.info("[mail:demo]", {
      to: options.to,
      subject: options.subject,
      text: options.text,
    });
    return { demo: true as const };
  }

  const transporter = nodemailer.createTransport({
    host: process.env.YANDEX_SMTP_HOST?.trim() || "smtp.yandex.ru",
    port: Number(process.env.YANDEX_SMTP_PORT || 465),
    secure: true,
    auth: { user, pass },
  });

  await transporter.sendMail({
    from: process.env.YANDEX_SMTP_FROM?.trim() || user,
    to: options.to,
    subject: options.subject,
    text: options.text,
    html: options.html,
  });
  return { demo: false as const };
}

export function yandexOAuthConfigured(): boolean {
  return Boolean(
    process.env.YANDEX_OAUTH_CLIENT_ID?.trim() &&
      process.env.YANDEX_OAUTH_CLIENT_SECRET?.trim(),
  );
}

export function getAppBaseUrl(requestUrl?: string): string {
  const fromEnv = process.env.APP_BASE_URL?.trim();
  if (fromEnv) return fromEnv.replace(/\/$/, "");
  if (requestUrl) {
    try {
      const u = new URL(requestUrl);
      return `${u.protocol}//${u.host}`;
    } catch {
      /* ignore */
    }
  }
  return "http://127.0.0.1:3000";
}
