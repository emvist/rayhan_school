# Implementation Log

Append-only. Newest entry at the bottom. Sessions do not read this file by default: status lives in `DEVELOPMENT_PROGRESS.md`.

Entry format:

```
## YYYY-MM-DD: T<step>.<n> <title>
**Status:** done / partial (commit `abc1234` when git is set up)
- What changed.
- Verification: commands run and their result.
```

## 2026-12-03: Project setup and planning

**Status:** done.

- Read the old site: 17 pages × bn/en, `site.js`, `style.css`, the portal demo, and `backend/` (README, API, schema).
- Decided the stack: Laravel API-first + React/TS, cPanel hosting, a mobile app later.
- Created `CLAUDE.md`, `docs/ARCHITECTURE.md`, `docs/DEVELOPMENT_PROGRESS.md` and `docs/plans/phase-1-website-port.md`.
- Verification: checked the tool versions. All 34 old pages share one `<main>`, header, footer, lightbox and `site.js`.

## 2026-12-03: T1.1 Scaffold `web/` and copy assets

**Status:** done.

- Scaffolded `web/` with `create-react-router@latest`. It installed React Router 8 (the plan names v7). Kept v8: same framework mode, `ssr`/`prerender` config.
- Renamed `app/` to `src/`. Config: `appDirectory: "src"`, `ssr: false`, `prerender: true`. Removed Tailwind, the welcome page, the Dockerfile and the template agent skill.
- `root.tsx`: `lang` from the pathname, favicon, `style.css`, `theme-color`, `body.lang-*`. `routes.ts` has one index route to the placeholder `pages/site/index/Bn.tsx`.
- Added `tools/copy-assets.mjs` and a root `package.json` with no dependencies (the dev tools are added when their task needs them).
- Verification: `node tools/copy-assets.mjs` → 91 files, style.css PASS. `git diff --no-index` on style.css → exit 0. `npm run build` → exit 0, `build/client/index.html` prerendered with `lang="bn"`, `lang-bn`, the CSS link and the Bangla text. `npm run typecheck` → exit 0.
- Open: React Router 8 warns that it needs Node above 22.22.0 (installed: 22.18.0).

## 2026-12-03: T1.2 HTML-to-TSX converter and generated pages

**Status:** done.

- Added `tools/html2jsx.mjs` (`htmlToJsx`, `rewriteUrl`) with 17 Vitest tests in `tools/html2jsx.test.mjs`: the 6 plan cases plus links between bn/en/portal, external links, comments, bare attributes, whitespace, tables, CSS variables, numeric props and `>`.
- Whitespace: HTML whitespace between tags becomes `{" "}`, so inline spacing matches the old site. Table rows and selects get none (React rejects it there).
- Added `tools/convert-site.mjs`. It generates the 34 page files, `pages.ts` (`PAGES`, `META`, `pagePath`, `pageMeta` with og and hreflang tags), `Topbar/Header/Footer` Bn/En (with `is-active` removed) and `routes.ts`.
- Added a stub `web/src/layouts/SiteLayout.tsx` (topbar, header, main, footer by language) so the build works. Task 3 replaces it.
- The empty `<div data-notice-feed>` stays in the markup; it renders nothing.
- Root `package.json`: added `node-html-parser` and `vitest`, and the scripts `convert` and `test`.
- Verification: `npm test` → 17 passed. `node tools/convert-site.mjs` → `34 pages, 6 layout parts`, no warnings. `npx tsc --noEmit` → 0 errors. `npm run build` → exit 0, 34 `index.html` files. No relative or `.html` links left in the generated TSX. `/about` and `/en/teachers` have the right `lang`, title, header, footer and main.

## 2026-12-03: T1.3 SiteLayout, language switch, active menu

**Status:** done.

- `web/src/lib/paths.ts`: `otherLangPath` (drops a trailing slash, since prerender renders `/about/`), `pageFromPath`, `langFromPath`. `root.tsx` uses `langFromPath`.
- `web/src/lib/menu.ts`: `menuClass(page, item)`. Some pages mark two top-level items active, as on the old site (messages: Home + About; teachers: Administration + Academics).
- Header/Topbar Bn/En take `{ active, switchHref }` (Topbar: `switchHref` only). Wired with a one-off script that asserted every target. `convert-site.mjs` no longer overwrites existing layout parts.
- `SiteLayout.tsx`: skip link, topbar, header, `<main id="main">`, footer, lightbox. The hash is added to the switch link after hydration (it is unknown at prerender), and the layout scrolls to it.
- Tests run from the root: `npm test` (`vitest run`) covers `tools/` and `web/src/lib/`.
- Verification: `npm test` → 22 passed. `tsc` → 0 errors. `npm run build` → exit 0. A script comparing the build with the old site → 34/34 pages OK (active items, both switch links, skip link, one lightbox). In Chrome (dev server): `/about#vision` scrolls to the section and its switch link is `/en/about#vision`; clicking it opens `/en/about#vision` in English at the section; `/en/teachers` marks Administration + Academics. The only hydration warning came from browser extensions (`bis_skin_checked`, Grammarly); the server HTML matched the client.

## 2026-12-03: Fix: section links hidden under the sticky header

**Status:** done.

- Bug (also on the old site): `/about#intro` and menu links to sections scrolled the heading under the sticky header (`style.css:62`, 84px tall), because nothing reserved space for it.
- Added `web/public/site-fixes.css` (`[id] { scroll-margin-top: 100px; }`), linked after `style.css` in `root.tsx`. `style.css` stays unchanged. The file sits outside `assets/` so `copy-assets.mjs` does not delete it.
- Verification in Chrome: header bottom 84px; `#intro` on load and `#vision` after a menu click both stop at 100px.

## T1.4: Port site.js to lib/site-behaviors.ts (2026-12-03)
- `web/src/lib/site-behaviors.ts`: `initSiteBehaviors(root, lang)` ports the old `site.js` with the same selectors and classes: mobile menu, hero slider, gallery filters, lightbox, demo forms, teacher table search and filter, reveal on scroll, year. It returns a cleanup that removes listeners, the slider timer and the observer.
- `SiteLayout` runs it in a `useEffect` keyed on the pathname, so each route change starts fresh without stacking listeners.
- Dropped on purpose: localStorage for form data, the notice feed from the portal demo, and "remember language". Forms only show the thank-you text until the API exists (Phase 3).
- `web/src/lib/digits.ts`: `toBnDigits`. Added `jsdom` (dev) for DOM tests.
- Tests: `site-behaviors.test.ts` (7 tests). The full suite passes 29/29. `tsc` and `npm run build` are clean.
- Checked in Chrome: menu toggle, mobile dropdowns, slider dots and caption, reveal (the hidden "Facilities at a glance" items now show), Bangla year, gallery filter, lightbox (open, next, arrow keys, Escape), teacher filter and search, and the admission form thank-you text. The only console error is hydration noise from browser extensions.

## Fix: top menu words are links (2026-12-03)
- At the user's request, the seven dropdown words (Home, About, Administration, Academics, Admission, Co-curricular, Notice) in `HeaderBn.tsx` and `HeaderEn.tsx` are now links to their page (the first dropdown item). This differs from the old site, where they were buttons.
- Mobile: a separate caret button (`.drop-toggle`) opens the submenu, so `site-behaviors.ts` needs no change. Styles are in `web/public/site-fixes.css`; `style.css` is unchanged.
- Checked in Chrome: clicking "About" opens `/en/about` with About active. The caret button is hidden on desktop. In a 375px frame, the caret opens the dropdown and `aria-expanded` becomes true. `tsc` is clean and 29/29 tests pass.

## Chore: format generated pages with Prettier (2026-12-03)
- Added `prettier` (dev, root). The root `convert` script now runs `prettier --write` on `web/src/pages/site` and `web/src/components/site` after `tools/convert-site.mjs`, so the pages stay readable after every conversion.
- Formatted all 34 pages, `pages.ts`, `routes.ts` and the 6 layout parts. A second `npm run convert` changes nothing.
- Checked: the prerendered HTML of all 34 pages is the same as before. The only difference was React's empty `<!-- -->` text marker, which is not visible, once whitespace is collapsed the way the browser does. Tests pass 29/29 and `tsc` is clean.

## T1.5: Prerender check (2026-12-03)

- `npm run build` exits 0. No code changes were needed.
- 34 `index.html` files are in `build/client` (17 bn + 17 en), plus `__spa-fallback.html`.
- `build/client/about/index.html` contains "রায়হান", so page text is in the static HTML.
- Spot check: each page has its own `<title>` and `<meta name="description">`, and exactly one `id="main"`.

## T1.6: Visual diff (2026-12-03)

- Added `tools/visual-diff.mjs`. It compares the old site (`npx serve ../rayhan-school-college-v3 -l 5500`) with `web/build/client` (`npx serve web/build/client -l 5501`) at 1280 and 375. It freezes the clock before load, forces `.reveal` to `in`, waits for fonts and images, and runs pixelmatch (threshold 0.1, limit 1%). Failing diffs go to `tools/out/`.
- Added root dev dependencies `playwright`, `pixelmatch`, `pngjs` and `serve`, plus Chromium via `npx playwright install chromium`.
- First run: 68 of 68 PASS, but every 375 row was 0.13% to 0.96%. The cause was the fixed mobile quick bar (`nav.mobile-bar`: Home, Notice, Call, Admission), which the converter never extracted.
- Fix: `tools/convert-site.mjs` now also extracts `nav.mobile-bar` into `MobileBarBn.tsx` and `MobileBarEn.tsx` (the bar is identical on all 17 pages of each language). `SiteLayout` renders it after the footer. The regenerated pages were unchanged.
- Final run: 68 of 68 PASS, every row 0.00%. `tsc` and `npm run build` are clean.
- Step 1 is done. T1.7 (redirects) stays deferred to launch.

## T2.1: Scaffold `api/` (2026-12-03)

- Wrote `docs/plans/phase-2-api-foundation.md` (Step 2 plan, tasks T2.1 to T2.5).
- MySQL 8.0.30 (Laragon) verified. The user made `rayhan_school`; added `rayhan_school_test`. Both are `utf8mb4_unicode_ci`.
- `composer create-project laravel/laravel:^13.0 api` gave Laravel 13.45.0. `.env` and `.env.example` use MySQL; session, cache and queue use the `database` driver. `database/database.sqlite` removed. `.env.example` has no password.
- `php artisan install:api` added Sanctum 4 and the `personal_access_tokens` migration. `HasApiTokens` added to `User`.
- PHPUnit swapped for Pest 4 with `pest-plugin-laravel`. `pest --init` hangs on its interactive prompt after writing `tests/Pest.php`, so it was stopped there.
- `bootstrap/app.php`: API prefix `api/v1`, `statefulApi()`, and one renderer that turns every `api/*` exception into `{ "error": { "code", "message" } }` (422 adds `fields`; 500 hides the detail).
- `routes/api.php`: `GET /health` returns `{"status":"ok"}`. `phpunit.xml` uses MySQL `rayhan_school_test`, not SQLite.
- `tests/Feature/HealthTest.php`: health, 404 shape, 405, hidden 500, MySQL test DB. `php artisan test`: 5 of 5 pass. Example tests removed.
- Laravel Boost (suggested by the skeleton's `api/CLAUDE.md`) was not installed: no task needs it.

## T2.2: Migrations and seeders (2026-12-03)

- Fixed from T2.1: `User.php` used `HasApiTokens` without importing it (the T2.1 tests never loaded `User`).
- 8 migrations, grouped by `schema.sql` section instead of one file per table: access (renamed from the default `create_users_table`, plus `sessions`), academic, people, daily work, exams, fees, website, library + system. Column types follow `schema.sql` (tiny/small/int/bigint increments, enums, composite primary keys, all foreign keys).
- Changes from `schema.sql`: `users.password_hash` is `password` (Laravel's name), with `remember_token`; `staff.nid` and `guardians.nid` are `TEXT`, encrypted by the `encrypted` cast (Laravel's ciphertext is longer than 255 bytes); `marks.verified_by` gets a foreign key to `users`; `login_attempts` also has an `(ip, created_at)` index for the per-IP limit. Laravel's `password_reset_tokens` was dropped (forgot-password goes by SMS OTP).
- Models: `User` (role relation, hashed password, boolean casts), `Role`, `Permission` (via `role_permissions`), `Staff` (`nid` encrypted and hidden). The other models come with the tasks that use them.
- Seeders: `RoleAndPermissionSeeder` (6 roles; 23 codes: 16 admin codes from `API.md` plus 7 Super Admin codes; matrix: superadmin all 23, admin 16, teacher 4, accountant 4, student and guardian none), `ReferenceDataSeeder` (15 classes, 5 fee heads), `DemoUserSeeder` (superadmin/super123, admin/admin123, 260801/1234 with a `students` row, teacher/teacher123, accountant/accountant123; only when `APP_ENV=local`; delete before launch). All use upsert or sync, so they can run again.
- Tests now use `RefreshDatabase` with `$seed = true`. `UserFactory` uses `username`/`role_id` with `role()`, `mustChangePassword()` and `inactive()` states.
- `tests/Feature/SchemaTest.php`: 33 tables, seed counts, matrix, reseed without duplicates, no demo users in testing, Bangla round-trip, password hashing, NID encrypted and not serialized.
- Dev DB (it held only the empty T2.1 default tables): `migrate:fresh --seed`, then `migrate:rollback` (11 down), `migrate` (11 up) and `db:seed` twice all passed. Bangla is stored as UTF-8 (`HEX` of `ড` = `E0A6A1`), and every table is `utf8mb4_unicode_ci`.
- `php artisan test`: 13 of 13 pass. `pint --dirty` passed.
- For T2.3: README says Argon2id, and PHP has it. The plan now says to set `HASH_DRIVER=argon2id` in T2.3.

## T2.2 follow-up: `homework.manage` (2026-12-03)

- Added the permission code `homework.manage` (module `homework`), given to Teacher by default (the user approved). Codes: 24. Matrix: superadmin 24, admin 16, teacher 5, accountant 4.
- `SchemaTest` also checks that admin lacks `homework.manage` and accountant lacks `fees.structure`. 13 of 13 pass. Dev DB re-seeded.
- Plan Review Focus: the teacher's own-sections limit and verifier ≠ enterer are for Phase 4 `app/Services/`, not permission codes.

## T2.3: Auth endpoints and the log-in limit (2026-12-03)

- `routes/api.php`: `POST /auth/login` (public); `GET /auth/me`, `POST /auth/logout`, `POST /auth/password` in an `auth:sanctum` + `EnsureAccountIsUsable` group. Later signed-in routes go in that group.
- `AuthController::login`: web requests (Sanctum stateful domain) get a session cookie after `GET /sanctum/csrf-cookie`; a request with `device_name` gets a bearer token. Without a session and without `device_name`: 422. `role` (the log-in tab) is accepted and ignored. Unknown username, wrong password, inactive account and guardian all get the same 401 `invalid_credentials`; an unknown username still runs one hash check (dummy hash), so timing does not show which usernames exist. Success sets `last_login_at`.
- `User::PORTALS`: student → `student`; admin, teacher, accountant → `admin`; superadmin → `superadmin`; guardian has none, so it cannot log in yet. `User::permissionCodes()`: the Super Admin gets every code.
- `UserResource` (no wrapper): id, username, name, phone, email, role, portal, permissions, must_change_password, last_login_at (ISO 8601).
- `App\Services\LoginThrottle` on `login_attempts`: 5 failures in 15 minutes per username+IP pair, 20 per IP; a success clears the pair; 429 `too_many_requests` with `Retry-After`. This differs from the plan's "5 per username and per IP": 5 per IP would lock a whole office behind one IP, and 5 per username alone would let anyone lock a student out by typing their ID. The plan is updated.
- `EnsureAccountIsUsable` middleware: a disabled account is signed out at once (token deleted or session ended, 401); while `must_change_password` is set, routes other than me/logout/password return 403 `password_change_required`.
- `/auth/password`: `current_password` (sanctum guard), new password min 8, confirmed, different; clears `must_change_password`, deletes the user's other tokens, regenerates the session.
- `HASH_DRIVER=argon2id` in `.env` and `.env.example`; the dev DB was re-seeded (Laravel's `hashing.verify` rejects old bcrypt hashes). `config/cors.php` published: origins from `FRONTEND_URL` (default `http://localhost:5173`), `supports_credentials: true`. `SANCTUM_STATEFUL_DOMAINS=localhost:5173,localhost:8000,127.0.0.1:8000`.
- Tests: `tests/Feature/Auth/LoginTest.php` and `PasswordTest.php` (session and token log-in, portal per role, one 401 for all refusals, argon2id, attempts recorded, 5-per-pair lock and unlock after 15 minutes, other IP not locked, success clears failures, 20-per-IP lock, logout for session and token, forced password change, password rules, other devices signed out, disabled account signed out). `SchemaTest` now expects `$argon2id$`. `php artisan test`: 41 of 41 pass. `pint --dirty` passed.
- Manual check on `php artisan serve` with curl: token log-in and `/auth/me`; CSRF cookie (204); log-in without `X-XSRF-TOKEN` gives 419 `csrf_mismatch`; with it, 200 with `Access-Control-Allow-Origin: http://localhost:5173`, `Allow-Credentials: true` and a session cookie; `/auth/me` works; logout; then `/auth/me` gives 401. Test rows were removed from `login_attempts` and `personal_access_tokens` afterwards.
- Not done (as planned): `POST /auth/forgot` waits for `SmsService`. Audit entries for log-in and log-out come in T2.4.

## T2.3 follow-up: dummy hash fix (2026-12-03)

- Bug in the first T2.3 commit: the dummy hash for unknown usernames was built at runtime (`Hash::make` behind `static`). PHP state does not survive between requests, so each unknown-username log-in ran two Argon2id hashes, one more than a wrong password. That made the timing leak worse. The Pest tests missed it because they run in one process.
- Fix: `AuthController::DUMMY_HASH` is a precomputed Argon2id hash with the configured cost (m=65536, t=4, p=1).
- Checked on `php artisan serve`: 4 unknown usernames took 1.06, 0.92, 0.81 and 0.89 s; 4 wrong passwords for `teacher` took 0.91, 0.94, 0.80 and 0.86 s. Same cost. `login_attempts` was cleared afterwards. 41 of 41 tests pass.

## T2.3 follow-up: per-username cap (2026-12-03)

- The user chose to add a cap: `LoginThrottle::MAX_PER_USERNAME = 30` failures in 15 minutes for one username from all IPs together. This stops an attack spread over many IPs. The cost: such an attack can lock that one account for up to 15 minutes. A success clears the username count, as it does for the pair.
- New test: 30 failures from 6 IPs (5 each, so no pair or IP limit is hit) lock the username; a fresh IP with the right password gets 429; other usernames still log in; it unlocks after 15 minutes. `php artisan test`: 42 of 42 pass. `pint --dirty` passed.

## T2.4: Permission Gate and audit log (2026-12-03)

- `AppServiceProvider::boot`: one `Gate::before`. The Super Admin passes every ability. Any other ability with a dot is a permission code: allowed only if `User::permissionCodes()` has it, so an unknown code is denied. Abilities without a dot fall through to policies. This replaces the plan's "one `Gate::define` per code", which would query the database on every boot, even before migrations.
- `User::permissionCodes()` is cached on the model instance (one query per request). A matrix change applies on the next request.
- Routes use `->can('<code>')`. A missing code gives 403 `{"error":{"code":"forbidden",...}}` (the T2.1 renderer).
- `App\Models\AuditLog` (`created_at` only, `details` as JSON) and `App\Services\AuditLogger::log(action, ?subject, details, ?userId)`: writes user (default: signed-in user), IP, action, `entity` (table) and `entity_id`. Drops `password`, `password_confirmation`, `current_password`, `new_password`, `token`, `remember_token`, `nid` and `otp` keys at any depth, ignoring case.
- `AuthController` audits `auth.login` (method session/token), `auth.login_failed` (`user_id` null; the attempted username and an internal reason: unknown_user, wrong_password, inactive, no_portal; never sent to the caller), `auth.logout` and `auth.password_change` (no details).
- Tests: `tests/Feature/Permission/GateTest.php` (every role against every code from the seeded matrix, unknown code, matrix change, `->can()` routes per role, 403 shape) and `AuditLogTest.php` (log-in and log-out rows, failed log-in reasons, password change without secrets, nested secret removal, no password or token text in any row). MySQL JSON re-orders object keys, so `details` is compared with `toEqual`. `php artisan test`: 63 of 63 pass. `pint --dirty` passed.
- Manual check on `php artisan serve`: a wrong password, a log-in and a log-out wrote 3 rows as expected (`auth.login_failed` with `user_id` NULL and reason `wrong_password`; `auth.login`; `auth.logout`). Test rows were removed afterwards.

## T2.5: Auth and permission tests (2026-12-03)

- Most of the T2.5 list was already covered by the T2.3 and T2.4 tests (log-in by cookie and token, wrong password, tab ignored, 429, log-out, `/auth/me`, forced password change, every role against every code, audit rows without secrets). This task filled the gaps.
- `tests/Feature/Auth/HardeningTest.php`: a web log-in without a CSRF token gets 419 `csrf_mismatch`, and one with the token passes (the test switches the app out of the `testing` environment, because Laravel skips CSRF in tests); a new session id at log-in; a disabled account on a session is signed out (401); locked tries are not recorded and `Retry-After` is between 1 and 900 seconds; `/auth/me` has exactly the 10 listed fields and no password hash; a bad bearer token gets 401.
- `tests/Feature/ErrorShapeTest.php`: `abort()` with 400, 401, 403, 404, 405, 409, 419, 429, 500, 502 and 503 gives exactly `{error: {code, message}}` with the expected code; 422 adds only `fields`; an unknown model id gives 404; a 500 with `app.debug` on shows no exception text.
- Bug found and fixed in `bootstrap/app.php`: a 5xx other than 500 (for example `abort(502, '...')`) returned `http_error` with the exception message. Now every 5xx gives `server_error` with a generic message, and 503 (maintenance mode) gives `service_unavailable`.
- `php artisan test`: 85 of 85 pass. `pint --dirty` fixed import order in the new test.
- Step 2 is done. `develop` merged into `main`.

## T3.1: Public read endpoints with API Resources (2026-12-03)

- Wrote the Step 3 plan, `docs/plans/phase-3-public-api.md` (Global Constraints, tasks T3.1 to T3.4). Decisions recorded there: times stored in UTC and sent as ISO 8601 with an offset; notices send both languages (`?lang=` dropped); new `staff.website_group` for the senior/school/other filter; gallery categories space-separated; the `PublicUrl` rule (`/...` and `http...` unchanged, other paths become public-disk URLs); collections wrapped in `data`, only notices paginated; the content import is a T3.3 seeder that needs a Super Admin for `created_by`.
- Routes, inside `throttle:60,1`: `GET /notices` (`Notice::onWebsite()`: audience public, `published_at` set and not in the future; newest first; 10 per page), `GET /notices/{notice}` (numeric id; otherwise 404), `GET /teachers` (`show_on_website`; `sort_order` with nulls last, then id), `GET /gallery?category=` (validated against `GalleryItem::CATEGORIES`; whole-word match on the space-separated list; newest `taken_on` first).
- New: models `Notice` and `GalleryItem`; `HasFactory` on `Staff`; `App\Support\PublicUrl`; `NoticeResource`, `TeacherResource` (no phone, nid or user_id), `GalleryItemResource`; controllers in `app/Http/Controllers/Api/V1/Public/`; migration `2026_12_03_200000_add_website_group_to_staff` (run on the dev DB); factories for Staff, Notice and GalleryItem.
- Tests in `tests/Feature/Public/`: notice filters, a 404 for draft, future, students and staff notices, exact fields, a Bangla round-trip, the offset time format, pagination; teacher order, the hidden filter, exact keys, no phone or NID in the body, the URL rule; gallery order, categories array, whole-word filter including two-category items, 422 for unknown or injection-like values; no log-in needed, 405 on POST, 429 after 60 requests. `php artisan test`: 112 of 112 pass. `pint --dirty` passed.
- Manual check on `php artisan serve`: `/teachers` and `/notices` returned the probe rows with only the public fields; `/gallery?category=x` gave 422 in the error shape; the `X-RateLimit-*` headers were present. The probe rows were removed afterwards.

### T3.1 follow-up: MySQL session in UTC (2026-12-03)

- Found: the MySQL server clock is +06:00 (`now()` 14:07, `utc_timestamp()` 08:07), so `useCurrent()` column defaults were written in Dhaka time, while Laravel writes UTC. `login_attempts` was not affected (it sets `created_at` with Laravel's `now()`). `audit_logs` rows and the T3.2 form tables would have been.
- Fix: `'timezone' => '+00:00'` on the mysql connection in `config/database.php`. Test `tests/Feature/DatabaseClockTest.php`. Plan note added. 113 of 113 pass.

## T3.2: Admission and contact form endpoints (2026-12-03)

- `POST /admission-enquiries` (`StoreAdmissionEnquiryRequest`) and `POST /contact-messages` (`StoreContactMessageRequest`), both on the shared `PublicFormRequest`: phone normalised (spaces, dashes, `+88`/`88` removed) and checked as `01[3-9]` + 8 digits; honeypot field `website` (filled = 201, nothing stored). `class_code` must exist in `classes`; `version` `bangla`/`english` (default `bangla`; English only PG to V); `topic` `admission`/`academic`/`fees`/`other`. Answer 201 `{"data":{"status":"received"}}`, no id.
- Models `AdmissionEnquiry` and `ContactMessage` (`created_at` only, from Laravel). Only validated fields are stored, so `status` and `handled_by` cannot be set from outside.
- Rate limits moved to named limiters in `AppServiceProvider`: `public-read` (60 a minute) and `public-forms` (5 per 10 minutes, both forms together). Found while planning: plain `throttle:x,y` middleware keys only by IP, so the read and form limits would have shared one counter. A test reads 10 pages and then posts a form.
- Tests: `tests/Feature/Public/AdmissionEnquiryTest.php` and `ContactMessageTest.php` (storing with Bangla text, version default, 5 phone formats, 18 refusal cases, English version range, honeypot, ignored extra fields, 429 across both forms and recovery after 10 minutes, separate counters, 419 without the CSRF token from the website and 201 with it). `php artisan test`: 147 of 147 pass. `pint --dirty` passed.
- Manual check on `php artisan serve`: an enquiry with `+880 1711-223344` was stored as `01711223344` with a UTC `created_at`; a bad phone gave 422 with the custom message; a honeypot post gave 201 and stored nothing. The probe rows were removed afterwards.

## 2026-12-03 T3.3 Wire the website to the API

- `tools/extract-content.mjs` read the teachers (52), gallery (69) and dated notices (3) from the Bn/En pages into `api/database/data/website-content.json`. Run once only: the pages now render from that JSON.
- `WebsiteContentSeeder` (run by hand) imports it without duplicates and stops when no Super Admin exists. New staff columns `designation_bn`, `department_bn`.
- Web: `lib/api.ts` (GET, POST with Sanctum CSRF), `lib/live-content.ts`, `components/site/live/*`. Teachers, gallery, notice and home pages fetch from the API and keep the snapshot as fallback; `CONTENT_EVENT` re-applies filters; the lightbox uses a delegated click.
- Forms: fields renamed to the API names, options carry codes, honeypot `website`, `data-api-form` handler with 422/429/offline messages in both languages.
- The edited pages must not be regenerated by `tools/convert-site.mjs`.
- Checks: Pest 151/151, Vitest 38/38, tsc, build, prerender HTML unchanged, Playwright live check (API data shown, filters, lightbox, one notice request, form post 201 with CSRF, 422 marks fields, fallback when the API fails), visual diff 24/24.

## 2026-12-03 Step 4 plan

- Wrote `docs/plans/phase-4-portal-core.md`: T4.1 to T4.9 (portal shell, users and permissions, academic setup, students and CSV import, attendance and SMS, notices/enquiries/messages/dashboards, student pages, staff and website content, settings/audit/backups).
- User decisions: student pages, staff, website content, settings, audit log and backups are in Step 4; the absence SMS keeps the full Bangla text (2 parts).
- Measured: one argon2id hash takes about 0.5 s on the dev PC, so student log-ins are made 40 per request, apart from the CSV import.
- Merged `develop` into `main` at the end of Step 3 (T3.4 deploy deferred).

## 2026-12-03 T4.1 Portal shell, log-in and menus
- `web/public/portal/portal.css` copied byte for byte (cmp). `web/src/lang/portal.ts` generated once from the old `portal.js` label table (`website_` renamed `websiteContent`, new keys for session, errors and change-password).
- `web/src/portal/menus.ts`: the old MENUS, items shown on any-of permissions, `step` marks views a later step builds. `portal/routes.ts` gives every menu view its own prerendered path; `routes.ts` spreads `...portalRoutes` (hand edit, header updated).
- `portal/session.tsx`: loads `/auth/me`; no session goes to `/portal`, another portal's URL to the user's own dashboard, `must_change_password` replaces every page with ChangePassword. The session is re-checked on each page change, so a lost session shows at the next menu click.
- `lib/api.ts`: writes refetch the CSRF cookie and retry once on 419; a 401 or a second 419 fires `portal:unauthenticated`, which sends the user to `/portal?ended=1` ("Session ended"). Added `apiSend` and `apiUpload`.
- Site CSS moved from `root.tsx` into `SiteLayout`'s `links`; site HTML is identical apart from chunk hashes. `__spa-fallback.html` no longer carries the site CSS; nothing serves it.
- Found: `artisan serve` drops env overrides of keys that `.env` sets, and the user's own `artisan serve` holds port 8000. Test servers now run `php -S` on 8010 (see `tools/serve-build.mjs`). Live, a lost session gave 401, not 419 (cause not confirmed; possibly an origin check); the 419 retry is covered by the unit test.
- Incident: removing a scratch git worktree with junctions to `node_modules` emptied root `node_modules` and part of `web/node_modules`. Restored from the lockfiles (`npm ci` at the root, `npm install` in `web`); lockfiles unchanged, `npm ls` clean. Do not link `node_modules` into worktrees.
- Checks: 151 Pest, 52 Vitest, tsc, build, e2e 13 of 13, `/portal` visual diff 0.00% at 1280 and 375, site visual diff 68 of 68.
- Follow-up: the log-in error is kept as a label key, so a language switch translates it, and the query effect no longer reruns on a switch. A wrong password shows the bilingual `badLogin` label, not the API's English message: a deliberate change from the plan's wording.
