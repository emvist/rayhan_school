// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, test, vi } from "vitest";
import { toBnDigits } from "./digits";
import { CONTENT_EVENT, initSiteBehaviors } from "./site-behaviors";

test("toBnDigits", () => {
  expect(toBnDigits("2026")).toBe("২০২৬");
  expect(toBnDigits("a1")).toBe("a১");
});

describe("initSiteBehaviors", () => {
  let cleanup = () => {};
  beforeEach(() => vi.useFakeTimers());
  afterEach(() => { cleanup(); vi.useRealTimers(); document.body.className = ""; document.body.innerHTML = ""; });

  test("menu toggle works until cleanup", () => {
    document.body.innerHTML = '<button class="menu-toggle" aria-expanded="false"></button>';
    cleanup = initSiteBehaviors(document.body, "bn");
    const btn = document.querySelector<HTMLElement>(".menu-toggle")!;
    btn.click();
    expect(document.body.classList.contains("nav-open")).toBe(true);
    expect(btn.getAttribute("aria-expanded")).toBe("true");
    btn.click();
    cleanup();
    btn.click();
    expect(document.body.classList.contains("nav-open")).toBe(false);
  });

  test("hero slider moves every 6000 ms and stops after cleanup", () => {
    document.body.innerHTML =
      '<div class="hero-slide is-active" data-caption="a"></div><div class="hero-slide" data-caption="b"></div><div class="hero-slide" data-caption="c"></div><div class="hero-caption">a</div>';
    cleanup = initSiteBehaviors(document.body, "bn");
    const slides = document.querySelectorAll(".hero-slide");
    vi.advanceTimersByTime(6000);
    expect(slides[1].classList.contains("is-active")).toBe(true);
    expect(slides[0].classList.contains("is-active")).toBe(false);
    expect(document.querySelector(".hero-caption")!.textContent).toBe("b");
    cleanup();
    vi.advanceTimersByTime(6000);
    expect(slides[1].classList.contains("is-active")).toBe(true);
  });

  test("reveal without IntersectionObserver shows everything", () => {
    document.body.innerHTML = '<div class="reveal"></div><div class="reveal"></div>';
    cleanup = initSiteBehaviors(document.body, "bn");
    expect(document.querySelectorAll(".reveal.in").length).toBe(2);
  });

  describe("API forms", () => {
    const flush = () => vi.runAllTimersAsync();
    const setup = (lang: "bn" | "en") => {
      document.cookie = "XSRF-TOKEN=tok%3D; path=/";
      document.body.innerHTML =
        '<form data-api-form="/contact-messages"><input name="name" value="x"><input name="phone">' +
        '<input name="website"><button type="submit"></button><p class="form-response"></p></form>';
      cleanup = initSiteBehaviors(document.body, lang);
      const form = document.querySelector("form")!;
      (form.elements.namedItem("name") as HTMLInputElement).value = " Rahim ";
      return form;
    };
    const reply = (status: number, body: unknown) =>
      vi.spyOn(globalThis, "fetch").mockResolvedValue(new Response(JSON.stringify(body), { status }));
    afterEach(() => vi.restoreAllMocks());

    test("posts trimmed, non-empty fields with the CSRF header, then thanks and resets", async () => {
      const fetch = reply(201, { data: { status: "received" } });
      const form = setup("en");
      form.dispatchEvent(new Event("submit", { cancelable: true }));
      await flush();

      const [url, init] = fetch.mock.calls[0];
      expect(url).toBe("/api/v1/contact-messages");
      expect(JSON.parse(String(init!.body))).toEqual({ name: "Rahim" });
      expect((init!.headers as Record<string, string>)["X-XSRF-TOKEN"]).toBe("tok=");
      expect(form.querySelector(".form-response")!.textContent).toMatch(/^Thank you!/);
      expect((form.elements.namedItem("name") as HTMLInputElement).value).toBe("x");
      expect(localStorage.length).toBe(0);
    });

    test("marks the fields of a 422 and keeps the input", async () => {
      reply(422, { error: { code: "validation_failed", message: "x", fields: { phone: ["Enter a mobile number like 01XXXXXXXXX."] } } });
      const form = setup("en");
      form.dispatchEvent(new Event("submit", { cancelable: true }));
      await flush();

      expect(form.querySelector('[name="phone"]')!.getAttribute("aria-invalid")).toBe("true");
      expect(document.activeElement).toBe(form.querySelector('[name="phone"]'));
      expect(form.querySelector(".form-response")!.textContent).toContain("01XXXXXXXXX");
      expect((form.elements.namedItem("name") as HTMLInputElement).value).toBe(" Rahim ");
      expect(form.querySelector("button")!.disabled).toBe(false);
    });

    test("explains 429 and network failure in Bangla", async () => {
      reply(429, { error: { code: "too_many_requests", message: "x" } });
      let form = setup("bn");
      form.dispatchEvent(new Event("submit", { cancelable: true }));
      await flush();
      expect(form.querySelector(".form-response")!.textContent).toMatch(/^অনেকবার/);

      cleanup();
      vi.spyOn(globalThis, "fetch").mockRejectedValue(new TypeError("Failed to fetch"));
      form = setup("bn");
      form.dispatchEvent(new Event("submit", { cancelable: true }));
      await flush();
      expect(form.querySelector(".form-response")!.textContent).toMatch(/^পাঠানো যায়নি/);
    });
  });

  test("teacher table search and filter", () => {
    document.body.innerHTML =
      '<input class="table-search"><div class="filters" data-table-filter><button data-filter="all"></button><button data-filter="sci"></button></div>' +
      '<table data-searchable><tbody><tr data-group="sci"><td>Rahim</td></tr><tr data-group="arts"><td>Karim</td></tr></tbody></table>';
    cleanup = initSiteBehaviors(document.body, "bn");
    const rows = document.querySelectorAll("tbody tr");
    document.querySelectorAll<HTMLElement>("[data-table-filter] button")[1].click();
    expect([...rows].map((r) => (r as HTMLElement).hidden)).toEqual([false, true]);
    const search = document.querySelector<HTMLInputElement>(".table-search")!;
    search.value = "karim";
    search.dispatchEvent(new Event("input"));
    expect([...rows].map((r) => (r as HTMLElement).hidden)).toEqual([true, true]);
  });

  test("live data keeps the active gallery filter and teacher filter", () => {
    document.body.innerHTML =
      '<div class="filters"><button data-filter="all"></button><button data-filter="science"></button></div>' +
      '<div class="masonry" data-lightbox><figure data-cat="events"><img src="a.jpg"></figure></div>' +
      '<div class="filters" data-table-filter><button data-filter="all"></button><button data-filter="senior"></button></div>' +
      '<table data-searchable><tbody><tr data-group="senior"><td>A</td></tr></tbody></table>';
    cleanup = initSiteBehaviors(document.body, "en");
    document.querySelectorAll<HTMLElement>(".filters:not([data-table-filter]) button")[1].click();
    document.querySelectorAll<HTMLElement>("[data-table-filter] button")[1].click();

    // React swaps in the API rows, then the live components fire the event.
    document.querySelector(".masonry")!.innerHTML =
      '<figure data-cat="classroom science"><img src="b.jpg"></figure><figure data-cat="events"><img src="c.jpg"></figure>';
    document.querySelector("tbody")!.innerHTML = '<tr data-group="school"><td>B</td></tr><tr data-group="senior"><td>C</td></tr>';
    document.dispatchEvent(new CustomEvent(CONTENT_EVENT));

    expect([...document.querySelectorAll<HTMLElement>(".masonry figure")].map((f) => f.hidden)).toEqual([false, true]);
    expect([...document.querySelectorAll<HTMLElement>("tbody tr")].map((r) => r.hidden)).toEqual([true, false]);
  });

  test("lightbox opens figures added after start", () => {
    document.body.innerHTML =
      '<div class="masonry" data-lightbox></div>' +
      '<div class="lightbox"><button class="lb-close"></button><button class="lb-prev"></button><button class="lb-next"></button><img><p></p></div>';
    cleanup = initSiteBehaviors(document.body, "en");
    document.querySelector(".masonry")!.innerHTML = '<figure><img src="http://x/late.jpg" alt="Late"><figcaption>Late photo</figcaption></figure>';

    document.querySelector<HTMLElement>(".masonry img")!.click();

    const lb = document.querySelector(".lightbox")!;
    expect(lb.classList.contains("open")).toBe(true);
    expect(lb.querySelector("p")!.textContent).toBe("Late photo");
    expect(lb.querySelector("img")!.getAttribute("src")).toBe("http://x/late.jpg");
  });

  test("year in Bangla digits", () => {
    vi.setSystemTime(new Date("2027-05-01"));
    document.body.innerHTML = "<span data-year></span>";
    cleanup = initSiteBehaviors(document.body, "bn");
    expect(document.querySelector("[data-year]")!.textContent).toBe("২০২৭");
  });
});
