import { PAGES, type Lang, type Page } from "../pages/site/pages";

const isEn = (pathname: string) => pathname === "/en" || pathname.startsWith("/en/");

export function langFromPath(pathname: string): Lang {
  return isEn(pathname) ? "en" : "bn";
}

export function pageFromPath(pathname: string): Page {
  const name = (isEn(pathname) ? pathname.slice(3) : pathname).replace(/^\/+|\/+$/g, "");
  return (PAGES as readonly string[]).includes(name) ? (name as Page) : "index";
}

// Same page and section in the other language: /about#x <-> /en/about#x.
// A trailing slash is dropped: prerender renders "/about/", the browser shows "/about".
export function otherLangPath(pathname: string, hash: string): string {
  if (pathname.length > 1) pathname = pathname.replace(/\/+$/, "") || "/";
  if (isEn(pathname)) return (pathname.slice(3) || "/") + hash;
  return (pathname === "/" ? "/en" : "/en" + pathname) + hash;
}
