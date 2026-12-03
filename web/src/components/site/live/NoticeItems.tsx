import {
  FALLBACK,
  type Lang,
  type Notice,
  noticeDate,
  pick,
} from "../../../lib/live-content";
import { useLiveList } from "./useLiveList";

const HREF: Record<Lang, string> = { bn: "/notice", en: "/en/notice" };

/** The dated <li> items of a .notice-list (newest first). */
export function NoticeItems({ lang, limit }: { lang: Lang; limit?: number }) {
  const notices = useLiveList<Notice>("/notices", FALLBACK.notices).slice(
    0,
    limit,
  );
  return (
    <>
      {notices.map((n, i) => {
        const { month, year } = noticeDate(lang, n.published_at);
        return (
          <li key={`${n.title_bn}-${i}`}>
            <a className="notice-item" href={HREF[lang]}>
              <span className="notice-date">
                <b>{month}</b>
                <span>{year}</span>
              </span>
              <span>
                <h4>{pick(lang, n.title_bn, n.title_en)}</h4>
              </span>
            </a>
          </li>
        );
      })}
    </>
  );
}

/** The home-page ticker: the notices plus fixed lines, shown twice for a seamless loop. */
export function NoticeTicker({
  lang,
  limit,
  tail,
}: {
  lang: Lang;
  limit?: number;
  tail: string[];
}) {
  const notices = useLiveList<Notice>("/notices", FALLBACK.notices).slice(
    0,
    limit,
  );
  const lines = [
    ...notices.map((n) => pick(lang, n.title_bn, n.title_en)),
    ...tail,
  ];
  return (
    <>
      {[...lines, ...lines].map((line, i) => (
        <a key={i} href={HREF[lang]}>
          {line}
        </a>
      ))}
    </>
  );
}
