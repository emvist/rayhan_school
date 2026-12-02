import { expect, test } from "vitest";
import { menuClass } from "./menu";

test("active top-level menu items match the old site", () => {
  expect(menuClass("index", 0)).toBe("is-active");
  expect(menuClass("index", 1)).toBeUndefined();
  expect(menuClass("teachers", 2)).toBe("is-active");
  expect(menuClass("teachers", 3)).toBe("is-active");
  expect(menuClass("gallery", 6)).toBe("is-active");
  expect(menuClass("login", 9)).toBeUndefined();
});
