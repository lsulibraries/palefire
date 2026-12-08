// Keeps README.md's Changelog to its newest entries and moves the rest to
// the top of CHANGELOG.md, which holds the full history, newest first.
//
//   node build/changelog-trim.js [keep]   (default 5)
//
// An entry is a line starting "- **YYYY-MM-DD:**" in README.md's
// "## Changelog" section. Everything from the first entry past `keep` to the
// end of the section moves, as it is. Safe to re-run: with `keep` entries or
// fewer, nothing changes.
'use strict';

const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..');
const readmePath = path.join(root, 'README.md');
const logPath = path.join(root, 'CHANGELOG.md');
const keep = Number(process.argv[2] || 5);
const pointer = 'The newest entries only. The full history is in [CHANGELOG.md](CHANGELOG.md).';
const logHead = '# Palefire changelog\n\nEvery change, newest first. The newest also appear in README.md.\n\n';

const lines = fs.readFileSync(readmePath, 'utf8').split('\n');
const start = lines.indexOf('## Changelog');
if (start < 0) {
  throw new Error('README.md has no "## Changelog" section.');
}
let end = lines.findIndex((line, i) => i > start && /^## /.test(line));
if (end < 0) {
  end = lines.length;
}

let count = 0;
let cut = -1;
for (let i = start + 1; i < end; i++) {
  if (/^- \*\*\d{4}-\d{2}-\d{2}:\*\*/.test(lines[i]) && ++count > keep) {
    cut = i;
    break;
  }
}

// The pointer under the heading, once.
const section = lines.slice(start + 1, cut < 0 ? end : cut);
if (!section.includes(pointer)) {
  section.unshift('', pointer);
}

let moved = [];
if (cut >= 0) {
  moved = lines.slice(cut, end);
  while (moved.length && moved[moved.length - 1] === '') {
    moved.pop();
  }
}
while (section.length && section[section.length - 1] === '') {
  section.pop();
}

const out = [...lines.slice(0, start + 1), ...section, ''];
if (end < lines.length) {
  out.push(...lines.slice(end));
}
fs.writeFileSync(readmePath, out.join('\n').replace(/\n+$/, '\n'));

if (moved.length) {
  let log = fs.existsSync(logPath) ? fs.readFileSync(logPath, 'utf8') : logHead;
  if (!log.startsWith(logHead)) {
    throw new Error('CHANGELOG.md does not start with its usual heading; add the entries by hand.');
  }
  log = logHead + moved.join('\n') + '\n\n' + log.slice(logHead.length);
  fs.writeFileSync(logPath, log.replace(/\n+$/, '\n'));
}
console.log(`README.md keeps ${Math.min(count, keep)} entries; moved ${moved.length} line(s) to CHANGELOG.md.`);
