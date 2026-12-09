import Link from "next/link";

const TABS = [
  { id: "course", label: "Курс" },
  { id: "groups", label: "Группы" },
  { id: "listeners", label: "Слушатели" },
  { id: "schedule", label: "Расписание" },
  { id: "reports", label: "Отчеты" },
] as const;

export function CourseTabs({
  courseId,
  active,
}: {
  courseId: string;
  active: (typeof TABS)[number]["id"];
}) {
  return (
    <div className="tabs">
      {TABS.map((tab) => {
        const href =
          tab.id === "course"
            ? `/cabinet/courses/${courseId}`
            : `/cabinet/courses/${courseId}/${tab.id}`;
        return (
          <Link
            key={tab.id}
            href={href}
            className={`tab ${active === tab.id ? "active" : ""}`}
          >
            {tab.label}
          </Link>
        );
      })}
    </div>
  );
}
