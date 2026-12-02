// Copies the old site's assets/ to web/public/assets/ unchanged.
// Usage: node tools/copy-assets.mjs
import { cpSync, rmSync, readdirSync, readFileSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";

const root = join(dirname(fileURLToPath(import.meta.url)), "..");
const src = join(root, "..", "rayhan-school-college-v3", "assets");
const dest = join(root, "web", "public", "assets");

rmSync(dest, { recursive: true, force: true });
cpSync(src, dest, { recursive: true });

const count = readdirSync(dest, { recursive: true, withFileTypes: true }).filter((e) => e.isFile()).length;
const css = "css/style.css";
const same = readFileSync(join(src, css)).equals(readFileSync(join(dest, css)));

console.log(`${count} files copied to web/public/assets`);
console.log(`style.css byte-identical: ${same ? "PASS" : "FAIL"}`);
if (!same) process.exit(1);
