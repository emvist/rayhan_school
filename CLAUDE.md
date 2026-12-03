# Rayhan School & College rebuild

**Next task:** T3.3, wire the website to the API (content import seeder first). Plan: `docs/plans/phase-3-public-api.md`, Task 3.

## Start of a session
- Read only the next task's section of its plan, plus that plan's `## Global Constraints` section. Find both with grep, then read with offset/limit.
- Do not read `docs/DEVELOPMENT_PROGRESS.md` or `docs/IMPLEMENTATION_LOG.md` in full. Read `docs/ARCHITECTURE.md` only when the task needs the stack, the rules or the folder layout.

## Rules
- One task per session. Inspect only the files the task names. Scripts do the bulk work; read only their output.
- Never edit `../rayhan-school-college-v3/` (old site, reference only) or the copied `style.css`.
- Add a package only when the task needs it. Test after implementation. Never mark unverified work as done.

## End of a task (after verification)
1. Tick the task in `docs/DEVELOPMENT_PROGRESS.md` (grep the ID, edit that line) and update its header and section 13.
2. Append a log entry to `docs/IMPLEMENTATION_LOG.md` with `>>`. Do not read the file.
3. Update the **Next task** line above.
4. Commit on `develop`: `git add -A && git commit -m "feat(T1.1): ..."`, then `git push origin develop`. At the end of a step, merge `develop` into `main` and `git push origin main`.
5. Stop and wait for the user.

No live deploy for now (T1.7 and T3.4 are deferred). Never commit `.env`, `vendor/`, `node_modules/` or build output.
