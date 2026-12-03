// @vitest-environment jsdom
import { act } from "react";
import { createRoot, type Root } from "react-dom/client";
import { createMemoryRouter, RouterProvider } from "react-router";
import { afterEach, beforeEach, describe, expect, test, vi } from "vitest";
import { UNAUTHENTICATED_EVENT } from "../lib/api";
import type { Portal } from "./menus";
import { SessionOutlet, SessionProvider, type Me } from "./session";

(globalThis as { IS_REACT_ACT_ENVIRONMENT?: boolean }).IS_REACT_ACT_ENVIRONMENT = true;

const me = (over: Partial<Me> = {}): Me => ({
  id: 1, username: "admin", name: "Demo Admin", phone: null, email: null, role: "admin",
  portal: "admin", permissions: [], must_change_password: false, last_login_at: null, ...over,
});

let root: Root;
let router: ReturnType<typeof createMemoryRouter>;

async function open(url: string) {
  const shell = (portal: Portal) => ({
    path: `/portal/${portal}`,
    element: <SessionProvider portal={portal}><SessionOutlet /></SessionProvider>,
    children: [{ path: "dashboard", element: <p>{portal} dashboard</p> }],
  });
  router = createMemoryRouter(
    [{ path: "/portal", element: <p>log-in page</p> }, shell("admin"), shell("student"), shell("superadmin")],
    { initialEntries: [url] },
  );
  await act(async () => root.render(<RouterProvider router={router} />));
  await act(async () => {}); // let /auth/me settle
}

const answer = (status: number, body: unknown) =>
  vi.spyOn(globalThis, "fetch").mockImplementation(async () => new Response(JSON.stringify(body), { status }));
const where = () => router.state.location.pathname + router.state.location.search;

describe("SessionProvider", () => {
  beforeEach(() => {
    document.body.innerHTML = '<div id="r"></div>';
    root = createRoot(document.getElementById("r")!);
  });
  afterEach(async () => {
    await act(async () => root.unmount());
    vi.restoreAllMocks();
  });

  test("no session: /auth/me 401 sends the visitor to the log-in page", async () => {
    answer(401, { error: { code: "unauthenticated", message: "x" } });
    await open("/portal/admin/dashboard");
    expect(where()).toBe("/portal");
    expect(document.body.textContent).toContain("log-in page");
  });

  test("signed in to the right portal: the page renders", async () => {
    answer(200, me());
    await open("/portal/admin/dashboard");
    expect(document.body.textContent).toContain("admin dashboard");
  });

  test("must_change_password renders the change-password form for any portal URL", async () => {
    answer(200, me({ must_change_password: true }));
    await open("/portal/admin/dashboard");
    expect(document.querySelector('input[name="password_confirmation"]')).not.toBeNull();
    expect(document.body.textContent).not.toContain("admin dashboard");
  });

  test("another portal's URL redirects to the user's own dashboard", async () => {
    answer(200, me({ role: "student", portal: "student" }));
    await open("/portal/superadmin/dashboard");
    expect(where()).toBe("/portal/student/dashboard");
    expect(document.body.textContent).toContain("student dashboard");
  });

  test("a later lost session goes to the log-in page with ?ended=1", async () => {
    answer(200, me());
    await open("/portal/admin/dashboard");
    await act(async () => window.dispatchEvent(new Event(UNAUTHENTICATED_EVENT)));
    expect(where()).toBe("/portal?ended=1");
  });
});
