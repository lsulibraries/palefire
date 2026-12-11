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
 * the index's marked entry and the plate (its picture behind the band) follow
 * the scroll as it goes,
 * the plate a moment behind so a fling past six canvases fetches one
 * picture; the polite announcement waits until the rail comes to rest. A
 * click on the shown canvas opens its exhibition. Nothing moves by itself.
 * A band may open on another than the first: an exhibition's own end band
 * on that exhibition, a tile showcase set to a different one each visit
 * (opening()).
 *
 * The index (every item by name, beside the canvas): a click shows that
 * one at once, its canvas fading in rather than the rail gliding past the
 * others. Beside the canvas the list ends with it; in a band that grows
 * (data-pf-showcase-grow: a tile showcase's, as on Oral History) the
 * canvas grows instead to the whole list's height, up to a cap, and only
 * a longer list folds;
 * under it (phones) six rows. Past that the last row is Show all, opening
 * the rest below.
 *
 * The table's switch (All, Digital, Physical) hides the other rows and
 * says how many are shown; the rows shown fade in, one after another.
 *
 * The plate's brightness (a band with an index): the stylesheet shows the
 * picture at the opacity that keeps every text in the band at 4.5:1 over
 * a pure white picture (PLATE_BASE). Once a picture has loaded, plateLift()
 * finds its brightest point under any text and raises the opacity as far
 * as that allows: a picture whose brightest point there is a fraction s of
 * the way from the band's color to white composites like white at s times
 * the opacity, so PLATE_BASE / s is as safe. A picture it cannot read, or
 * no script, keeps PLATE_BASE.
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

  const PLATE_BASE = 0.62; // .is-on's opacity in _exhibit-showcase.scss
  const PLATE_MAX = 0.9; // never the bare picture
  const PLATE_STEP = 4; // px of the plate to one pixel read
  const PLATE_PAD = 8; // pixels read past each text box (32px: a summary still sliding in)

  // How far over PLATE_BASE this picture may go, as the band now lays out.
  const plateLift = (layer, region, picture) => {
    const box = layer.getBoundingClientRect();
    const w = Math.ceil(box.width / PLATE_STEP);
    const h = Math.ceil(box.height / PLATE_STEP);
    if (!w || !h || !picture.naturalWidth) {
      return PLATE_BASE;
    }
    // Drawn as the plate shows it: covering, on its focal point.
    const scale = Math.max(box.width / picture.naturalWidth, box.height / picture.naturalHeight) / PLATE_STEP;
    const dw = picture.naturalWidth * scale;
    const dh = picture.naturalHeight * scale;
    const at = getComputedStyle(layer).backgroundPosition.split(' ').map((v) => (v.endsWith('%') ? parseFloat(v) / 100 : 0.5));
    const canvas = document.createElement('canvas');
    canvas.width = w;
    canvas.height = h;
    const context = canvas.getContext('2d', { willReadFrequently: true });
    context.drawImage(picture, (w - dw) * at[0], (h - dh) * (at[1] ?? 0.5), dw, dh);
    let px;
    try {
      px = context.getImageData(0, 0, w, h).data;
    }
    catch (e) {
      return PLATE_BASE; // a picture from another site
    }
    // The band's color, resolved.
    const probe = document.createElement('i');
    probe.style.color = 'var(--pf-showcase-bg)';
    region.append(probe);
    const ground = getComputedStyle(probe).color.match(/[\d.]+/g).slice(0, 3).map(Number);
    probe.remove();
    // Every shown text in the band, but on buttons with their own ground.
    const boxes = [];
    const walk = (el) => {
      Array.from(el.children).forEach((child) => {
        if (child.matches('[data-pf-showcase-plate], .pf-exhibit-button')) {
          return;
        }
        const style = getComputedStyle(child);
        if (style.display === 'none' || style.visibility === 'hidden') {
          return;
        }
        if (Array.from(child.childNodes).some((n) => n.nodeType === 3 && n.textContent.trim())) {
          boxes.push(child.getBoundingClientRect());
        }
        walk(child);
      });
    };
    walk(region);
    let s = 0;
    boxes.forEach((b) => {
      const x0 = Math.max(0, Math.floor((b.left - box.left) / PLATE_STEP) - PLATE_PAD);
      const x1 = Math.min(w, Math.ceil((b.right - box.left) / PLATE_STEP) + PLATE_PAD);
      const y0 = Math.max(0, Math.floor((b.top - box.top) / PLATE_STEP) - PLATE_PAD);
      const y1 = Math.min(h, Math.ceil((b.bottom - box.top) / PLATE_STEP) + PLATE_PAD);
      for (let y = y0; y < y1; y++) {
        for (let x = x0; x < x1; x++) {
          const o = (y * w + x) * 4;
          for (let c = 0; c < 3; c++) {
            s = Math.max(s, (px[o + c] - ground[c]) / (255 - ground[c]));
          }
        }
      }
    });
    // 5% to spare for what the reading at a quarter size smooths away.
    return Math.min(PLATE_MAX, Math.max(PLATE_BASE, PLATE_BASE / Math.max(s * 1.05, 0.01)));
  };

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
    const entries = Array.from(root.querySelectorAll('[data-pf-showcase-entry]'));
    const more = root.querySelector('[data-pf-showcase-more]');
    const grow = region && region.hasAttribute('data-pf-showcase-grow');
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
    // The plate's brightness, for a band with an index (plateLift()).
    const lit = region.classList.contains('pf-showcase__carousel--index') && plates.length === 2;
    let picture = null;
    const lift = () => {
      const layer = plates[plateOn];
      layer.style.removeProperty('--pf-plate-op');
      if (!picture || !picture.complete) {
        return;
      }
      const op = plateLift(layer, region, picture);
      if (op > PLATE_BASE) {
        layer.style.setProperty('--pf-plate-op', op.toFixed(3));
      }
    };
    const plate = () => {
      const url = cards[current].dataset.plate || '';
      if (!near || plates.length !== 2 || url === plateShown) {
        return;
      }
      plateShown = url;
      const next = plates[1 - plateOn];
      next.style.backgroundImage = url ? `url("${url}")` : '';
      // Cropped on the cover's focal point, as its canvas is.
      next.style.backgroundPosition = cards[current].dataset.plateFocus || '';
      next.classList.add('is-on');
      plates[plateOn].classList.remove('is-on');
      plateOn = 1 - plateOn;
      next.style.removeProperty('--pf-plate-op');
      if (lit && url) {
        const loading = new Image();
        loading.src = url;
        picture = null;
        loading.decode().then(() => {
          if (plateShown === url) {
            picture = loading;
            lift();
          }
        }, () => {});
      }
    };
    // At another width the text falls on other parts of the picture: back
    // to PLATE_BASE at once, measured again once the width settles.
    if (lit && 'ResizeObserver' in window) {
      let width = 0;
      let liftTimer = 0;
      new ResizeObserver(() => {
        if (region.clientWidth === width) {
          return;
        }
        width = region.clientWidth;
        plates[plateOn].style.removeProperty('--pf-plate-op');
        clearTimeout(liftTimer);
        liftTimer = setTimeout(lift, 300);
      }).observe(region);
    }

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
      entries.forEach((entry, i) => {
        entry.classList.toggle('is-active', i === k);
        entry.parentElement.classList.toggle('is-current', i === k);
        if (i === k) {
          entry.setAttribute('aria-current', 'true');
        }
        else {
          entry.removeAttribute('aria-current');
        }
      });
      if (index && entries[k] && entries[k].parentElement.hidden) {
        fitIndex();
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

    // The index, measured (names wrap, so rows differ): beside the canvas
    // it ends with the canvas; past that the last
    // row is Show all, the rows hidden from the end (never the shown one).
    // Shorter than the canvas, the rows share what is left, so the list
    // ends with it. Under it (phones), six rows and Show all. Opened, the
    // rest follow below; from lg the stage is a size container whose
    // canvas is the row's height, so the canvas is held at its size and
    // the stage made as tall as the list. Never a scrollbar. Measured once
    // drawn and when the band changes size.
    const moreItem = more ? more.parentElement : null;
    let open = false;
    function fitIndex() {
      if (!index) {
        return;
      }
      const stage = index.parentElement;
      rail.style.removeProperty('--pf-showcase-h');
      stage.style.removeProperty('min-height');
      index.style.removeProperty('--pf-showcase-pad');
      const beside = index.offsetTop < rail.offsetTop + rail.offsetHeight / 2;
      index.classList.toggle('is-beside', beside);
      index.classList.add('is-measured');
      entries.forEach((entry) => {
        entry.parentElement.hidden = false;
      });
      if (moreItem) {
        moreItem.hidden = true;
      }
      let needs = false;
      if (beside) {
        const top = index.getBoundingClientRect().top;
        // A band that grows (from lg, where the stage is a size container
        // and the canvas its height): the stage is made taller until the
        // canvas ends with the whole list. A wider canvas narrows the list,
        // whose names may wrap again, so a few passes. Past the cap (85%
        // of the window, 1.6 times its own height) it stays as it was and
        // the list folds.
        if (grow && !open && index.offsetHeight > cards[current].getBoundingClientRect().bottom - top
          && getComputedStyle(stage).containerType === 'size') {
          const base = cards[current].offsetHeight;
          const cap = Math.min(window.innerHeight * .85, base * 1.6);
          for (let pass = 0; pass < 4; pass++) {
            const over = index.offsetHeight - (cards[current].getBoundingClientRect().bottom - top);
            if (over < 1) {
              break;
            }
            if (cards[current].offsetHeight + over > cap) {
              stage.style.removeProperty('min-height');
              break;
            }
            stage.style.minHeight = `${Math.ceil(stage.offsetHeight + over)}px`;
          }
        }
        const card = cards[current].getBoundingClientRect();
        const line = card.bottom - top;
        const limit = line;
        needs = index.offsetHeight > limit && !!moreItem;
        if (needs && !open) {
          moreItem.hidden = false;
          for (let i = total - 1; i >= 0 && index.offsetHeight > limit; i--) {
            if (i !== current) {
              entries[i].parentElement.hidden = true;
            }
          }
        }
        // The rows shown share what is left, so the list ends with the
        // canvas.
        if ((!needs || !open) && index.offsetHeight < line) {
          const rem = parseFloat(getComputedStyle(document.documentElement).fontSize) || 16;
          const rows = entries.filter((entry) => !entry.parentElement.hidden).length;
          let pad = Math.min(.625 * rem, (line - index.offsetHeight) / (2 * rows));
          index.style.setProperty('--pf-showcase-pad', `${pad}px`);
          // Once more for what rounding and line boxes left.
          pad = Math.min(.625 * rem, pad + (line - index.getBoundingClientRect().height) / (2 * rows));
          index.style.setProperty('--pf-showcase-pad', `${Math.max(0, pad)}px`);
        }
      }
      else if (total > 7 && moreItem) {
        needs = true;
        if (!open) {
          moreItem.hidden = false;
          const keep = current >= 6 ? 5 : 6;
          entries.forEach((entry, i) => {
            entry.parentElement.hidden = i >= keep && i !== current;
          });
        }
      }
      index.classList.toggle('is-folded', needs && !open);
      if (moreItem) {
        moreItem.hidden = !needs;
        more.setAttribute('aria-expanded', String(open));
        more.textContent = open
          ? Drupal.t('Show fewer')
          : Drupal.t('Show all @count', { '@count': total });
      }
      if (beside && open && needs && getComputedStyle(stage).containerType === 'size') {
        rail.style.setProperty('--pf-showcase-h', `${cards[current].offsetHeight}px`);
        const top = stage.getBoundingClientRect().top;
        stage.style.minHeight = `${Math.ceil(index.getBoundingClientRect().bottom - top)}px`;
      }
    }
    if (index && 'ResizeObserver' in window) {
      new ResizeObserver(() => fitIndex()).observe(region);
    }
    if (more) {
      more.addEventListener('click', () => {
        open = !open;
        fitIndex();
      });
    }

    // An entry: that one at once, its canvas fading in (the rail does not
    // glide past the others to reach it).
    entries.forEach((entry, k) => {
      entry.addEventListener('click', () => {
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
    const start = region.dataset.pfShowcaseOpening
      ? opening(region, cards)
      : Math.max(0, Math.min(total - 1, parseInt(region.dataset.pfShowcaseStart, 10) || 0));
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
      fitIndex();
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

  // Whether this page was reached by Back or Forward: the browser's own
  // (a full load from history) until a link is followed, or a Swup visit
  // that a popstate began (js/palefire-swup.js swaps the page shortly
  // after it).
  const RETURN_MS = 5000;
  const nav = window.performance && performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
  let loadedBack = !!nav && nav.type === 'back_forward';
  let poppedAt = -Infinity;
  window.addEventListener('popstate', () => {
    poppedAt = performance.now();
  });
  document.addEventListener('click', (event) => {
    if (event.target.closest && event.target.closest('a[href]')) {
      loadedBack = false;
    }
  }, true);
  const returning = () => loadedBack || performance.now() - poppedAt < RETURN_MS;

  // A band set to open on another each visit (data-pf-showcase-opening,
  // a tile showcase's Opening exhibition): 'random', any but the last, so
  // Next always leads on; 'featured', one of the canvases marked
  // data-pf-showcase-pick (none marked: as random). Chosen here, not on
  // the server, so the cached page stays one copy. A new one on every load
  // and reload; Back or Forward to the page shows the one it showed, kept
  // in sessionStorage.
  function opening(region, cards) {
    const all = cards.map((card, k) => k).slice(0, -1);
    const picks = region.dataset.pfShowcaseOpening === 'featured'
      ? cards.reduce((list, card, k) => (card.hasAttribute('data-pf-showcase-pick') ? list.concat(k) : list), [])
      : [];
    const pool = picks.length ? picks : all;
    const key = `pf-showcase-opening:${window.location.pathname}#${region.id}`;
    // Kept by its address, not its place, so a list that changes in
    // the meantime does not swap it for another.
    let kept = -1;
    try {
      const url = window.sessionStorage.getItem(key);
      kept = url ? cards.findIndex((card) => card.dataset.url === url) : -1;
    }
    catch (e) {
      // Storage blocked: a new one on Back too.
    }
    if (returning() && pool.includes(kept)) {
      return kept;
    }
    const k = pool[Math.floor(Math.random() * pool.length)];
    try {
      window.sessionStorage.setItem(key, cards[k].dataset.url || '');
    }
    catch (e) {
      // Storage blocked or full: nothing kept.
    }
    return k;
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
