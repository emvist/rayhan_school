import { useEffect, useState } from "react";
import { Outlet, useLocation } from "react-router";
import FooterBn from "../components/site/FooterBn";
import FooterEn from "../components/site/FooterEn";
import HeaderBn from "../components/site/HeaderBn";
import HeaderEn from "../components/site/HeaderEn";
import MobileBarBn from "../components/site/MobileBarBn";
import MobileBarEn from "../components/site/MobileBarEn";
import TopbarBn from "../components/site/TopbarBn";
import TopbarEn from "../components/site/TopbarEn";
import { langFromPath, otherLangPath, pageFromPath } from "../lib/paths";
import { initSiteBehaviors } from "../lib/site-behaviors";

// Site CSS belongs to the site pages only; the portal loads portal.css (T4.1).
export const links = () => [
  { rel: "stylesheet", href: "/assets/css/style.css" },
  { rel: "stylesheet", href: "/site-fixes.css" },
];

export default function SiteLayout() {
  const { pathname, hash } = useLocation();
  const en = langFromPath(pathname) === "en";
  const active = pageFromPath(pathname);

  // The hash is unknown when pages are prerendered, so add it only after hydration.
  const [clientHash, setClientHash] = useState("");
  useEffect(() => {
    setClientHash(hash);
    if (hash) document.getElementById(decodeURIComponent(hash.slice(1)))?.scrollIntoView();
  }, [pathname, hash]);

  // Menu, slider, gallery, lightbox, forms, table search, reveal, year: re-run on each page.
  useEffect(() => initSiteBehaviors(document.body, en ? "en" : "bn"), [pathname, en]);

  const switchHref = otherLangPath(pathname, clientHash);

  return (
    <>
      <a className="sr-only" href="#main">{en ? "Skip to content" : "মূল বিষয়বস্তুতে যান"}</a>
      {en ? <TopbarEn switchHref={switchHref} /> : <TopbarBn switchHref={switchHref} />}
      {en ? <HeaderEn active={active} switchHref={switchHref} /> : <HeaderBn active={active} switchHref={switchHref} />}
      <main id="main">
        <Outlet />
      </main>
      {en ? <FooterEn /> : <FooterBn />}
      {en ? <MobileBarEn /> : <MobileBarBn />}
      <div className="lightbox" role="dialog" aria-modal="true"><button className="lb-close" aria-label="Close">✕</button><button className="lb-prev" aria-label="Previous">‹</button><img alt="" /><button className="lb-next" aria-label="Next">›</button><p></p></div>
    </>
  );
}
