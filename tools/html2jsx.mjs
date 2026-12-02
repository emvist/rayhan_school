// Converts old-site HTML to JSX text. Pure: no file access.
// htmlToJsx(html, lang): lang is the language of the page the HTML comes from
// ('bn' pages sit at the site root, 'en' pages in en/), used to resolve relative URLs.
import { parse } from "node-html-parser";

const VOID = new Set(["area", "base", "br", "col", "embed", "hr", "img", "input", "link", "meta", "source", "track", "wbr"]);

// Parents where React rejects whitespace text nodes.
const NO_WHITESPACE = new Set(["table", "thead", "tbody", "tfoot", "tr", "colgroup", "select"]);

const RENAME = {
  class: "className", for: "htmlFor", tabindex: "tabIndex", fetchpriority: "fetchPriority",
  readonly: "readOnly", maxlength: "maxLength", minlength: "minLength", colspan: "colSpan",
  rowspan: "rowSpan", autocomplete: "autoComplete", autofocus: "autoFocus", novalidate: "noValidate",
  enctype: "encType", crossorigin: "crossOrigin", srcset: "srcSet", datetime: "dateTime",
  frameborder: "frameBorder", allowfullscreen: "allowFullScreen", referrerpolicy: "referrerPolicy",
  playsinline: "playsInline", hreflang: "hrefLang", inputmode: "inputMode", contenteditable: "contentEditable",
  spellcheck: "spellCheck", cellpadding: "cellPadding", cellspacing: "cellSpacing", accesskey: "accessKey",
  charset: "charSet", usemap: "useMap", viewbox: "viewBox", preserveaspectratio: "preserveAspectRatio",
  "xlink:href": "xlinkHref", "xmlns:xlink": "xmlnsXlink",
};

const NUMERIC = new Set(["tabIndex", "colSpan", "rowSpan", "maxLength", "minLength", "rows", "cols", "size", "span", "start"]);

const BOOLEAN = new Set([
  "required", "disabled", "checked", "selected", "readOnly", "multiple", "hidden", "noValidate",
  "autoFocus", "autoPlay", "muted", "loop", "controls", "playsInline", "defer", "async", "open",
  "allowFullScreen", "reversed", "default", "formNoValidate", "inert", "defaultChecked",
]);

const URL_ATTRS = new Set(["href", "src", "action", "poster"]);

// Input types where React accepts `value` without onChange.
const FIXED_VALUE_TYPES = new Set(["button", "submit", "reset", "hidden", "image"]);

const camel = (s) => s.replace(/-([a-z])/g, (_, c) => c.toUpperCase());

// Old relative URL -> new absolute route or asset path.
export function rewriteUrl(url, lang) {
  if (url === "" || /^([a-z][a-z0-9+.-]*:|\/\/|#)/i.test(url)) return url;
  const u = new URL(url, lang === "en" ? "http://x/en/" : "http://x/");
  let p = decodeURI(u.pathname);
  if (p.endsWith(".html")) {
    p = p.slice(0, -5);
    if (p === "/index") p = "/";
    else if (p === "/en/index") p = "/en";
    else if (p.endsWith("/index")) p = p.slice(0, -5);
  }
  return p + u.search + u.hash;
}

function styleToJsx(css) {
  const parts = [];
  for (const decl of css.split(";")) {
    const i = decl.indexOf(":");
    if (i < 0) continue;
    const prop = decl.slice(0, i).trim();
    const value = decl.slice(i + 1).trim().replace(/\\/g, "\\\\").replace(/'/g, "\\'");
    if (!prop) continue;
    let key;
    if (prop.startsWith("--")) key = `'${prop}'`;
    else if (prop.startsWith("-ms-")) key = camel(prop.slice(1));
    else if (prop.startsWith("-")) key = camel(prop.slice(1)).replace(/^./, (c) => c.toUpperCase());
    else key = camel(prop.toLowerCase());
    parts.push(`${key}:'${value}'`);
  }
  return `{{${parts.join(",")}}}`;
}

function attrsToJsx(el, lang) {
  const tag = el.rawTagName.toLowerCase();
  const type = (el.rawAttributes.type ?? "").toLowerCase();
  let out = "";
  for (const [rawName, rawValue] of Object.entries(el.rawAttributes)) {
    const lower = rawName.toLowerCase();
    let name;
    if (RENAME[lower]) name = RENAME[lower];
    else if (lower.startsWith("data-") || lower.startsWith("aria-")) name = lower;
    else if (rawName.includes("-")) name = camel(lower);
    else name = rawName;

    if (tag === "input" && name === "checked") name = "defaultChecked";
    if (tag === "input" && name === "value" && !FIXED_VALUE_TYPES.has(type)) name = "defaultValue";

    if (BOOLEAN.has(name)) { out += ` ${name}`; continue; }
    let value = rawValue ?? "";
    if (name === "style") { out += ` style=${styleToJsx(value)}`; continue; }
    if (URL_ATTRS.has(name)) value = rewriteUrl(value, lang);
    if (NUMERIC.has(name) && /^-?\d+$/.test(value)) { out += ` ${name}={${value}}`; continue; }
    out += value.includes('"') ? ` ${name}={${JSON.stringify(value)}}` : ` ${name}="${value}"`;
  }
  return out;
}

const escapeText = (s) => s.replace(/[{}>]/g, (c) => `{'${c}'}`);

function textToJsx(raw, parentTag) {
  if (!/[^ \t\n\r\f]/.test(raw)) {
    if (NO_WHITESPACE.has(parentTag)) return "";
    return raw.includes("\n") ? '{" "}\n' : '{" "}';
  }
  const lead = raw.match(/^[ \t\n\r\f]*/)[0];
  const trail = raw.match(/[ \t\n\r\f]*$/)[0];
  const body = escapeText(raw.slice(lead.length, raw.length - trail.length).replace(/[ \t\n\r\f]+/g, " "));
  const edge = (ws) => (ws === "" ? "" : ws.includes("\n") ? '{" "}' : " ");
  return edge(lead) + body + edge(trail);
}

function nodeToJsx(node, lang, parentTag) {
  if (node.nodeType === 3) return textToJsx(node.rawText, parentTag);
  if (node.nodeType !== 1) return "";
  const tag = node.rawTagName;
  const attrs = attrsToJsx(node, lang);
  if (VOID.has(tag.toLowerCase())) return `<${tag}${attrs} />`;
  return `<${tag}${attrs}>${childrenToJsx(node.childNodes, lang, tag.toLowerCase())}</${tag}>`;
}

function childrenToJsx(nodes, lang, parentTag) {
  return nodes.map((n) => nodeToJsx(n, lang, parentTag)).join("");
}

export function htmlToJsx(html, lang) {
  const root = parse(html, { comment: false });
  const nodes = [...root.childNodes];
  const blank = (n) => n.nodeType !== 1 && !/[^ \t\n\r\f]/.test(n.rawText ?? "");
  while (nodes.length && blank(nodes[0])) nodes.shift();
  while (nodes.length && blank(nodes[nodes.length - 1])) nodes.pop();
  return childrenToJsx(nodes, lang, "");
}
