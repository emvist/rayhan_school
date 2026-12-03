# Step 3: Public API and launch (Phase 3)

Goal: the public website reads notices, teachers and the gallery from the Laravel API, and its admission and contact forms post to it. Deploy (T3.4) stays deferred.

## Global Constraints

- Everything from `phase-2-api-foundation.md` Global Constraints still holds: routes under `/api/v1`, the one error shape, MySQL `rayhan_school` / `rayhan_school_test`, `utf8mb4`, no Bangla formatting in the API, `staff.nid` never in a Resource.
- Do not edit `../rayhan-school-college-v3/` or `style.css`.
- **Time:** the app stores and compares in UTC (`app.timezone` = `UTC`). Every datetime goes out as ISO 8601 **with an offset** (`2026-12-03T07:52:29+00:00`); a pure date goes out as `YYYY-MM-DD`. The website shows times in Asia/Dhaka. (Decision 2026-12-03: changing the app zone now would mix zones in `login_attempts` and `audit_logs`.) The MySQL connection is pinned to `+00:00` (`config/database.php`), because the server clock is +06:00 and `useCurrent()` defaults would otherwise be in Dhaka time.
- **File and image URLs:** a stored path that starts with `/` or `http` goes out unchanged (the current photos live in `web/public/assets/...`). Any other path is a file in the `public` disk and goes out as its storage URL. One helper does this: `App\Support\PublicUrl::for(?string)`.
- **Public endpoints:** no log-in, GET only in T3.1, rate-limited with `throttle:60,1` per IP. Resources list their fields one by one; never `toArray()` of the whole model.
- **Response shape (frontend contract):** collections and single resources are wrapped in `data` (`/auth/me` is the one exception: no wrapper). Notices are paginated (Laravel `meta` and `links`); the other lists come back whole, because the current pages show everything and filter in the browser.

## File Structure

```text
api/
  routes/api.php                                   public routes (T3.1), form posts (T3.2)
  app/Http/Controllers/Api/V1/Public/              NoticeController, TeacherController, GalleryController (T3.1)
  app/Http/Resources/                              NoticeResource, TeacherResource, GalleryItemResource (T3.1)
  app/Models/                                      Notice, GalleryItem (T3.1); Staff exists
  app/Support/PublicUrl.php                        path -> URL rule (T3.1)
  database/migrations/2026_12_03_200000_add_website_group_to_staff.php   (T3.1)
  database/factories/                              NoticeFactory, GalleryItemFactory, StaffFactory (T3.1)
  database/seeders/WebsiteContentSeeder.php        content import from the current pages (T3.3)
  tests/Feature/Public/                            (T3.1, T3.2)
web/
  src/lib/api.ts                                   fetch helper (T3.3)
```

## Review Focus

- No private field reaches a public Resource: `staff.phone`, `staff.nid`, `staff.user_id`, `created_by`.
- Notices: only `audience = public`, `published_at` set and not in the future. Drafts, future notices and student or staff notices give 404 on show.
- Bangla text round-trips.

## Task 1 (T3.1): Public read endpoints with API Resources

Decisions (2026-12-03):

- **Notices return both languages** (`title_bn`, `title_en`, `body_bn`, `body_en`); `?lang=` from the old API.md is dropped. The site has a Bangla and an English page for each route, both need the same data, and one response per URL caches better. The frontend falls back to Bangla when the English field is null.
- **Teacher groups:** the page filters by `senior` / `school` / `other`. New column `staff.website_group` (string 20, nullable) in a new migration; the T2.2 migration is not edited.
- **Gallery categories:** an item can have more than one category (5 of 69 do, e.g. `classroom science`). `gallery_items.category` holds them space-separated, as the page does. The fixed list is `events, science, culture, classroom, preprimary, archive`. `?category=` matches a whole word; an unknown value gives 422.

Endpoints:

- [x] `GET /notices`: public, published, not future; newest first; 10 per page (`?page=`). Fields: `id, title_bn, title_en, body_bn, body_en, attachment_url, published_at`.
- [x] `GET /notices/{id}`: one notice under the same rules, else 404 `not_found`.
- [x] `GET /teachers`: `show_on_website = true`; order `sort_order` (nulls last), then `id`. Fields: `id, name_bn, name_en, designation, department, qualification, training, group, photo_url`.
- [x] `GET /gallery?category=`: all items, newest `taken_on` first, then `id` desc. Fields: `id, kind, url, caption_bn, caption_en, categories (array), taken_on`.
- [x] Factories for Notice, GalleryItem and Staff (`created_by` is a NOT NULL user FK).
- [x] Tests in `tests/Feature/Public/`: notice filters and 404s, both languages and a Bangla round-trip, pagination; teacher order, hidden teachers, exact keys, no phone or NID in the body; gallery filter with two-category items and 422; URL rule; every error in the error shape.

## Task 2 (T3.2): Admission and contact form endpoints

Decisions (2026-12-03):

- **Limits:** named limiters in `AppServiceProvider`: `public-forms` 5 posts per 10 minutes per IP (both forms together), `public-read` 60 a minute. Plain `throttle:x,y` middleware shares one counter per IP, so page reads would use up the form allowance.
- **Honeypot:** a hidden `website` field. Filled: the same 201 answer, nothing stored.
- **Answer:** 201 `{"data":{"status":"received"}}` with no id, so stored rows cannot be counted.
- **Phone:** a Bangladeshi mobile (`01[3-9]` + 8 digits); spaces, dashes and a `+88`/`88` prefix are removed before the check, and the number is stored as `01XXXXXXXXX`.
- **Codes, not page text:** `class_code` is a `classes.code` (PG, NUR, KG, I to XII); `version` is `bangla` or `english` (default `bangla`; English only for PG to V); contact `topic` is `admission`, `academic`, `fees` or `other`, or empty. T3.3 maps the form options to these codes.
- **CSRF:** a post from the website (Referer in `SANCTUM_STATEFUL_DOMAINS`) needs the CSRF token: T3.3 calls `GET /sanctum/csrf-cookie` first.

- [x] `POST /admission-enquiries`: `student_name`, `guardian_name` (max 120), `class_code`, `version`, `phone`, `dob` (`Y-m-d`, after 1990-01-01, before today), `note` (max 1000). Other fields (`status`, `handled_by`) are ignored.
- [x] `POST /contact-messages`: `name` (max 120), `phone`, `topic`, `message` (max 2000).
- [x] Errors: 422 `validation_failed` with `fields`, 429 with `Retry-After`, 419 without the CSRF token from the website.
- [x] Tests in `tests/Feature/Public/AdmissionEnquiryTest.php` and `ContactMessageTest.php`.
- [ ] Admin reading of these comes in Step 4.

## Task 3 (T3.3): Wire the website to the API

Decisions (2026-12-03):

- **One content file:** `tools/extract-content.mjs` read the pages once into `api/database/data/website-content.json`. The seeder imports it, and the pages use it as their fallback. Do not re-run the extractor or `convert-site.mjs` over the edited pages.
- **Staff in two languages:** new columns `staff.designation_bn` and `department_bn`; `TeacherResource` sends `designation_bn/en` and `department_bn/en`.
- **Fallback:** the pages prerender the JSON snapshot. The API list replaces it only when the request succeeds and the list is not empty.
- **The "Admit / Open" notice** is not dated, so it stays static text on the pages.
- **Forms** post with `data-api-form="<path>"`; the options carry the API codes; the honeypot is an off-screen `website` input.

- [x] `WebsiteContentSeeder`: a script reads the current teacher table (52 rows), gallery figures (69) and notices from the TSX pages and fills `staff`, `gallery_items` and `notices`. Runs again without duplicates.
- [x] `created_by` needs a user. Outside `local` no user is seeded, so the import uses the first Super Admin account, created by hand on the server before the import (written in `DEPLOYMENT.md`, T3.4). The seeder stops with a clear message when none exists.
- [x] The notice, teachers, gallery and home pages fetch from the API, keep the static markup as the fallback when the API fails, and keep the current filters.
- [x] The admission and contact forms post to the API (CSRF cookie first) and show 422, 429 and network errors in both languages.

## Task 4 (T3.4): `DEPLOYMENT.md` and cPanel deploy

Deferred until the user decides to go live.

- [ ] Set `SANCTUM_STATEFUL_DOMAINS` to the real site domain. Sanctum checks the CSRF token only for those domains; a missing entry lets form posts through without it.
