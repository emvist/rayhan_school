// Change-password form, shown in place of every page while must_change_password is set.
import { useState, type FormEvent } from "react";
import { ApiError, apiPost } from "../../lib/api";
import { useSession } from "../../portal/session";

export default function ChangePassword() {
  const { t, reload } = useSession();
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);

  async function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const f = new FormData(e.currentTarget);
    setBusy(true);
    setError("");
    try {
      await apiPost("/auth/password", {
        current_password: f.get("current_password"),
        password: f.get("password"),
        password_confirmation: f.get("password_confirmation"),
      });
      await reload();
    } catch (err) {
      const fields = err instanceof ApiError ? err.body?.error?.fields : undefined;
      if (fields) setError(`${t("checkFields")} ${Object.values(fields).flat().join(" ")}`);
      else if (err instanceof ApiError && err.status === 429) setError(t("tooMany"));
      else if (!(err instanceof ApiError)) setError(t("networkError"));
      else setError(err.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="card" style={{ maxWidth: 480 }}>
      <h3>{t("changePassword")}</h3>
      <p className="muted" style={{ marginBottom: 16 }}>{t("mustChange")}</p>
      <form onSubmit={submit}>
        <div className="field">
          <label htmlFor="cp1">{t("currentPassword")}</label>
          <input id="cp1" name="current_password" type="password" required autoComplete="current-password" />
        </div>
        <div className="field">
          <label htmlFor="cp2">{t("newPassword")}</label>
          <input id="cp2" name="password" type="password" required minLength={8} autoComplete="new-password" />
        </div>
        <div className="field">
          <label htmlFor="cp3">{t("confirmPassword")}</label>
          <input id="cp3" name="password_confirmation" type="password" required minLength={8} autoComplete="new-password" />
        </div>
        <p className="err" aria-live="polite">{error}</p>
        <button className="btn" type="submit" disabled={busy}>{t("save")}</button>
      </form>
    </div>
  );
}
