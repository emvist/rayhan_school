// Portal log-in: the old portal/index.html markup. The demo log-ins box is dropped (Step 4, Decision 3).
import { useEffect, useState, type FormEvent } from "react";
import { useNavigate, useSearchParams } from "react-router";
import { ApiError, apiPost } from "../../lib/api";
import { dashboardOf, usePortalLang, type Me } from "../../portal/session";
import { isPortal, type Portal } from "../../portal/menus";

export const links = () => [{ rel: "stylesheet", href: "/portal/portal.css" }];
export const meta = () => [{ title: "Portal Log-in | Rayhan School & College" }, { name: "robots", content: "noindex" }];

export default function Login() {
  const { lang, setLang, t } = usePortalLang();
  const [params] = useSearchParams();
  const navigate = useNavigate();
  const [role, setRole] = useState<Portal>("student");
  const [error, setError] = useState(""); // a label key (shown in the current language) or an API message
  const [busy, setBusy] = useState(false);

  // Read the query after hydration, so the prerendered page stays the same for every URL.
  useEffect(() => {
    const r = params.get("role") ?? undefined;
    if (isPortal(r)) setRole(r);
    if (params.get("ended")) setError("sessionEnded");
  }, [params]); // not `t`: a language switch must not reset the chosen tab or the error

  async function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const f = new FormData(e.currentTarget);
    setBusy(true);
    setError("");
    try {
      const { user } = await apiPost<{ user: Me }>("/auth/login", {
        username: String(f.get("username")).trim(),
        password: f.get("password"),
        role,
      });
      navigate(dashboardOf(user.portal), { replace: true });
    } catch (err) {
      setError(
        !(err instanceof ApiError) ? "networkError"
          : err.status === 401 ? "badLogin"
          : err.status === 429 ? "tooMany"
          : err.message,
      );
    } finally {
      setBusy(false);
    }
  }

  const pick = (r: Portal) => () => {
    setRole(r);
    setError("");
  };

  return (
    <div className="login-page">
      <section className="login-art">
        <div>
          <img src="/assets/images/logo-circle-180.png" alt="" />
          <h1>{t("portalTitle")}</h1>
          <p>{t("portalLead")}</p>
          <ul>
            <li>{t("feat1")}</li>
            <li>{t("feat2")}</li>
            <li>{t("feat3")}</li>
          </ul>
        </div>
        <small style={{ color: "#9fc0af" }}>EIIN 130642 · 37/6-A Azimpur Road, Dhaka-1205</small>
      </section>
      <section className="login-box">
        <form className="login-card" autoComplete="on" onSubmit={submit}>
          <div className="top">
            <a href={lang === "bn" ? "/" : "/en"} style={{ textDecoration: "none", color: "var(--g7)", fontWeight: 700 }}>{t("backSite")}</a>
            <button type="button" className="lang-btn" onClick={() => setLang(lang === "bn" ? "en" : "bn")}>{lang === "bn" ? "English" : "বাংলা"}</button>
          </div>
          <h2>{t("login")}</h2>
          <p className="muted">{t("chooseRole")}</p>
          <div className="roles" role="tablist">
            {(["student", "admin", "superadmin"] as const).map((r) => (
              <button key={r} type="button" className={r === role ? "on" : ""} onClick={pick(r)}>{t(r)}</button>
            ))}
          </div>
          <div className="field">
            <label htmlFor="uid">{role === "student" ? t("studentId") : t("username")}</label>
            <input id="uid" name="username" required autoComplete="username" />
          </div>
          <div className="field">
            <label htmlFor="pwd">{t("password")}</label>
            <input id="pwd" name="password" type="password" required autoComplete="current-password" />
          </div>
          <p className="err" aria-live="polite">{error && t(error)}</p>
          <button className="btn block" type="submit" disabled={busy}>{t("signIn")}</button>
        </form>
      </section>
    </div>
  );
}
