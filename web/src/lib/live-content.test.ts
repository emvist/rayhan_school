import { describe, expect, test } from "vitest";
import { xsrfToken } from "./api";
import { FALLBACK, noticeDate, pick, rowNumber } from "./live-content";

describe("live content", () => {
  test("the snapshot has the page content in the API's field names", () => {
    expect(FALLBACK.teachers).toHaveLength(52);
    expect(FALLBACK.gallery).toHaveLength(69);
    expect(FALLBACK.notices).toHaveLength(3);
    expect(Object.keys(FALLBACK.teachers[0]).sort()).toEqual(
      ["department_bn", "department_en", "designation_bn", "designation_en", "group", "name_bn", "name_en", "qualification", "training"],
    );
    expect(FALLBACK.gallery.filter((g) => g.categories.length === 2)).toHaveLength(5);
  });

  test("pick falls back to the other language", () => {
    expect(pick("bn", "বাংলা", "English")).toBe("বাংলা");
    expect(pick("en", "বাংলা", null)).toBe("বাংলা");
    expect(pick("bn", null, "English")).toBe("English");
    expect(pick("en", null, null)).toBe("");
  });

  test("row numbers are two digits, Bangla on Bangla pages", () => {
    expect(rowNumber("bn", 1)).toBe("০১");
    expect(rowNumber("en", 52)).toBe("52");
  });

  test("notice dates use Asia/Dhaka", () => {
    // 18:00 UTC on 31 October is 00:00 on 1 November in Dhaka.
    expect(noticeDate("en", "2026-10-31T18:00:00+00:00")).toEqual({ month: "Nov", year: "2026" });
    expect(noticeDate("bn", "2026-10-31T18:00:00+00:00")).toEqual({ month: "নভে", year: "২০২৬" });
    expect(noticeDate("en", "2026-12-31T17:59:00+00:00")).toEqual({ month: "Dec", year: "2026" });
    expect(noticeDate("en", "2026-12-31T18:00:00+00:00")).toEqual({ month: "Jan", year: "2027" });
    expect(noticeDate("bn", null)).toEqual({ month: "", year: "" });
  });

  test("xsrfToken reads and decodes the Sanctum cookie", () => {
    expect(xsrfToken("a=1; XSRF-TOKEN=abc%3D%3D; b=2")).toBe("abc==");
    expect(xsrfToken("a=1")).toBeNull();
  });
});
