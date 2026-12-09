// Writes the "Where to find each item" section of the two exhibition guides
// from the access links research: docs/exhibition-corrections/_access-links.json
// (oral history) and docs/special-exhibition-corrections/_access-links.json
// (Special Collections). Then puts each into its guide script in place of
// the section already there, or before "Biographies" or the end of the
// sections, so the guides need no rebuild. Run from the repo root:
//   node build/exhibit-links-guide.js
// palefire_guide_exhibition_migration_build.js reads the same .json files
// (through sectionPhp), so a rebuild keeps the section.
const fs = require('fs');
const path = require('path');

const DIR = 'docs/exhibition-links';
const DATA = 'scripts/data/exhibit-access-links';
const ORAL = ['dntume', 'football', 'graphicdesign', 'gu272', 'jf', 'klsu', 'lady', 'lsuag', 'mossvilleexhibit', 'rpoe', 'storm'];

// Why some exhibitions have few links, as the research found.
const GAPS = {
  mossvilleexhibit: "The Mossville History Project interviews are not in the Louisiana Digital Library, and the project photographs have no record.",
  gu272: "The Georgetown 272 interviews are not in the Louisiana Digital Library, and the project photographs have no record.",
  lady: "The Human Ecology Department scrapbook photographs, the LSU Gumbo pages and the Dorothy Colvin Howell and A. B. Clark interviews are not in the Louisiana Digital Library. Five Library of Congress photographs could not be checked against its site.",
  jf: "The Jazz Fest interviews are not in the Louisiana Digital Library, and the project photographs and memory maps have no record.",
  dntume: "These interviews, from Peggy Frankland’s project on the women’s environmental movement, are not in the Louisiana Digital Library, and the narrator portraits have no record.",
  klsu: "About 40 Daily Reveille clippings can still be linked to their issues in the Louisiana Digital Library, which holds the Reveille: that search is the next step. The radio clippings file and the interviews have no record of their own.",
  football: "Most captions give no source to match, and the interviews without an interview number were not found by name in the Louisiana Digital Library.",
  "british-voices": "Most items were anonymous loans to the 1996 exhibition, so LSU has no record of them. Where LSU owns the same edition, the match is held back for a curator to decide.",
  storm: "Interviews whose numbers find nothing in the Louisiana Digital Library, pictures from federal agencies and newspapers, and narrator portraits have no link yet.",
  rpoe: "Clippings that name no newspaper, narrator portraits and interviews not in the Louisiana Digital Library have no link yet.",
  lsuag: "Extension photographs, narrator portraits and the interviews (the Louisiana Digital Library has no Cooperative Extension series) have no record.",
  graphicdesign: "Most items come from narrators or private collections and have no record.",
};

const plain = (h) => String(h || '').replace(/<[^>]+>/g, '').replace(/&amp;/g, '&').replace(/\s+/g, ' ').trim();
const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
const norm = (n) => path.basename(String(n || '').trim()).replace(/(\.[a-z0-9]{2,4})\.webp$/i, '$1').toLowerCase();
const clip = (s, n = 160) => (s.length > n ? s.slice(0, s.lastIndexOf(' ', n)).replace(/[,;:.]$/, '') + '…' : s);
const cells = (line) => line.replace(/^\|/, '').replace(/\|\s*$/, '').split(/(?<!\\)\|/).map((c) => c.replace(/\\\|/g, '|').trim());
const linkMd = (s) => [...String(s).matchAll(/\[([^\]]+)\]\(([^)]+)\)/g)].map((m) => ({ text: m[1], url: m[2] }));
// The research's evidence, without its working notes on the caption itself
// (the credit to write, how the figure was found on the page, row numbers).
const NOTE = /^(credit to read|item text repeats|placed by image|no credit line|inline:|already link|same (book|item|record) as #|call:|no group caption|lead:|\(?#\d)/i;
const evidence = (s) => esc(plain(String(s).replace(/\[([^\]]+)\]\([^)]+\)/g, '$1').replace(/`/g, ''))
  .split(/\s*(?:;|·)\s+/).filter((part) => part && !NOTE.test(part)).join('; ').replace(/[;,.:]+$/, ''));

function tables(md) {
  const out = {}; let section = null; let head = null;
  for (const line of md.split('\n')) {
    if (line.startsWith('## ')) { section = line.slice(3).trim(); head = null; continue; }
    if (!section || !line.startsWith('|')) continue;
    const c = cells(line);
    if (!head) { head = c; out[section] = []; continue; }
    if (/^-+$/.test(c[0].replace(/:/g, ''))) continue;
    const row = {}; head.forEach((h, i) => { row[h] = c[i] || ''; });
    out[section].push(row);
  }
  return out;
}
const conf = (r) => (r && r.Confidence || '').toLowerCase().replace(/[^a-z]/g, '') || 'none';
const links = (ls) => ls.map((l) => `<a href="${esc(l.url)}">${esc(l.text)}</a>`).join(', ');

function exhibition(slug) {
  const d = JSON.parse(fs.readFileSync(path.join(DATA, slug + '.json'), 'utf8'));
  const raw = JSON.parse(fs.readFileSync(path.join(DIR, 'raw', slug + '.json'), 'utf8'));
  const t = tables(fs.readFileSync(path.join(DIR, slug + '.md'), 'utf8'));
  const byN = (sec) => Object.fromEntries((t[sec] || []).map((r) => [r['#'], r]));
  const fig = byN('Figures'); const grp = byN('Groups'); const clp = byN('Clips');
  const title = raw.title.replace(/\s+:.*$/, '');
  const rows = [];
  for (const e of d.figures || []) {
    const m = raw.figures.find((x) => plain(x.item) === plain(e.item) && (!e.image || norm(x.image) === norm(e.image)));
    const r = m ? fig[String(m.n)] : null;
    let item = plain(e.lead) || plain(e.item);
    // A short label (“Cover.”, “Proof”) is named by its group's caption,
    // else by its credit line (the new one, if the research wrote one).
    const group = (raw.groups || []).find((g) => g.images.map(norm).includes(norm(e.image)));
    if (!item || item.length < 12) {
      item = [item, (group && plain(group.item)) || plain(e.credit) || (m && plain(m.credit))].filter(Boolean).join(' ') || norm(e.image);
    }
    rows.push({ item: clip(item), links: e.links, conf: conf(r), ev: r ? r.Evidence : '' });
  }
  for (const g of d.groups || []) {
    const m = (raw.groups || []).find((x) => plain(x.item) === plain(g.group) && (!g.image || x.images.map(norm).includes(norm(g.image))));
    const r = m ? grp[String(m.n)] : null;
    rows.push({ item: clip((plain(g.lead) || plain(g.group) || (m && plain(m.credit)) || norm(g.image)) + ' (image group)'), links: g.links, conf: conf(r), ev: r ? r.Evidence : '' });
  }
  for (const c of d.clips || []) {
    const m = raw.clips.find((x) => plain(x.credit) === plain(c.credit));
    const r = m ? clp[String(m.n)] : null;
    rows.push({ item: clip(plain(c.credit) + ' (interview clip)'), links: c.links, conf: conf(r), ev: r ? r.Evidence : '' });
  }
  const held = [];
  for (const sec of ['Figures', 'Groups', 'Clips']) {
    for (const r of t[sec] || []) {
      if (conf(r) !== 'low') continue;
      held.push({ item: clip(plain(r.Item || r['Group caption'] || r.Credit)), links: linkMd(r.Proposed || r['Proposed (LDL record)']), ev: r.Evidence });
    }
  }
  const total = raw.figures.filter((f) => f.viewer !== false).length + raw.clips.length;
  return { slug, title, path: raw.path, rows, held, total };
}


// The section as three parts: the intro, the held-back matches (first, as
// they wait on a decision), and an accordion panel per exhibition.
function section(slugs, intro) {
  const exs = slugs.map(exhibition).sort((a, b) => a.title.replace(/^(The|A) /, '').localeCompare(b.title.replace(/^(The|A) /, '')));
  const n = exs.reduce((a, e) => a + e.rows.length, 0);
  const nl = exs.reduce((a, e) => a + e.rows.reduce((b, r) => b + r.links.length, 0), 0);
  const nh = exs.reduce((a, e) => a + e.held.length, 0);
  const heldItem = (h) => `<li>${esc(h.item.replace(/[.:;,]+$/, ""))}${h.links.length ? ': ' + links(h.links) : ''}. <em>${evidence(h.ev)}</em></li>`;
  const held = nh
    ? `<p>${nh} possible matches were not added to the pages: the record may not be the same item. Please say for each whether to add it.</p>\n`
      + exs.filter((e) => e.held.length).map((e) => `<h4>${esc(e.title)}</h4>\n<ul>\n${e.held.map(heldItem).join('\n')}\n</ul>`).join('\n')
    : '<p>None: every match found was added.</p>';
  const panels = exs.map((e) => {
    const sure = e.rows.filter((r) => r.conf === 'high').length;
    const likely = e.rows.length - sure;
    const kinds = [sure && `${sure} sure`, likely && `${likely} likely`].filter(Boolean).join(', ');
    const counts = e.rows.length
      ? `${e.rows.length} of ${e.total} pictures and clips link to where they are held (${kinds})${e.held.length ? `, and ${e.held.length} held back` : ''}.`
      : `None of its ${e.total} pictures and clips could be linked yet${e.held.length ? ` (${e.held.length} held back)` : ''}.`;
    let body = `<p><a href="${esc(e.path)}">${esc(e.path)}</a>. ${counts}${GAPS[e.slug] ? ' ' + esc(GAPS[e.slug]) : ''}</p>`;
    if (e.rows.length) {
      body += '\n<table>\n<thead><tr><th scope="col">Item</th><th scope="col">Where to find it</th><th scope="col">Match</th><th scope="col">How it was matched</th></tr></thead>\n<tbody>\n'
        + e.rows.map((r) => `<tr><th scope="row">${esc(r.item)}</th><td>${links(r.links)}</td><td>${r.conf === 'high' ? 'Sure' : 'Likely'}</td><td>${evidence(r.ev)}</td></tr>`).join('\n')
        + '\n</tbody>\n</table>';
    }
    return [e.title, body];
  });
  return { intro: intro(n, nl, exs.filter((e) => e.rows.length).length, exs.length), held, panels };
}

const how = (n, nl, withLinks, all, what) => `<p>Each picture and interview clip in ${what} was checked against the Louisiana Digital Library, the LSU Libraries catalog and the finding aids of Special Collections, to say where the item itself can be seen or asked for. ${n} items in ${withLinks} of the ${all} exhibitions now link to where they are held, ${nl} links in all.</p>
<ul>
<li><strong>Where the links show.</strong> On the page, a picture's caption reads as before. Opened full screen, its source shows under the picture with a View row of links. A picture in an image group with no caption of its own shows the group's caption, links included. An interview clip ends its credit line with a link to the whole interview.</li>
<li><strong>Which links, in this order.</strong> The item's own record in the Louisiana Digital Library; a Louisiana Digital Library search, where the item is there but has no record of its own; the catalog record; the collection's finding aid. Items held by another institution are linked there when they can be.</li>
<li><strong>Sure and likely.</strong> Sure: the record names the same item (title, date, call number or file). Likely: the right book, collection or folder, though the record doesn't name this page or picture. Both were added. Doubtful matches were not added; they come first below, for a curator to decide.</li>
<li><strong>Corrections.</strong> If a link points to the wrong item, edit the caption's last line (or the clip's “Where to hear the whole interview” field) or tell the web team which item and what's wrong.</li>
</ul>`;

const TITLE = 'Where to find each item';

// The section as PHP for a guide script, from its three parts. The
// exhibition guides' builder uses the same function.
const nowdoc = (html) => { if (/^HTML$/m.test(html)) throw new Error('HTML line in content'); return "<<<'HTML'\n" + html + '\nHTML'; };
const phpString = (s) => "'" + s.replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
const sectionPhp = (part) => `$section('${TITLE}', [\n  $text(NULL, ${nowdoc(part.intro)}),\n  $text('Held back for a decision', ${nowdoc(part.held)}),\n  $accordion('Linked items by exhibition', [\n`
  + part.panels.map(([t, b]) => `    [${phpString(t)}, ${nowdoc(b)}],\n`).join('') + '  ]),\n]);\n\n';
module.exports = { sectionPhp, TITLE };

if (require.main === module) {
  const jobs = [
    { slugs: ORAL, doc: 'docs/exhibition-corrections/_access-links.json', php: 'scripts/palefire_guide_exhibition_migration.php', what: 'the oral history exhibitions' },
    { slugs: fs.readdirSync(DATA).map((f) => f.replace(/\.json$/, '')).filter((s) => !ORAL.includes(s)), doc: 'docs/special-exhibition-corrections/_access-links.json', php: 'scripts/palefire_guide_special_exhibitions.php', what: 'the Special Collections exhibitions' },
  ];
  for (const j of jobs) {
    const part = section(j.slugs, (n, nl, w, a) => how(n, nl, w, a, j.what));
    // The builder reads this file to keep the section on a rebuild.
    fs.writeFileSync(j.doc, JSON.stringify(part, null, 1) + '\n');
    const block = sectionPhp(part);
    let src = fs.readFileSync(j.php, 'utf8');
    const start = src.indexOf(`$section('${TITLE}', [\n`);
    if (start >= 0) {
      const end = src.indexOf('\n]);\n\n', start) + 6;
      src = src.slice(0, start) + block + src.slice(end);
    }
    else {
      const anchor = src.includes("$section('Biographies', [") ? "$section('Biographies', [" : '// End of sections. ----';
      if (src.split(anchor).length !== 2) throw new Error('anchor ' + j.php);
      src = src.replace(anchor, () => block + anchor);
    }
    fs.writeFileSync(j.php, src);
    console.log(j.php, part.panels.length, 'exhibitions,', (part.held.match(/<li>/g) || []).length, 'held back');
  }
}
