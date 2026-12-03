import { describe, expect, test } from "vitest";
import { MENUS, menuFor } from "./menus";

const ALL = MENUS.admin.flatMap((m) => m.permissions ?? []);
const views = (xs: { view: string }[]) => xs.map((m) => m.view);

describe("menuFor", () => {
  test("item counts match the old portal: student 9, admin 10, super admin 13", () => {
    expect(menuFor("student", [])).toHaveLength(9);
    expect(menuFor("admin", ALL)).toHaveLength(10);
    expect(menuFor("superadmin", [])).toHaveLength(13);
  });

  test("order equals the old MENUS", () => {
    expect(views(menuFor("student", []))).toEqual(["dashboard", "profile", "attendance", "results", "routine", "fees", "homework", "notices", "library"]);
    expect(views(menuFor("admin", ALL))).toEqual(["dashboard", "students", "admissions", "attendance", "exams", "fees", "notices", "staff", "messages", "reports"]);
    expect(views(menuFor("superadmin", []))).toEqual(["dashboard", "users", "academicSetup", "feeStructure", "websiteContent", "students", "admissions", "exams", "fees", "notices", "settings", "audit", "backup"]);
  });

  test("a teacher sees only the items one of their permissions opens", () => {
    const teacher = ["students.view", "attendance.view", "attendance.mark", "exams.enter_marks"];
    expect(views(menuFor("admin", teacher))).toEqual(["dashboard", "students", "attendance", "exams"]);
  });

  test("an accountant sees fees and reports", () => {
    expect(views(menuFor("admin", ["students.view", "fees.view", "fees.collect", "reports.view"]))).toEqual(["dashboard", "students", "fees", "reports"]);
  });
});
