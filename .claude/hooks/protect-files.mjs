// PreToolUse hook: block edits to the old site (reference only) and the copied style.css (see CLAUDE.md).
let raw = "";
process.stdin.on("data", (c) => (raw += c));
process.stdin.on("end", () => {
  const input = JSON.parse(raw || "{}").tool_input || {};
  const file = String(input.file_path || input.notebook_path || "").replaceAll("\\", "/").toLowerCase();
  if (file.includes("rayhan-school-college-v3/") || file.endsWith("assets/css/style.css")) {
    console.error(`Blocked: ${file} is protected. Never edit the old site or the copied style.css; put CSS fixes in web/public/site-fixes.css.`);
    process.exit(2);
  }
});
