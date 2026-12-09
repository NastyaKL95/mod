import type { Metadata } from "next";
import "./globals.css";

export const metadata: Metadata = {
  title: "Кабинет комплектования | ИРО Забайкальского края",
  description:
    "Единый сайт комплектования курсов ДПО: заявки слушателей, расписание, отчеты и печать удостоверений",
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="ru">
      <body>{children}</body>
    </html>
  );
}
