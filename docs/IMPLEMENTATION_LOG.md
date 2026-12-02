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
