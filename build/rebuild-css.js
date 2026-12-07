/**
 * Rebuilds every compiled stylesheet with the build:css flags in
 * package.json. The git hooks run it after a merge, a merge commit or a
 * rebase, because .gitattributes keeps one side's compiled CSS during a
 * merge (merge=ours) instead of mixing two minified files.
 *
 * Usage: node build/rebuild-css.js [checkout]
 * Defaults to the current folder. Worktrees have no node_modules of their
 * own, so Sass and its load path come from the main checkout.
 */
'use strict';

const fs = require('fs');
const path = require('path');
const { spawnSync } = require('child_process');

const checkout = path.resolve(process.argv[2] || '.');
const main = path.resolve(__dirname, '..');
const sass = path.join(main, 'node_modules', 'sass', 'sass.js');

if (!fs.existsSync(sass)) {
  console.error('rebuild-css: no node_modules/sass in ' + main + '; run npm install there.');
  process.exit(1);
}

const pkg = JSON.parse(fs.readFileSync(path.join(checkout, 'package.json'), 'utf8'));
const args = (pkg.scripts && pkg.scripts['build:css'] || '').trim().split(/\s+/);
if (args.shift() !== 'sass') {
  console.error('rebuild-css: build:css in package.json does not start with sass.');
  process.exit(1);
}
args.push('--load-path=' + path.join(main, 'node_modules'));

const run = spawnSync(process.execPath, [sass].concat(args), { cwd: checkout, stdio: 'inherit' });
process.exit(run.status === null ? 1 : run.status);
