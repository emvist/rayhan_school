// Portal frame: the old portal/app.html markup (sidebar, topbar, content, modal, toast).
import { createContext, useCallback, useContext, useRef, useState, type ReactNode } from "react";
import { Link, useLocation } from "react-router";
import { isPortal, menuFor, type Portal } from "../portal/menus";
import { SessionOutlet, SessionProvider, useSession } from "../portal/session";

export const links = () => [{ rel: "stylesheet", href: "/portal/portal.css" }];

type PortalUi = { toast(msg: string): void; openModal(content: ReactNode): void; closeModal(): void };
const UiCtx = createContext<PortalUi | null>(null);

/** Toast and modal of the portal frame, for the pages. */
export function usePortalUi(): PortalUi {
  const ui = useContext(UiCtx);
  if (!ui) throw new Error("usePortalUi outside PortalLayout");
  return ui;
}

export default function PortalLayout() {
  const [, , p] = useLocation().pathname.split("/");
  const portal: Portal = isPortal(p) ? p : "student";
  return (
    <SessionProvider portal={portal}>
      <Frame portal={portal} />
    </SessionProvider>
  );
}

function Frame({ portal }: { portal: Portal }) {
  const { user, t, lang, setLang, logout } = useSession();
  const view = useLocation().pathname.split("/")[3] ?? "dashboard";
  const [open, setOpen] = useState(false);
  const [toastMsg, setToastMsg] = useState("");
  const [modal, setModal] = useState<ReactNode>(null);
  const timer = useRef<ReturnType<typeof setTimeout>>(undefined);

  const toast = useCallback((msg: string) => {
    setToastMsg(msg);
    clearTimeout(timer.current);
    timer.current = setTimeout(() => setToastMsg(""), 2200);
  }, []);
  const ui: PortalUi = { toast, openModal: setModal, closeModal: () => setModal(null) };

  const title = user.must_change_password ? t("changePassword") : t(view);
  return (
    <UiCtx.Provider value={ui}>
      <div className="app">
        <aside className={open ? "side open" : "side"} id="side">
          <div className="brand">
            <img src="/assets/images/logo-circle-180.png" alt="" />
            <div>
              <b>{t("school")}</b>
              <small>{t(portal).toUpperCase()}</small>
            </div>
          </div>
          <nav>
            {menuFor(portal, user.permissions).map((m) => (
              <Link key={m.view} to={`/portal/${portal}/${m.view}`} className={m.view === view ? "on" : ""} onClick={() => setOpen(false)}>
                <span className="ic">{m.icon}</span>
                {t(m.view)}
              </Link>
            ))}
          </nav>
          <div className="foot">
            <a href={lang === "bn" ? "/" : "/en"}>{t("website")}</a>
          </div>
        </aside>
        <div className="main">
          <header className="topbar">
            <button className="menu-btn" aria-label="Menu" onClick={() => setOpen(!open)}>☰</button>
            <h2>{title}</h2>
            <button className="lang-btn" onClick={() => setLang(lang === "bn" ? "en" : "bn")}>{lang === "bn" ? "English" : "বাংলা"}</button>
            <div className="who">
              <span className="avatar">{user.name.trim()[0]}</span>
              <div>
                <b>{user.name}</b>
                <small>{t(user.role)}</small>
              </div>
            </div>
            <button className="btn ghost sm" onClick={logout}>{t("logout")}</button>
          </header>
          <section className="content">
            <SessionOutlet />
          </section>
        </div>
      </div>
      <div className={modal ? "modal open" : "modal"} onClick={(e) => e.target === e.currentTarget && setModal(null)}>
        <div className="box">{modal}</div>
      </div>
      <div className={toastMsg ? "toast show" : "toast"}>{toastMsg}</div>
    </UiCtx.Provider>
  );
}
