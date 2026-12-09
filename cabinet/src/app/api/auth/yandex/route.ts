import { NextRequest, NextResponse } from "next/server";
import { getAppBaseUrl, yandexOAuthConfigured } from "@/lib/mail";

export async function GET(request: NextRequest) {
  const base = getAppBaseUrl(request.url);
  if (!yandexOAuthConfigured()) {
    return NextResponse.redirect(
      `${base}/login?error=${encodeURIComponent("Яндекс OAuth не настроен")}`,
    );
  }
  const clientId = process.env.YANDEX_OAUTH_CLIENT_ID!.trim();
  const redirectUri = `${base}/api/auth/yandex/callback`;
  const url = new URL("https://oauth.yandex.ru/authorize");
  url.searchParams.set("response_type", "code");
  url.searchParams.set("client_id", clientId);
  url.searchParams.set("redirect_uri", redirectUri);
  url.searchParams.set("force_confirm", "yes");
  return NextResponse.redirect(url.toString());
}
