#!/usr/bin/env node
/**
 * Builds scripts/data/instagram-seed.json, the Instagram history that
 * scripts/palefire_instagram_import.php loads into Drupal's State
 * (Drupal\palefire\InstagramStats), from a Meta Business Suite export.
 *
 *   node build/instagram-seed.js <folder>
 *
 * The folder holds what Insights gives, unchanged apart from the names:
 * the six Results cards exported as CSV (views.csv, reach.csv,
 * interactions.csv, link-clicks.csv, visits.csv, follows.csv: UTF-16, a
 * "sep=," line, a title line, then Date,Primary), and Content's Export data,
 * Instagram, Post, one file a year at most (posts-*.csv: UTF-8, one row a
 * post with its lifetime counts).
 *
 * Each metric starts on its first day above zero: Meta writes zeros for the
 * days before it kept a metric. Account IDs and names are left out; a
 * caption keeps its first 160 characters.
 */
'use strict';

const fs = require('fs');
const path = require('path');

const dir = process.argv[2];
if (!dir || !fs.existsSync(dir)) {
  console.error('Usage: node build/instagram-seed.js <export folder>');
  process.exit(1);
}

const METRICS = {
  views: 'views.csv',
  reach: 'reach.csv',
  interactions: 'interactions.csv',
  link_clicks: 'link-clicks.csv',
  visits: 'visits.csv',
  follows: 'follows.csv',
};

const TYPES = { 'IG image': 'image', 'IG carousel': 'carousel', 'IG reel': 'reel' };

// One CSV line into its fields (quoted fields may hold commas and quotes).
function fields(line) {
  const out = [];
  let cur = '';
  let quoted = false;
  for (let i = 0; i < line.length; i++) {
    const c = line[i];
    if (quoted) {
      if (c === '"' && line[i + 1] === '"') {
        cur += '"';
        i++;
      }
      else if (c === '"') {
        quoted = false;
      }
      else {
        cur += c;
      }
    }
    else if (c === '"') {
      quoted = true;
    }
    else if (c === ',') {
      out.push(cur);
      cur = '';
    }
    else {
      cur += c;
    }
  }
  out.push(cur);
  return out;
}

// Whole CSV into rows, keeping line breaks inside quoted fields.
function rows(text) {
  const lines = [];
  let buf = '';
  for (const line of text.split(/\r?\n/)) {
    buf = buf ? buf + '\n' + line : line;
    if ((buf.match(/"/g) || []).length % 2 === 0) {
      lines.push(buf);
      buf = '';
    }
  }
  return lines.filter((l) => l.trim() !== '').map(fields);
}

function read(file) {
  const raw = fs.readFileSync(file);
  if (raw[0] === 0xff && raw[1] === 0xfe) {
    return raw.toString('utf16le').replace(/^﻿/, '');
  }
  return raw.toString('utf8').replace(/^﻿/, '');
}

const daily = {};
for (const [key, name] of Object.entries(METRICS)) {
  const file = path.join(dir, name);
  if (!fs.existsSync(file)) {
    console.error(`Missing ${name}`);
    process.exit(1);
  }
  const days = {};
  let started = false;
  for (const row of rows(read(file))) {
    const m = /^(\d{4}-\d{2}-\d{2})T/.exec(row[0] || '');
    if (!m) {
      continue;
    }
    const n = Math.max(0, parseInt(row[1], 10) || 0);
    started = started || n > 0;
    if (started) {
      days[m[1]] = n;
    }
  }
  daily[key] = days;
}

const posts = new Map();
for (const name of fs.readdirSync(dir).filter((f) => /^posts-.*\.csv$/.test(f)).sort()) {
  const table = rows(read(path.join(dir, name)));
  const head = table.shift();
  const col = (label) => head.indexOf(label);
  const need = ['Post ID', 'Description', 'Publish time', 'Permalink', 'Post type', 'Views', 'Reach', 'Likes', 'Shares', 'Follows', 'Comments', 'Saves'];
  for (const label of need) {
    if (col(label) < 0) {
      console.error(`${name}: no "${label}" column`);
      process.exit(1);
    }
  }
  for (const row of table) {
    const id = row[col('Post ID')];
    const t = /^(\d{2})\/(\d{2})\/(\d{4}) (\d{2}:\d{2})$/.exec(row[col('Publish time')] || '');
    const url = row[col('Permalink')] || '';
    if (!id || !t || !/^https:\/\/www\.instagram\.com\//.test(url)) {
      continue;
    }
    const n = (label) => Math.max(0, parseInt(row[col(label)], 10) || 0);
    let caption = (row[col('Description')] || '').replace(/\s+/g, ' ').trim();
    if ([...caption].length > 160) {
      caption = [...caption].slice(0, 159).join('').replace(/\s+\S*$/, '') + '…';
    }
    posts.set(id, {
      id,
      published: `${t[3]}-${t[1]}-${t[2]} ${t[4]}`,
      type: TYPES[row[col('Post type')]] || 'image',
      caption,
      url,
      views: n('Views'),
      reach: n('Reach'),
      likes: n('Likes'),
      comments: n('Comments'),
      shares: n('Shares'),
      saves: n('Saves'),
      follows: n('Follows'),
    });
  }
}

const list = [...posts.values()].sort((a, b) => a.published.localeCompare(b.published));
const seed = {
  source: 'Meta Business Suite export',
  exported: new Date(fs.statSync(path.join(dir, METRICS.views)).mtime).toISOString().slice(0, 10),
  daily,
  posts: list,
};

const out = path.join(__dirname, '..', 'scripts', 'data', 'instagram-seed.json');
fs.writeFileSync(out, JSON.stringify(seed, null, 1) + '\n');
for (const [key, days] of Object.entries(daily)) {
  const keys = Object.keys(days);
  console.log(`${key.padEnd(13)} ${keys[0] || '-'} to ${keys[keys.length - 1] || '-'}  ${keys.length} days`);
}
console.log(`posts         ${list.length}, ${list[0] ? list[0].published : '-'} to ${list.length ? list[list.length - 1].published : '-'}`);
console.log(`Wrote ${path.relative(process.cwd(), out)}`);
