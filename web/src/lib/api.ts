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

async function send<T>(path: string, init: RequestInit = {}): Promise<T> {
  const res = await fetch(API_BASE + path, {
    credentials: "same-origin",
    ...init,
    headers: { Accept: "application/json", ...init.headers },
  });
  if (!res.ok)
    throw new ApiError(res.status, await res.json().catch(() => null));
  return res.json() as Promise<T>;
}

export const apiGet = <T>(path: string) => send<T>(path);

/** Reads the XSRF-TOKEN cookie Sanctum sets, decoded for the X-XSRF-TOKEN header. */
export function xsrfToken(cookie = document.cookie): string | null {
  const m = cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
  return m ? decodeURIComponent(m[1]) : null;
}

/** POST JSON from a site page: Sanctum needs its CSRF cookie first. */
export async function apiPost<T>(path: string, body: unknown): Promise<T> {
  if (!xsrfToken())
    await fetch("/sanctum/csrf-cookie", { credentials: "same-origin" });
  return send<T>(path, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "X-XSRF-TOKEN": xsrfToken() ?? "",
    },
    body: JSON.stringify(body),
  });
}
