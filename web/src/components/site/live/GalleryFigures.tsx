import {
  FALLBACK,
  type GalleryPhoto,
  type Lang,
  pick,
} from "../../../lib/live-content";
import { useLiveList } from "./useLiveList";

export default function GalleryFigures({ lang }: { lang: Lang }) {
  const photos = useLiveList<GalleryPhoto>("/gallery", FALLBACK.gallery);
  return (
    <>
      {photos.map((p, i) => {
        const caption = pick(lang, p.caption_bn, p.caption_en);
        return (
          <figure key={`${p.url}-${i}`} data-cat={p.categories.join(" ")}>
            <img src={p.url} alt={caption} loading="lazy" />
            <figcaption>{caption}</figcaption>
          </figure>
        );
      })}
    </>
  );
}
