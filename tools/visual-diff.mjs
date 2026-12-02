// Visual diff: old static site (:5500) vs new prerendered build (:5501).
// Usage: start both servers, then `node tools/visual-diff.mjs [page ...]`.
//   npx serve ../rayhan-school-college-v3 -l 5500
//   npx serve web/build/client -l 5501
// Prints `page width diff% PASS|FAIL` per row. Failing diff PNGs go to tools/out/.
import { chromium } from "playwright";
import pixelmatch from "pixelmatch";
import { PNG } from "pngjs";
import { mkdirSync, writeFileSync } from "node:fs";
import { fileURLToPath } from "node:url";

const OLD = "http://localhost:5500";
const NEW = "http://localhost:5501";
const PAGES = [
  "index", "messages", "about", "administration", "teachers", "academics",
  "curriculum", "admission", "activities", "rules", "library", "auditorium",
  "gallery", "notice", "vacancy", "contact", "login",
];
const WIDTHS = [1280, 375];
const LIMIT = 1; // percent
const OUT = fileURLToPath(new URL("./out/", import.meta.url));

const oldUrl = (lang, page) => `${OLD}/${lang === "en" ? "en/" : ""}${page}.html`;
const newUrl = (lang, page) =>
  `${NEW}/${lang === "en" ? "en" : ""}${page === "index" ? "" : (lang === "en" ? "/" : "") + page}`;

async function shot(browser, url, width) {
  const ctx = await browser.newContext({ viewport: { width, height: 900 }, deviceScaleFactor: 1 });
  const page = await ctx.newPage();
  // Freeze time before the page runs so the slider and timers stay on their first state.
  await page.clock.install({ time: new Date("2026-01-01T00:00:00") });
  await page.clock.pauseAt(new Date("2026-01-01T00:00:01"));
  await page.goto(url, { waitUntil: "load" });
  await page.evaluate(async () => {
    document.querySelectorAll("img[loading=lazy]").forEach((i) => (i.loading = "eager"));
    document.querySelectorAll(".reveal").forEach((e) => e.classList.add("in"));
    await document.fonts.ready;
    await Promise.all(
      [...document.images].filter((i) => !i.complete).map((i) => new Promise((r) => (i.onload = i.onerror = r))),
    );
  });
  const buf = await page.screenshot({ fullPage: true, animations: "disabled" });
  await ctx.close();
  return PNG.sync.read(buf);
}

const only = process.argv.slice(2);
const browser = await chromium.launch();
mkdirSync(OUT, { recursive: true });
let fails = 0;
let rows = 0;
for (const lang of ["bn", "en"]) {
  for (const page of PAGES.filter((p) => !only.length || only.includes(p))) {
    for (const width of WIDTHS) {
      const name = `${lang === "en" ? "en/" : ""}${page}`;
      const [a, b] = await Promise.all([shot(browser, oldUrl(lang, page), width), shot(browser, newUrl(lang, page), width)]);
      rows++;
      if (a.width !== b.width || a.height !== b.height) {
        fails++;
        console.log(`${name} ${width} FAIL size old=${a.width}x${a.height} new=${b.width}x${b.height}`);
        continue;
      }
      const diff = new PNG({ width: a.width, height: a.height });
      const n = pixelmatch(a.data, b.data, diff.data, a.width, a.height, { threshold: 0.1 });
      const pct = (n / (a.width * a.height)) * 100;
      const ok = pct < LIMIT;
      if (!ok) {
        fails++;
        writeFileSync(`${OUT}${lang}-${page}-${width}.png`, PNG.sync.write(diff));
      }
      console.log(`${name} ${width} ${pct.toFixed(2)}% ${ok ? "PASS" : "FAIL"}`);
    }
  }
}
await browser.close();
console.log(`${rows - fails}/${rows} PASS`);
process.exit(fails ? 1 : 0);
