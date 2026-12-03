// Serves web/build/client the way cPanel will (static files, /dir/ -> /dir/index.html) and passes
// /api and /sanctum to the Laravel dev server, so the portal runs same-origin with Sanctum cookies.
// Usage (`artisan serve` drops env overrides of keys that .env sets, so run PHP's server directly):
//   cd api/public && SANCTUM_STATEFUL_DOMAINS=localhost:5180 php -S 127.0.0.1:8010 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
//   node tools/serve-build.mjs [port=5180] [apiPort=8010]
import http from "node:http";
import { readFile } from "node:fs/promises";
import { extname, join, normalize } from "node:path";
import { fileURLToPath } from "node:url";

const ROOT = fileURLToPath(new URL("../web/build/client/", import.meta.url));
const PORT = Number(process.argv[2] ?? 5180);
const API_PORT = Number(process.argv[3] ?? 8010);
const TYPES = {
  ".html": "text/html; charset=utf-8", ".js": "text/javascript", ".css": "text/css",
  ".json": "application/json", ".jpg": "image/jpeg", ".png": "image/png", ".svg": "image/svg+xml",
  ".webp": "image/webp", ".woff2": "font/woff2", ".ico": "image/x-icon",
};

http.createServer(async (req, res) => {
  const url = new URL(req.url, "http://x");
  if (/^\/(api|sanctum)\//.test(url.pathname)) {
    const up = http.request(
      { host: "127.0.0.1", port: API_PORT, path: req.url, method: req.method, headers: { ...req.headers, host: `localhost:${PORT}` } },
      (r) => { res.writeHead(r.statusCode, r.headers); r.pipe(res); },
    );
    up.on("error", () => { res.writeHead(502); res.end("api down"); });
    req.pipe(up);
    return;
  }
  const p = normalize(decodeURIComponent(url.pathname));
  if (p.includes("..")) { res.writeHead(400); return res.end(); }
  for (const f of [p, join(p, "index.html")]) {
    try {
      const body = await readFile(join(ROOT, f));
      res.writeHead(200, { "content-type": TYPES[extname(f)] ?? "application/octet-stream" });
      return res.end(body);
    } catch { /* try the next candidate */ }
  }
  res.writeHead(404);
  res.end("not found");
}).listen(PORT, () => console.log(`build + api proxy on http://localhost:${PORT}`));
