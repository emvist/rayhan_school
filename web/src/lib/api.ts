// Calls to the Laravel API. The site and the API share one origin (/api in production,
// the Vite proxy in development), so no base URL and the session cookie goes along.
export const API_BASE = "/api/v1";

export class ApiError extends Error {
  constructor(
    public status: number,
    public body: {
      error?: {
        code?: string;
        message?: string;
        fields?: Record<string, string[]>;
      };
    } | null,
  ) {
    super(body?.error?.message ?? `HTTP ${status}`);
  }
}

/** Fired on window when the API says the session is gone (401, or 419 after one retry). */
export const UNAUTHENTICATED_EVENT = "portal:unauthenticated";

async function send<T>(path: string, init: RequestInit = {}): Promise<T> {
  const res = await fetch(API_BASE + path, {
    credentials: "same-origin",
    ...init,
    headers: { Accept: "application/json", ...init.headers },
  });
  if (!res.ok) {
    if (res.status === 401) window.dispatchEvent(new Event(UNAUTHENTICATED_EVENT));
    throw new ApiError(res.status, await res.json().catch(() => null));
  }
  return res.json() as Promise<T>;
}

export const apiGet = <T>(path: string) => send<T>(path);

/** Reads the XSRF-TOKEN cookie Sanctum sets, decoded for the X-XSRF-TOKEN header. */
export function xsrfToken(cookie = document.cookie): string | null {
  const m = cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
  return m ? decodeURIComponent(m[1]) : null;
}

const csrfCookie = () => fetch("/sanctum/csrf-cookie", { credentials: "same-origin" });

/**
 * A write with Sanctum's CSRF token. The cookie is fetched first when missing. A 419 means the
 * token is stale (e.g. the session was reset), so the cookie is fetched again and the call is
 * tried once more; a second 419 counts as a lost session.
 */
async function write<T>(method: string, path: string, body?: BodyInit, json = true): Promise<T> {
  if (!xsrfToken()) await csrfCookie();
  const once = () =>
    send<T>(path, {
      method,
      headers: { ...(json ? { "Content-Type": "application/json" } : {}), "X-XSRF-TOKEN": xsrfToken() ?? "" },
      body,
    });
  try {
    return await once();
  } catch (e) {
    if (!(e instanceof ApiError) || e.status !== 419) throw e;
  }
  await csrfCookie();
  try {
    return await once();
  } catch (e) {
    if (e instanceof ApiError && e.status === 419) window.dispatchEvent(new Event(UNAUTHENTICATED_EVENT));
    throw e;
  }
}

/** POST JSON (site forms and the portal). */
export const apiPost = <T>(path: string, body: unknown) => write<T>("POST", path, JSON.stringify(body));

export const apiSend = <T>(method: "POST" | "PUT" | "PATCH" | "DELETE", path: string, body?: unknown) =>
  write<T>(method, path, body === undefined ? undefined : JSON.stringify(body));

/** Multipart upload: the browser sets the Content-Type with its boundary. */
export const apiUpload = <T>(path: string, form: FormData) => write<T>("POST", path, form, false);
