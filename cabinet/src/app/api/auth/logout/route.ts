import { NextRequest } from "next/server";
import { destroySession } from "@/lib/auth";
import { redirectTo } from "@/lib/http";

export async function POST(request: NextRequest) {
  await destroySession();
  return redirectTo(request, "/login");
}
