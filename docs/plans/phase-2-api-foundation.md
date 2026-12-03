# Phase 2: API Foundation Implementation Plan

> **For agentic workers:** Use superpowers:executing-plans (native). Do one task per session, then tick it in `docs/DEVELOPMENT_PROGRESS.md`, add a log entry and stop. Steps use checkbox (`- [ ]`) syntax.

**Goal:** A Laravel 13 API in `api/` on local MySQL, with the full database from the old `schema.sql`, login (session cookie for the web, bearer token for the app), a login limit, permission checks from `role_permissions`, an audit log, and Pest tests for all of it. No public content endpoints yet (Phase 3).

**Architecture:** Plain Laravel 13 skeleton in `api/`. `php artisan install:api` adds Sanctum and `routes/api.php`; every route sits under the `/api/v1` prefix. One error shape for every failure, set in `bootstrap/app.php`. Roles and permissions live in the database (from `schema.sql`), and one `Gate::before` plus `Gate::define` per permission code reads them. Super Admin passes every check.

**Tech Stack:** PHP 8.3.16, Composer 2.8.5, Laravel 13, Sanctum 4, Pest, MySQL 8.0.30 (Laragon, `D:\laragon\bin\mysql\mysql-8.0.30-winx64`), utf8mb4.

**Spec:** `../ARCHITECTURE.md`, `../DEVELOPMENT_PROGRESS.md` (Step 2), old backend `../../../rayhan-school-college-v3/backend/` (`schema.sql`, `API.md`, `README.md`).

## Global Constraints

- Do not edit `../rayhan-school-college-v3/`. Read `schema.sql` and `API.md` only for the task that needs them.
- Database: `rayhan_school` for development, `rayhan_school_test` for Pest. Both `utf8mb4` / `utf8mb4_unicode_ci`. Tests run on MySQL, not SQLite, so they see the same SQL as production.
- Sessions, cache and queue use the `database` driver (cPanel: no Redis, no worker).
- All routes under `/api/v1`. Errors are always `{ "error": { "code": "...", "message": "..." } }` with HTTP 400/401/403/404/409/422/429/500 (ARCHITECTURE rule 6).
- Raw data out: numbers and ISO 8601 dates. No Bangla formatting in the API.
- `staff.nid` is cast `encrypted` and never appears in a Resource.
- Never commit `api/.env`, `api/vendor/` or `api/storage/` content. Commit `api/.env.example` with no secrets.
- Add a Composer package only when the task needs it.

## File Structure

```text
rayhan/
  api/
    .env.example                 MySQL, database session/cache/queue, SANCTUM_STATEFUL_DOMAINS
    bootstrap/app.php            api routes with prefix 'api/v1', statefulApi(), JSON error renderer
    routes/api.php               GET /health (T2.1), /auth/* (T2.3)
    config/cors.php              supports_credentials for the web dev server (T2.3)
    app/Http/Controllers/Api/V1/AuthController.php      (T2.3)
    app/Http/Resources/UserResource.php                 (T2.3)
    app/Providers/AppServiceProvider.php                Gate::before + Gate per permission (T2.4)
    app/Models/                  Role, Permission, User, LoginAttempt, AuditLog, ... (T2.2)
    app/Services/AuditLogger.php                        (T2.4)
    database/migrations/         one file per schema.sql table (T2.2)
    database/seeders/            roles, permissions, role_permissions, demo users (T2.2)
    tests/Feature/HealthTest.php                        (T2.1)
    tests/Feature/Auth/*, Permission/*                  (T2.5)
    phpunit.xml                  DB_DATABASE=rayhan_school_test
```

## Review Focus

- `utf8mb4` everywhere: Bangla names must round-trip (T2.2 test).
- The login limit: 5 failures in 15 minutes per username+IP, 20 per IP, 30 per username, gives 429 (T2.3).
- Log-in errors never reveal whether a username exists, its role, or that it is inactive: one 401 message for all (T2.3).
- A web login must use the session cookie + CSRF, never a token stored in `localStorage` (T2.3).
- Super Admin passes every Gate; any other role passes only codes in `role_permissions` (T2.4).
- The audit log must not store passwords or tokens (T2.4).
- Permission codes do not limit data. For Phase 4 (in `app/Services/`): a teacher may mark attendance, enter marks and post homework only for their own sections and subjects (`sections.class_teacher_id`, `routine_slots.teacher_id`); marks are verified by someone other than `marks.entered_by`.

---

### Task 1 (T2.1): Scaffold `api/` on local MySQL

**Files:** Create `api/` (skeleton), `api/.env.example` (edit), `api/bootstrap/app.php` (edit), `api/routes/api.php`, `api/phpunit.xml` (edit), `api/tests/Feature/HealthTest.php`.

**Interfaces:**

- Produces: `GET /api/v1/health` returns `200 {"status":"ok"}`. An unknown `/api/v1/*` path returns `404 {"error":{"code":"not_found","message":"..."}}`. `php artisan test` runs Pest on `rayhan_school_test`.

- [ ] **Step 1:** Verify MySQL: `mysql -u <user> -p -e "SELECT VERSION()"`. Expected: `8.0.x`. `rayhan_school` exists (made by the user); create `rayhan_school_test` and set both to `CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`.
- [ ] **Step 2:** In `rayhan/`, run `composer create-project laravel/laravel:^13.0 api`. In `api/`, set `.env` and `.env.example` to `DB_CONNECTION=mysql`, `DB_DATABASE=rayhan_school`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `APP_URL=http://localhost:8000`.
- [ ] **Step 3:** Run `php artisan install:api` (adds Sanctum and `routes/api.php`). Then `composer remove --dev phpunit/phpunit` if needed and `composer require --dev pestphp/pest pestphp/pest-plugin-laravel --with-all-dependencies`, then `./vendor/bin/pest --init`.
- [ ] **Step 4:** In `bootstrap/app.php`, set `api: __DIR__.'/../routes/api.php'` with `apiPrefix: 'api/v1'`, call `$middleware->statefulApi()`, and render every exception on `api/*` as the error shape (`ValidationException` 422 `validation_failed` with `fields`, `AuthenticationException` 401 `unauthenticated`, `AuthorizationException` 403 `forbidden`, `NotFoundHttpException`/`ModelNotFoundException` 404 `not_found`, `ThrottleRequestsException` 429 `too_many_requests`, other `HttpException` by status, else 500 `server_error`).
- [ ] **Step 5:** Add `Route::get('/health', fn () => ['status' => 'ok']);` in `routes/api.php`. Write `tests/Feature/HealthTest.php`: health returns 200 JSON, unknown path returns 404 in the error shape.
- [ ] **Step 6:** Set `DB_DATABASE=rayhan_school_test` in `phpunit.xml` (MySQL, not SQLite). Run `php artisan migrate` and `php artisan test`. Expected: migrations run on `rayhan_school`, all tests pass.
- [ ] **Step 7:** Check `git status`: no `api/.env`, `api/vendor/` or `api/storage/logs/*.log` staged. Tick T2.1, add a log entry, commit.

### Task 2 (T2.2): Migrations and seeders from `schema.sql`

**Files:** Create `api/database/migrations/*` (33 tables), `api/app/Models/*`, `api/database/seeders/*`, `api/tests/Feature/SchemaTest.php`.

- [ ] **Step 1:** Read `schema.sql`. Replace the default `users` migration with the school `users` table; keep Laravel's `sessions`, `cache`, `jobs` and Sanctum's `personal_access_tokens`.
- [ ] **Step 2:** One migration per table, in foreign-key order: `roles, permissions, role_permissions, users, login_attempts, academic_sessions, classes, sections, subjects, class_subjects, staff, students, guardians, student_guardians, enrollments, attendance, routine_slots, homework, exams, marks, fee_heads, fee_structures, invoices, payments, notices, admission_enquiries, contact_messages, gallery_items, sms_log, books, book_issues, settings, audit_logs`.
- [ ] **Step 3:** Seed roles, permission codes and `role_permissions` from `schema.sql`, plus one demo user per role (marked for deletion before launch).
- Done as 8 migrations grouped by `schema.sql` section (not one per table). Models only for `User`, `Role`, `Permission`, `Staff`; the rest come with the task that uses them.
- [ ] **Step 4:** Test: `migrate:fresh --seed` passes; a Bangla name round-trips unchanged; `staff.nid` is stored encrypted.

### Task 3 (T2.3): Auth endpoints and the login limit

**Files:** `AuthController.php`, `UserResource.php`, `routes/api.php`, `config/cors.php`, `app/Providers/AppServiceProvider.php` (rate limiter).

- [ ] Endpoints from `API.md`: `POST /auth/login` `{username, password, role?}`, `POST /auth/logout`, `GET /auth/me` (user, role, permission codes), `POST /auth/password`. Web: session cookie after `GET /sanctum/csrf-cookie`. App: `device_name` in the body returns a bearer token.
- [ ] Passwords: set `HASH_DRIVER=argon2id` (backend/README.md; PHP has `PASSWORD_ARGON2ID`). Laravel's `hashing.verify` rejects a bcrypt hash under the argon driver, so re-run `php artisan db:seed` after the switch: only the local demo users have bcrypt hashes.
- [ ] Portal is chosen by the account's role, not by the log-in tab (user decision, 2026-12-03). The page keeps its 3 tabs (Student, Admin, Super Admin) for the design; the tab only changes the label and demo hint. The API accepts `role` but ignores it, so a wrong tab is not a failed log-in and does not count toward the limit. `/auth/login` and `/auth/me` return `portal`: `student` → `student`; `admin`, `teacher`, `accountant` → `admin` (menus follow permission codes); `superadmin` → `superadmin`. `guardian` log-in is refused (same 401 as a wrong password) until guardian log-in is switched on. An inactive user (`is_active = false`) gets the same 401.
- [ ] Login limit, recorded in `login_attempts`: 5 failures per 15 minutes per username **and IP pair** (so a stranger cannot lock a student out by typing their ID), plus 20 failures per IP across usernames (not 5: a school office shares one IP), plus 30 failures per username from all IPs (user decision, 2026-12-03). A success clears the pair and the username counts. A locked try returns 429 with `Retry-After`.
- [ ] `must_change_password` users can only call `/auth/password`, `/auth/me` and `/auth/logout`.
- [ ] `POST /auth/forgot` (SMS OTP) waits for `SmsService` in a later phase.

### Task 4 (T2.4): Permission Gate and audit log

**Files:** `AppServiceProvider.php`, `app/Services/AuditLogger.php`, `app/Models/AuditLog.php`.

- [ ] `Gate::before`: Super Admin returns `true`; any other dotted ability is a permission code, allowed only if the user's role has it (cached per request). Done without one `Gate::define` per code, which would query the database on every boot, even before migrations.
- [ ] Routes use `->can('<code>')`. A missing permission gives 403 in the error shape.
- [ ] `AuditLogger::log(action, subject, changes)` writes user, IP, action and changed fields; it drops `password`, `token` and `nid` keys. Log in, log out and failed logins are audited.

### Task 5 (T2.5): Auth and permission tests

**Files:** `tests/Feature/Auth/*`, `tests/Feature/Permission/*`.

- [ ] Login success (cookie and token), wrong password, wrong role, 429 after 5 failures, logout, `/auth/me`, forced password change.
- [ ] Each seeded role: allowed and denied permission codes; Super Admin passes all.
- [ ] Audit rows exist for login/logout and never contain a password or token.
- [ ] Every error response matches the error shape.
