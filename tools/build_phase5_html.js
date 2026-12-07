/*
 * Builds docs/Phase5_report.html from the Markdown sections in docs/.
 *
 * The HTML is meant to be opened in a browser, selected, copied, and pasted into
 * the group's Google Doc after Phase 4. Headings use real heading levels, so Google
 * Docs adds them to the clickable table of contents.
 *
 * Usage (from the project folder):
 *   npm install marked@12      (once, in any folder; the repository does not need it)
 *   node tools/build_phase5_html.js
 *
 * If marked is installed elsewhere, set NODE_PATH to that node_modules folder.
 */
const fs = require("fs");
const path = require("path");
const { marked } = require("marked");

const docs = path.join(__dirname, "..", "docs");
const read = (name) => fs.readFileSync(path.join(docs, name), "utf8").replace(/\r\n/g, "\n");

/** Moves every heading (outside code fences) down by `shift` levels. */
function shiftHeadings(markdown, shift) {
  let inFence = false;
  return markdown
    .split("\n")
    .map((line) => {
      if (/^```/.test(line)) { inFence = !inFence; return line; }
      if (inFence) { return line; }
      const m = /^(#{1,6})\s+(.*)$/.exec(line);
      return m ? "#".repeat(Math.min(6, m[1].length + shift)) + " " + m[2] : line;
    })
    .join("\n");
}

/** Returns the text from the first line matching `startRe` up to (not including) the line matching `endRe`. */
function slice(markdown, startRe, endRe) {
  const lines = markdown.split("\n");
  const start = lines.findIndex((l) => startRe.test(l));
  if (start < 0) { throw new Error("Section not found: " + startRe); }
  let end = lines.length;
  if (endRe) {
    const found = lines.findIndex((l, i) => i > start && endRe.test(l));
    if (found >= 0) { end = found; }
  }
  return lines.slice(start, end).join("\n").trim();
}

const jasdeep = read("Phase5_Jasdeep_Report.md");

// Jasdeep's file holds the Section 5 summary, 5.1, 5.1.1 and 5.2.2.
const intro = slice(jasdeep, /^# 5 - GUI Development/, /^## 5\.1 - /).replace(/^# 5 - GUI Development\s*/, "");
const intro2 = shiftHeadings(intro, 0); // "## Phase 5 requirements summary" stays level 2
const s51 = slice(jasdeep, /^## 5\.1 - /, /^## 5\.2\.2 - /); // includes 5.1.1 at level 3
const s522 = shiftHeadings(slice(jasdeep, /^## 5\.2\.2 - /), 1); // 5.2.2 becomes level 3

const s512 = shiftHeadings(read("5.1.2-screenshots-walkthrough.md"), 2); // # -> ###
const s521 = shiftHeadings(read("5.2.1-database-layer.md"), 2);
const s523 = shiftHeadings(read("5.2.3-front-end.md"), 2);

const s52intro = [
  "## 5.2 - GUI Programming",
  "",
  "The application has three layers, and each one has its own section. The database layer is the code that runs inside MariaDB: views, stored procedures and triggers (5.2.1). The application layer is the PHP code that runs on the web server and connects each page to the database (5.2.2). The front-end layer is the HTML, CSS and JavaScript that runs in the visitor's browser (5.2.3).",
].join("\n");

const body = [
  "# Phase 5 - GUI Development",
  intro2.replace(/^## Phase 5 requirements summary/m, "## Phase 5 Requirements Summary"),
  s51,
  s512,
  s52intro,
  s521,
  s522,
  s523,
].join("\n\n");

const html = marked.parse(body, { gfm: true });

const page = `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Campus Lost and Found - Phase 5</title>
<style>
  body { font-family: Arial, Helvetica, sans-serif; font-size: 11pt; line-height: 1.45; color: #000; max-width: 7in; margin: 0 auto; padding: 0.5in; }
  h1 { font-size: 20pt; page-break-before: always; }
  h2 { font-size: 16pt; }
  h3 { font-size: 14pt; }
  h4 { font-size: 12pt; }
  h5 { font-size: 11pt; }
  img { max-width: 100%; border: 1px solid #999; }
  pre { background: #f4f4f4; border: 1px solid #ccc; padding: 8px; font-family: "Courier New", monospace; font-size: 8.5pt; white-space: pre-wrap; word-wrap: break-word; page-break-inside: auto; }
  code { font-family: "Courier New", monospace; font-size: 9.5pt; }
  table { border-collapse: collapse; margin: 8px 0; width: 100%; }
  th, td { border: 1px solid #666; padding: 4px 6px; text-align: left; vertical-align: top; }
  th { background: #e6e6e6; }
  em { color: #333; }
</style>
</head>
<body>
${html}
</body>
</html>
`;

const out = path.join(docs, "Phase5_report.html");
fs.writeFileSync(out, page, "utf8");
const headings = [...body.matchAll(/^(#{1,4}) (.*)$/gm)].filter((m) => !/^```/.test(m[0]));
console.log("Wrote " + out + " (" + Math.round(page.length / 1024) + " KB)");
console.log("Top headings:");
headings.filter((m) => m[1].length <= 3).forEach((m) => console.log("  " + m[1] + " " + m[2]));
