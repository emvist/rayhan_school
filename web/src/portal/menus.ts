// Portal menus: the old portal.js MENUS, same order and icons (Step 4 plan, Decision 2).
// An item with `permissions` shows when the user has any one of them. `step` names the
// later step that builds the item; until then it opens the ComingSoon card.
import type { LabelKey } from "../lang/portal";

export type Portal = "student" | "admin" | "superadmin";
export type MenuItem = { view: LabelKey; icon: string; permissions?: string[]; step?: number };

export const PORTALS: Portal[] = ["student", "admin", "superadmin"];

export const MENUS: Record<Portal, MenuItem[]> = {
  student: [
    { view: "dashboard", icon: "▦" },
    { view: "profile", icon: "☺" },
    { view: "attendance", icon: "✓" },
    { view: "results", icon: "★", step: 5 },
    { view: "routine", icon: "◷", step: 7 },
    { view: "fees", icon: "৳", step: 6 },
    { view: "homework", icon: "✎", step: 7 },
    { view: "notices", icon: "✉" },
    { view: "library", icon: "❐", step: 7 },
  ],
  admin: [
    { view: "dashboard", icon: "▦" },
    { view: "students", icon: "☺", permissions: ["students.view"] },
    { view: "admissions", icon: "✚", permissions: ["admissions.view"] },
    { view: "attendance", icon: "✓", permissions: ["attendance.view", "attendance.mark"] },
    { view: "exams", icon: "★", permissions: ["exams.manage", "exams.enter_marks", "exams.verify", "exams.publish"], step: 5 },
    { view: "fees", icon: "৳", permissions: ["fees.view", "fees.collect"], step: 6 },
    { view: "notices", icon: "✉", permissions: ["notices.publish"] },
    { view: "staff", icon: "♟", permissions: ["staff.view"] },
    { view: "messages", icon: "☏", permissions: ["messages.view"] },
    { view: "reports", icon: "▤", permissions: ["reports.view"], step: 5 },
  ],
  superadmin: [
    { view: "dashboard", icon: "▦" },
    { view: "users", icon: "⚿" },
    { view: "academicSetup", icon: "⚙" },
    { view: "feeStructure", icon: "৳", step: 6 },
    { view: "websiteContent", icon: "◎" },
    { view: "students", icon: "☺" },
    { view: "admissions", icon: "✚" },
    { view: "exams", icon: "★", step: 5 },
    { view: "fees", icon: "▣", step: 6 },
    { view: "notices", icon: "✉" },
    { view: "settings", icon: "⚒" },
    { view: "audit", icon: "☰" },
    { view: "backup", icon: "⇩" },
  ],
};

export function menuFor(portal: Portal, permissions: string[]): MenuItem[] {
  return MENUS[portal].filter((m) => !m.permissions || m.permissions.some((p) => permissions.includes(p)));
}

export const isPortal = (x: string | undefined): x is Portal => PORTALS.includes(x as Portal);
