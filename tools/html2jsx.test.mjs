import { describe, expect, test } from "vitest";
import { htmlToJsx } from "./html2jsx.mjs";

describe("htmlToJsx (plan cases)", () => {
  test("class and style", () => {
    expect(htmlToJsx('<p class="a" style="margin-top:50px;font-size:26px">x</p>', "bn"))
      .toBe('<p className="a" style={{marginTop:\'50px\',fontSize:\'26px\'}}>x</p>');
  });
  test("asset path from an en page", () => {
    expect(htmlToJsx('<img src="../assets/images/a.jpg" alt="">', "en")).toBe('<img src="/assets/images/a.jpg" alt="" />');
  });
  test("page link with hash on an en page", () => {
    expect(htmlToJsx('<a href="about.html#vision">x</a>', "en")).toBe('<a href="/en/about#vision">x</a>');
  });
  test("index link on a bn page", () => {
    expect(htmlToJsx('<a href="index.html">x</a>', "bn")).toBe('<a href="/">x</a>');
  });
  test("for and braces in text", () => {
    expect(htmlToJsx('<label for="c1">a {b}</label>', "bn")).toBe('<label htmlFor="c1">a {\'{\'}b{\'}\'}</label>');
  });
  test("svg attributes", () => {
    expect(htmlToJsx('<svg viewBox="0 0 24 24" stroke-width="1.8"></svg>', "bn")).toBe('<svg viewBox="0 0 24 24" strokeWidth="1.8"></svg>');
  });
});

describe("htmlToJsx (links)", () => {
  test("en page links back to bn and to its own index", () => {
    expect(htmlToJsx('<a href="../about.html">x</a>', "en")).toBe('<a href="/about">x</a>');
    expect(htmlToJsx('<a href="index.html">x</a>', "en")).toBe('<a href="/en">x</a>');
    expect(htmlToJsx('<a href="../index.html">x</a>', "en")).toBe('<a href="/">x</a>');
  });
  test("bn page links to en", () => {
    expect(htmlToJsx('<a href="en/index.html">x</a>', "bn")).toBe('<a href="/en">x</a>');
    expect(htmlToJsx('<a href="en/teachers.html">x</a>', "bn")).toBe('<a href="/en/teachers">x</a>');
  });
  test("portal", () => {
    expect(htmlToJsx('<a href="portal/index.html">x</a>', "bn")).toBe('<a href="/portal/">x</a>');
    expect(htmlToJsx('<a href="../portal/index.html">x</a>', "en")).toBe('<a href="/portal/">x</a>');
  });
  test("external, tel, mailto and hash stay", () => {
    for (const h of ["tel:+880130", "mailto:a@b.c", "#main", "https://x.org/a.html"]) {
      expect(htmlToJsx(`<a href="${h}">x</a>`, "bn")).toBe(`<a href="${h}">x</a>`);
    }
  });
});

describe("htmlToJsx (markup)", () => {
  test("drops comments, keeps entities", () => {
    expect(htmlToJsx("<p><!-- c -->A &amp; B</p>", "bn")).toBe("<p>A &amp; B</p>");
  });
  test("bare attributes", () => {
    expect(htmlToJsx('<input required data-x name="n">', "bn")).toBe('<input required data-x="" name="n" />');
  });
  test("whitespace between tags becomes an explicit space", () => {
    expect(htmlToJsx("<p><b>a</b>\n  <b>b</b></p>", "bn")).toBe('<p><b>a</b>{" "}\n<b>b</b></p>');
  });
  test("edge whitespace of text with a newline is kept", () => {
    expect(htmlToJsx("<a>\n  Home</a>", "bn")).toBe('<a>{" "}Home</a>');
  });
  test("no whitespace text inside table rows", () => {
    expect(htmlToJsx("<table>\n<tr>\n<td>1</td>\n</tr>\n</table>", "bn")).toBe("<table><tr><td>1</td></tr></table>");
  });
  test("css variables and numeric props", () => {
    expect(htmlToJsx('<p style="color:var(--gold)">x</p>', "bn")).toBe("<p style={{color:'var(--gold)'}}>x</p>");
    expect(htmlToJsx('<td colspan="2" tabindex="0">x</td>', "bn")).toBe("<td colSpan={2} tabIndex={0}>x</td>");
  });
  test("greater-than in text is escaped", () => {
    expect(htmlToJsx("<p>a > b</p>", "bn")).toBe("<p>a {'>'} b</p>");
  });
});
