// Port of the old assets/js/site.js. Same selectors and classes; everything registered here
// is removed by the returned cleanup, so route changes do not stack listeners or timers.
// Dropped on purpose: localStorage for forms, the notice feed and "remember language" (Phase 1 plan).
import { toBnDigits } from "./digits";

type Lang = "bn" | "en";

/** Fired by components/site/live after API data replaces the snapshot. */
export const CONTENT_EVENT = "site:content";

const THANKS: Record<Lang, string> = {
  en: "Thank you! We have received your details. The office will contact you. Call 01309130642 for urgent queries.",
  bn: "ধন্যবাদ! আপনার তথ্য পাওয়া গেছে। অফিস থেকে যোগাযোগ করা হবে। জরুরি প্রয়োজনে কল করুন: ০১৩০৯১৩০৬৪২",
};

export function initSiteBehaviors(root: HTMLElement, lang: Lang): () => void {
  const body = document.body;
  const offs: Array<() => void> = [];
  const on = <E extends Event>(el: EventTarget, type: string, fn: (e: E) => void) => {
    el.addEventListener(type, fn as EventListener);
    offs.push(() => el.removeEventListener(type, fn as EventListener));
  };
  const all = <T extends Element = HTMLElement>(sel: string) => [...root.querySelectorAll<T>(sel)];

  /* Mobile menu */
  const toggle = root.querySelector<HTMLElement>(".menu-toggle");
  if (toggle) {
    on(toggle, "click", () => {
      const open = body.classList.toggle("nav-open");
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
    });
  }
  for (const btn of all(".has-drop > button")) {
    on(btn, "click", () => {
      if (window.innerWidth > 1020) return;
      const li = btn.parentElement!;
      li.classList.toggle("open");
      btn.setAttribute("aria-expanded", li.classList.contains("open") ? "true" : "false");
    });
  }
  for (const a of all(".main-nav a")) on(a, "click", () => body.classList.remove("nav-open"));

  /* Hero slider */
  const slides = all(".hero-slide");
  const dots = all(".hero-dots button");
  const caption = root.querySelector(".hero-caption");
  let timer: ReturnType<typeof setInterval> | undefined;
  if (slides.length > 1) {
    let i = 0;
    const show = (n: number) => {
      slides[i].classList.remove("is-active");
      dots[i]?.classList.remove("is-active");
      i = (n + slides.length) % slides.length;
      slides[i].classList.add("is-active");
      dots[i]?.classList.add("is-active");
      if (caption) caption.textContent = slides[i].dataset.caption || "";
    };
    const start = () => { timer = setInterval(() => show(i + 1), 6000); };
    dots.forEach((d, n) => on(d, "click", () => { clearInterval(timer); show(n); start(); }));
    start();
  }

  /* Gallery filters */
  const filterBtns = all(".filters:not([data-table-filter]) button");
  let gfilter = "all";
  const applyG = () => {
    for (const fig of all(".masonry figure")) {
      fig.hidden = !(gfilter === "all" || (fig.dataset.cat || "").split(" ").includes(gfilter));
    }
  };
  for (const b of filterBtns) {
    on(b, "click", () => {
      filterBtns.forEach((x) => x.classList.remove("is-active"));
      b.classList.add("is-active");
      gfilter = b.dataset.filter || "all";
      applyG();
    });
  }

  /* Lightbox */
  const lb = root.querySelector<HTMLElement>(".lightbox");
  if (lb) {
    const lbImg = lb.querySelector("img")!;
    const lbCap = lb.querySelector("p")!;
    let items: HTMLElement[] = [];
    let cur = 0;
    const collect = () => { items = all("[data-lightbox] figure").filter((f) => !f.hidden); };
    const open = (n: number) => {
      cur = (n + items.length) % items.length;
      const img = items[cur].querySelector("img")!;
      lbImg.src = img.currentSrc || img.src;
      lbImg.alt = img.alt;
      const cap = items[cur].querySelector("figcaption");
      lbCap.textContent = cap ? cap.textContent : img.alt;
      lb.classList.add("open");
      body.style.overflow = "hidden";
    };
    const close = () => { lb.classList.remove("open"); body.style.overflow = ""; };
    // One listener on the page: figures added later from the API open too.
    on<MouseEvent>(root, "click", (e) => {
      const fig = (e.target as Element | null)?.closest<HTMLElement>("[data-lightbox] figure");
      if (!fig) return;
      collect();
      open(items.indexOf(fig));
    });
    on(lb.querySelector(".lb-close")!, "click", close);
    on(lb.querySelector(".lb-prev")!, "click", (e) => { e.stopPropagation(); open(cur - 1); });
    on(lb.querySelector(".lb-next")!, "click", (e) => { e.stopPropagation(); open(cur + 1); });
    on(lb, "click", (e) => { if (e.target === lb) close(); });
    on<KeyboardEvent>(document, "keydown", (e) => {
      if (!lb.classList.contains("open")) return;
      if (e.key === "Escape") close();
      if (e.key === "ArrowLeft") open(cur - 1);
      if (e.key === "ArrowRight") open(cur + 1);
    });
    offs.push(close);
  }

  /* Forms: no backend until Phase 3, so only show the thank-you text. */
  for (const f of all<HTMLFormElement>("[data-demo-form]")) {
    on(f, "submit", (e) => {
      e.preventDefault();
      const msg = f.querySelector(".form-response");
      if (msg) msg.textContent = THANKS[lang];
      f.reset();
    });
  }

  /* Teacher table: search + filter */
  const tsearch = root.querySelector<HTMLInputElement>(".table-search");
  const ttable = root.querySelector("[data-searchable]");
  let tfilter = "all";
  const applyT = () => {
    if (!ttable) return;
    const q = (tsearch?.value || "").toLowerCase().trim();
    for (const tr of ttable.querySelectorAll<HTMLElement>("tbody tr")) {
      const okF = tfilter === "all" || tr.dataset.group === tfilter;
      const okQ = !q || (tr.textContent || "").toLowerCase().includes(q);
      tr.hidden = !(okF && okQ);
    }
  };
  if (tsearch) on(tsearch, "input", applyT);
  for (const b of all("[data-table-filter] button")) {
    on(b, "click", () => {
      for (const x of b.parentElement!.children) x.classList.remove("is-active");
      b.classList.add("is-active");
      tfilter = b.dataset.filter || "all";
      applyT();
    });
  }

  /* Live data (components/site/live) replaced the snapshot: re-apply the active filters. */
  on(document, CONTENT_EVENT, () => { applyG(); applyT(); });

  /* Reveal on scroll */
  let io: IntersectionObserver | undefined;
  if ("IntersectionObserver" in window) {
    io = new IntersectionObserver((entries) => {
      for (const en of entries) if (en.isIntersecting) { en.target.classList.add("in"); io!.unobserve(en.target); }
    }, { threshold: 0.12 });
    for (const el of all(".reveal")) io.observe(el);
  } else {
    for (const el of all(".reveal")) el.classList.add("in");
  }

  /* Year */
  const year = String(new Date().getFullYear());
  for (const el of all("[data-year]")) el.textContent = lang === "en" ? year : toBnDigits(year);

  return () => {
    clearInterval(timer);
    io?.disconnect();
    body.classList.remove("nav-open");
    offs.forEach((off) => off());
  };
}
