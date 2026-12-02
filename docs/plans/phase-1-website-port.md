# Phase 1: Website Port Implementation Plan

> **For agentic workers:** Use superpowers:executing-plans (native). Do one task per session, then tick it in `docs/DEVELOPMENT_PROGRESS.md`, add a log entry and stop. Steps use checkbox (`- [ ]`) syntax.

**Goal:** All 34 pages of `../rayhan-school-college-v3/` (17 bn + 17 en) rebuilt in React + TypeScript, prerendered to static HTML, looking identical to the old site. No backend yet.

**Architecture:** React Router v7 in framework mode (`ssr: false`, `prerender: true`), with `appDirectory: "src"`. Each page is its own route module (automatic code splitting, a `meta` export per page). A script converts the old `<main>`, header, topbar and footer HTML to TSX, so nothing is retyped by hand. The old `assets/` folder (CSS, images, fonts) is copied unchanged to `web/public/assets/` and linked with a plain `<link>`, so `style.css` stays byte-for-byte identical and its `../fonts/` path keeps working. The interactive behavior from `site.js` is ported nearly line-for-line to one TS module that runs after each route change.

**Tech Stack:** Node 22.18, npm 10.9, React 19, React Router 7, TypeScript, Vite · `node-html-parser` (converter) · Vitest (converter tests) · Playwright + pixelmatch + pngjs (visual diff) · `serve` (local static server).

**Spec:** `../ARCHITECTURE.md`, `../DEVELOPMENT_PROGRESS.md` (Step 1), old site `../../../rayhan-school-college-v3/`.

## Global Constraints

- Every old page has exactly one `<main id="main">…</main>`, one `<header class="site-header">`, one `<footer class="site-footer">`, one `.lightbox` and `site.js`. This was verified for all 34 pages.
- Do not edit the old site or the copied `assets/css/style.css`.
- Asset URLs become absolute: `assets/x` and `../assets/x` → `/assets/x`.
- Page links: `about.html#h` → `/about#h` (bn) or `/en/about#h` (en). `index.html` → `/` or `/en`. `portal/index.html` → `/portal/` (the portal comes in Phase 4; until then it 404s).
- Forms keep their markup. On submit, show the existing thank-you text only. No `localStorage` (the API comes in Phase 3).
- The `localStorage` notice feed (`[data-notice-feed]`) is dropped. The static notices in the markup stay.

## File Structure

```
rayhan/
  package.json                 root dev tools: node-html-parser, vitest, playwright, pixelmatch, pngjs, serve
  tools/
    html2jsx.mjs               htmlToJsx(html: string, lang: 'bn'|'en'): string   (pure, tested)
    html2jsx.test.mjs
    convert-site.mjs           reads 34 old pages, writes TSX files + src/pages/site/pages.ts
    copy-assets.mjs            copies old assets/ to web/public/assets/
    visual-diff.mjs            old vs new screenshots, prints a table + PASS/FAIL
    check-redirects.mjs        every old URL maps to an existing build file
  web/
    react-router.config.ts     { appDirectory: 'src', ssr: false, prerender: true }
    vite.config.ts
    tsconfig.json
    public/assets/             copied (css, images, fonts)
    public/.htaccess           Task 7
    src/
      root.tsx                 <html lang>, <body class="lang-bn|lang-en">, <link> to /assets/css/style.css
      routes.ts                34 routes generated from PAGES
      layouts/SiteLayout.tsx   Topbar + Header + <main id="main"><Outlet/></main> + Footer + Lightbox
      components/site/         TopbarBn/En, HeaderBn/En, FooterBn/En  (generated in Task 2, edited in Task 3)
      pages/site/pages.ts      PAGES list + META {bn,en}[page] = {title, description, ogImage}
      pages/site/<page>/Bn.tsx, En.tsx   default export component + meta export (generated)
      lib/site-behaviors.ts    initSiteBehaviors(root: HTMLElement, lang: Lang): () => void
      lib/digits.ts            toBnDigits(s: string): string
      lib/paths.ts             otherLangPath(pathname: string, hash: string): string
```

## Review Focus

- Bangla text that wraps differently because the font has not loaded: the visual diff waits for `document.fonts.ready` (Task 6).
- A hash link (`/about#vision`) opened directly or from another page must scroll to the section after hydration (Task 3 test).
- At 375px the nav drawer and dropdown toggles must work. `site.js` only toggles dropdowns when `innerWidth <= 1020` (Task 4, ported as-is).
- Navigating between pages must not stack duplicate listeners or slider timers. `initSiteBehaviors` returns a cleanup function (Task 4 test).
- Old bookmarked URLs (`/about.html`, `/en/about.html`, `/index.html`) must redirect (Task 7).

---

### Task 1: Scaffold `web/` and copy assets

**Files:** Create `rayhan/package.json`, `tools/copy-assets.mjs`, `web/` (scaffold), `web/react-router.config.ts`, `web/src/root.tsx`, `web/src/routes.ts`, `web/src/pages/site/index/Bn.tsx` (placeholder).

**Interfaces:**
- Produces: `/assets/...` served from `web/public/assets/`. `PAGES` is not defined yet (Task 2). `routes.ts` has just `index("pages/site/index/Bn.tsx")`.

- [ ] **Step 1:** Run `npx create-react-router@latest web --no-git-init --no-install` in `rayhan/`, then `cd web && npm install`. Rename `app/` to `src/` and set `appDirectory: "src"`, `ssr: false`, `prerender: true` in `react-router.config.ts`. Remove the Tailwind dependency and imports and the template welcome page.
- [ ] **Step 2:** Write `tools/copy-assets.mjs`: recursively copy `../rayhan-school-college-v3/assets` to `web/public/assets`, then print the file count. Run `node tools/copy-assets.mjs`. Expected: about 100 files copied, `style.css` byte-identical (`cmp` exits 0).
- [ ] **Step 3:** In `root.tsx`, the `Layout` renders `<html lang={lang}>`, `<link rel="icon" href="/assets/images/favicon.png">`, `<link rel="stylesheet" href="/assets/css/style.css">`, `<meta name="theme-color" content="#063f2a">`, and `<body className={"lang-" + lang}>`. `lang` = `pathname.startsWith("/en") ? "en" : "bn"`.
- [ ] **Step 4:** Run `npm run build`. Expected: exit 0 and `build/client/index.html` exists.
- [ ] **Step 5:** Tick T1.1 in `DEVELOPMENT_PROGRESS.md` and add a log entry.

### Task 2: HTML → TSX converter and generated pages

**Files:** Create `tools/html2jsx.mjs`, `tools/html2jsx.test.mjs`, `tools/convert-site.mjs`. Generate `web/src/pages/site/*/Bn.tsx|En.tsx`, `web/src/pages/site/pages.ts`, `web/src/components/site/{Topbar,Header,Footer}{Bn,En}.tsx`. Modify `web/src/routes.ts`.

**Interfaces:**
- Produces: `htmlToJsx(html, lang): string`. `PAGES: readonly ["index","messages","about","administration","teachers","academics","curriculum","admission","activities","rules","library","auditorium","gallery","notice","vacancy","contact","login"]`. `META: Record<"bn"|"en", Record<Page, {title: string; description: string; ogImage: string}>>`. Each page file has `export default function Page()` and `export const meta = () => [...]` built from `META`.

`htmlToJsx` rules: `class`→`className`, `for`→`htmlFor`, `tabindex`→`tabIndex`, `fetchpriority`→`fetchPriority`, `style="a:b;c-d:e"`→`style={{a:'b',cD:'e'}}`, SVG `stroke-width`/`stroke-linecap`/`stroke-linejoin`/`fill-rule`/`clip-rule`/`viewbox` → camelCase, keep `data-*`/`aria-*`, void tags self-close, text `{` `}` → `{'{'}` `{'}'}`, drop HTML comments, rewrite `href`/`src` per Global Constraints.

- [ ] **Step 1: Write the failing tests** in `tools/html2jsx.test.mjs`:
```js
expect(htmlToJsx('<p class="a" style="margin-top:50px;font-size:26px">x</p>','bn'))
  .toBe('<p className="a" style={{marginTop:\'50px\',fontSize:\'26px\'}}>x</p>');
expect(htmlToJsx('<img src="../assets/images/a.jpg" alt="">','en')).toBe('<img src="/assets/images/a.jpg" alt="" />');
expect(htmlToJsx('<a href="about.html#vision">x</a>','en')).toBe('<a href="/en/about#vision">x</a>');
expect(htmlToJsx('<a href="index.html">x</a>','bn')).toBe('<a href="/">x</a>');
expect(htmlToJsx('<label for="c1">a {b}</label>','bn')).toBe('<label htmlFor="c1">a {\'{\'}b{\'}\'}</label>');
expect(htmlToJsx('<svg viewBox="0 0 24 24" stroke-width="1.8"></svg>','bn')).toBe('<svg viewBox="0 0 24 24" strokeWidth="1.8"></svg>');
```
- [ ] **Step 2:** Run `npx vitest run tools`. Expected: FAIL (module not found).
- [ ] **Step 3:** Implement `htmlToJsx` with `node-html-parser` (`parse(html, {comment:false})`) and a recursive serializer.
- [ ] **Step 4:** Run `npx vitest run tools`. Expected: PASS.
- [ ] **Step 5:** Implement `convert-site.mjs`. For each page and language: take the inner HTML of `<main>`, wrap it in the page component, read `<title>`, `meta[name=description]` and `og:image` into `META`, and write the files. From `index.html`/`en/index.html` only, generate `TopbarBn/En`, `HeaderBn/En`, `FooterBn/En`. Strip the `is-active` class there (Task 3 sets it). Rewrite `routes.ts`: `layout("layouts/SiteLayout.tsx", [...bn routes, ...prefix("en", en routes)])`, with `index` mapped to `index()`.
- [ ] **Step 6:** Run `node tools/convert-site.mjs && cd web && npx tsc --noEmit`. Expected: prints `34 pages, 6 layout parts`, and `tsc` reports 0 errors.
- [ ] **Step 7:** Tick T1.2 in `DEVELOPMENT_PROGRESS.md` and add a log entry.

### Task 3: `SiteLayout`, language switch, active menu

**Files:** Create `web/src/layouts/SiteLayout.tsx`, `web/src/lib/paths.ts`, `web/src/lib/paths.test.ts`. Modify the generated `Header*`/`Topbar*` so they take `{ active: Page; switchHref: string }`.

**Interfaces:**
- Consumes: `PAGES`, the `Header*`/`Topbar*`/`Footer*` components from Task 2.
- Produces: `otherLangPath(pathname: string, hash: string): string`, and `SiteLayout` rendering `<a className="sr-only" href="#main">`, the topbar, header, `<main id="main"><Outlet/></main>`, footer, and the `.lightbox` markup copied from the old page.

- [ ] **Step 1: Write the failing tests** (`paths.test.ts`): `otherLangPath('/about','#vision')` → `'/en/about#vision'`; `otherLangPath('/en/about','')` → `'/about'`; `otherLangPath('/','')` → `'/en'`; `otherLangPath('/en','')` → `'/'`.
- [ ] **Step 2:** Run `npx vitest run src/lib`. Expected: FAIL.
- [ ] **Step 3:** Implement `otherLangPath` and `SiteLayout`. The active top-level menu button gets `is-active` using the same page-to-menu grouping as the old nav (for example, `teachers` sits under প্রশাসন). The layout scrolls to `location.hash` after each navigation.
- [ ] **Step 4:** Run the tests (PASS), then `npm run dev`. Open `/about#vision` and `/en/teachers`, and click the language switch. Expected: same page, other language, same section.
- [ ] **Step 5:** Tick T1.3 in `DEVELOPMENT_PROGRESS.md` and add a log entry.

### Task 4: Port `site.js` behaviors

**Files:** Create `web/src/lib/site-behaviors.ts`, `web/src/lib/digits.ts`, `web/src/lib/site-behaviors.test.ts`. Modify `SiteLayout.tsx` to call `initSiteBehaviors` in `useEffect`, keyed on `pathname`.

**Interfaces:**
- Produces: `initSiteBehaviors(root: HTMLElement, lang: 'bn'|'en'): () => void` and `toBnDigits(s: string): string`.

Port `../rayhan-school-college-v3/assets/js/site.js` section by section: mobile menu, dropdowns (only when `innerWidth <= 1020`), hero slider (6000 ms), gallery filter, lightbox (Esc and arrow keys), teacher table search + filter, reveal (`IntersectionObserver`, threshold 0.12, adds `in`), `[data-year]`. Keep the same selectors and class names. Forms: `preventDefault`, show the existing thank-you text, `reset()`. Every listener, observer and interval is registered so the returned cleanup removes it.

- [ ] **Step 1: Write the failing tests** (Vitest + jsdom). `toBnDigits('2026')` → `'২০২৬'`. After `init` then `cleanup()`, clicking `.menu-toggle` no longer toggles `body.nav-open`. With 3 `.hero-slide` elements and fake timers, advancing 6000 ms moves `is-active` to slide 2, and after cleanup advancing does not move it.
- [ ] **Step 2:** Run `npx vitest run src/lib`. Expected: FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** Run the tests (PASS). Run `npm run dev` and click through `/`, `/gallery`, `/teachers` and `/admission` (submit the form) at a 375px width.
- [ ] **Step 5:** Tick T1.4 in `DEVELOPMENT_PROGRESS.md` and add a log entry.

### Task 5: Prerender check

**Files:** none new, unless a route fails.

- [ ] **Step 1:** Run `npm run build`. Expected: exit 0.
- [ ] **Step 2:** Run `node -e` to count `build/client/**/index.html` files. Expected: 34. Run `grep -l "রায়হান" build/client/about/index.html`. Expected: a match, meaning the text is in the static HTML.
- [ ] **Step 3:** Tick T1.5 in `DEVELOPMENT_PROGRESS.md` and add a log entry.

### Task 6: Visual diff

**Files:** Create `tools/visual-diff.mjs`.

**Interfaces:**
- Consumes: the old site served on `:5500` (`npx serve ../rayhan-school-college-v3 -l 5500`) and the new `build/client` on `:5501` (`npx serve web/build/client -l 5501`).

For each of the 34 pages at widths 1280 and 375: open both, wait for `document.fonts.ready`, add class `in` to every `.reveal`, freeze the slider and timers with `page.clock.install()` before `goto`, take a full-page screenshot, and run pixelmatch with threshold 0.1. Print one row per page and width: `page width diff% PASS|FAIL`. If the heights differ, print FAIL with both heights. Save failing diff PNGs to `tools/out/` (git-ignored).

- [ ] **Step 1:** Implement the script, and run it with both servers up.
- [ ] **Step 2:** Expected: 68 rows, all PASS (< 1%). For each FAIL, open only that diff PNG, fix the cause in the converter or layout (never in `style.css`), and re-run.
- [ ] **Step 3:** Tick T1.6 in `DEVELOPMENT_PROGRESS.md` and add a log entry.

### Task 7: Redirects for old URLs

**Files:** Create `web/public/.htaccess` and `tools/check-redirects.mjs`.

`.htaccess`: `DirectorySlash Off`. 301 rules `^index\.html$`→`/`, `^en/index\.html$`→`/en`, `^en/([a-z]+)\.html$`→`/en/$1`, `^([a-z]+)\.html$`→`/$1`. Then serve `%{REQUEST_URI}/index.html` when that file exists. Routes under `/api` go to Laravel (`index.php`); this is wired in Phase 3.

- [ ] **Step 1:** Implement `check-redirects.mjs`. It applies the same 4 regexes, in the same order, to all 34 old URLs and asserts that each target has `build/client/<target>/index.html`. Expected: `34/34 OK`.
- [ ] **Step 2:** Note in `DEVELOPMENT_PROGRESS.md` that the real Apache check happens at deploy (Phase 3).
- [ ] **Step 3:** Tick T1.7 and mark Phase 1 done. Run the end-of-phase review.
