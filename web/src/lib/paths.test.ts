import { describe, expect, test } from "vitest";
import { langFromPath, otherLangPath, pageFromPath } from "./paths";

describe("otherLangPath", () => {
  test("plan cases", () => {
    expect(otherLangPath("/about", "#vision")).toBe("/en/about#vision");
    expect(otherLangPath("/en/about", "")).toBe("/about");
    expect(otherLangPath("/", "")).toBe("/en");
    expect(otherLangPath("/en", "")).toBe("/");
  });
  test("trailing slash", () => {
    expect(otherLangPath("/en/", "")).toBe("/");
    expect(otherLangPath("/about/", "")).toBe("/en/about");
    expect(otherLangPath("/en/about/", "#x")).toBe("/about#x");
  });
});

describe("pageFromPath and langFromPath", () => {
  test("pages", () => {
    expect(pageFromPath("/")).toBe("index");
    expect(pageFromPath("/en")).toBe("index");
    expect(pageFromPath("/en/teachers")).toBe("teachers");
    expect(pageFromPath("/about/")).toBe("about");
  });
  test("languages", () => {
    expect(langFromPath("/en")).toBe("en");
    expect(langFromPath("/en/about")).toBe("en");
    expect(langFromPath("/about")).toBe("bn");
  });
});
