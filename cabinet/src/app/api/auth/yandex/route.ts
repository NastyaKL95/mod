import { NextRequest } from "next/server";
import { redirectTo, requestOrigin } from "@/lib/http";
import { yandexOAuthConfigured } from "@/lib/mail";

export async function GET(request: NextRequest) {
  if (!yandexOAuthConfigured()) {
    return redirectTo(
      request,
      `/login?error=${encodeURIComponent("Яндекс OAuth не настроен")}`,
    );
  }
  const clientId = process.env.YANDEX_OAUTH_CLIENT_ID!.trim();
  const redirectUri = `${requestOrigin(request)}/api/auth/yandex/callback`;
  const url = new URL("https://oauth.yandex.ru/authorize");
  url.searchParams.set("response_type", "code");
  url.searchParams.set("client_id", clientId);
  url.searchParams.set("redirect_uri", redirectUri);
  url.searchParams.set("force_confirm", "yes");
  return redirectTo(request, url.toString());
}
