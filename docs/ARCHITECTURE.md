# Architecture: Rayhan School & College

The old site in `../rayhan-school-college-v3/` is **reference only**. Never edit it.

## Stack

| Part | Choice |
|---|---|
| Backend | Laravel 13 (latest, same as the POS), PHP 8.3+, MySQL 8 (utf8mb4), REST API at `/api/v1` |
| Auth | Sanctum: session cookie + CSRF for the web, bearer tokens for the mobile app |
| Web | React 19, TypeScript, Vite, React Router v7 (framework mode, `ssr: false` + `prerender`) |
| PDF | mPDF with the Kalpurush font (Bangla shaping, pure PHP) |
| Visual checks | Playwright + pixelmatch |
| Mobile (later) | Expo / React Native on the same `/api/v1` |
| Hosting | cPanel: no Node, no Redis, no long-running worker |

## Folders

```
rayhan/
  api/                  Laravel
    app/Http/Controllers/Api/V1/   Public/, Student/, Admin/, SuperAdmin/
    app/Http/Resources/            one JSON shape for web + app
    app/Services/                  GradeService, FeeService, SmsService (school rules)
    app/Models/
    database/migrations/           from schema.sql
    routes/api.php
  web/                  React (build output goes to api/public/)
    src/css/            style.css, portal.css (copied unchanged)
    src/layouts/        SiteLayout, PortalLayout
    src/pages/site/<page>/Bn.tsx, En.tsx
    src/pages/portal/   student/, admin/, superadmin/
    src/components/     Header, Footer, HeroSlider, Lightbox, ...
    src/lang/           bn.ts, en.ts (menus, labels)
    src/lib/            api.ts, digits.ts, money.ts
  tools/                html2tsx.mjs, visual-diff.mjs, copy-assets.mjs
  app/                  Expo app (Phase 7)
  docs/                 ARCHITECTURE.md, DEVELOPMENT_PROGRESS.md, IMPLEMENTATION_LOG.md, DEPLOYMENT.md (Step 3), plans/
```

## Rules

1. **Same design.** `style.css` and `portal.css` are copied byte-for-byte. Keep every class name. No Tailwind, no UI kit, no state library.
2. **Light TypeScript.** Types only for API data, props and helpers. Use plain `type`, with no complex generics.
3. **API-first.** React never touches the database. All data goes through `/api/v1`, so the web and the app share it.
4. **Business rules only in `app/Services/`.** Grades, GPA, fines. Clients only display the results.
5. **Raw data out.** The API returns numbers and ISO dates. Clients format Bangla digits and money.
6. **Errors:** `{ "error": { "code": "...", "message": "..." } }` with HTTP 400/401/403/404/409/422/429/500.
7. **Privacy.** `staff.nid` is encrypted and never in any public Resource. Teachers' phone numbers go to admins only. Delete the demo log-ins before launch.
8. **Routes.** Bangla is at `/<page>` and English at `/en/<page>`. 17 pages: index, messages, about, administration, teachers, academics, curriculum, admission, activities, rules, library, auditorium, gallery, notice, vacancy, contact, login.
8a. **Two page files per page (`Bn.tsx`, `En.tsx`), on purpose.** 7 of the 17 old pages have a different structure in bn and en (the translations are not word-for-word), so one shared component would change the design. Page bodies are generated: fix structure in `tools/convert-site.mjs`, not by hand. Content that changes often comes from the API (Phase 3).
9. **Versioning.** Keep `v1` stable once the app ships. Breaking changes go in `v2`.
10. **cPanel.** Cron runs `php artisan schedule:run` every minute. The queue (`database` driver) runs from the scheduler with `--stop-when-empty`. Sessions and cache use the `database` driver.

## School rules (from `backend/README.md`)

- Sessions: PG–X 1 Jan–31 Dec; XI–XII 1 Jul–30 Jun.
- Tuition is due on the 1st–8th. Late fine is Tk 10/day until the 20th. After that, it rolls into the next month with the fine.
- Absence without leave: Tk 10/day, added to next month's fee.
- Pass mark 40. Creative 28/70 and MCQ 12/30 must each be passed. Grades: A+ 80, A 70, A- 60, B 50, C 40, F below 40. Any F gives GPA 0.
- Results within 10 working days: entered → verified → published.

## How we work (token budget)

1. One task per session. Run `/clear` after each task. `CLAUDE.md` names the next task; read only that task's plan section.
2. Scripts do the bulk work (conversion, copying, diffs). Read only their short output.
3. Read narrowly: only the files a task names. Use grep and line ranges.
4. No subagents. One review at the end of each phase.
5. Checks are commands that print PASS/FAIL.
6. Stop after each task, update `DEVELOPMENT_PROGRESS.md`, and wait for the user.
