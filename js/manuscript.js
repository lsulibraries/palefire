/**
 * @file
 * A manuscript's transcription on the object view's stage.
 *
 * A picture with a line map (data-pf-lines, transcripts/manuscripts/*.json)
 * gets a Transcription button among the stage's tools. It fades the page
 * into a typeset sheet: the same lines, level and one size, on paper. The
 * chosen line's handwriting opens right under it in the sheet, leveled and
 * enlarged, and the other lines dim. A line is chosen by pointing at it, a
 * click or a tap, or the two buttons under the sheet. A small map of the page keeps the
 * reader's place: the lines in view lit, the chosen one marked; a click or
 * a drag on it goes there.
 *
 * js/exhibition.js calls show() each time it puts a picture on the stage.
 * Everything lives in the picture's own frame, so it leaves with it; the
 * choice to read stays on from page to page until the viewer closes.
 *
 * A line map: the scan's width and height, and per line y (its baseline at
 * the scan's middle, px), a (its slope, degrees) and t (its words: ¶ starts
 * a paragraph, ~crossed out~, {added between the lines}).
 */
((Drupal) => {
  'use strict';

  const SVG = 'http://www.w3.org/2000/svg';
  // The handwriting's window on the scan: above and below the baseline, px.
  const ABOVE = 100;
  const BELOW = 50;
  // A line's band on the map.
  const RISE = 54;
  const DROP = 24;
  const SCROLL = '<path d="M4.5 11V4A1.75 1.75 0 0 0 1 4v1.5h3.5M2.75 2.25h8A1.75 1.75 0 0 1 12.5 4v5.5M6.5 11H15v1a1.75 1.75 0 0 1-1.75 1.75H6.25A1.75 1.75 0 0 1 4.5 12v-1M7 5.5h3M7 8h3"/>';
  const maps = new Map();
  let reading = false;

  function icon(paths) {
    return '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="square" aria-hidden="true" focusable="false">' + paths + '</svg>';
  }

  function reduceMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('pf-a11y-motion');
  }

  function load(url) {
    if (!maps.has(url)) {
      maps.set(url, fetch(url).then((response) => {
        if (!response.ok) {
          throw new Error(String(response.status));
        }
        return response.json();
      }).catch((error) => {
        maps.delete(url);
        throw error;
      }));
    }
    return maps.get(url);
  }

  // A line's words as nodes: crossed-out words in <s>, added ones in
  // brackets, as the text beside it has them.
  function words(text) {
    const out = document.createDocumentFragment();
    text.replace(/^¶/, '').replace(/\{/g, '⟨').replace(/\}/g, '⟩').split('~').forEach((part, i) => {
      if (i % 2) {
        const el = document.createElement('s');
        el.textContent = part;
        out.append(el);
      }
      else if (part) {
        out.append(part);
      }
    });
    return out;
  }

  function spoken(text) {
    return text.replace(/^¶/, '').replace(/[{}]/g, '').replace(/~([^~]+)~/g, (all, struck) => Drupal.t('(crossed out: @words)', { '@words': struck }));
  }

  function shape(name, attributes, parent) {
    const el = document.createElementNS(SVG, name);
    Object.entries(attributes).forEach(([key, value]) => el.setAttribute(key, value));
    parent.append(el);
    return el;
  }

  // The page's smallest version, for the map (on the page already).
  function small(link) {
    const img = link.querySelector('img');
    const first = img && (img.getAttribute('srcset') || '').split(',')[0].trim().split(/\s+/)[0];
    return first || (img && img.getAttribute('src')) || link.href;
  }

  // The map: the page, veiled but for the lines the sheet has in view
  // (look()), the chosen one marked (mark()). For a pointer only, and
  // hidden from screen readers: the line buttons and the sheet's own
  // scrolling do the same by keyboard.
  function pageMap(map, src, go) {
    const { width, height, lines } = map;
    const svg = document.createElementNS(SVG, 'svg');
    svg.setAttribute('class', 'pf-manuscript__map');
    svg.setAttribute('viewBox', '0 0 ' + width + ' ' + height);
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    shape('image', { href: src, width: width, height: height }, svg);
    const veil = shape('path', { class: 'pf-manuscript__veil', 'fill-rule': 'evenodd' }, svg);
    const spot = shape('rect', { class: 'pf-manuscript__spot', width: width, height: RISE + DROP, y: -RISE }, svg);
    // A line's height at the page's left and right edges.
    const ends = (line) => {
      const slant = Math.tan(line.a * Math.PI / 180) * width / 2;
      return [line.y - slant, line.y + slant];
    };
    const at = (event) => {
      const box = svg.getBoundingClientRect();
      const x = (event.clientX - box.left) / box.width * width;
      const y = (event.clientY - box.top) / box.height * height;
      let best = 0;
      let least = Infinity;
      lines.forEach((line, i) => {
        const off = Math.abs(line.y + Math.tan(line.a * Math.PI / 180) * (x - width / 2) - 15 - y);
        if (off < least) {
          least = off;
          best = i;
        }
      });
      return best;
    };
    let held = false;
    svg.addEventListener('pointerdown', (event) => {
      if (event.button !== 0) {
        return;
      }
      event.preventDefault();
      held = true;
      svg.setPointerCapture(event.pointerId);
      go(at(event), 'map');
    });
    svg.addEventListener('pointermove', (event) => {
      if (held) {
        go(at(event), 'drag');
      }
    });
    ['pointerup', 'pointercancel'].forEach((type) => svg.addEventListener(type, () => {
      held = false;
    }));
    return {
      el: svg,
      look(first, last) {
        const [l1, r1] = ends(lines[first]);
        const [l2, r2] = ends(lines[last]);
        veil.setAttribute('d', 'M0 0H' + width + 'V' + height + 'H0ZM0 ' + (l1 - RISE) + 'L' + width + ' ' + (r1 - RISE) + 'V' + (r2 + DROP) + 'L0 ' + (l2 + DROP) + 'Z');
      },
      mark(i) {
        spot.style.transform = 'translate(0, ' + lines[i].y + 'px) translate(' + (width / 2) + 'px) rotate(' + lines[i].a + 'deg) translate(' + (-width / 2) + 'px)';
      },
    };
  }

  // The sheet, its map and the line's handwriting, put in the picture's
  // frame.
  function build(frame, map, link) {
    const scan = link.href;
    const box = document.createElement('div');
    box.className = 'pf-manuscript';
    // data-pf-viewer-scroll: a finger scrolls here, it doesn't step.
    box.dataset.pfViewerScroll = '';
    box.innerHTML = '<div class="pf-manuscript__sheet" tabindex="0" role="region"></div>'
      + '<div class="pf-manuscript__strip">'
      + '<div class="pf-manuscript__row"><p class="pf-manuscript__where"></p>'
      + '<button type="button" class="pf-viewer__tool pf-manuscript__step">' + icon('<path d="M3.5 10 8 5.5l4.5 4.5"/>') + '<span class="visually-hidden"></span></button>'
      + '<button type="button" class="pf-viewer__tool pf-manuscript__step">' + icon('<path d="M3.5 6 8 10.5 12.5 6"/>') + '<span class="visually-hidden"></span></button></div>'
      + '<p class="visually-hidden" aria-live="polite"></p>'
      + '</div>';
    const sheet = box.querySelector('.pf-manuscript__sheet');
    // The handwriting goes after the chosen line, inside its paragraph (so
    // a span). On a narrow stage it is wider than the sheet, and scrolls.
    const hand = document.createElement('span');
    hand.className = 'pf-manuscript__hand';
    hand.tabIndex = 0;
    hand.setAttribute('role', 'region');
    const where = box.querySelector('.pf-manuscript__where');
    const live = box.querySelector('[aria-live]');
    const [up, down] = box.querySelectorAll('.pf-manuscript__step');
    sheet.setAttribute('aria-label', Drupal.t('Transcription of this page'));
    hand.setAttribute('aria-label', Drupal.t('The chosen line’s handwriting'));
    up.lastChild.textContent = Drupal.t('Previous line');
    down.lastChild.textContent = Drupal.t('Next line');

    let paragraph = null;
    const rows = map.lines.map((line, i) => {
      if (!paragraph || line.t.startsWith('¶')) {
        paragraph = document.createElement('p');
        sheet.append(paragraph);
      }
      const row = document.createElement('span');
      row.className = 'pf-manuscript__line';
      row.dataset.line = i;
      row.append(words(line.t));
      paragraph.append(row, ' ');
      return row;
    });
    const key = document.createElement('p');
    key.className = 'pf-manuscript__key';
    // Only the marks this page has.
    const all = map.lines.map((line) => line.t).join(' ');
    key.textContent = [
      all.includes('~') && Drupal.t('Struck words were crossed out.'),
      all.includes('{') && Drupal.t('Words in ⟨brackets⟩ were added between the lines.'),
      /\?[\])]/.test(all) && Drupal.t('A question mark in brackets marks an uncertain reading.'),
      all.includes('[not transcribed]') && Drupal.t('“Not transcribed” marks a line the transcription leaves out.'),
    ].filter(Boolean).join(' ');
    if (key.textContent) {
      sheet.append(key);
    }

    const svg = document.createElementNS(SVG, 'svg');
    svg.setAttribute('viewBox', '0 0 ' + map.width + ' ' + (ABOVE + BELOW));
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    const image = document.createElementNS(SVG, 'image');
    image.setAttribute('href', scan);
    image.setAttribute('width', map.width);
    image.setAttribute('height', map.height);
    svg.append(image);
    hand.append(svg);

    let now = -1;
    const guide = pageMap(map, small(link), (i, by) => choose(i, by));
    sheet.after(guide.el);
    // The lines the sheet has in view, first to last.
    const look = () => {
      const room = sheet.getBoundingClientRect();
      const seen = rows.map((row, i) => [i, row.getBoundingClientRect()]).filter(([, r]) => r.bottom > room.top + 8 && r.top < room.bottom - 8);
      if (room.height && seen.length) {
        guide.look(seen[0][0], seen[seen.length - 1][0]);
      }
    };
    let due = 0;
    const queue = () => {
      window.cancelAnimationFrame(due);
      due = window.requestAnimationFrame(look);
    };
    sheet.addEventListener('scroll', queue, { passive: true });
    new ResizeObserver(queue).observe(sheet);
    const choose = (i, by) => {
      const at = Math.min(rows.length - 1, Math.max(0, i));
      if (at !== now) {
        if (now >= 0) {
          rows[now].classList.remove('is-current');
        }
        now = at;
        const line = map.lines[at];
        rows[at].classList.add('is-current');
        guide.mark(at);
        image.setAttribute('transform', 'translate(0 ' + (ABOVE - line.y) + ') rotate(' + (-line.a) + ' ' + (map.width / 2) + ' ' + line.y + ')');
        // The handwriting opens under this line, and the lines it moves
        // slide to their new places rather than jump.
        const room = sheet.getBoundingClientRect();
        const seen = rows.map((row) => [row, row.getBoundingClientRect().top]).filter(([, top]) => top > room.top - 120 && top < room.bottom + 40);
        rows[at].after(hand);
        hand.scrollLeft = 0;
        if (by !== 'start' && !reduceMotion() && hand.animate) {
          seen.forEach(([row, top]) => {
            const shift = top - row.getBoundingClientRect().top;
            if (Math.abs(shift) > 1) {
              row.animate([{ transform: 'translateY(' + shift + 'px)' }, { transform: 'none' }], { duration: 300, easing: 'cubic-bezier(.2, .7, .2, 1)' });
            }
          });
        }
        where.textContent = Drupal.t('Line @n of @total', { '@n': at + 1, '@total': rows.length });
        up.setAttribute('aria-disabled', String(at === 0));
        down.setAttribute('aria-disabled', String(at === rows.length - 1));
      }
      if (by === 'step') {
        live.textContent = where.textContent + ': ' + spoken(map.lines[now].t);
      }
      if (by === 'step' || by === 'map' || by === 'drag') {
        // Kept in sight with its handwriting in the sheet, which alone
        // scrolls. Not when pointed at: the lines would slide under the
        // pointer and choose another.
        const top = rows[now].getBoundingClientRect().top;
        const bottom = hand.getBoundingClientRect().bottom;
        const room = sheet.getBoundingClientRect();
        if (top < room.top + 16 || bottom > room.bottom - 16) {
          sheet.scrollBy({ top: top - room.top - (room.height - (bottom - top)) / 2, behavior: by === 'drag' || reduceMotion() ? 'auto' : 'smooth' });
        }
      }
    };
    // Pointing chooses after a moment, so a pointer crossing the sheet on
    // its way to the buttons doesn't change the line. The handwriting isn't
    // a line: pointing at it keeps the line it belongs to.
    let wait = 0;
    sheet.addEventListener('pointerover', (event) => {
      const row = event.target.closest('.pf-manuscript__line');
      window.clearTimeout(wait);
      if (row && event.pointerType === 'mouse') {
        wait = window.setTimeout(() => choose(+row.dataset.line, 'point'), 110);
      }
    });
    sheet.addEventListener('pointerleave', () => window.clearTimeout(wait));
    sheet.addEventListener('click', (event) => {
      const row = event.target.closest('.pf-manuscript__line');
      if (row) {
        choose(+row.dataset.line, 'point');
      }
    });
    up.addEventListener('click', () => choose(now - 1, 'step'));
    down.addEventListener('click', () => choose(now + 1, 'step'));
    choose(0, 'start');
    frame.append(box);
    look();
  }

  function read(view, frame, link, { quick = false, focus = false } = {}) {
    load(link.dataset.pfLines).then((map) => {
      // Turned to another page, or switched off, while it loaded.
      if (!frame.isConnected || !reading) {
        return;
      }
      if (!frame.querySelector('.pf-manuscript')) {
        build(frame, map, link);
        if (!quick) {
          // Its hidden style read first, so it fades in.
          void frame.offsetWidth;
        }
      }
      frame.classList.remove('is-zoomed');
      view.zoom.setAttribute('aria-pressed', 'false');
      frame.classList.add('is-read');
      if (focus) {
        frame.querySelector('.pf-manuscript__sheet').focus({ preventScroll: true });
      }
    }).catch(() => {
      // The map didn't load: the page itself stays, and the button with it,
      // to try again.
      if (frame.isConnected) {
        reading = false;
        view.manuscript.setAttribute('aria-pressed', 'false');
      }
    });
  }

  function button(view) {
    const el = document.createElement('button');
    el.type = 'button';
    el.className = 'pf-viewer__tool pf-manuscript-toggle';
    el.innerHTML = icon(SCROLL) + '<span></span>';
    el.lastChild.textContent = Drupal.t('Transcription');
    view.stage.querySelector('.pf-viewer__tools').prepend(el);
    el.addEventListener('click', (event) => {
      reading = !reading;
      el.setAttribute('aria-pressed', String(reading));
      const at = view.manuscriptAt;
      if (reading) {
        // Pressed by keyboard: on to the sheet, which comes before the tools
        // in the tab order.
        read(view, at.frame, at.link, { focus: event.detail === 0 && event.isTrusted });
      }
      else {
        at.frame.classList.remove('is-read');
      }
    });
    view.dialog.addEventListener('close', () => {
      // Closed for good, not reopened the other way (viewer.js setSide()).
      if (!view.dialog.open) {
        reading = false;
      }
    });
    return el;
  }

  Drupal.palefireManuscript = {
    // link: the picture's link on the page. Without a line map, the frame
    // is left unmarked and the button stays hidden (scss/manuscript.scss).
    show(view, link) {
      const frame = view.media.querySelector('.pf-viewer__frame');
      if (!frame || !link || !link.dataset.pfLines) {
        return;
      }
      view.manuscript = view.manuscript || button(view);
      view.manuscriptAt = { frame: frame, link: link };
      frame.dataset.pfManuscript = '';
      view.manuscript.setAttribute('aria-pressed', String(reading));
      if (reading) {
        read(view, frame, link, { quick: true });
      }
    },

    // The transcription in the text beside the stage, folded: the sheet has
    // it now, and the exhibition's own words stand alone.
    fold(text) {
      const details = document.createElement('details');
      details.className = 'pf-manuscript-fold';
      const summary = document.createElement('summary');
      summary.innerHTML = '<span></span>' + icon('<path d="M3.5 6 8 10.5 12.5 6"/>');
      summary.firstChild.textContent = Drupal.t('Full transcription');
      text.replaceWith(details);
      details.append(summary, text);
    },
  };
})(Drupal);
