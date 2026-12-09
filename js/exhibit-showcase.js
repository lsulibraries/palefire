/**
 * @file
 * Exhibitions showcase (includes/exhibit-showcase.html.twig) and the
 * exhibitions band it shares with tile showcases of online exhibitions
 * (includes/exhibit-carousel.html.twig: Oral History's Showcase, Off the
 * Walls, Online).
 *
 * The band: the canvases sit on a rail that scrolls sideways and snaps to
 * each one; the canvas at the rail's start is the one shown. Swipe and
 * trackpad scroll it natively; a mouse grabs and flings it
 * (Drupal.palefireDragGlide, js/drag-glide.js), and Previous / Next,
 * ← → (while focus is in the band) and a click on a canvas glide it to a
 * canvas. The shown one's summary, count, progress line, the title Next brings,
 * the index's lit square and the plate (its picture behind the band) follow
 * the scroll as it goes,
 * the plate a moment behind so a fling past six canvases fetches one
 * picture; the polite announcement waits until the rail comes to rest. A
 * click on the shown canvas opens its exhibition. Nothing moves by itself.
 *
 * The index (a square per item, beside the canvas): a click shows that
 * one at once, its canvas fading in rather than the rail gliding past the
 * others. As many squares as fit beside the canvas; past that the last is
 * "+N", which opens the rest (scrolling beside the canvas, in rows under
 * it on phones). Showing one that is folded away opens them.
 *
 * The table's switch (All, Digital, Physical) hides the other rows and
 * says how many are shown; the rows shown fade in, one after another.
 *
 * Reduced motion (the OS setting or the Settings drawer's
 * html.pf-a11y-motion): the rail jumps to a canvas instead of gliding, and
 * rows appear without fading.
 */
(function (Drupal, once) {
  'use strict';

  const SETTLE = 160; // ms without a scroll: the rail is at rest
  const PLATE_DELAY = 100; // ms after the shown exhibition last changed
  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const reduceMotion = () => motion.matches || document.documentElement.classList.contains('pf-a11y-motion');
  const pad = (n) => String(n).padStart(2, '0');

  function carousel(root) {
    const region = root.querySelector('[data-pf-showcase-carousel]');
    const rail = root.querySelector('[data-pf-showcase-scene]');
    const cards = Array.from(root.querySelectorAll('[data-pf-showcase-card]'));
    const summaries = Array.from(root.querySelectorAll('[data-pf-showcase-summary]'));
    const blurbs = Array.from(root.querySelectorAll('[data-pf-showcase-blurb]'));
    const meter = root.querySelector('[data-pf-showcase-meter]');
    const captions = Array.from(root.querySelectorAll('[data-pf-showcase-caption]'));
    const plates = Array.from(root.querySelectorAll('[data-pf-showcase-plate]'));
    const number = root.querySelector('[data-pf-showcase-n]');
    const live = root.querySelector('[data-pf-showcase-live]');
    const upnext = root.querySelector('[data-pf-showcase-upnext]');
    const nextButton = root.querySelector('[data-pf-showcase-next]');
    const prevButton = root.querySelector('[data-pf-showcase-prev]');
    const index = root.querySelector('[data-pf-showcase-index]');
    const tiles = Array.from(root.querySelectorAll('[data-pf-showcase-tile]'));
    const more = root.querySelector('[data-pf-showcase-more]');
    const total = cards.length;
    if (total < 2 || !region || !rail || !Drupal.palefireDragGlide) {
      return;
    }

    let current = 0;
    let plateOn = 1;
    let plateShown = '';
    let near = false;

    // Each canvas's place on the rail, from the first one's (the rail's
    // end padding lets the last one reach the start too). Measured once
    // and again only when the rail changes size, not on every scroll.
    let offsets = null;
    const offset = (k) => {
      if (!offsets) {
        offsets = cards.map((card) => Math.abs(card.offsetLeft - cards[0].offsetLeft));
      }
      return offsets[k];
    };
    if ('ResizeObserver' in window) {
      new ResizeObserver(() => {
        offsets = null;
      }).observe(rail);
    }
    const maxScroll = () => rail.scrollWidth - rail.clientWidth;
    const rtl = () => getComputedStyle(rail).direction === 'rtl';
    const indexAt = () => {
      const x = Math.abs(rail.scrollLeft);
      let best = 0;
      cards.forEach((card, k) => {
        if (Math.abs(offset(k) - x) < Math.abs(offset(best) - x)) {
          best = k;
        }
      });
      return best;
    };

    // The plate: the shown exhibition's picture, changing with its summary,
    // a moment after the last change (so a fling past six canvases fetches
    // one picture). It waits, too, until the band nears the screen, so a
    // page that never scrolls down to it never fetches one.
    let plateTimer = 0;
    const plate = () => {
      const url = cards[current].dataset.plate || '';
      if (!near || plates.length !== 2 || url === plateShown) {
        return;
      }
      plateShown = url;
      const next = plates[1 - plateOn];
      next.style.backgroundImage = url ? `url("${url}")` : '';
      next.classList.add('is-on');
      plates[plateOn].classList.remove('is-on');
      plateOn = 1 - plateOn;
    };

    // Each description: as many whole lines as its box holds where the
    // box is sized by the label (wide, it grows into the label), else the
    // CSS's own.
    const fit = () => {
      blurbs.forEach((blurb) => {
        const style = getComputedStyle(blurb);
        if (!(parseFloat(style.flexGrow) > 0)) {
          blurb.style.removeProperty('--pf-showcase-lines');
          return;
        }
        const line = parseFloat(style.lineHeight) || 1;
        blurb.style.setProperty('--pf-showcase-lines', String(Math.max(3, Math.floor((blurb.clientHeight + 1) / line))));
      });
    };
    if (blurbs.length && 'ResizeObserver' in window) {
      const watch = new ResizeObserver(fit);
      blurbs.forEach((blurb) => watch.observe(blurb));
    }

    // The summary steps sideways the way the band moves (none with reduced
    // motion, or when the same one is shown again).
    const step = (k) => {
      if (k === current || reduceMotion()) {
        return;
      }
      const dir = (k > current ? 1 : -1) * (rtl() ? -1 : 1);
      region.style.setProperty('--pf-showcase-dir', String(dir));
      summaries.forEach((summary) => summary.classList.remove('is-leaving', 'is-entering'));
      // Restart the animations where a fling passes a summary again.
      void region.offsetWidth;
      summaries[current].classList.add('is-leaving');
      summaries[k].classList.add('is-entering');
    };
    summaries.forEach((summary) => {
      summary.addEventListener('animationend', () => summary.classList.remove('is-leaving', 'is-entering'));
    });

    // The summary and its companions: at once, as the rail moves.
    const show = (k) => {
      clearTimeout(plateTimer);
      plateTimer = setTimeout(plate, PLATE_DELAY);
      step(k);
      current = k;
      cards.forEach((card, i) => card.classList.toggle('is-active', i === k));
      summaries.forEach((summary, i) => summary.classList.toggle('is-active', i === k));
      captions.forEach((caption, i) => caption.classList.toggle('is-active', i === k));
      tiles.forEach((tile, i) => {
        tile.classList.toggle('is-active', i === k);
        if (i === k) {
          tile.setAttribute('aria-current', 'true');
        }
        else {
          tile.removeAttribute('aria-current');
        }
      });
      if (tiles[k] && tiles[k].parentElement.hidden) {
        open = true;
        fold();
      }
      if (meter) {
        meter.style.transform = `scaleX(${(k + 1) / total})`;
      }
      if (number) {
        number.textContent = pad(k + 1);
      }
      if (upnext) {
        upnext.parentElement.classList.toggle('is-last', k === total - 1);
        upnext.textContent = k < total - 1 ? summaries[k + 1].dataset.title : '';
      }
      if (prevButton && nextButton) {
        prevButton.disabled = k === 0;
        nextButton.disabled = k === total - 1;
      }
    };

    // The announcement: once the rail is at rest, so a fling says one thing.
    let said = 0;
    const rest = () => {
      if (live && said !== current) {
        said = current;
        const args = {
          '@n': current + 1,
          '@total': total,
          '@title': summaries[current].dataset.title,
        };
        // The Faculty Fellows band (data-pf-showcase-noun="fellow").
        live.textContent = region.dataset.pfShowcaseNoun === 'fellow'
          ? Drupal.t('Fellow @n of @total: @title', args)
          : Drupal.t('Exhibition @n of @total: @title', args);
      }
    };

    const glider = Drupal.palefireDragGlide(rail, {
      item: '[data-pf-showcase-card]',
      // While it moves the canvases ignore the pointer (no hover lift
      // flickering across them).
      onMoving: (on) => rail.classList.toggle('is-moving', on),
      onDrag: (on) => rail.classList.toggle('is-dragging', on),
    });
    const go = (k) => {
      k = Math.max(0, Math.min(total - 1, k));
      const x = Math.min(maxScroll(), offset(k));
      glider.glideTo(rtl() ? -x : x);
    };

    // The index: as many squares as fit, the last "+N" past that. Beside
    // the canvas, as many rows as its height holds; under it (phones),
    // two rows. Measured once drawn and again when the band changes size.
    let open = false;
    let fits = total;
    function fold() {
      if (!index) {
        return;
      }
      const cols = getComputedStyle(index).gridTemplateColumns.split(' ').length || 1;
      const beside = index.offsetTop < rail.offsetTop + rail.offsetHeight / 2;
      let rows = 2;
      if (beside && tiles[0]) {
        const gap = parseFloat(getComputedStyle(index).rowGap) || 0;
        const tall = tiles[0].offsetWidth + gap;
        rows = Math.max(1, Math.floor((cards[current].offsetHeight + gap) / tall));
      }
      fits = Math.max(2, cols * rows);
      const folded = total > fits && !open;
      index.classList.toggle('is-beside', beside);
      index.classList.toggle('is-open', open && total > fits);
      tiles.forEach((tile, i) => {
        tile.parentElement.hidden = folded && i >= fits - 1;
      });
      if (more) {
        more.parentElement.hidden = total <= fits;
        more.setAttribute('aria-expanded', String(open));
        const n = more.querySelector('[data-pf-showcase-more-n]');
        const word = more.querySelector('[data-pf-showcase-more-label]');
        const said = more.querySelector('[data-pf-showcase-more-sr]');
        n.textContent = `+${Math.max(0, total - (fits - 1))}`;
        word.textContent = open ? Drupal.t('Show fewer') : Drupal.t('Show all');
        if (said) {
          said.textContent = open
            ? Drupal.t('Show fewer')
            : (region.dataset.pfShowcaseNoun === 'fellow'
              ? Drupal.t('Show all @count fellows', { '@count': total })
              : Drupal.t('Show all @count exhibitions', { '@count': total }));
        }
      }
    }
    if (index && 'ResizeObserver' in window) {
      new ResizeObserver(() => fold()).observe(region);
    }
    if (more) {
      more.addEventListener('click', () => {
        open = !open;
        fold();
        // Opened: on to the first square it brought.
        if (open && tiles[fits - 1]) {
          tiles[fits - 1].focus();
        }
      });
    }

    // A square: that one at once, its canvas fading in (the rail does not
    // glide past the others to reach it).
    tiles.forEach((tile, k) => {
      tile.addEventListener('click', () => {
        if (k === current) {
          return;
        }
        glider.stop();
        const x = Math.min(maxScroll(), offset(k));
        rail.scrollLeft = rtl() ? -x : x;
        show(k);
        if (!reduceMotion() && Element.prototype.animate) {
          Array.from(cards[k].children).forEach((part) => {
            part.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 600, easing: 'ease' });
          });
        }
      });
    });

    let frame = 0;
    let timer = 0;
    rail.addEventListener('scroll', () => {
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(() => {
        const k = indexAt();
        if (k !== current) {
          show(k);
        }
      });
      clearTimeout(timer);
      timer = setTimeout(rest, SETTLE);
    }, { passive: true });

    if (nextButton && prevButton) {
      nextButton.addEventListener('click', () => go(current + 1));
      prevButton.addEventListener('click', () => go(current - 1));
    }

    region.addEventListener('keydown', (event) => {
      if (event.altKey || event.ctrlKey || event.metaKey || event.target.closest('input, textarea, select')) {
        return;
      }
      const back = rtl() ? 'ArrowRight' : 'ArrowLeft';
      const ahead = rtl() ? 'ArrowLeft' : 'ArrowRight';
      if (event.key === ahead || event.key === back) {
        event.preventDefault();
        go(current + (event.key === ahead ? 1 : -1));
      }
    });

    // A click (not the end of a drag, which drag-glide.js swallows): the
    // shown canvas opens its exhibition, another glides to the start.
    rail.addEventListener('click', (event) => {
      const card = event.target.closest('[data-pf-showcase-card]');
      if (!card) {
        return;
      }
      const k = cards.indexOf(card);
      if (k === current) {
        // A fellow with nothing to link to has no url: it stays.
        if (card.dataset.url) {
          window.location.href = card.dataset.url;
        }
      }
      else {
        go(k);
      }
    });

    // A band may open on another than the first (data-pf-showcase-start:
    // an exhibition's own end band, on that exhibition): the rail set
    // there at once, without a glide, and nothing announced (the reader
    // has not moved it).
    // Measured with every other component, then set, once the band is
    // drawn (Drupal.palefireMeasureShown, palefire.js). Until then the
    // first canvas is the shown one, as printed.
    const start = Math.max(0, Math.min(total - 1, parseInt(region.dataset.pfShowcaseStart, 10) || 0));
    Drupal.palefireMeasureShown(rail, () => {
      if (start) {
        const x = Math.min(maxScroll(), offset(start));
        return { k: start, left: rtl() ? -x : x };
      }
      return { k: indexAt(), left: null };
    }, (first) => {
      if (first.left !== null) {
        rail.scrollTo({ left: first.left, behavior: 'instant' });
        current = start;
        said = start;
      }
      show(first.k);
      fold();
    });
    if ('IntersectionObserver' in window) {
      const watch = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
          watch.disconnect();
          near = true;
          plate();
        }
      }, { rootMargin: '400px 0px' });
      watch.observe(region);
    }
  }

  function filter(root) {
    const group = root.querySelector('[data-pf-showcase-filter]');
    if (!group) {
      return;
    }
    const buttons = Array.from(group.querySelectorAll('[data-pf-showcase-kind]'));
    const rows = Array.from(root.querySelectorAll('.pf-showcase-list__row'));
    const live = root.querySelector('[data-pf-showcase-filter-live]');
    const words = {
      all: (n) => Drupal.formatPlural(n, '1 exhibition shown', '@count exhibitions shown'),
      digital: (n) => Drupal.formatPlural(n, '1 digital exhibition shown', '@count digital exhibitions shown'),
      physical: (n) => Drupal.formatPlural(n, '1 physical exhibition shown', '@count physical exhibitions shown'),
    };

    group.hidden = false;
    group.addEventListener('click', (event) => {
      const button = event.target.closest('[data-pf-showcase-kind]');
      if (!button || button.getAttribute('aria-pressed') === 'true') {
        return;
      }
      const kind = button.dataset.pfShowcaseKind;
      buttons.forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
      const shown = rows.filter((row) => {
        row.hidden = kind !== 'all' && row.dataset.kind !== kind;
        return !row.hidden;
      });
      if (live) {
        live.textContent = words[kind](shown.length);
      }
      if (!reduceMotion() && Element.prototype.animate) {
        shown.slice(0, 12).forEach((row, i) => {
          row.animate([
            { opacity: 0, transform: 'translateY(.5rem)' },
            { opacity: 1, transform: 'none' },
          ], { duration: 450, delay: i * 40, easing: 'cubic-bezier(.22, 1, .36, 1)', fill: 'backwards' });
        });
      }
    });
  }

  Drupal.behaviors.palefireExhibitShowcase = {
    attach(context) {
      once('pf-showcase', '[data-pf-showcase]', context).forEach((root) => {
        carousel(root);
        filter(root);
        root.classList.add('is-ready');
      });
    },
  };
})(Drupal, once);
