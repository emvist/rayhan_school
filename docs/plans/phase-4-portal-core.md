# Step 4: Portal core (Phase 4)

Goal: staff and students log in to a portal that looks like the old demo (`../rayhan-school-college-v3/portal/`) and run the daily work on real data: users and permissions, academic setup, students (with CSV import), attendance with absence SMS, notices, admission enquiries and contact messages, the student's own pages, staff and website content, settings, the audit log and backups.

Spec: `DEVELOPMENT_PROGRESS.md` section 7, `../rayhan-school-college-v3/backend/README.md` and `API.md` (Admin and Super Admin tables), `portal/index.html`, `app.html`, `portal.js` (menus, views, labels), `portal.css`.

## Global Constraints

- Everything from `phase-2-api-foundation.md` and `phase-3-public-api.md` Global Constraints still holds: `/api/v1`, the one error shape, UTC in the DB and ISO 8601 with an offset out, raw data out (no Bangla digits or money formatting in the API), `staff.nid` and `guardians.nid` never in a Resource, Resources list fields one by one.
- Do not edit `../rayhan-school-college-v3/`, `style.css` or `portal.css` (copied byte-for-byte). Keep the old portal's class names. No UI kit, no state library, no new npm package.
- Do not re-run `tools/convert-site.mjs` or `tools/extract-content.mjs`.
- **Permissions:** every admin route has `can:<code>` middleware with the codes already seeded in `RoleAndPermissionSeeder` (`students.view`, `students.edit`, `admissions.view`, `admissions.edit`, `attendance.view`, `attendance.mark`, `notices.publish`, `messages.view`, `users.manage`, `roles.manage`, `academic.manage`). Super Admin passes every check (`Gate::before`). One new permission code in this step: `website.manage` (T4.8, Super Admin only by default). The others used: `staff.view`, `settings.manage`, `audit.view`, `backups.run` (already seeded).
- **Every write** (POST, PUT, PATCH, DELETE) calls `AuditLogger::log()` with the action and the subject. Secrets (passwords) never go in `details`.
- **Portal pages fetch in the browser** (cPanel: no Node). Each portal route prerenders an empty shell; data comes from the API after `/auth/me`.
- **Two languages in one portal page** (unlike the site): labels come from `web/src/lang/portal.ts` (the old `portal.js` `L` table, both languages). Bangla is the default; the switch is kept in `localStorage['rsc_portal_lang']`, as the old portal did.
- Lists that can grow (students, enquiries, messages, notices, users) are paginated, 25 per page, Laravel `meta` and `links`. Small fixed lists (classes, sections, subjects, sessions, roles) come back whole.
- Checks are commands that print PASS/FAIL: Pest, Vitest, `tsc`, `npm run build`, and the Playwright scripts in `tools/e2e/`.

## File Structure

```text
api/
  routes/api.php                                  admin and super admin groups
  app/Http/Controllers/Api/V1/SuperAdmin/         UserController, RolePermissionController,
                                                  AcademicSessionController, SectionController, SubjectController (T4.2, T4.3)
  app/Http/Controllers/Api/V1/Admin/              ClassController (read), StudentController, StudentImportController,
                                                  AttendanceController, NoticeController, AdmissionEnquiryController,
                                                  ContactMessageController, DashboardController (T4.3 to T4.6)
  app/Http/Resources/Admin/                       one Resource per model above
  app/Models/                                     AcademicSession, SchoolClass, Section, Subject, Student, Guardian,
                                                  Enrollment, Attendance, SmsLog
  app/Services/TemporaryPassword.php              8-digit temporary passwords (T4.2)
  app/Services/StudentImporter.php                CSV parse, check, write (T4.4)
  app/Services/Sms/SmsSender.php, LogSmsSender.php   SMS interface and the default driver (T4.5)
  app/Services/BackupService.php                  pure-PHP SQL dump and prune (T4.9)
  app/Http/Controllers/Api/V1/Student/            MeController (T4.7)
  app/Http/Controllers/Api/V1/Admin/              StaffController, GalleryController (T4.8)
  app/Http/Controllers/Api/V1/SuperAdmin/         SettingController, AuditLogController, BackupController (T4.9)
  app/Jobs/SendAbsenceSms.php                     (T4.5)
  config/sms.php                                  SMS_DRIVER=log (T4.5)
  routes/console.php                              schedule: queue:work --stop-when-empty every minute (T4.5)
  tests/Feature/Admin/, tests/Feature/SuperAdmin/
web/
  public/portal/portal.css                        copy of the old portal.css, served at /portal/portal.css so its
                                                  `../assets/images/...` URL still resolves (T4.1)
  src/root.tsx                                    site CSS links move into SiteLayout, so portal pages load portal.css only (T4.1)
  src/routes.ts                                   one hand edit: ...portalRoutes (T4.1)
  src/portal/routes.ts                            portal route list (T4.1)
  src/portal/menus.ts                             MENUS per portal, filtered by permission (T4.1)
  src/portal/session.tsx                          SessionProvider, useSession() (T4.1)
  src/lang/portal.ts                              bn/en labels (T4.1, grows per task)
  src/layouts/PortalLayout.tsx                    sidebar, topbar, modal, toast (T4.1)
  src/pages/portal/Login.tsx, ChangePassword.tsx, ComingSoon.tsx
  src/pages/portal/student/*.tsx, admin/*.tsx, superadmin/*.tsx   one file per menu view
  src/lib/api.ts                                  adds apiSend (PUT/PATCH/DELETE) and apiUpload (FormData)
tools/
  serve-build.mjs                                 serves web/build/client and proxies /api, /sanctum to :8000 (T4.1)
  e2e/*.mjs                                       Playwright checks, print PASS/FAIL (one per task)
```

## Decisions (2026-12-03, approved by the user)

1. **Routes.** `/portal` is the log-in page (role tabs as in the old page; `?role=` from the site's login cards preselects a tab). After log-in the user goes to `user.portal`: `/portal/student/<view>`, `/portal/admin/<view>` or `/portal/superadmin/<view>`. A user who opens another portal's URL is sent to their own dashboard.
2. **Menus.** The old `MENUS`: student 9, admin 10, super admin 13 items, same order and icons. An admin item is shown when the user has any one of its permissions (teacher and accountant use the admin portal): students `students.view`; admissions `admissions.view`; attendance `attendance.view, attendance.mark`; exams `exams.manage, exams.enter_marks, exams.verify, exams.publish`; fees `fees.view, fees.collect`; notices `notices.publish`; staff `staff.view`; messages `messages.view`; reports `reports.view`; dashboard always. Items whose feature belongs to a later step open a `ComingSoon` card naming the step: exams and results (Step 5), fees and fee structure (Step 6), routine, homework and library (Step 7), reports (Step 5, with results).
3. **Demo log-ins box** on the log-in page is dropped (demo accounts go before launch). The visual diff hides `.demo-creds` on the old page.
4. **Session.** Sanctum cookie. `useSession()` calls `/auth/me` once. A 419 (stale CSRF token, e.g. after a password reset) makes `api.ts` fetch `/sanctum/csrf-cookie` again and retry once; a 401, or a second 419, sends the user to `/portal` with "Session ended, log in again"; `must_change_password` sends them to `ChangePassword` before any other page.
5. **Temporary passwords.** New users, new students and password resets get a random 8-digit password, shown once in the response and never stored in plain text or the audit log; `must_change_password = true`.
6. **Student import.** UTF-8 CSV (Excel "CSV UTF-8"), BOM and Windows line ends accepted, max 1000 rows and 2 MB. Fixed header (below). Two calls: `dry_run=1` checks every row and returns the errors; the real run is all-or-nothing in one transaction. A guardian with the same phone is reused, so siblings share one guardian row. **Log-ins are a separate step:** one argon2id hash takes about 0.5 s on the dev PC (measured 2026-12-03), so 1000 log-ins cannot be made in one cPanel request. `POST /students/logins {section_id}` creates up to 40 missing student log-ins per call (`username = student_code`, temporary password) and returns their slips and the number still missing; the UI repeats the call until none are missing, then offers one CSV `student_code,name_en,class,section,roll,password` to print slips.
7. **SMS.** `SmsSender` interface. Default driver `log` writes `sms_log` with status `logged` and sends nothing; a real Bangladeshi provider is added when the school picks one (`SMS_DRIVER`, keys in `.env`). Absence SMS: only status `A`, at most one per enrollment per day (`attendance.sms_sent`), queued on the `database` queue; the scheduler runs `queue:work --stop-when-empty` every minute with `withoutOverlapping()` (cPanel cron).
8. **Attendance rights.** A teacher marks only sections where `sections.class_teacher_id` is their staff row (`staff.user_id`), and only for today (Asia/Dhaka). Others with `attendance.mark` mark any section, any date up to today. Saving again replaces the day's rows.
9. **Notice attachments.** PDF only, max 5 MB, `public` disk under `notices/`. Website visibility stays the T3.1 rule (`audience = public`, `published_at <= now`).
10. **Safety rules for users.** Nobody can disable themselves or change their own role. The last active Super Admin cannot be disabled or demoted (409 `conflict`). The `superadmin` role's permissions cannot be edited (it passes every check). Only a Super Admin may give or take the `superadmin` role, or edit, disable or reset a Super Admin account, even if another role is granted `users.manage` or `roles.manage` (403).
11. **SMS text** (2026-12-03, user): keep the full Bangla absence text below; it is 2 SMS parts per absent student.
12. **Extra scope** (2026-12-03, user): Step 4 also builds the student's profile, attendance and notices (T4.7), the staff list and website content (T4.8), and settings, the audit log viewer and backups (T4.9).

Student CSV header (exact order):
`student_code,name_bn,name_en,gender,dob,class_code,section,version,shift,roll,grp,guardian_name,guardian_relation,guardian_phone`
(`gender` male/female; `dob` YYYY-MM-DD or empty; `version` bangla/english; `shift` morning/day/college; `grp` none/science/business/humanities; `guardian_relation` father/mother/other; phone normalised as in T3.2.)

## Review Focus

- A teacher posts attendance for a section that is not theirs, or for yesterday: 403, nothing stored. (T4.5 test)
- A CSV saved by Excel (BOM, `\r\n`, Bangla names) imports with the names intact; one bad row in 500 stores nothing and names the row. (T4.4 test)
- Saving the same day's attendance twice sends no second SMS. (T4.5 test)
- Disabling the last Super Admin, or yourself: 409, account unchanged. (T4.2 test)
- The session ends while a page is open: the next menu click or Save goes to the log-in page with a message, not a blank page, a raw error or a 419. (T4.1 Vitest and e2e)
- An admin who was given `users.manage` tries to make themselves Super Admin or reset a Super Admin's password: 403. (T4.2 test)

---

## Task 1 (T4.1): Portal shell, log-in and menus

**Files:** `web/public/portal/portal.css`, `web/src/root.tsx`, `web/src/layouts/SiteLayout.tsx` (`links` export), `web/src/routes.ts` (one edit, header comment updated), `web/src/portal/{routes.ts,menus.ts,session.tsx}`, `web/src/lang/portal.ts`, `web/src/layouts/PortalLayout.tsx`, `web/src/pages/portal/{Login,ChangePassword,ComingSoon}.tsx`, a `Dashboard.tsx` placeholder per portal, `web/src/lib/api.ts`, `tools/serve-build.mjs`, `tools/e2e/portal-login.mjs`, `tools/visual-diff.mjs` (add the portal log-in page).

**Interfaces (produced):**
- `menuFor(portal: "student"|"admin"|"superadmin", permissions: string[]): MenuItem[]`, `type MenuItem = { view: string; icon: string; permissions?: string[]; step?: number }` (shown when the user has any of `permissions`; Decision 2).
- `useSession(): { user: Me; lang: "bn"|"en"; setLang; t(key): string; logout(): Promise<void> }`, `type Me` = the `UserResource` fields.
- `apiSend<T>(method: "PUT"|"PATCH"|"DELETE"|"POST", path, body?)`, `apiUpload<T>(path, form: FormData)`; both use the CSRF flow of `apiPost`. On 419 every call fetches `/sanctum/csrf-cookie` and retries once; a 401, or a second 419, fires `window` event `portal:unauthenticated`.

Steps:
- [ ] Vitest `menus.test.ts`: student 9, superadmin 13; admin with all permissions 10; teacher (`students.view, attendance.view, attendance.mark, exams.enter_marks`) sees dashboard, students, attendance, exams only; order equals the old `MENUS`.
- [ ] Vitest `api.test.ts`: 419 then 201 makes exactly two POSTs and a fresh csrf-cookie call; 419 twice fires `portal:unauthenticated`; 401 fires it at once.
- [ ] Vitest `session.test.tsx`: 401 from `/auth/me` renders the log-in redirect; `must_change_password: true` renders `ChangePassword` for any portal URL; wrong-portal URL redirects to the user's dashboard.
- [ ] Copy `portal.css` to `web/public/portal/` (check: `cmp` with the old file). Move the `style.css` and `site-fixes.css` links from `root.tsx` into `SiteLayout`'s `links` export; the site's prerendered HTML must stay the same (diff as in T3.3). Build `Login` from `portal/index.html` markup, `PortalLayout` from `app.html` markup (`.app`, `.side`, `nav`, `.topbar`, `.content`, `.modal`, `.toast`).
- [ ] `tools/e2e/portal-login.mjs` against `tools/serve-build.mjs` + `php artisan serve` (`SANCTUM_STATEFUL_DOMAINS` set to the serve-build host): each demo user logs in and lands on their portal; wrong password shows the API message; 6th wrong try shows the 429 text; logout returns to `/portal`; deleting the session cookie then clicking a menu item, and separately clicking Save on the change-password form, both show the log-in page with "Session ended"; `/portal` loads no `style.css`.
- [ ] Visual diff: `/portal` vs old `portal/index.html` at 1280 and 375 PASS (with `.demo-creds` hidden on the old page).
- [ ] Pest (unchanged), Vitest, `tsc`, build, `visual-diff.mjs` all site pages still PASS.

## Task 2 (T4.2): Users and permission matrix

**Endpoints** (`users.manage` unless noted):
- `GET /users?role=&q=&page=`: `id, username, name, role, phone, email, is_active, last_login_at`.
- `POST /users` `{username, name, role, phone?, email?}`: 201 with the user and `temporary_password`. Role `student` is refused here (students come from T4.4).
- `PATCH /users/{id}` `{name?, role?, phone?, email?, is_active?}`.
- `POST /users/{id}/reset-password`: new `temporary_password`, `must_change_password = true`, the user's tokens and sessions revoked.
- `GET /roles` (`roles.manage`): roles with their permission codes. `PUT /roles/{code}/permissions` `{permissions: string[]}` replaces the set; unknown code 422; `superadmin` 409.

**Interfaces (produced):** `TemporaryPassword::make(): string` (8 digits, `random_int`).

Steps:
- [ ] Pest `tests/Feature/SuperAdmin/UserTest.php`: list filters and pagination; create returns an 8-digit password that logs in and is forced to change; duplicate username 422; admin without `users.manage` 403; reset revokes an existing token (next call 401); self-disable 409; last Super Admin disable or demote 409; an admin granted `users.manage` cannot create a superadmin, promote anyone (themselves included) to superadmin, or PATCH or reset a superadmin (403); password never in `audit_logs.details`.
- [ ] Pest `RolePermissionTest.php`: replace set; `/auth/me` of a user with that role shows the new codes; unknown code 422; superadmin 409; audit row with old and new sets.
- [ ] Implement controllers, Resources, routes.
- [ ] UI `superadmin/Users.tsx` (table, filter, New user modal, enable/disable, reset with the password shown once) and `superadmin/Permissions.tsx` (matrix: rows = permissions grouped by `module`, columns = roles, checkboxes, Save per role).
- [ ] `tools/e2e/users.mjs`: create a teacher, log in as them, forced change, see the teacher menu; untick `attendance.view` for teacher, the menu item disappears after reload.

## Task 3 (T4.3): Academic setup

**Endpoints:** `GET /classes` (any signed-in staff: classes with their subjects); `academic.manage` for the rest:
- `GET/POST/PUT /sessions`: `name, scope, starts_on, ends_on, is_current`. School scope must be 1 Jan to 31 Dec of one year, college 1 Jul to 30 Jun; `is_current = true` clears the other current session of the same scope.
- `GET/POST/PUT/DELETE /sections`: `class_id, name, version, shift, class_teacher_id`. Duplicate (class, name, version, shift) 422; English version only for PG to V (as T3.2); delete with enrollments 409.
- `GET/POST/PUT /subjects`, `PUT /classes/{code}/subjects` `{rows:[{subject_id, grp, is_optional, full_marks, pass_marks}]}` replaces the class's set.

Steps:
- [ ] Pest `AcademicSetupTest.php` for every rule above, plus a Bangla subject name round-trip and 403 for `admin` without `academic.manage`.
- [ ] Implement; models `AcademicSession`, `SchoolClass` (`$table = 'classes'`), `Section`, `Subject`.
- [ ] UI `superadmin/AcademicSetup.tsx`: tabs Sessions / Sections / Subjects, as the old view's cards.
- [ ] `tools/e2e/academic.mjs`: add the 2027 school session, make it current, add section "Meson" to class VI with a class teacher, add a subject to VI.

## Task 4 (T4.4): Students and CSV import

**Endpoints:**
- `GET /students?class_code=&section_id=&q=&status=&page=` (`students.view`): `id, student_code, name_bn, name_en, gender, status, class_code, section, roll, guardian_phone` (current session).
- `POST /students`, `PUT /students/{id}` (`students.edit`): student, primary guardian and current enrollment in one call; create also makes the log-in and returns `temporary_password`.
- `DELETE /students/{id}` (`students.edit`): sets `status = cancelled` and disables the log-in; no row is deleted.
- `POST /students/import?dry_run=1|0` (`students.edit`, multipart `file`): `{rows, created, errors:[{row, field, message}]}`. No log-ins are made here.
- `POST /students/logins` (`students.edit`) `{section_id}`: up to 40 new log-ins for students of that section who have none; `{slips:[{student_code, name_en, class, section, roll, password}], remaining}`.

**Interfaces (produced):** `StudentImporter::check(UploadedFile $file): ImportReport`, `StudentImporter::import(UploadedFile $file): ImportReport`; `ImportReport { int $rows; array $errors; array $created }`.

Steps:
- [ ] Fixtures `tests/Fixtures/students-ok.csv` (Excel BOM, `\r\n`, Bangla names, 3 rows) and `students-bad.csv` (one bad phone at row 3, one unknown section at row 5).
- [ ] Pest `StudentImportTest.php`: dry run stores nothing; ok file creates 3 students, guardians and enrollments, names byte-equal; two rows with the same guardian phone share one guardian; bad file stores nothing and reports rows 3 and 5; duplicate `student_code` or `roll` in the file or the DB is an error; header in the wrong order 422; 1001 rows 422; a teacher (no `students.edit`) 403.
- [ ] Pest `StudentTest.php`: list filters, create, edit, cancel; guardian `nid` never in the body. `StudentLoginTest.php`: 45 students without log-ins give 40 then 5, `remaining` 5 then 0; a third call makes none; each password logs in and is forced to change.
- [ ] Implement; models `Student`, `Guardian`, `Enrollment`.
- [ ] UI `admin/Students.tsx` (old students view: filters, table, add/edit modal), the Import modal (choose file, Check, error table, Import) and "Make log-ins" per section (repeats until `remaining` is 0, then downloads the slips CSV).
- [ ] `tools/e2e/students.mjs`: import the ok fixture through the UI, make log-ins, the slips CSV downloads, one new student logs in and is forced to change the password.

## Task 5 (T4.5): Attendance and absence SMS

**Endpoints:**
- `GET /attendance?section_id=&date=` (`attendance.view`): enrollments of the section in the current session (roll, name) with that day's status or null.
- `PUT /attendance` (`attendance.mark`) `{section_id, date, rows:[{enrollment_id, status}]}`; status `P|A|L|E`; every row must belong to the section; rights as Decision 8.

**Interfaces (produced):** `interface SmsSender { public function send(string $phone, string $message, string $purpose): void; }`, bound in `AppServiceProvider` from `config('sms.driver')`; `LogSmsSender` writes `sms_log`. `SendAbsenceSms(int $enrollmentId, string $date)` job.

Absence SMS text (Bangla is Unicode SMS: 70 characters for one part, 67 per part after that; this text is 2 parts, accepted by the user):
`রায়হান স্কুল এন্ড কলেজ: আপনার সন্তান {name_bn} (রোল {roll}) আজ {date} তারিখে বিদ্যালয়ে অনুপস্থিত।` (`date` as DD-MM-YYYY, Bangla digits.)

Steps:
- [ ] Pest `AttendanceTest.php`: save and read back; teacher of the section today 200, other section 403, yesterday 403; admin yesterday 200; tomorrow 422; at 19:00 UTC (`travelTo`) a teacher may mark the next Dhaka date and not the UTC date; foreign enrollment 422; `Queue::fake()` shows one job per `A`, none for `P/L/E`; saving again pushes no new job for rows already `sms_sent`.
- [ ] Pest `AbsenceSmsTest.php`: the job writes one `sms_log` row (purpose `absence`, the guardian's phone, the text above) and sets `sms_sent`; a student without a guardian phone logs nothing and does not fail.
- [ ] Implement; `routes/console.php` schedule entry with `withoutOverlapping()`; `config/sms.php`; `.env.example` gets `SMS_DRIVER=log`.
- [ ] UI `admin/Attendance.tsx` (old view: class/section/date pickers, roll list with P/A/L/E buttons, "All present", Save, counts).
- [ ] `tools/e2e/attendance.mjs`: teacher marks two absent, `php artisan queue:work --stop-when-empty` then `sms_log` has 2 rows; save again, still 2.

## Task 6 (T4.6): Notices, enquiries, messages and dashboards

**Endpoints:**
- `GET/POST/PUT/DELETE /admin/notices` (`notices.publish`): all notices including drafts, `audience`, `published_at` (null = draft, future = scheduled), multipart `attachment` (Decision 9). The public `/notices` routes stay as they are.
- `GET /admission-enquiries?status=&page=` (`admissions.view`), `PATCH /admission-enquiries/{id}` `{status}` (`admissions.edit`, sets `handled_by`).
- `GET /contact-messages?unread=&page=` (`messages.view`), `PATCH /contact-messages/{id}` `{is_read}` (`messages.view`).
- `GET /dashboard` (any staff): counts the user may see: `students`, `present_today_percent`, `new_enquiries`, `unread_messages`, `users` (super admin only); a count the user has no permission for is left out.

Steps:
- [ ] Pest `AdminNoticeTest.php`: draft hidden from public `/notices`, scheduled appears after its time (`travelTo`), non-PDF or over 5 MB 422, attachment URL public; 403 without `notices.publish`.
- [ ] Pest `EnquiryAndMessageTest.php`: filters, status change sets `handled_by`, unknown status 422, mark read; 403s; the enquiry body never has a field the form did not post.
- [ ] Pest `DashboardTest.php`: keys per role (teacher sees `students` and `present_today_percent` only).
- [ ] UI `admin/Notices.tsx`, `admin/Admissions.tsx` (status chips as the old `chip()`), `admin/Messages.tsx`, and the admin and super admin `Dashboard.tsx` KPI cards (old `kpi()` markup).
- [ ] `tools/e2e/office.mjs`: post a contact message on the site, it shows as unread in the portal and the dashboard count drops after reading; publish a notice and see it on `/notice`.

## Task 7 (T4.7): Student pages

**Endpoints** (signed-in student, own data only; any other role 403):
- `GET /me/profile`: student fields, current class, section, roll, version, shift, guardians (name, relation, phone). No `nid`.
- `GET /me/attendance?month=YYYY-MM`: `[{date, status}]` for the month plus counts `P, A, L, E`; default the current Dhaka month; a month before the student's first enrollment gives an empty list.
- `GET /me/notices?page=`: published notices with audience `public` or `students`, newest first, 10 per page.

Steps:
- [ ] Pest `tests/Feature/Student/MeTest.php`: a student sees only their own rows (two students, two sections); `staff`-audience and draft notices never show; bad month format 422; an admin calling `/me/*` gets 403.
- [ ] UI `student/Dashboard.tsx` (this month's attendance percent, last 5 notices), `student/Profile.tsx`, `student/Attendance.tsx` (old calendar view: month grid, Friday and Saturday shown as holidays, P/A/L counts), `student/Notices.tsx`.
- [ ] `tools/e2e/student.mjs`: the demo student logs in, sees a day marked absent in T4.5's data on the calendar, and a students-only notice.

## Task 8 (T4.8): Staff list and website content

**Endpoints:**
- `GET /staff?q=&page=` (`staff.view`): `id, name_bn, name_en, designation_bn, designation_en, department_bn, department_en, phone, show_on_website, sort_order, website_group, has_user` (phone is admin-only data, so this route is never public).
- `POST /staff`, `PUT /staff/{id}`, `DELETE /staff/{id}` (`website.manage`): the T3.3 staff fields plus `phone`, `nid` (write-only: never returned; the Resource sends `has_nid: true|false`), photo upload (jpg/png/webp, max 2 MB, `public` disk `staff/`). Delete is refused (409) when the staff row is a class teacher or has a log-in; hide it with `show_on_website = false` instead.
- `PUT /staff/order` (`website.manage`) `{ids: int[]}`: sets `sort_order` 1..n for the website list.
- `GET/POST/PUT/DELETE /admin/gallery` (`website.manage`): items with `caption_bn, caption_en, categories[], taken_on`, photo upload as above (`gallery/`), categories from `GalleryItem::CATEGORIES`.

Steps:
- [ ] Pest `StaffTest.php`: `staff.view` sees phones, the public `/teachers` still never does; `nid` set through PUT is stored encrypted and never in any response; delete rules 409; reorder changes `/teachers` order; 403 for `website.manage` routes without it.
- [ ] Pest `AdminGalleryTest.php`: upload, unknown category 422, non-image 422, the new item first in public `/gallery`.
- [ ] Seeder: add `website.manage` to `RoleAndPermissionSeeder` (no role gets it; Super Admin passes anyway).
- [ ] UI `admin/Staff.tsx` (list for `staff.view`), `superadmin/Website.tsx` (tabs Teachers / Gallery: edit, photo, up/down order, show on website).
- [ ] `tools/e2e/website.mjs`: hide a teacher and add a photo in the portal; `/teachers` and `/gallery` on the site reflect both.

## Task 9 (T4.9): Settings, audit log and backups

**Endpoints:**
- `GET /settings` (any staff), `PUT /settings` (`settings.manage`): fixed keys `name_bn, name_en, eiin, school_code, college_code, phone, email, address, sms_provider_name, payment_provider_name`; unknown key 422. Secrets stay in `.env` and never in this table.
- `GET /audit-logs?from=&to=&user_id=&action=&page=` (`audit.view`): `id, at, user (id, username), action, subject_type, subject_id, details, ip`; 50 per page, newest first.
- `GET /backups`, `POST /backups` (`backups.run`): a pure-PHP dump of every table (no `mysqldump`: cPanel may block `exec`) to `storage/app/backups/rayhan-YYYYMMDD-HHMM.sql.gz`; `GET /backups/{name}` downloads it (`backups.run`). The scheduler makes one every night at 02:00 Dhaka and deletes files older than 30 days. Off-site copies are not in this step.

**Interfaces (produced):** `BackupService::dump(): string` (file name), `BackupService::prune(int $days = 30): int`.

Steps:
- [ ] Pest `SettingsTest.php`: read, update, unknown key 422, 403 without `settings.manage`, audit row.
- [ ] Pest `AuditLogViewTest.php`: filters by date (Dhaka day boundaries given as UTC), user and action; 403 without `audit.view`.
- [ ] Pest `BackupTest.php`: dump of the test DB restores into a scratch schema with the same row counts and byte-equal Bangla text; file name pattern; prune keeps a 29-day-old file and deletes a 31-day-old one; download of `../.env` style names 404.
- [ ] UI `superadmin/Settings.tsx`, `superadmin/Audit.tsx` (old audit table with filters), `superadmin/Backup.tsx` (list, Make backup now, download).
- [ ] Step end: full Pest, Vitest, `tsc`, build, site visual diff all PASS, all `tools/e2e/*.mjs` PASS; tick section 7; merge `develop` into `main` (ask first).
