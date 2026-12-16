/**
 * @file
 * A manuscript's transcription on the object view's stage.
 *
 * A picture with a line map (data-pf-lines, transcripts/manuscripts/*.json)
 * gets a Transcription button among the stage's tools. It fades the page
 * into a typeset sheet: the same lines, level and one size, on paper. Under
 * the sheet a strip shows the chosen line's handwriting, leveled and
 * enlarged, over its words. A line is chosen by pointing at it, a click or
 * a tap, or the strip's two buttons.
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
  // The strip's window on the scan: above and below the baseline, px.
  const ABOVE = 100;
  const BELOW = 50;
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

  // The sheet and its strip, put in the picture's frame.
  function build(frame, map, scan) {
    const box = document.createElement('div');
    box.className = 'pf-manuscript';
    // data-pf-viewer-scroll: a finger scrolls here, it doesn't step.
    box.dataset.pfViewerScroll = '';
    box.innerHTML = '<div class="pf-manuscript__sheet" tabindex="0" role="region"></div>'
      + '<div class="pf-manuscript__strip">'
      + '<div class="pf-manuscript__row"><p class="pf-manuscript__where"></p>'
      + '<button type="button" class="pf-viewer__tool pf-manuscript__step">' + icon('<path d="M3.5 10 8 5.5l4.5 4.5"/>') + '<span class="visually-hidden"></span></button>'
      + '<button type="button" class="pf-viewer__tool pf-manuscript__step">' + icon('<path d="M3.5 6 8 10.5 12.5 6"/>') + '<span class="visually-hidden"></span></button></div>'
      + '<div class="pf-manuscript__hand" tabindex="0" role="region"></div>'
      + '<p class="pf-manuscript__words" aria-hidden="true"></p>'
      + '<p class="visually-hidden" aria-live="polite"></p>'
      + '</div>';
    const sheet = box.querySelector('.pf-manuscript__sheet');
    const hand = box.querySelector('.pf-manuscript__hand');
    const where = box.querySelector('.pf-manuscript__where');
    const typed = box.querySelector('.pf-manuscript__words');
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
    key.textContent = Drupal.t('Struck words were crossed out, words in ⟨brackets⟩ were added between the lines, and [?] marks an uncertain reading.');
    sheet.append(key);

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
    const choose = (i, by) => {
      const at = Math.min(rows.length - 1, Math.max(0, i));
      if (at !== now) {
        if (now >= 0) {
          rows[now].classList.remove('is-current');
        }
        now = at;
        const line = map.lines[at];
        rows[at].classList.add('is-current');
        image.setAttribute('transform', 'translate(0 ' + (ABOVE - line.y) + ') rotate(' + (-line.a) + ' ' + (map.width / 2) + ' ' + line.y + ')');
        hand.scrollLeft = 0;
        typed.replaceChildren(words(line.t));
        where.textContent = Drupal.t('Line @n of @total', { '@n': at + 1, '@total': rows.length });
        up.setAttribute('aria-disabled', String(at === 0));
        down.setAttribute('aria-disabled', String(at === rows.length - 1));
        if (!reduceMotion() && svg.animate && by !== 'start') {
          svg.animate([{ opacity: 0.35 }, { opacity: 1 }], { duration: 280, easing: 'ease-out' });
        }
      }
      if (by === 'step') {
        live.textContent = where.textContent + ': ' + spoken(map.lines[now].t);
        // Kept in sight in the sheet, which alone scrolls.
        const row = rows[now].getBoundingClientRect();
        const room = sheet.getBoundingClientRect();
        if (row.top < room.top + 16 || row.bottom > room.bottom - 16) {
          sheet.scrollBy({ top: row.top - room.top - (room.height - row.height) / 2, behavior: reduceMotion() ? 'auto' : 'smooth' });
        }
      }
    };
    // Pointing chooses after a moment, so a pointer crossing the sheet on
    // its way to the strip doesn't change the line.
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
  }

  function read(view, frame, link, { quick = false, focus = false } = {}) {
    load(link.dataset.pfLines).then((map) => {
      // Turned to another page, or switched off, while it loaded.
      if (!frame.isConnected || !reading) {
        return;
      }
      if (!frame.querySelector('.pf-manuscript')) {
        build(frame, map, link.href);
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
