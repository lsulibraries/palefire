/**
 * Pulls the current branch from its upstream in a checkout that holds other
 * sessions' uncommitted work, without losing any of it.
 *
 * A plain `git pull` refuses when a file it would update has uncommitted
 * edits, which is nearly every pull here: every change adds to README.md,
 * CHANGELOG.md, docs/styleguide.md and the guide scripts. This script:
 *
 *  1. Fetches, and stops if anything is staged, if the branch has commits of
 *     its own (not a fast-forward), or if an incoming file is untracked here.
 *  2. Backs up the uncommitted diff and each file that is both edited here
 *     and changed upstream (.git/safe-pull/<time>/).
 *  3. Merges each of those three ways: local edits, HEAD, upstream.
 *     Conflicts are resolved only when both sides added lines at the same
 *     spot (two changelog lines, two Day by day entries, or whole entries
 *     on one side beside new ones on the other): both are kept.
 *     Any other conflict stops the run with nothing changed.
 *  4. Checks the merges lost nothing: every line either side added is
 *     there, no conflict markers, no CR, and PHP passes php -l. It also
 *     stops if the local copy drops a committed entry (a stale copy that
 *     would undo a commit) unless --allow-local-removals is given.
 *  5. Checks no session wrote to those files meanwhile, then resets just
 *     them, pulls with --ff-only, and writes the merged files back. If the
 *     pull fails, the local copies are put back as they were.
 *  6. Trims the README changelog and rebuilds the compiled CSS, since the
 *     post-merge hook ran before the local Sass edits were back.
 *
 * Nothing is staged or committed.
 *
 * Usage: node build/safe-pull.js [--dry-run] [--allow-local-removals] [checkout]
 * --dry-run does steps 1 to 4 and reports, changing nothing.
 */
'use strict';

const fs = require('fs');
const os = require('os');
const path = require('path');
const { spawnSync } = require('child_process');

const flags = process.argv.slice(2).filter((a) => a.startsWith('--'));
const rest = process.argv.slice(2).filter((a) => !a.startsWith('--'));
const DRY = flags.includes('--dry-run');
const ALLOW_REMOVALS = flags.includes('--allow-local-removals');
const unknown = flags.filter((f) => !['--dry-run', '--allow-local-removals'].includes(f));
if (unknown.length) {
  fail(`unknown option ${unknown.join(' ')}`);
}

const checkout = path.resolve(rest[0] || '.');

function fail(message) {
  console.error(`safe-pull: ${message}`);
  process.exit(1);
}

function git(args, { allowFail = false, input } = {}) {
  const run = spawnSync('git', args, { cwd: checkout, encoding: 'buffer', input, maxBuffer: 1 << 28 });
  if (run.error) {
    fail(`git ${args[0]}: ${run.error.message}`);
  }
  if (run.status !== 0 && !allowFail) {
    fail(`git ${args.join(' ')} failed:\n${run.stderr.toString()}`);
  }
  return run;
}
const gitText = (args) => git(args).stdout.toString().trim();
const list = (text) => text.split('\n').map((l) => l.trim()).filter(Boolean);

// 1. Where things stand.
const root = gitText(['rev-parse', '--show-toplevel']);
if (path.resolve(root).toLowerCase() !== checkout.toLowerCase()) {
  fail(`run it from the checkout's top folder (${root}).`);
}
const branch = gitText(['rev-parse', '--abbrev-ref', 'HEAD']);
const upstream = git(['rev-parse', '--abbrev-ref', '@{u}'], { allowFail: true }).stdout.toString().trim();
if (!upstream) {
  fail(`${branch} has no upstream to pull from.`);
}
console.log(`safe-pull: fetching for ${branch} (${upstream})...`);
git(['fetch', '--quiet']);

const [ahead, behind] = gitText(['rev-list', '--left-right', '--count', `HEAD...${upstream}`]).split(/\s+/).map(Number);
if (ahead > 0) {
  fail(`${branch} has ${ahead} commit(s) not on ${upstream}; this only fast-forwards. Rebase or push those first.`);
}
if (behind === 0) {
  console.log(`safe-pull: ${branch} is already up to date with ${upstream}.`);
  process.exit(0);
}
const staged = list(gitText(['diff', '--cached', '--name-only']));
if (staged.length) {
  fail(`something is staged, which a session may be about to commit:\n  ${staged.join('\n  ')}`);
}

const incoming = list(gitText(['diff', '--name-only', 'HEAD', upstream]));
const dirty = new Set(list(gitText(['diff', '--name-only'])));
const untracked = new Set(list(gitText(['ls-files', '--others', '--exclude-standard'])));
const blockedUntracked = incoming.filter((f) => untracked.has(f));
if (blockedUntracked.length) {
  fail(`these incoming files exist here untracked; move them aside first:\n  ${blockedUntracked.join('\n  ')}`);
}
// CHANGELOG.md first: README.md's merge drops lines already moved there.
const overlap = incoming.filter((f) => dirty.has(f))
  .sort((a, b) => (b === 'CHANGELOG.md') - (a === 'CHANGELOG.md'));

console.log(`safe-pull: ${behind} incoming commit(s):`);
console.log(gitText(['log', '--oneline', `HEAD..${upstream}`]).replace(/^/gm, '  '));

// 2. Back up.
const stamp = new Date().toISOString().replace(/[:.]/g, '-');
const gitDir = path.resolve(checkout, gitText(['rev-parse', '--git-common-dir']));
const backup = path.join(gitDir, 'safe-pull', stamp);
fs.mkdirSync(backup, { recursive: true });
fs.writeFileSync(path.join(backup, 'uncommitted.diff'), git(['diff', '--binary']).stdout);
const slot = (f) => f.replace(/[\\/]/g, '__');
const files = {};
for (const f of overlap) {
  const orig = fs.readFileSync(path.join(checkout, f));
  const base = git(['show', `HEAD:${f}`]).stdout;
  const theirs = git(['show', `${upstream}:${f}`]).stdout;
  for (const [kind, body] of [['local', orig], ['base', base], ['incoming', theirs]]) {
    fs.mkdirSync(path.join(backup, kind), { recursive: true });
    fs.writeFileSync(path.join(backup, kind, slot(f)), body);
  }
  files[f] = { orig, base: base.toString('utf8'), theirs: theirs.toString('utf8'), hash: gitText(['hash-object', '--', f]) };
}
console.log(`safe-pull: backup in ${backup}`);

if (!overlap.length) {
  console.log('safe-pull: no incoming file has uncommitted edits here; a plain pull is safe.');
} else {
  console.log(`safe-pull: merging ${overlap.length} file(s) with uncommitted edits:\n  ${overlap.join('\n  ')}`);
}

// 3. Merge.
const MARK_OURS = /^<{7} /;
const MARK_SPLIT = /^={7}$/;
const MARK_THEIRS = /^>{7} /;

// One conflict hunk: kept only when both sides are additions at the same
// spot, which shows as a hunk whose sides share no line with the base there.
function resolveHunk(file, ours, theirs, after, moved) {
  if (/\.php$/.test(file)) {
    const starts = (side) => side.length > 0 && /^\s*\$text\(/.test(side[0]);
    const count = (side, re) => side.filter((l) => re.test(l)).length;
    // The same entry on both sides is one entry edited twice, not two
    // additions: a person has to choose.
    const titles = (side) => side.filter((l) => /^\s*\$text\(/.test(l)).map((l) => l.trim());
    const theirTitles = new Set(titles(theirs));
    if (titles(ours).some((t) => theirTitles.has(t))) {
      return null;
    }
    // One side is whole Day by day entries, each opened and closed in the
    // hunk (`$text(` ... HTML),), and the other starts an entry: keep the
    // whole entries first, then the other side as it is.
    const whole = (side) => starts(side) && /^HTML\),$/.test(side[side.length - 1])
      && count(side, /^\s*\$text\(/) === count(side, /^HTML\)/);
    if (whole(ours) && starts(theirs)) {
      return [...ours, ...theirs];
    }
    if (whole(theirs) && starts(ours)) {
      return [...theirs, ...ours];
    }
    // Two entries, each opened in the hunk and closed by the lines after it
    // (</ul>, HTML),): keep ours, close it as the shared tail does, then
    // theirs.
    const opens = (side) => starts(side) && !side.some((l) => /^HTML\)/.test(l));
    if (!opens(ours) || !opens(theirs)) {
      return null;
    }
    const tailEnd = after.findIndex((l) => /^HTML\),?$/.test(l));
    if (tailEnd < 0) {
      return null;
    }
    return [...ours, ...after.slice(0, tailEnd + 1), ...theirs];
  }
  if (/\.md$/.test(file)) {
    // Changelog lines: incoming first, then local ones not already there,
    // less any README line already moved to CHANGELOG.md.
    // Only whole changelog entries (one line each) and blank lines.
    const isEntry = (l) => l === '' || /^- \*\*\d{4}-\d{2}-\d{2}/.test(l);
    if (![...ours, ...theirs].every(isEntry) || ![...ours, ...theirs].some((l) => l !== '')) {
      return null;
    }
    const seen = new Set();
    return [...theirs, ...ours].filter((l) => {
      if (l !== '' && (seen.has(l) || moved.has(l))) {
        return false;
      }
      seen.add(l);
      return true;
    });
  }
  return null;
}

function resolve(file, text, moved) {
  const lines = text.split('\n');
  const out = [];
  for (let i = 0; i < lines.length; i++) {
    if (!MARK_OURS.test(lines[i])) {
      out.push(lines[i]);
      continue;
    }
    const split = lines.findIndex((l, j) => j > i && MARK_SPLIT.test(l));
    const end = lines.findIndex((l, j) => j > split && MARK_THEIRS.test(l));
    if (split < 0 || end < 0) {
      return { error: 'unclosed conflict' };
    }
    const kept = resolveHunk(file, lines.slice(i + 1, split), lines.slice(split + 1, end), lines.slice(end + 1), moved);
    if (!kept) {
      return { error: `a conflict at line ${i + 1} is not two additions at the same spot` };
    }
    out.push(...kept);
    i = end;
  }
  return { text: out.join('\n') };
}

const merged = {};
const problems = [];
const notes = [];
for (const f of overlap) {
  const run = spawnSync('git', ['merge-file', '-p',
    path.join(backup, 'local', slot(f)), path.join(backup, 'base', slot(f)), path.join(backup, 'incoming', slot(f))],
  { cwd: checkout, encoding: 'utf8', maxBuffer: 1 << 28 });
  if (run.status < 0 || run.status === null || run.error) {
    fail(`git merge-file on ${f} failed: ${run.stderr || run.error}`);
  }
  let text = run.stdout;
  if (run.status > 0) {
    const moved = f === 'README.md' && merged['CHANGELOG.md']
      ? new Set(merged['CHANGELOG.md'].split('\n').filter((l) => /^- \*\*/.test(l)))
      : new Set();
    const r = resolve(f, text, moved);
    if (r.error) {
      problems.push(`${f}: ${r.error}`);
      continue;
    }
    text = r.text;
    notes.push(`${f}: ${run.status} conflict(s), both sides kept`);
  }
  merged[f] = text;
}

// 4. Check nothing was lost.
const lineSet = (t) => new Set(t.split('\n'));
const changelogAfter = () => (merged['CHANGELOG.md']
  ?? (incoming.includes('CHANGELOG.md') ? files['CHANGELOG.md']?.theirs : null)
  ?? fs.readFileSync(path.join(checkout, 'CHANGELOG.md'), 'utf8'));
const isEntryLine = (l) => /^\s*\$text\('/.test(l) || /^<li>/.test(l) || /^- \*\*/.test(l);

for (const f of Object.keys(merged)) {
  const text = merged[f];
  const { orig, base, theirs } = files[f];
  const local = orig.toString('utf8');
  if (/^(<{7} |={7}$|>{7} )/m.test(text)) {
    problems.push(`${f}: conflict markers left`);
  }
  if (!local.includes('\r') && text.includes('\r')) {
    problems.push(`${f}: CR line endings appeared`);
  }
  if (text.includes('Program Files/')) {
    problems.push(`${f}: a mangled path ("Program Files/") appeared`);
  }
  const have = lineSet(text);
  const baseSet = lineSet(base);
  const localSet = lineSet(local);
  const theirSet = lineSet(theirs);
  const log = f === 'README.md' ? lineSet(changelogAfter()) : new Set();
  for (const l of localSet) {
    // A README changelog line already moved to CHANGELOG.md is not lost.
    if (!baseSet.has(l) && !have.has(l) && !log.has(l)) {
      problems.push(`${f}: a local addition went missing: ${l.slice(0, 100)}`);
    }
  }
  for (const l of theirSet) {
    if (!baseSet.has(l) && !have.has(l) && !log.has(l)) {
      problems.push(`${f}: an incoming addition went missing: ${l.slice(0, 100)}`);
    }
  }
  // A committed entry the local copy no longer has, and incoming still does:
  // either another session reworded it, or the local copy is stale and
  // would undo a commit.
  const dropped = [...baseSet].filter((l) => theirSet.has(l) && !localSet.has(l) && isEntryLine(l) && !log.has(l));
  if (dropped.length) {
    const msg = `${f}: the local copy drops ${dropped.length} committed entr${dropped.length === 1 ? 'y' : 'ies'}:\n    ${dropped.map((l) => l.slice(0, 100)).join('\n    ')}`;
    if (ALLOW_REMOVALS) {
      notes.push(`${msg}\n    (kept dropped: --allow-local-removals)`);
    } else {
      problems.push(`${msg}\n    If another session meant it, re-run with --allow-local-removals; if not, put them back in the working copy first.`);
    }
  }
}

const php = [process.env.PALEFIRE_PHP, path.join(os.homedir(), 'tools', 'php-8.3', 'php.exe'), 'php']
  .find((p) => p && spawnSync(p, ['-v']).status === 0);
for (const f of Object.keys(merged).filter((x) => x.endsWith('.php'))) {
  if (!php) {
    notes.push(`${f}: PHP not found, not syntax-checked`);
    continue;
  }
  const tmp = path.join(backup, `lint-${slot(f)}`);
  fs.writeFileSync(tmp, merged[f]);
  const lint = spawnSync(php, ['-l', tmp], { encoding: 'utf8' });
  if (lint.status !== 0) {
    problems.push(`${f}: php -l failed: ${(lint.stdout + lint.stderr).trim()}`);
  }
}

for (const n of notes) {
  console.log(`safe-pull: ${n}`);
}
if (problems.length) {
  console.error(`safe-pull: stopped, nothing changed. The backup is in ${backup}.\n  ${problems.join('\n  ')}`);
  process.exit(1);
}
for (const f of Object.keys(merged)) {
  fs.mkdirSync(path.join(backup, 'merged'), { recursive: true });
  fs.writeFileSync(path.join(backup, 'merged', slot(f)), merged[f]);
}
if (DRY) {
  console.log(`safe-pull: dry run OK; the merged files are in ${path.join(backup, 'merged')}. Nothing changed.`);
  process.exit(0);
}

// 5. Swap: only if no session wrote to the files meanwhile.
const moved = overlap.filter((f) => gitText(['hash-object', '--', f]) !== files[f].hash);
if (moved.length) {
  fail(`another session changed these since the backup; nothing changed. Run it again:\n  ${moved.join('\n  ')}`);
}
if (list(gitText(['diff', '--cached', '--name-only'])).length) {
  fail('something was staged while merging; nothing changed.');
}
if (overlap.length) {
  git(['checkout', 'HEAD', '--', ...overlap]);
}
const pull = git(['pull', '--ff-only', '--quiet'], { allowFail: true });
process.stdout.write(pull.stdout.toString());
process.stderr.write(pull.stderr.toString());
if (pull.status !== 0) {
  for (const f of overlap) {
    fs.writeFileSync(path.join(checkout, f), files[f].orig);
  }
  fail(`the pull failed; the local copies are back as they were. Backup: ${backup}`);
}
for (const f of overlap) {
  fs.writeFileSync(path.join(checkout, f), merged[f]);
}

// 6. Tidy up after: README keeps its newest entries; CSS includes the local
// Sass edits the post-merge hook ran without.
const node = process.execPath;
if (overlap.includes('README.md') && fs.existsSync(path.join(checkout, 'build', 'changelog-trim.js'))) {
  spawnSync(node, [path.join(checkout, 'build', 'changelog-trim.js')], { cwd: checkout, stdio: 'inherit' });
}
// rebuild-css.js takes Sass from the folder it sits in, and a worktree has no
// node_modules: run the main checkout's copy (the common .git's parent).
const mainCheckout = path.dirname(gitDir);
const rebuild = [mainCheckout, checkout].map((d) => path.join(d, 'build', 'rebuild-css.js')).find((p) => fs.existsSync(p));
const css = spawnSync(node, [rebuild, checkout], { cwd: checkout, stdio: 'inherit' });
if (css.status !== 0) {
  console.error('safe-pull: the CSS rebuild failed; run node build/rebuild-css.js.');
}

const now = gitText(['status', '-sb']).split('\n')[0];
console.log(`safe-pull: done. ${now}. Nothing staged or committed. Backup: ${backup}`);
