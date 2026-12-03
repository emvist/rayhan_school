// Portal routes (Step 4). Every menu view gets its own static path, so the prerender writes
// one HTML shell per URL (cPanel serves files; there is no server-side router).
import { layout, route, type RouteConfigEntry } from "@react-router/dev/routes";
import { MENUS, PORTALS } from "./menus";

/** Views that have their own page file; the others open the ComingSoon card. */
const PAGES: Record<string, string> = {
  "student/dashboard": "pages/portal/student/Dashboard.tsx",
  "admin/dashboard": "pages/portal/admin/Dashboard.tsx",
  "superadmin/dashboard": "pages/portal/superadmin/Dashboard.tsx",
};

export const portalRoutes: RouteConfigEntry[] = [
  route("portal", "pages/portal/Login.tsx"),
  layout("layouts/PortalLayout.tsx", PORTALS.flatMap((p) =>
    MENUS[p].map((m) => {
      const key = `${p}/${m.view}`;
      return route(`portal/${key}`, PAGES[key] ?? "pages/portal/ComingSoon.tsx", { id: `portal-${p}-${m.view}` });
    }),
  )),
];
