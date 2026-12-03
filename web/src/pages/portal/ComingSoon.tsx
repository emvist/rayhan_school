// Placeholder for a menu view that a later task or step builds (Step 4 plan, Decision 2).
import { useLocation } from "react-router";
import { toBnDigits } from "../../lib/digits";
import { isPortal, MENUS } from "../../portal/menus";
import { useSession } from "../../portal/session";

export default function ComingSoon() {
  const { t, lang } = useSession();
  const [, , portal, view] = useLocation().pathname.split("/");
  const item = isPortal(portal) ? MENUS[portal].find((m) => m.view === view) : undefined;
  const step = String(item?.step ?? 4);
  return (
    <div className="card">
      <p className="muted">{t("comingSoon").replace("{step}", lang === "bn" ? toBnDigits(step) : step)}</p>
    </div>
  );
}
