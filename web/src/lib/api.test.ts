// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, test, vi } from "vitest";
import { ApiError, apiPost, apiSend, apiUpload, UNAUTHENTICATED_EVENT } from "./api";

const json = (status: number, body: unknown = {}) => new Response(JSON.stringify(body), { status });

describe("api writes", () => {
  let lost: number;
  const onLost = () => lost++;
  beforeEach(() => {
    lost = 0;
    document.cookie = "XSRF-TOKEN=old; path=/";
    window.addEventListener(UNAUTHENTICATED_EVENT, onLost);
  });
  afterEach(() => {
    window.removeEventListener(UNAUTHENTICATED_EVENT, onLost);
    vi.restoreAllMocks();
  });

  test("419 then 201: fetches a fresh CSRF cookie and posts exactly twice", async () => {
    const fetch = vi.spyOn(globalThis, "fetch")
      .mockResolvedValueOnce(json(419))
      .mockImplementationOnce(async () => { document.cookie = "XSRF-TOKEN=new; path=/"; return json(200); })
      .mockResolvedValueOnce(json(201, { data: { ok: true } }));

    await expect(apiPost("/x", { a: 1 })).resolves.toEqual({ data: { ok: true } });
    const calls = fetch.mock.calls.map(([url, init]) => `${init?.method ?? "GET"} ${url}`);
    expect(calls).toEqual(["POST /api/v1/x", "GET /sanctum/csrf-cookie", "POST /api/v1/x"]);
    expect((fetch.mock.calls[2][1]!.headers as Record<string, string>)["X-XSRF-TOKEN"]).toBe("new");
    expect(lost).toBe(0);
  });

  test("419 twice fires the unauthenticated event once", async () => {
    vi.spyOn(globalThis, "fetch").mockResolvedValueOnce(json(419)).mockResolvedValueOnce(json(200)).mockResolvedValueOnce(json(419));
    await expect(apiSend("PUT", "/x", {})).rejects.toBeInstanceOf(ApiError);
    expect(lost).toBe(1);
  });

  test("401 fires it at once, without a retry", async () => {
    const fetch = vi.spyOn(globalThis, "fetch").mockResolvedValue(json(401, { error: { code: "unauthenticated" } }));
    await expect(apiSend("DELETE", "/x")).rejects.toMatchObject({ status: 401 });
    expect(fetch).toHaveBeenCalledTimes(1);
    expect(lost).toBe(1);
  });

  test("422 is passed on and is not a lost session", async () => {
    vi.spyOn(globalThis, "fetch").mockResolvedValue(json(422, { error: { fields: { a: ["bad"] } } }));
    await expect(apiPost("/x", {})).rejects.toMatchObject({ status: 422 });
    expect(lost).toBe(0);
  });

  test("upload sends the FormData without a JSON content type", async () => {
    const fetch = vi.spyOn(globalThis, "fetch").mockResolvedValue(json(201));
    const form = new FormData();
    form.append("file", new Blob(["a"]), "a.csv");
    await apiUpload("/import", form);
    const init = fetch.mock.calls[0][1]!;
    expect(init.body).toBe(form);
    expect(init.headers).not.toHaveProperty("Content-Type");
  });
});
