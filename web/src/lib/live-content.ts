// Website content shared by the API and the build. The build prerenders the snapshot that
// WebsiteContentSeeder imports (api/database/data/website-content.json); in the browser the
// pages then swap in the API data. The snapshot stays when the API fails or returns nothing.
import snapshot from "../../../api/database/data/website-content.json";
import { toBnDigits } from "./digits";

export type Lang = "bn" | "en";

/** Same fields as the API's TeacherResource, NoticeResource and GalleryItemResource. */
export type Teacher = {
  name_bn: string | null;
  name_en: string;
  designation_bn: string | null;
  designation_en: string;
  department_bn: string | null;
  department_en: string | null;
  qualification: string | null;
  training: string | null;
  group: string | null;
};
export type Notice = {
  title_bn: string;
  title_en: string | null;
  published_at: string | null;
};
export type GalleryPhoto = {
  url: string;
  caption_bn: string | null;
  caption_en: string | null;
  categories: string[];
};

export const FALLBACK = {
  teachers: snapshot.staff.map((s): Teacher => ({
    name_bn: s.name_bn,
    name_en: s.name_en,
    designation_bn: s.designation_bn,
    designation_en: s.designation,
    department_bn: s.department_bn,
    department_en: s.department,
    qualification: s.qualification,
    training: s.training,
    group: s.website_group,
  })),
  notices: snapshot.notices.map((n): Notice => ({ ...n })),
  gallery: snapshot.gallery_items.map((g): GalleryPhoto => ({
    url: g.path_or_url,
    caption_bn: g.caption_bn,
    caption_en: g.caption_en,
    categories: g.category.split(" "),
  })),
};

/** The text for this page's language, falling back to the other one. */
export const pick = (
  lang: Lang,
  bn: string | null | undefined,
  en: string | null | undefined,
): string => (lang === "bn" ? bn || en : en || bn) ?? "";

export const rowNumber = (lang: Lang, n: number): string => {
  const s = String(n).padStart(2, "0");
  return lang === "bn" ? toBnDigits(s) : s;
};

const MONTHS: Record<Lang, string[]> = {
  en: [
    "Jan",
    "Feb",
    "Mar",
    "Apr",
    "May",
    "Jun",
    "Jul",
    "Aug",
    "Sep",
    "Oct",
    "Nov",
    "Dec",
  ],
  bn: [
    "জানু",
    "ফেব্রু",
    "মার্চ",
    "এপ্রিল",
    "মে",
    "জুন",
    "জুলাই",
    "আগস্ট",
    "সেপ্টে",
    "অক্টো",
    "নভে",
    "ডিসে",
  ],
};

/** Month and year of an ISO time in Asia/Dhaka (+06:00, no daylight saving). */
export function noticeDate(
  lang: Lang,
  iso: string | null,
): { month: string; year: string } {
  if (!iso) return { month: "", year: "" };
  const d = new Date(Date.parse(iso) + 6 * 3600 * 1000);
  const year = String(d.getUTCFullYear());
  return {
    month: MONTHS[lang][d.getUTCMonth()],
    year: lang === "bn" ? toBnDigits(year) : year,
  };
}
