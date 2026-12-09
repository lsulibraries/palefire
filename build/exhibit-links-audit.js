/**
 * @file
 * Exhibition access links audit (docs/exhibition-links/_conventions.md).
 *
 * Two halves in one file:
 *
 * 1. In the browser, on any lib.lsu.edu page (the site's firewall refuses
 *    curl, so this runs in the in-app browser): paste the whole file, then
 *      await pfAudit('/v2/special/exhibitions/sugar')
 *    It fetches that one page and returns its figures and clips as JSON:
 *    the gallery, the caption's description and credit, the links ending
 *    the credit (what the viewer's View row shows), other links, a call
 *    number it can see, whether the figure opens the viewer, and the
 *    picture's file. Save the result as
 *    docs/exhibition-links/raw/<slug>.json.
 *
 * 2. In Node:
 *      node build/exhibit-links-audit.js docs/exhibition-links/raw/<slug>.json
 *    writes docs/exhibition-links/<slug>.md beside the raw folder, the table to fill in. An
 *    existing table is not overwritten (pass --force to replace it).
 *
 * One page per call. The audit fetches nothing else: checking where the
 * links go is the research step, one request at a time.
 */

/* eslint-disable no-console */

(function (root) {
  const clean = (s) => (s || '').replace(/\s+/g, ' ').trim();

  // The caption split as fillLabel() in js/exhibition.js splits it: the
  // description before the first line break, the credit after it, and the
  // links at the credit's very end.
  function readCaption(caption) {
    const out = { item: '', credit: '', end_links: [], other_links: [], call: '', has_break: false };
    if (!caption) {
      return out;
    }
    const br = caption.querySelector('br');
    const links = (nodes) => nodes.map((a) => ({ text: clean(a.textContent), url: a.getAttribute('href') || '' }));
    if (!br) {
      out.item = clean(caption.textContent);
      out.other_links = links(Array.from(caption.querySelectorAll('a[href]')));
      return out;
    }
    out.has_break = true;
    const block = br.parentElement;
    let lead = '';
    for (let n = block.firstChild; n && n !== br; n = n.nextSibling) {
      lead += n.textContent;
    }
    out.item = clean(lead);
    const after = [];
    for (let n = br.nextSibling; n; n = n.nextSibling) {
      after.push(n);
    }
    const end = [];
    while (after.length) {
      const last = after[after.length - 1];
      if (last.nodeType === 8 || (last.nodeType === 3 && /^[\s.,;·|]*$/.test(last.data))) {
        after.pop();
      }
      else if (last.nodeName === 'A' || (last.nodeType === 1 && last.classList.contains('pf-viewer-only'))) {
        end.unshift(after.pop());
      }
      else {
        break;
      }
    }
    const endAnchors = end.flatMap((n) => (n.nodeName === 'A' ? [n] : Array.from(n.querySelectorAll('a[href]'))));
    out.end_links = links(endAnchors);
    out.credit = clean(after.map((n) => n.textContent).join(''));
    const bracket = out.credit.match(/\[([^\]]+)\]\.?$/);
    out.call = bracket ? bracket[1].trim() : '';
    // A call number written without brackets, at the credit's end.
    if (!out.call) {
      const loose = out.credit.match(/((?:Mss\.|Rare|Louisiana Collection|LLMVC)?\s*[A-Z]{1,3}\s?\d{1,5}(?:\.\d+)?(?:\s+\.?[A-Z]\d+)*(?:\s+\d{4})?(?:\s+c\.\d+)?)\.?$/);
      out.call = loose ? `${clean(loose[1])} (no brackets)` : '';
    }
    const inline = Array.from(caption.querySelectorAll('a[href]')).filter((a) => !endAnchors.includes(a));
    out.other_links = links(inline);
    return out;
  }

  function galleryOf(el) {
    const page = el.closest('.pf-exhibit-page, section');
    const h = page && page.querySelector('h2, h3');
    return h ? clean(h.textContent) : '';
  }

  async function pfAudit(path) {
    const res = await fetch(path, { credentials: 'omit' });
    if (!res.ok) {
      throw new Error(`${path}: ${res.status}`);
    }
    const html = (await res.text()).replace(/<!--[\s\S]*?-->/g, '');
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const figures = Array.from(doc.querySelectorAll('.pf-exhibit-figure')).map((fig, i) => {
      const caption = fig.querySelector(':scope > figcaption .field__item, :scope > figcaption');
      const lightbox = fig.querySelector('a[data-pf-lightbox]');
      const own = fig.querySelector('a.pf-exhibit-figure__link:not([data-pf-lightbox])');
      const img = fig.querySelector('img');
      return {
        n: i + 1,
        gallery: galleryOf(fig),
        viewer: Boolean(lightbox),
        own_link: own ? own.getAttribute('href') : '',
        image: img ? (img.getAttribute('src') || '').split('?')[0].split('/').pop() : '',
        ...readCaption(caption),
      };
    });
    // Image groups: the group's caption, which the viewer shows for each
    // picture in it without a caption of its own, and its pictures.
    const groups = Array.from(doc.querySelectorAll('figure.pf-exhibit-group:not(.pf-exhibit-group--readings)')).map((group, i) => {
      const caption = group.querySelector(':scope > figcaption .field__item, :scope > figcaption');
      const pics = Array.from(group.querySelectorAll('.pf-exhibit-figure'));
      return {
        n: i + 1,
        gallery: galleryOf(group),
        images: pics.map((fig) => {
          const img = fig.querySelector('img');
          return img ? (img.getAttribute('src') || '').split('?')[0].split('/').pop() : '';
        }),
        uncaptioned: pics.filter((fig) => !fig.querySelector(':scope > figcaption')).length,
        ...readCaption(caption),
      };
    });
    const clips = Array.from(doc.querySelectorAll('.pf-exhibit-audio')).map((clip, i) => {
      const credit = clean((clip.querySelector('.pf-exhibit-audio__credit') || {}).textContent);
      const id = credit.match(/\((\d{4}\.\d+[a-z]?)\)/);
      return {
        n: i + 1,
        gallery: galleryOf(clip),
        title: clean((clip.querySelector('h2, h3, .pf-exhibit-audio__title') || {}).textContent),
        credit,
        interview: id ? id[1] : '',
        links: Array.from(clip.querySelectorAll('a[href]'))
          .map((a) => ({ text: clean(a.textContent), url: a.getAttribute('href') || '' }))
          .filter((l) => !/\.(m4a|mp3|vtt)$/i.test(l.url)),
      };
    });
    return {
      path,
      title: clean((doc.querySelector('h1') || {}).textContent),
      audited: new Date().toISOString().slice(0, 10),
      figures,
      groups,
      clips,
    };
  }

  if (typeof window !== 'undefined') {
    root.pfAudit = pfAudit;
    return;
  }

  // Node: the raw JSON to the table.
  const fs = require('fs');
  const pathLib = require('path');
  const args = process.argv.slice(2);
  const force = args.includes('--force');
  const file = args.find((a) => !a.startsWith('--'));
  if (!file) {
    console.error('Usage: node build/exhibit-links-audit.js docs/exhibition-links/raw/<slug>.json [--force]');
    process.exit(1);
  }
  const data = JSON.parse(fs.readFileSync(file, 'utf8'));
  const slug = pathLib.basename(file, '.json');
  // Beside the raw folder (docs/exhibition-links/raw/<slug>.json ->
  // docs/exhibition-links/<slug>.md), in whichever checkout the file is.
  const out = pathLib.join(pathLib.dirname(pathLib.resolve(file)), '..', `${slug}.md`);
  if (fs.existsSync(out) && !force) {
    console.error(`${out} exists; pass --force to replace it.`);
    process.exit(1);
  }
  const cell = (s) => clean(String(s || '')).replace(/\|/g, '\\|');
  const linkList = (ls) => ls.map((l) => `[${cell(l.text) || 'link'}](${l.url})`).join(', ');
  const lines = [
    `# ${data.title}: access links`,
    '',
    `Page: \`${data.path}\`. Audited ${data.audited}. Rules: [_conventions.md](_conventions.md).`,
    '',
    `${data.figures.length} figures (${data.figures.filter((f) => f.viewer).length} open the viewer), ${data.clips.length} clips.`,
    '',
    '## Figures',
    '',
    '| # | Gallery | Item | Credit | Now (end links) | Proposed | Kind | Confidence | Evidence |',
    '|---|---|---|---|---|---|---|---|---|',
  ];
  data.figures.forEach((f) => {
    const notes = [];
    if (!f.viewer) {
      notes.push(f.own_link ? `links to ${f.own_link}` : 'no viewer');
    }
    if (!f.has_break) {
      notes.push('no credit line');
    }
    if (f.call) {
      notes.push(`call: ${f.call}`);
    }
    if (f.other_links.length) {
      notes.push(`inline: ${linkList(f.other_links)}`);
    }
    lines.push(`| ${f.n} | ${cell(f.gallery)} | ${cell(f.item).slice(0, 120)} | ${cell(f.credit).slice(0, 160)} | ${linkList(f.end_links)} |  |  |  | ${cell(notes.join('; '))} |`);
  });
  if ((data.groups || []).length) {
    lines.push('', '## Groups', '', '| # | Gallery | Group caption | Credit | Pictures (without a caption) | Now (end links) | Proposed | Kind | Confidence | Evidence |', '|---|---|---|---|---|---|---|---|---|---|');
    data.groups.forEach((g) => {
      lines.push(`| ${g.n} | ${cell(g.gallery)} | ${cell(g.item).slice(0, 120)} | ${cell(g.credit).slice(0, 160)} | ${g.images.length} (${g.uncaptioned}): ${cell(g.images[0])} | ${linkList(g.end_links)} |  |  |  |  |`);
    });
  }
  if (data.clips.length) {
    lines.push('', '## Clips', '', '| # | Gallery | Credit | Interview | Now | Proposed (LDL record) | Confidence | Evidence |', '|---|---|---|---|---|---|---|---|');
    data.clips.forEach((c) => {
      lines.push(`| ${c.n} | ${cell(c.gallery)} | ${cell(c.credit)} | ${c.interview} | ${linkList(c.links)} |  |  |  |`);
    });
  }
  lines.push('');
  fs.writeFileSync(out, lines.join('\n'));
  console.log(`Wrote ${out}`);
}(typeof window !== 'undefined' ? window : globalThis));
