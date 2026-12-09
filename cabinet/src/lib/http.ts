import { NextRequest, NextResponse } from "next/server";

/** Prefer the browser Host so redirects stay on 127.0.0.1 vs localhost. */
export function requestOrigin(request: NextRequest): string {
  const fromEnv = process.env.APP_BASE_URL?.trim();
  if (fromEnv) return fromEnv.replace(/\/$/, "");

  const host = request.headers.get("x-forwarded-host") || request.headers.get("host");
  const proto =
    request.headers.get("x-forwarded-proto") ||
    (request.nextUrl.protocol.replace(":", "") || "http");
  if (host) return `${proto}://${host}`;
  return request.nextUrl.origin;
}

export function redirectTo(request: NextRequest, path: string, status = 303) {
  const target = path.startsWith("http")
    ? path
    : `${requestOrigin(request)}${path.startsWith("/") ? path : `/${path}`}`;
  return NextResponse.redirect(target, status);
}
