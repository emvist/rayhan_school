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
