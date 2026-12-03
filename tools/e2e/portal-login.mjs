// End-to-end check of the portal log-in, menus, log-out and lost-session handling (T4.1).
// Needs the demo users (APP_ENV=local, DemoUserSeeder), the API and the build server:
//   cd api/public && SANCTUM_STATEFUL_DOMAINS=localhost:5180 php -S 127.0.0.1:8010 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
//   npm --prefix web run build && node tools/serve-build.mjs 5180 8010
//   node tools/e2e/portal-login.mjs
// Prints one PASS/FAIL line per check and exits 1 on any failure.
import { execFileSync } from "node:child_process";
import { fileURLToPath } from "node:url";
import { chromium } from "playwright";

const BASE = "http://localhost:5180";
const API_DIR = fileURLToPath(new URL("../../api/", import.meta.url));
const ENDED = "সেশন শেষ হয়েছে, আবার লগ-ইন করুন।";
const BAD_LOGIN = "আইডি বা পাসওয়ার্ড সঠিক নয়।";
const TOO_MANY = "অনেকবার চেষ্টা করা হয়েছে। কিছুক্ষণ পর আবার চেষ্টা করুন।";
const NOBODY = `e2e-nobody-${Date.now()}`;

const USERS = [
  { tab: 1, username: "260801", password: "1234", portal: "student", menu: 9 },
  { tab: 2, username: "admin", password: "admin123", portal: "admin", menu: 10 },
  { tab: 2, username: "teacher", password: "teacher123", portal: "admin", menu: 4 },
  { tab: 2, username: "accountant", password: "accountant123", portal: "admin", menu: 4 },
  { tab: 3, username: "superadmin", password: "super123", portal: "superadmin", menu: 13 },
];

const tinker = (php) => execFileSync("php", ["artisan", "tinker", `--execute=${php}`], { cwd: API_DIR, encoding: "utf8" });

let fails = 0;
const check = (name, ok, extra = "") => {
  if (!ok) fails++;
  console.log(`${ok ? "PASS" : "FAIL"} ${name}${extra ? ` (${extra})` : ""}`);
};

const browser = await chromium.launch();

async function fresh() {
  const ctx = await browser.newContext();
  return { ctx, page: await ctx.newPage() };
}

async function login(page, { tab, username, password }) {
  await page.goto(`${BASE}/portal`);
  await page.locator(".roles button").nth(tab - 1).click();
  await page.fill("#uid", username);
  await page.fill("#pwd", password);
  await page.click("button[type=submit]");
}

const dropSession = (ctx) =>
  ctx.cookies().then((cs) => ctx.clearCookies().then(() => ctx.addCookies(cs.filter((c) => !/[-_]session$/.test(c.name)))));

try {
  // 1. The log-in page loads portal.css only, not the site CSS.
  {
    const { ctx, page } = await fresh();
    const css = [];
    page.on("request", (r) => r.url().endsWith(".css") && css.push(new URL(r.url()).pathname));
    await page.goto(`${BASE}/portal`, { waitUntil: "networkidle" });
    check("/portal loads portal.css and no style.css", css.includes("/portal/portal.css") && !css.some((c) => c.includes("style.css")), css.join(" "));
    await ctx.close();
  }

  // 2. Every demo user reaches their own portal's dashboard with the right menu.
  for (const u of USERS) {
    const { ctx, page } = await fresh();
    await login(page, u);
    await page.waitForURL(`**/portal/${u.portal}/dashboard`, { timeout: 10000 }).catch(() => {});
    await page.waitForSelector(".side nav a", { timeout: 10000 }).catch(() => {});
    const n = await page.locator(".side nav a").count();
    const ok = page.url().endsWith(`/portal/${u.portal}/dashboard`) && n === u.menu;
    check(`${u.username} logs in to ${u.portal}`, ok, `${page.url()} menu=${n}`);
    await ctx.close();
  }

  // 3. A wrong password shows the error; the 6th try in a row shows the lock-out text.
  {
    const { ctx, page } = await fresh();
    await login(page, { tab: 2, username: "admin", password: "wrong-password" });
    await page.waitForFunction(() => document.querySelector(".err")?.textContent);
    check("wrong password shows the error", (await page.textContent(".err")) === BAD_LOGIN, await page.textContent(".err"));
    let last = "";
    for (let i = 1; i <= 6; i++) {
      await page.fill("#uid", NOBODY);
      await page.fill("#pwd", "nothing");
      await page.click("button[type=submit]");
      await page.waitForFunction(() => document.querySelector(".err")?.textContent && !document.querySelector("button[type=submit]").disabled);
      last = await page.textContent(".err");
      if (i === 5) check("5th wrong try still says wrong password", last === BAD_LOGIN, last);
    }
    check("6th wrong try shows the lock-out text", last === TOO_MANY, last);
    await ctx.close();
  }

  // 4. Log-out ends the session: the portal sends the visitor back to log-in.
  {
    const { ctx, page } = await fresh();
    await login(page, USERS[1]);
    await page.waitForURL("**/portal/admin/dashboard");
    await page.click(".topbar .btn.ghost");
    await page.waitForURL(`${BASE}/portal`);
    await page.goto(`${BASE}/portal/admin/students`);
    await page.waitForURL(`${BASE}/portal`, { timeout: 10000 }).catch(() => {});
    check("log-out, then a portal URL opens the log-in page", page.url() === `${BASE}/portal`, page.url());
    await ctx.close();
  }

  // 5. Session cookie gone: the next menu click shows "Session ended".
  {
    const { ctx, page } = await fresh();
    await login(page, USERS[1]);
    await page.waitForURL("**/portal/admin/dashboard");
    await page.waitForSelector(".side nav a");
    await dropSession(ctx);
    await page.click('.side nav a[href="/portal/admin/students"]');
    await page.waitForURL("**/portal?ended=1", { timeout: 10000 }).catch(() => {});
    await page.waitForFunction((t) => document.querySelector(".err")?.textContent === t, ENDED, { timeout: 5000 }).catch(() => {});
    check("lost session on a menu click shows Session ended", (await page.textContent(".err").catch(() => "")) === ENDED, page.url());
    await ctx.close();
  }

  // 6. must_change_password: every page is the change-password form; Save without a session
  //    goes through the 419 retry and ends on "Session ended".
  tinker("App\\Models\\User::where('username','teacher')->update(['must_change_password'=>true]);");
  {
    const { ctx, page } = await fresh();
    await login(page, USERS[2]);
    await page.waitForURL("**/portal/admin/dashboard");
    await page.waitForSelector('input[name="password_confirmation"]', { timeout: 5000 }).catch(() => {});
    check("must_change_password shows the change-password form", (await page.locator('input[name="password_confirmation"]').count()) === 1);
    await dropSession(ctx);
    const posts = [];
    page.on("response", (r) => r.request().method() === "POST" && posts.push(`${r.status()} ${new URL(r.url()).pathname}`));
    await page.fill("#cp1", "teacher123");
    await page.fill("#cp2", "new-pass-123");
    await page.fill("#cp3", "new-pass-123");
    await page.click(".content button[type=submit]");
    await page.waitForURL("**/portal?ended=1", { timeout: 10000 }).catch(() => {});
    await page.waitForFunction((t) => document.querySelector(".err")?.textContent === t, ENDED, { timeout: 5000 }).catch(() => {});
    check("lost session on change-password Save shows Session ended", (await page.textContent(".err").catch(() => "")) === ENDED, posts.join(" "));
    await ctx.close();
  }
} finally {
  tinker(
    // Also restores the password, in case a check failed and the change really went through.
    "$u=App\\Models\\User::where('username','teacher')->first(); $u->password='teacher123'; $u->must_change_password=false; $u->save();" +
    `DB::table('login_attempts')->whereIn('username',['${NOBODY}','admin'])->where('success',false)->delete();`,
  );
  await browser.close();
}
console.log(fails ? `${fails} FAILED` : "ALL PASS");
process.exit(fails ? 1 : 0);
