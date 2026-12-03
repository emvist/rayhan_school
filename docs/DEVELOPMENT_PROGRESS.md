# Rayhan School & College
# DEVELOPMENT_PROGRESS.md
## Development Status and Implementation Roadmap

**Version:** 1.0
**Last updated:** 3 December 2026
**Current stage:** Step 4 in progress (`docs/plans/phase-4-portal-core.md`): T4.1 done. Step 3 is done apart from the deferred deploy (T3.4).
**Governing specification:** `../rayhan-school-college-v3/` (old site and `backend/` design, reference only) and `docs/ARCHITECTURE.md`

---

# 1. PROJECT SUMMARY

The static website of Rayhan School & College (17 pages in Bangla and English) is rebuilt as a React + TypeScript frontend and a Laravel API. The design stays identical to the old site.

The same API serves the Student, Admin and Super Admin portals, and later a mobile app.

Hosting is cPanel.

# 2. DEVELOPMENT ENVIRONMENT

| Component | Version | Status |
|---|---|---|
| Operating System | Windows 10 Pro | Ready |
| PHP | 8.3.16 | Ready |
| Composer | 2.8.5 | Ready |
| Node.js | 22.18.0 | Ready |
| npm | 10.9.3 | Ready |
| Git | 2.52.0 | Ready |
| MySQL | Not verified | Check before Step 2 |
| Claude Code + Caveman | Installed | Ready |

Project location: `D:\Rayhan school\rayhan`
Reference (never edit): `D:\Rayhan school\rayhan-school-college-v3`

# 3. PROJECT SETUP

- [x] Project folder created.
- [x] `CLAUDE.md`, `docs/ARCHITECTURE.md`, this file and `docs/IMPLEMENTATION_LOG.md` created.
- [x] Phase 1 detailed plan written: `docs/plans/phase-1-website-port.md`.
- [x] Git repository initialized (`main` + `develop`). Work happens on `develop`.
- [ ] GitHub remote. (Optional, later: the user maintains the project locally with git for now.)

Never commit `.env`, credentials, `vendor/`, `node_modules/` or build output.

# 4. PHASE 1: WEBSITE PORT

Status: Not started. Detailed plan: `docs/plans/phase-1-website-port.md`.

- [ ] All 34 pages (17 bn + 17 en) render in React.
- [ ] `style.css` reused byte-for-byte.
- [ ] Language switch keeps the page and the section.
- [ ] Menu, slider, gallery, lightbox, table search and reveal work as before.
- [ ] Pages prerendered to static HTML with their own title and meta.
- [x] Visual diff under 1% on every page at 1280 and 375.
- [ ] Old `.html` URLs redirect. (Deferred to launch.)

# 5. PHASE 2: API FOUNDATION

- [ ] Laravel 13 + Sanctum installed.
- [ ] `schema.sql` turned into migrations, plus seeders.
- [ ] Login, logout, me, password change, forgot password (OTP).
- [ ] Login limit of 5 per 15 minutes, forced first password change.
- [ ] Permission Gate reading `role_permissions`. Super Admin bypasses it.
- [ ] Audit log on every write.

# 6. PHASE 3: PUBLIC API AND LAUNCH

- [x] Notices, teachers, gallery endpoints (no phone, no NID).
- [ ] Vacancies endpoint. (Not built: no data or page yet.)
- [x] Admission and contact forms saved, with honeypot and rate limit.
- [x] Website wired to the API.
- [ ] `docs/DEPLOYMENT.md` written and tested. (Deferred: no live deploy for now.)
- [ ] Website live on cPanel with HTTPS. (Deferred.)

# 7. PHASE 4: PORTAL CORE

- [ ] Portal login, layout and role menus (9 / 10 / 13 items).
- [ ] Users and permission matrix.
- [ ] Academic sessions, classes, sections, subjects.
- [ ] Student import from CSV.
- [ ] Attendance with SMS to guardians of absent students.
- [ ] Notices admin, admission enquiries, contact messages.
- [ ] Student pages: profile, attendance, notices.
- [ ] Staff list and website content (teachers, gallery).
- [ ] Settings, audit log viewer, backups.

# 8. PHASE 5: EXAMS AND RESULTS

- [ ] Exams and marks entry.
- [ ] Marks verify and publish workflow.
- [ ] `GradeService`: creative 28/70 and MCQ 12/30 passed separately, any F gives GPA 0.
- [ ] Student results view.
- [ ] Progress-report PDF in Bangla (mPDF).

# 9. PHASE 6: FEES

- [ ] Monthly invoices on the 1st.
- [ ] Late fine Tk 10/day from the 9th to the 20th, then rolled over. Absence fine.
- [ ] Cash collection and receipt PDF.
- [ ] Dues and collection reports.

# 10. PHASE 7: MOBILE APP AND EXTRAS

- [ ] Expo app on `/api/v1` with token auth.
- [ ] Push notifications (FCM).
- [ ] Online payment (bKash / SSLCommerz).
- [ ] Library, homework, guardian login.

# 11. APPROVED TASK PLAN

This file is the human dashboard. Claude updates it but does not read it in full (see `CLAUDE.md`). This plan controls the build order. Sections 4 to 10 are feature checklists. Complete one task at a time. Each step gets a detailed plan in `docs/plans/` before it starts.

## Step 1: Website port (Phase 1)

- [x] T1.1 Scaffold `web/` (Vite + React Router v7 + TS) and copy the assets. (React Router 8 used: the current template.)
- [x] T1.2 Write the HTML-to-TSX converter with tests, and generate the 34 pages.
- [x] T1.3 Build `SiteLayout`, the language switch and the active menu.
- [x] T1.4 Port `site.js` to `lib/site-behaviors.ts`.
- [x] T1.5 Check the prerender output.
- [x] T1.6 Run the visual diff and fix it until every page passes.
- [ ] T1.7 Add `.htaccess` redirects for the old URLs. (Deferred to launch. Step 1 is done without it.)

## Step 2: API foundation (Phase 2)

- [x] T2.1 Scaffold `api/` (Laravel 13, Sanctum, Pest) on local MySQL.
- [x] T2.2 Migrations and seeders from `schema.sql`.
- [x] T2.3 Auth endpoints and the login limit.
- [x] T2.4 Permission Gate and audit log.
- [x] T2.5 Auth and permission tests.

## Step 3: Public API and launch (Phase 3)

- [x] T3.1 Public read endpoints with API Resources.
- [x] T3.2 Admission and contact form endpoints.
- [x] T3.3 Wire the website to the API.
- [ ] T3.4 Write `DEPLOYMENT.md` and deploy to cPanel. (Deferred until the user decides to go live.)

## Step 4: Portal core (Phase 4)

- [x] T4.1 Portal shell, log-in and menus.
- [ ] T4.2 Users and permission matrix.
- [ ] T4.3 Academic setup.
- [ ] T4.4 Students and CSV import.
- [ ] T4.5 Attendance and absence SMS.
- [ ] T4.6 Notices, enquiries, messages and dashboards.
- [ ] T4.7 Student pages.
- [ ] T4.8 Staff list and website content.
- [ ] T4.9 Settings, audit log and backups.

## Steps 5 to 7

These are planned when Step 4 is done. They follow sections 8 to 10.

# 12. DEVELOPMENT RULES

- One task per Claude Code session. Run `/clear` between tasks. The session rules are in `CLAUDE.md`.
- Use Caveman mode.
- Keep prompts short.
- Inspect only the files the task names.
- Scripts do the bulk work. Read only their output.
- Reuse existing packages. Add a package only when the task needs it.
- Never edit `../rayhan-school-college-v3/` or the copied `style.css`.
- Test after implementation.
- Update this file and the log only after verification.
- Never mark planned work as completed.
- Commit each verified task to `develop`. Merge to `main` at the end of each step.

# 13. CURRENT TASK AND NEXT TASK

**Last completed:** T4.1, portal shell. `/portal` log-in (old markup, demo box dropped, pixel-equal to the old page at 1280 and 375) and `/portal/{student|admin|superadmin}/<view>` with the old menus, filtered by any-of permissions. Session provider redirects (no session, wrong portal, must change password), "Session ended" on a 401 or a second 419, `apiSend`/`apiUpload`. Site CSS now loads only on site pages. `tools/serve-build.mjs` and `tools/e2e/portal-login.mjs` (13 checks pass). 151 Pest, 52 Vitest, visual diff 68 of 68 pass.

**Next task:** T4.2, users and permission matrix. Plan: `docs/plans/phase-4-portal-core.md`, Task 2.

**Open issue:** React Router 8 warns that it requires Node above 22.22.0 (installed: 22.18.0). The build passes. Upgrade Node soon.

**Objective:** a website that looks the same as the old one, with working forms on the local API (end of T3.3). Live deploy is deferred.

Do not start the portal, the mobile app or online payment before Step 3 is done.
