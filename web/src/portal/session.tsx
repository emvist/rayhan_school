// Portal session: who is logged in, the portal language and the redirects of Step 4 Decisions 1 and 4.
import { createContext, useCallback, useContext, useEffect, useState, type ReactNode } from "react";
import { Outlet, useLocation, useNavigate } from "react-router";
import { apiGet, apiSend, UNAUTHENTICATED_EVENT } from "../lib/api";
import { L, type LabelKey } from "../lang/portal";
import ChangePassword from "../pages/portal/ChangePassword";
import type { Portal } from "./menus";

/** The /auth/me answer (api UserResource). */
export type Me = {
  id: number;
  username: string;
  name: string;
  phone: string | null;
  email: string | null;
  role: string;
  portal: Portal;
  permissions: string[];
  must_change_password: boolean;
  last_login_at: string | null;
};

export type Lang = "bn" | "en";
const LANG_KEY = "rsc_portal_lang";

export function storedLang(): Lang {
  try {
    return localStorage.getItem(LANG_KEY) === "en" ? "en" : "bn";
  } catch {
    return "bn";
  }
}

/** Portal language, kept in localStorage as the old portal did. */
export function usePortalLang() {
  const [lang, setState] = useState<Lang>("bn"); // the prerendered shell is Bangla
  useEffect(() => setState(storedLang()), []);
  useEffect(() => {
    document.documentElement.lang = lang;
  }, [lang]);
  const setLang = useCallback((l: Lang) => {
    try {
      localStorage.setItem(LANG_KEY, l);
    } catch {
      /* private mode: the switch lasts for this page only */
    }
    setState(l);
  }, []);
  const t = useCallback((key: LabelKey | string) => {
    const v = (L as Record<string, [string, string]>)[key];
    return v ? v[lang === "bn" ? 0 : 1] : key;
  }, [lang]);
  return { lang, setLang, t };
}

type Session = ReturnType<typeof usePortalLang> & {
  user: Me;
  reload(): Promise<void>;
  logout(): Promise<void>;
};

const Ctx = createContext<Session | null>(null);

export function useSession(): Session {
  const s = useContext(Ctx);
  if (!s) throw new Error("useSession outside SessionProvider");
  return s;
}

export const LOGIN_PATH = "/portal";
export const ENDED_PATH = "/portal?ended=1";
export const dashboardOf = (p: Portal) => `/portal/${p}/dashboard`;

/**
 * Loads /auth/me and renders its children only for a signed-in user of `portal`.
 * No session: to the log-in page. Another portal's URL: to the user's own dashboard.
 * A 401 (or a second 419) later on: to the log-in page with "Session ended".
 */
export function SessionProvider({ portal, children }: { portal: Portal; children: ReactNode }) {
  const navigate = useNavigate();
  const lang = usePortalLang();
  const [user, setUser] = useState<Me | null>(null);

  // /auth/me is the one answer without a `data` wrapper (phase 3 Global Constraints).
  const reload = useCallback(async () => setUser(await apiGet<Me>("/auth/me")), []);

  useEffect(() => {
    let live = true;
    const ended = () => live && navigate(ENDED_PATH, { replace: true });
    window.addEventListener(UNAUTHENTICATED_EVENT, ended);
    apiGet<Me>("/auth/me")
      .then((me) => {
        if (!live) return;
        if (me.portal !== portal) navigate(dashboardOf(me.portal), { replace: true });
        else setUser(me);
      })
      .catch(() => live && navigate(LOGIN_PATH, { replace: true }));
    return () => {
      live = false;
      window.removeEventListener(UNAUTHENTICATED_EVENT, ended);
    };
  }, [portal, navigate]);

  // Re-check the session on every page change: a lost session shows at the next click, not at the
  // next write, and changed permissions reach the menu. A 401 here fires UNAUTHENTICATED_EVENT.
  const { pathname } = useLocation();
  const loaded = user !== null;
  useEffect(() => {
    if (loaded) reload().catch(() => undefined);
  }, [pathname]); // eslint-disable-line react-hooks/exhaustive-deps

  const logout = useCallback(async () => {
    await apiSend("POST", "/auth/logout").catch(() => undefined);
    navigate(LOGIN_PATH, { replace: true });
  }, [navigate]);

  if (!user || user.portal !== portal) return null;
  return <Ctx.Provider value={{ ...lang, user, reload, logout }}>{children}</Ctx.Provider>;
}

/** The page outlet: until the password is changed, every page is the change-password form. */
export function SessionOutlet() {
  const { user } = useSession();
  return user.must_change_password ? <ChangePassword /> : <Outlet />;
}
