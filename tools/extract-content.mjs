// Reads the teachers, gallery and notice pages (Bn + En) and writes the website content
// that WebsiteContentSeeder imports and the pages use as their fallback (T3.3).
// Usage: node tools/extract-content.mjs        Output: api/database/data/website-content.json
// Run once. After T3.3 the pages render from this JSON, so it must not be re-run against them.
import { readFileSync, writeFileSync } from "node:fs";
import { join } from "node:path";

const ROOT = join(import.meta.dirname, "..");
const page = (name, lang) => readFileSync(join(ROOT, "web/src/pages/site", name, `${lang}.tsx`), "utf8");
const OUT = join(ROOT, "api/database/data/website-content.json");

const ENTITIES = { "&amp;": "&", "&lt;": "<", "&gt;": ">", "&quot;": '"', "&#39;": "'", "&apos;": "'", "&nbsp;": " " };
// Inner JSX text -> plain text: drop tags and {" "} spacers, decode entities, collapse whitespace.
const text = (s) =>
  s.replace(/\{"(\s*)"\}/g, "$1").replace(/\{'(\s*)'\}/g, "$1").replace(/<[^>]+>/g, " ")
    .replace(/&[a-z#0-9]+;/gi, (e) => ENTITIES[e] ?? e).replace(/\s+/g, " ").trim();
const attr = (tag, name) => tag.match(new RegExp(`(?:^|\\s)${name}="([^"]*)"`))?.[1] ?? null;
const fail = (msg) => { console.error(`extract-content: ${msg}`); process.exit(1); };
const nullIfEmpty = (s) => (s === "" ? null : s);

/* Teachers: one <tr data-group> per person; cells #, name, designation, department, qualification, training. */
function teachers(lang) {
  const src = page("teachers", lang);
  const body = src.slice(src.indexOf("<tbody"), src.indexOf("</tbody>"));
  return [...body.matchAll(/<tr data-group="([^"]+)">([\s\S]*?)<\/tr>/g)].map(([, group, row]) => {
    const cells = [...row.matchAll(/<td>([\s\S]*?)<\/td>/g)].map((m) => text(m[1]));
    if (cells.length !== 6) fail(`teachers ${lang}: a row has ${cells.length} cells`);
    return { group, name: cells[1], designation: cells[2], department: cells[3], qualification: cells[4], training: cells[5] };
  });
}
const tBn = teachers("Bn");
const tEn = teachers("En");
if (tBn.length !== 52 || tEn.length !== 52) fail(`teachers: ${tBn.length} Bn / ${tEn.length} En rows, expected 52`);
const staff = tEn.map((en, i) => {
  const bn = tBn[i];
  if (bn.group !== en.group) fail(`teachers row ${i + 1}: group ${bn.group} vs ${en.group}`);
  return {
    sort_order: i + 1,
    website_group: en.group,
    name_bn: bn.name,
    name_en: en.name,
    designation_bn: nullIfEmpty(bn.designation),
    designation: en.designation,
    department_bn: nullIfEmpty(bn.department),
    department: nullIfEmpty(en.department),
    // Qualification and training are written in English on both pages; keep the English one.
    qualification: nullIfEmpty(en.qualification),
    training: nullIfEmpty(en.training),
  };
});

/* Gallery: <figure data-cat> with <img src alt> and <figcaption>. Paired across languages by src. */
function gallery(lang) {
  const src = page("gallery", lang);
  return [...src.matchAll(/<figure data-cat="([^"]+)">([\s\S]*?)<\/figure>/g)].map(([, cat, fig]) => {
    const img = fig.match(/<img[\s\S]*?\/>/)?.[0] ?? fail(`gallery ${lang}: figure without img`);
    const cap = fig.match(/<figcaption>([\s\S]*?)<\/figcaption>/);
    return { category: cat.trim().split(/\s+/).join(" "), src: attr(img, "src"), caption: cap ? text(cap[1]) : text(attr(img, "alt") ?? "") };
  });
}
const gBn = gallery("Bn");
const gEn = gallery("En");
if (gBn.length !== 69 || gEn.length !== 69) fail(`gallery: ${gBn.length} Bn / ${gEn.length} En, expected 69`);
const bnBySrc = new Map(gBn.map((g) => [g.src, g]));
if (bnBySrc.size !== 69) fail(`gallery: ${bnBySrc.size} distinct images on the Bn page: ${[...bnBySrc.keys()].slice(0, 3)}`);
const gallery_items = gEn.map((en, i) => {
  const bn = bnBySrc.get(en.src) ?? fail(`gallery: ${en.src} is missing on the Bn page`);
  if (bn.category !== en.category) fail(`gallery: ${en.src} category ${bn.category} vs ${en.category}`);
  return { sort: i + 1, kind: "photo", path_or_url: en.src, caption_bn: nullIfEmpty(bn.caption), caption_en: nullIfEmpty(en.caption), category: en.category };
});

/* Notices: the dated items of the notice page. Month + year only: published on the 1st, 00:00 Dhaka. */
const MONTHS_EN = { Jan: 1, Feb: 2, Mar: 3, Apr: 4, May: 5, Jun: 6, Jul: 7, Aug: 8, Sep: 9, Oct: 10, Nov: 11, Dec: 12 };
function notices(lang) {
  const src = page("notice", lang);
  return [...src.matchAll(/<a className="notice-item"[^>]*>([\s\S]*?)<\/a>/g)].map(([, item]) => ({
    month: text(item.match(/<b>([\s\S]*?)<\/b>/)[1]),
    year: text(item.match(/<\/b>\s*<span>([\s\S]*?)<\/span>/)[1]),
    title: text(item.match(/<h4>([\s\S]*?)<\/h4>/)[1]),
  }));
}
const nBn = notices("Bn");
const nEn = notices("En");
if (nBn.length !== nEn.length) fail(`notices: ${nBn.length} Bn / ${nEn.length} En`);
const noticeRows = [];
nEn.forEach((en, i) => {
  const month = MONTHS_EN[en.month];
  if (!month) return; // "Admit / Open": not a dated notice; it stays as static text on the pages.
  if (!/^\d{4}$/.test(en.year)) fail(`notice ${i + 1}: year ${en.year}`);
  const utc = new Date(Date.UTC(Number(en.year), month - 1, 1) - 6 * 3600 * 1000); // 00:00 at +06:00
  noticeRows.push({ title_bn: nBn[i].title, title_en: en.title, published_at: utc.toISOString().replace(".000Z", "+00:00") });
});

const out = { notices: noticeRows, staff, gallery_items };
writeFileSync(OUT, JSON.stringify(out, null, 2) + "\n");

const cats = {};
for (const g of gallery_items) cats[g.category] = (cats[g.category] ?? 0) + 1;
const groups = {};
for (const s of staff) groups[s.website_group] = (groups[s.website_group] ?? 0) + 1;
console.log(JSON.stringify({ notices: noticeRows.length, staff: staff.length, groups, gallery: gallery_items.length, cats }));
