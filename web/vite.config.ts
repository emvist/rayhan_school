import { reactRouter } from "@react-router/dev/vite";
import { defineConfig, searchForWorkspaceRoot } from "vite";

// The Laravel API (php artisan serve) answers /api and /sanctum on the same origin in development.
const API = "http://localhost:8000";

export default defineConfig({
  plugins: [reactRouter()],
  resolve: {
    tsconfigPaths: true,
  },
  server: {
    proxy: { "/api": API, "/sanctum": API },
    // The pages import the content snapshot from the API folder; allow that one file only.
    fs: { allow: [searchForWorkspaceRoot(process.cwd()), "../api/database/data/website-content.json"] },
  },
});
