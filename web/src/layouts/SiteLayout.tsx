// Minimal stub so the site builds after T1.2. Task 3 replaces it with the real layout
// (skip link, active menu, language switch, lightbox, hash scrolling).
import { Outlet, useLocation } from "react-router";
import FooterBn from "../components/site/FooterBn";
import FooterEn from "../components/site/FooterEn";
import HeaderBn from "../components/site/HeaderBn";
import HeaderEn from "../components/site/HeaderEn";
import TopbarBn from "../components/site/TopbarBn";
import TopbarEn from "../components/site/TopbarEn";

export default function SiteLayout() {
  const en = useLocation().pathname.startsWith("/en");
  return (
    <>
      {en ? <TopbarEn /> : <TopbarBn />}
      {en ? <HeaderEn /> : <HeaderBn />}
      <main id="main">
        <Outlet />
      </main>
      {en ? <FooterEn /> : <FooterBn />}
    </>
  );
}
