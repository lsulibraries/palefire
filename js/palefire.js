/**
 * @file
 * Palefire global behaviors.
 */
((Drupal, once) => {
  const root = document.documentElement;
  const COMPACT = 'pf-header--compact';
  // Matches $pf-header-transition (.2s) with headroom for slow frames.
  const RESIZE_MS = 400;
  // Set by palefireHeaderOffset; re-measures the header.
  let measureHeader = () => {};
  // Compact bar height for a given header width (see compactBarHeight).
  let compactBar = { width: -1, height: 0 };
  let compactAfterFrame = 0;
  // A header rendered compact for good (page.html.twig) never grows or
  // shrinks, so the scroll point that would switch it isn't needed.
  const alwaysCompact = (header) => !!header && header.dataset.pfCompact === 'always';

  /**
   * Publishes the sticky header's height as --pf-header-h. Used for
   * scroll-padding (anchor/TOC jumps and scroll-snap land below the header,
   * and focused elements are not obscured: WCAG 2.2 SC 2.4.11), and as the
   * sticky top of the modular TOC sidebar, which has to track the header
   * frame by frame while it shrinks or grows.
   */
  /**
   * Review this page, for reviewers (Drupal\palefire\PageReview): a browser
   * that has opened a review link (any /v2 page with ?review;
   * js/page-review.js remembers it as pf-reviewer) gets this button on
   * Palefire pages outside review mode, opening the page in it. Nothing is
   * drawn or styled for anyone else. The review panel can forget it.
   */
  Drupal.behaviors.palefireReviewEntry = {
    attach() {
      let reviewer = false;
      try {
        reviewer = window.localStorage.getItem('pf-reviewer') === '1';
      }
      catch (e) {
        reviewer = false;
      }
      const onV2 = () => /^\/v2(\/|$)/i.test(window.location.pathname);
      if (!reviewer || !onV2() || document.querySelector('[data-pf-rv]') || document.querySelector('.pf-rv-entry')) {
        return;
      }
      const style = document.createElement('style');
      style.textContent = '.pf-rv-entry{position:fixed;right:max(1rem,env(safe-area-inset-right,0px));bottom:calc(1rem + env(safe-area-inset-bottom,0px));z-index:1036;display:inline-flex;align-items:center;gap:.5rem;min-height:2.75rem;padding:0 1.125rem;border:1px solid color-mix(in srgb,currentColor 20%,transparent);border-radius:999px;background:var(--bs-body-bg);color:var(--bs-body-color);font:600 .875rem/1.2 var(--bs-body-font-family);text-decoration:none;white-space:nowrap;box-shadow:0 4px 14px color-mix(in srgb,#000 22%,transparent)}'
        + '.pf-rv-entry:hover{border-color:currentColor}.pf-rv-entry:focus-visible{outline:2px solid var(--bs-link-color);outline-offset:3px}.pf-rv-entry svg{width:1rem;height:1rem}'
        + '@media (max-width:63.98rem){.pf-rv-entry{right:auto;left:50%;translate:-50% 0}}@media (max-width:767.98px){html.pf-dock-on .pf-rv-entry{bottom:calc(1rem + var(--pf-dock-h,96px) + env(safe-area-inset-bottom,0px))}}'
        + '@media print{.pf-rv-entry{display:none}}';
      document.head.appendChild(style);
      const link = document.createElement('a');
      link.className = 'pf-rv-entry';
      // A full page load: review mode turns Swup off (data-no-swup).
      link.setAttribute('data-no-swup', '');
      link.innerHTML = '<svg viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M2.5 3.5h11v7h-6l-3 2.5v-2.5h-2z" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg><span></span>';
      link.lastChild.textContent = Drupal.t('Review this page');
      // The page the reader is on now (Swup changes it without a reload).
      const point = () => {
        const url = new URL(window.location.href);
        url.hash = '';
        url.search += (url.search ? '&' : '?') + 'review';
        link.href = url.pathname + url.search;
        link.hidden = !onV2();
      };
      point();
      ['pointerenter', 'focus', 'click'].forEach((type) => link.addEventListener(type, point));
      document.addEventListener('swup:page:view', point);
      window.addEventListener('popstate', point);
      document.body.appendChild(link);
    },
  };

  Drupal.behaviors.palefireHeaderOffset = {
    attach(context) {
      once('pf-header-offset', '.pf-header', context).forEach((header) => {
        const bar = header.querySelector('.navbar') || header;
        const update = () => {
          // Unrounded, so the sidebar's top edge lands exactly on the bar's
          // bottom edge mid-transition, not up to a pixel off. (The mobile
          // menu is a fixed drawer, so it never adds to the bar's height.)
          const height = bar.getBoundingClientRect().height;
          root.style.setProperty('--pf-header-h', `${height}px`);
          headerHeight = height;
          scrollPadding = null;
          // Expanded height, remembered while the header is compact or
          // changing size, so its bottom margin can hold the page in place.
          if (!header.classList.contains(COMPACT) && !header.hasAttribute('data-pf-resizing')) {
            root.style.setProperty('--pf-header-full', `${height}px`);
          }
        };
        measureHeader = update;
        update();
        if ('ResizeObserver' in window) {
          // border-box: the compact transition animates the bar's padding,
          // which the default content-box observation never reports. The
          // sidebar used to lag by that padding until the final re-measure.
          new ResizeObserver(update).observe(bar, { box: 'border-box' });
        } else {
          window.addEventListener('resize', update, { passive: true });
        }
      });
    },
  };

  /**
   * Page geometry for scroll handlers (the "On this page" rail, the
   * contents ring, the hero's Scroll cue, the landing bar).
   *
   * Asking where an element is (getBoundingClientRect, getComputedStyle,
   * scrollHeight) after anything has changed a style makes the browser
   * restyle and lay out the page first. With several handlers each reading
   * and writing in turn, that happened several times a frame: 4.6s of
   * 10.6s of main-thread work in a 7s scroll down /v2/special (2026-11-12
   * trace, CPU slowed 4x). So positions are measured once and kept as page
   * offsets (offsetTop up the offsetParent chain: no transforms, so a
   * section still sliding in from a reveal doesn't skew them), and a
   * handler subtracts scrollY, which costs nothing. The cache is cleared
   * whenever the layout may have moved: the page or window changing size,
   * fonts loading, new content attached (Swup), and, to catch anything
   * else, the end of every scroll.
   */
  let layoutVersion = 0;
  const layoutCache = new WeakMap();
  let headerHeight = null;
  let scrollPadding = null;
  let pageHeight = null;
  const clearLayout = () => {
    layoutVersion += 1;
    scrollPadding = null;
    pageHeight = null;
  };

  Drupal.palefireLayout = {
    // The element's box on the page: top and left from the document's
    // origin, width and height, and whether it renders at all. Elements
    // inside something fixed or sticky move with it, so don't ask for those.
    box(el) {
      let box = layoutCache.get(el);
      if (box && box.version === layoutVersion) {
        return box;
      }
      box = { version: layoutVersion, top: 0, left: 0, width: 0, height: 0, shown: el.getClientRects().length > 0 };
      if ('offsetTop' in el) {
        box.width = el.offsetWidth;
        box.height = el.offsetHeight;
        for (let node = el; node; node = node.offsetParent) {
          box.top += node.offsetTop + (node.offsetParent ? node.offsetParent.clientTop : 0);
          box.left += node.offsetLeft + (node.offsetParent ? node.offsetParent.clientLeft : 0);
        }
      }
      else {
        // SVG has no offsets.
        const rect = el.getBoundingClientRect();
        Object.assign(box, { top: rect.top + window.scrollY, left: rect.left + window.scrollX, width: rect.width, height: rect.height });
      }
      layoutCache.set(el, box);
      return box;
    },
    // Where the element's top is on screen now, as getBoundingClientRect().top.
    top(el) {
      return Drupal.palefireLayout.box(el).top - window.scrollY;
    },
    // The sticky header's height (--pf-header-h), kept by palefireHeaderOffset.
    header() {
      if (headerHeight === null) {
        headerHeight = parseFloat(getComputedStyle(root).getPropertyValue('--pf-header-h')) || 0;
      }
      return headerHeight;
    },
    scrollPadding() {
      if (scrollPadding === null) {
        scrollPadding = parseFloat(getComputedStyle(root).scrollPaddingTop) || 0;
      }
      return scrollPadding;
    },
    pageHeight() {
      if (pageHeight === null) {
        pageHeight = root.scrollHeight;
      }
      return pageHeight;
    },
    // Bumped whenever the layout may have moved, for a handler keeping its
    // own measurements.
    version: () => layoutVersion,
    clear: clearLayout,
  };

  /**
   * Sets an element's text by changing its one text node in place, not
   * swapping the node as textContent does. A swapped node makes the
   * browser re-check every :has() rule on html, body and .pf-page and
   * restyle about a thousand elements: a 40-50ms stall each time a scroll
   * crossed a section and the contents ring or the breadcrumb renamed it
   * (2026-11-12 trace). Same text, same announcements.
   */
  Drupal.palefireSetText = (el, text) => {
    const node = el.firstChild;
    if (node && node.nodeType === Node.TEXT_NODE && !node.nextSibling) {
      if (node.data !== text) {
        node.data = text;
      }
    }
    else if (el.textContent !== text) {
      el.textContent = text;
    }
  };

  /**
   * Measures, then changes, in step with every other component.
   *
   * Drupal.palefireMeasure(read, write): read() runs in the next animation
   * frame, before the frame is drawn, and its answer goes to write(). All
   * the reads queued for that frame run first, then all the writes, so the
   * browser styles and lays out the page once for all of them. Reading as
   * each behavior attached, between the others' writes, restyled the whole
   * page about a dozen times when a Swup visit brought in Oral History: 2s
   * at 4x CPU (2026-12-02 trace). Either function may be null. Work queued
   * by a write runs in the same frame, up to a few rounds, then the next.
   */
  const measureQueue = [];
  let measureFrame = 0;
  const MEASURE_ROUNDS = 4;
  const report = (error) => {
    window.setTimeout(() => {
      throw error;
    });
  };
  const flushMeasure = () => {
    measureFrame = 0;
    for (let round = 0; round < MEASURE_ROUNDS && measureQueue.length; round++) {
      const tasks = measureQueue.splice(0);
      const values = tasks.map((task) => {
        try {
          return { ok: true, value: task.read ? task.read() : undefined };
        }
        catch (error) {
          report(error);
          return { ok: false };
        }
      });
      tasks.forEach((task, i) => {
        if (!task.write || !values[i].ok) {
          return;
        }
        try {
          task.write(values[i].value);
        }
        catch (error) {
          report(error);
        }
      });
    }
    if (measureQueue.length) {
      measureFrame = window.requestAnimationFrame(flushMeasure);
    }
  };
  Drupal.palefireMeasure = (read, write) => {
    measureQueue.push({ read, write });
    if (!measureFrame) {
      measureFrame = window.requestAnimationFrame(flushMeasure);
    }
  };

  /**
   * Drupal.palefireMeasureShown(el, read, write): Drupal.palefireMeasure,
   * except that while el is in a part of the page the browser is skipping
   * (content-visibility: auto, e.g. a landing's sections under the first
   * screen, _landing-features.scss), it waits until that part is drawn:
   * the browser comes near it on scroll (contentvisibilityautostatechange)
   * or the page is laid out in full (palefire:laid, hero-highlights.js).
   * Measuring it sooner made the browser lay out what it was skipping.
   *
   * Asked of the part's own box only: anything inside a skipped part (even
   * checkVisibility()) makes the browser lay that part out to answer. A
   * part within half a screen of the window is measured at once, since the
   * browser draws it now anyway; HALF_SCREEN is the margin for the rest.
   */
  // The parts that may be skipped (_landing-features.scss).
  const SKIPPABLE = '.pf-sections:not(.is-laid) > .pf-section:not(:first-child)';
  const HALF_SCREEN = '50% 0px';
  const skippedBy = (el) => {
    const part = el.closest(SKIPPABLE);
    if (!part || getComputedStyle(part).contentVisibility !== 'auto') {
      return null;
    }
    const box = part.getBoundingClientRect();
    const margin = window.innerHeight / 2;
    return box.bottom > -margin && box.top < window.innerHeight + margin ? null : part;
  };
  const whenDrawn = (part, fn) => {
    let observer = null;
    const done = () => {
      if (observer) {
        observer.disconnect();
      }
      document.removeEventListener('palefire:laid', done);
      fn();
    };
    if ('IntersectionObserver' in window) {
      observer = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
          done();
        }
      }, { rootMargin: HALF_SCREEN });
      observer.observe(part);
    }
    document.addEventListener('palefire:laid', done);
  };
  Drupal.palefireMeasureShown = (el, read, write) => {
    Drupal.palefireMeasure(() => {
      if (!el.isConnected) {
        return { gone: true };
      }
      const part = skippedBy(el);
      return part ? { part } : { value: read ? read() : undefined };
    }, (result) => {
      if (result.gone) {
        return;
      }
      if (result.part) {
        whenDrawn(result.part, () => Drupal.palefireMeasureShown(el, read, write));
      }
      else if (write) {
        write(result.value);
      }
    });
  };

  /**
   * Runs fn once the page's web fonts have loaded, if they are still
   * loading. When they already have (always after a Swup visit), it does
   * nothing: document.fonts.ready was already settled, so .then() ran the
   * measurement again straight after the behavior attached, in the middle
   * of the other behaviors' changes. Asked in the next frame's reads:
   * document.fonts.status and .ready make the browser style and lay out the
   * page first (394ms at 4x CPU when asked as a behavior attached).
   */
  Drupal.palefireFontsLoaded = (fn) => {
    // Not even .ready here: reading it lays the page out too.
    if (!document.fonts) {
      return;
    }
    Drupal.palefireMeasure(() => document.fonts.status === 'loading', (loading) => {
      if (loading) {
        document.fonts.ready.then(fn);
      }
    });
  };

  if ('ResizeObserver' in window && document.body) {
    new ResizeObserver(clearLayout).observe(document.body);
  }
  window.addEventListener('resize', clearLayout, { passive: true });
  window.addEventListener('load', clearLayout);
  window.addEventListener('scrollend', clearLayout, { passive: true });
  if (document.fonts) {
    document.fonts.addEventListener('loadingdone', clearLayout);
  }
  Drupal.behaviors.palefireLayout = {
    attach: clearLayout,
  };

  /**
   * A page opened at a section's #anchor stays on it while the page settles.
   * The browser jumps to the section as soon as it is laid out, and on a
   * landing the parts above it change height after that (the hero's map
   * takes its place, lists fill in), which left the page some 300px past
   * the section, or short of it. For the first seconds, whenever the page
   * stops scrolling or changes size, the section is put back under the
   * header (its scroll-margin and the page's scroll-padding counted), at
   * once, with no glide. The reader's first wheel, touch, key or click ends
   * it, so it never pulls the page out of their hands. Sections only: an
   * exhibition opens its own targets (js/exhibition.js).
   */
  Drupal.behaviors.palefireAnchorHold = {
    attach() {
      once('pf-anchor-hold', 'html').forEach(() => {
        let id = '';
        try {
          id = decodeURIComponent(window.location.hash.slice(1));
        }
        catch (error) {
          return;
        }
        const target = id && document.getElementById(id);
        if (!target || !target.matches('.pf-section') || document.querySelector('.pf-exhibit-head')) {
          return;
        }
        const stop = new AbortController();
        const root = document.documentElement;
        let timer = 0;
        const check = () => {
          if (stop.signal.aborted || !target.isConnected) {
            return;
          }
          const pad = parseFloat(window.getComputedStyle(root).scrollPaddingTop) || 0;
          const margin = parseFloat(window.getComputedStyle(target).scrollMarginTop) || 0;
          const end = Math.max(0, root.scrollHeight - window.innerHeight);
          const to = Math.min(end, Math.max(0, window.scrollY + target.getBoundingClientRect().top - pad - margin));
          if (Math.abs(to - window.scrollY) > 2) {
            window.scrollTo({ top: to, behavior: 'instant' });
          }
        };
        const queue = () => {
          window.clearTimeout(timer);
          timer = window.setTimeout(check, 200);
        };
        const observer = 'ResizeObserver' in window ? new ResizeObserver(queue) : null;
        stop.signal.addEventListener('abort', () => {
          window.clearTimeout(timer);
          if (observer) {
            observer.disconnect();
          }
        });
        ['wheel', 'touchstart', 'keydown', 'pointerdown'].forEach((type) => {
          window.addEventListener(type, () => stop.abort(), { passive: true, capture: true, signal: stop.signal });
        });
        window.addEventListener('scroll', queue, { passive: true, signal: stop.signal });
        window.addEventListener('load', queue, { signal: stop.signal });
        if (observer) {
          observer.observe(document.body);
        }
        queue();
        window.setTimeout(() => stop.abort(), 8000);
      });
    },
  };

  /**
   * Phones: the hero's Quick Start folds to its first option under a fade
   * (.is-folded, _landing-features.scss), and "Show all steps" unfolds it,
   * as an exhibition's long text does. Focus moving into the folded part
   * (a keyboard user tabbing on) unfolds it too. Without this, all show.
   */
  Drupal.behaviors.palefireQuickGuideFold = {
    attach(context) {
      const phone = window.matchMedia('(max-width: 767.98px)');
      once('pf-quick-fold', '.pf-quick-guide', context).forEach((guide) => {
        const button = guide.querySelector('.pf-quick-guide__expand');
        const paths = guide.querySelector('.pf-paths');
        if (!button || !paths || !phone.matches) {
          return;
        }
        const unfold = (moveFocus) => {
          guide.classList.remove('is-folded');
          button.setAttribute('aria-expanded', 'true');
          if (moveFocus) {
            paths.setAttribute('tabindex', '-1');
            paths.focus({ preventScroll: true });
          }
        };
        guide.classList.add('is-folded');
        button.setAttribute('aria-expanded', 'false');
        button.addEventListener('click', () => unfold(true));
        paths.addEventListener('focusin', () => unfold(false));
      });
    },
  };

  /**
   * The hero cover's sub-header bar is a clear caption strip at the top of
   * the page and turns to glass once the page scrolls and it sticks under
   * the header (_landing-features.scss): <html> gets .pf-bar-stuck while the
   * page is scrolled. A 1px probe at the page's top, watched by an
   * IntersectionObserver: reading scrollY on scroll forced a full style
   * pass every frame (the scroll-driven headings leave it stale).
   * The hero's stage (_landing-features.scss) holds the first screen still
   * for a run of scroll while the film is swept away and the Highlights
   * come in, so nothing passes under the bars until it lets go: a second
   * probe, a run down the hero's lead, keeps them clear till then. Without
   * the stage its offset is unset and the probe sits far above the page,
   * so it never holds them back.
   * A third, a screen further down, marks <html> .pf-hero-past once the
   * hero's first screen has gone up off the page: the TOC rail waits for
   * it (_landing-features.scss).
   */
  const stuck = { page: false, stage: null };
  const applyStuck = () => {
    const held = stuck.stage && stuck.stage.probe.isConnected && !stuck.stage.past;
    root.classList.toggle('pf-bar-stuck', stuck.page && !held);
  };
  const makeProbe = (top) => {
    const probe = document.createElement('div');
    probe.setAttribute('aria-hidden', 'true');
    probe.style.cssText = `position:absolute;top:${top};left:0;width:1px;height:1px;pointer-events:none;`;
    return probe;
  };
  // Calls back with true once the probe has gone up off the screen (not
  // while it is still below it).
  const watchPast = (probe, onChange) => {
    new IntersectionObserver(([entry]) => {
      onChange(!entry.isIntersecting && entry.boundingClientRect.top < 0);
    }).observe(probe);
  };

  Drupal.behaviors.palefireBarStuck = {
    attach(context) {
      once('pf-bar-stuck', 'html').forEach(() => {
        if (!('IntersectionObserver' in window)) {
          root.classList.add('pf-hero-past');
          root.classList.toggle('pf-bar-stuck', window.scrollY > 1);
          window.addEventListener('scroll', () => root.classList.toggle('pf-bar-stuck', window.scrollY > 1), { passive: true });
          return;
        }
        const probe = makeProbe('1px');
        document.body.prepend(probe);
        new IntersectionObserver(([entry]) => {
          stuck.page = !entry.isIntersecting;
          applyStuck();
        }).observe(probe);
      });
      if (!('IntersectionObserver' in window)) return;
      once('pf-bar-stuck-stage', '.pf-landing--cover > .pf-landing__lead--hero', context).forEach((lead) => {
        const probe = makeProbe('calc(var(--pf-stage-run, -100000px) + 1px)');
        const hero = makeProbe('calc(var(--pf-stage-run, 0px) + 100svh)');
        lead.prepend(probe, hero);
        const state = { probe, past: false };
        stuck.stage = state;
        watchPast(probe, (past) => {
          state.past = past;
          applyStuck();
        });
        watchPast(hero, (past) => root.classList.toggle('pf-hero-past', past));
      });
    },
  };

  /**
   * Shrinks the header once the page is scrolled past .pf-header-sentinel
   * (an IntersectionObserver, so there is no scroll listener). On pages with
   * the sticky TOC sidebar, palefireCompactAfter makes the sentinel longer.
   */
  Drupal.behaviors.palefireHeaderCompact = {
    attach(context) {
      once('pf-header-compact', '.pf-header', context).forEach((header) => {
        const sentinel = document.querySelector('.pf-header-sentinel');
        if (alwaysCompact(header) || !sentinel || !('IntersectionObserver' in window)) {
          return;
        }
        let timer;
        let frame;
        // Re-measure on every frame of the shrink/grow transition, so
        // --pf-header-h (the sidebar's sticky top and the header's bottom
        // margin) moves in lockstep with the bar. rAF callbacks run after
        // this frame's transition progress is applied and before layout and
        // paint, so the header and sidebar are drawn from the same value.
        // This also covers browsers without border-box ResizeObserver.
        const follow = (until) => {
          window.cancelAnimationFrame(frame);
          const tick = (now) => {
            measureHeader();
            if (now < until) {
              frame = window.requestAnimationFrame(tick);
            }
          };
          frame = window.requestAnimationFrame(tick);
        };
        new IntersectionObserver(([entry]) => {
          const compact = !entry.isIntersecting;
          if (compact === header.classList.contains(COMPACT)) {
            return;
          }
          // Hold the remembered expanded height until the CSS transition
          // ($pf-header-transition) has finished.
          header.setAttribute('data-pf-resizing', '');
          header.classList.toggle(COMPACT, compact);
          // Mirrored on <html> for the logo width and utility cells
          // (_header.scss), in place of :root:has(.pf-header--compact).
          root.classList.toggle('pf-header-compact', compact);
          follow(window.performance.now() + RESIZE_MS);
          window.clearTimeout(timer);
          timer = window.setTimeout(() => {
            header.removeAttribute('data-pf-resizing');
            measureHeader();
          }, RESIZE_MS);
        }).observe(sentinel);
      });
    },
  };

  /**
   * Height of the header's bar when compact. Measured on a hidden copy, so
   * the real header never changes size or starts a transition. Cached per
   * header width, since the bar can wrap differently at other widths.
   */
  const compactBarHeight = (header) => {
    const width = header.getBoundingClientRect().width;
    if (width !== compactBar.width) {
      const copy = header.cloneNode(true);
      copy.classList.add(COMPACT);
      copy.classList.remove('sticky-top');
      copy.querySelectorAll('[id]').forEach((el) => el.removeAttribute('id'));
      copy.setAttribute('aria-hidden', 'true');
      copy.inert = true;
      copy.style.cssText = `position:absolute;top:0;left:0;width:${width}px;visibility:hidden;pointer-events:none`;
      header.after(copy);
      // A new element has no previous style to transition from, so this
      // is already the final compact height.
      const bar = copy.querySelector('.navbar') || copy;
      compactBar = { width, height: bar.getBoundingClientRect().height };
      copy.remove();
    }
    return compactBar.height;
  };

  // For scripts that scroll past the compact point and need to know where
  // the header will end (landing-snap.js), before it has shrunk.
  Drupal.palefireCompactHeaderHeight = () => {
    const header = document.querySelector('.pf-header');
    return header ? compactBarHeight(header) : 0;
  };

  /**
   * Scrolls the page to `to` in one calm glide, then calls `done`. Used by
   * the landing's lead/map snap (landing-snap.js) and the TOC's jumps
   * (modular-toc.js).
   *
   * The browser's own smooth scroll is front-loaded (measured in Chromium:
   * 620 of 742px in about 280ms, then a crawl of over a second for the
   * rest): the landing hero's map reveal (_landing-hero.scss, driven by the
   * scroll) played as a flash and then a slow settle. This eases in and out
   * over about a second (an ease-in-out cubic, 600-1100ms by distance).
   * Each frame scrolls instantly, so the CSS smooth scroll doesn't animate
   * on top of it, and CSS scroll snapping is off for the glide: after an
   * instant scroll near a snap point the browser snapped the rest of the
   * way at once, a jump mid-glide.
   *
   * Instant with prefers-reduced-motion and the Settings drawer's "Reduce
   * motion". With `interruptible`, a wheel, touch or key press stops it
   * where it is (and still calls `done`), so it never fights the reader;
   * the landing's snap leaves it off, as it swallows a gesture's trailing
   * wheel events on purpose.
   */
  Drupal.palefireGlide = (to, done = () => {}, { interruptible = false } = {}) => {
    const root = document.documentElement;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches
      || root.classList.contains('pf-a11y-motion');
    if (reduce) {
      window.scrollTo({ top: to, behavior: 'instant' });
      done();
      return;
    }
    const from = window.scrollY;
    const distance = to - from;
    const duration = Math.min(1100, Math.max(600, 350 + Math.abs(distance) * 0.85));
    const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
    const stop = new AbortController();
    let start = 0;
    let frameId = 0;
    const end = () => {
      stop.abort();
      window.cancelAnimationFrame(frameId);
      root.style.scrollSnapType = '';
      done();
    };
    if (interruptible) {
      ['wheel', 'touchstart', 'keydown'].forEach((type) => {
        window.addEventListener(type, end, { passive: true, signal: stop.signal });
      });
    }
    root.style.scrollSnapType = 'none';
    const frame = (now) => {
      start = start || now;
      const t = Math.min(1, (now - start) / duration);
      window.scrollTo({ top: from + distance * ease(t), behavior: 'instant' });
      if (t < 1) {
        frameId = window.requestAnimationFrame(frame);
      }
      else {
        end();
      }
    };
    frameId = window.requestAnimationFrame(frame);
  };

  // Measured with every other component (Drupal.palefireMeasure): the
  // distance, or null to clear it.
  const measureCompactAfter = () => {
    compactAfterFrame = 0;
    const header = document.querySelector('.pf-header');
    const sentinel = document.querySelector('.pf-header-sentinel');
    if (!header || !sentinel || alwaysCompact(header)) {
      return null;
    }
    const sidebar = document.querySelector('.pf-modular__sidebar');
    if (!sidebar || window.getComputedStyle(sidebar).position !== 'sticky') {
      return { sentinel, distance: null };
    }
    // The sidebar's place in the page is the top of its grid. Measured on
    // the grid because a stuck sidebar reports where it is drawn, not where
    // it sits in the page.
    const place = sidebar.parentElement.getBoundingClientRect().top - sentinel.getBoundingClientRect().top;
    return { sentinel, distance: Math.max(Math.ceil(place - compactBarHeight(header)), 0) };
  };
  const applyCompactAfter = (result) => {
    if (!result) {
      return;
    }
    if (result.distance === null) {
      result.sentinel.style.removeProperty('--pf-compact-after');
    }
    else {
      result.sentinel.style.setProperty('--pf-compact-after', `${result.distance}px`);
    }
  };

  const scheduleCompactAfter = () => {
    if (!compactAfterFrame) {
      compactAfterFrame = 1;
      Drupal.palefireMeasure(measureCompactAfter, applyCompactAfter);
    }
  };

  /**
   * Keeps the header expanded until the modular TOC sidebar can follow it
   * up to the compact bar.
   *
   * A sticky element never moves above its own place in the page. The
   * sidebar's place is below the expanded header and the breadcrumb, so its
   * top edge only reaches the compact bar's bottom edge once the page has
   * scrolled that far. If the header shrank sooner, the sidebar stayed where
   * it was, leaving a gap under the bar until the page scrolled further.
   * This sets --pf-compact-after on .pf-header-sentinel to that scroll
   * distance. $pf-header-compact-after is still the minimum. Runs again on
   * every Swup visit, because the sidebar and breadcrumb are part of each
   * page.
   */
  Drupal.behaviors.palefireCompactAfter = {
    attach(context) {
      once('pf-compact-after', 'html').forEach(() => {
        window.addEventListener('resize', scheduleCompactAfter, { passive: true });
        if (document.fonts) {
          document.fonts.ready.then(() => {
            compactBar.width = -1;
            scheduleCompactAfter();
          });
        }
      });
      once('pf-compact-after', '.pf-body--modular', context).forEach((body) => {
        if ('ResizeObserver' in window) {
          // The breadcrumb, and anything else above the sidebar, moves its
          // place in the page.
          const observer = new ResizeObserver(scheduleCompactAfter);
          observer.observe(body);
          const crumb = body.parentElement.querySelector(':scope > .pf-breadcrumb');
          if (crumb) {
            observer.observe(crumb);
          }
        }
      });
      scheduleCompactAfter();
    },
  };

  /**
   * Full-page backgrounds: the first section's background image or video
   * reaches up under the top bar (--pf-bleed-block-start in _modular.scss).
   * Measures the distance from the top of the page to that section, so the
   * background also covers a breadcrumb, page title or tabs printed above
   * it. Both points scroll with the page, and the compact header keeps the
   * page from moving, so the value only changes when the layout does.
   * .pf-body is replaced on every Swup visit, so this re-runs per page.
   */
  Drupal.behaviors.palefireBleedOffset = {
    attach(context) {
      once('pf-bleed-offset', '.pf-body--modular', context).forEach((body) => {
        const section = body.querySelector('.pf-sections > .pf-section:first-child');
        const pageTop = document.querySelector('.pf-header-sentinel');
        if (!section || !pageTop) {
          return;
        }
        const measure = () => section.getBoundingClientRect().top - pageTop.getBoundingClientRect().top;
        const apply = (offset) => {
          section.style.setProperty('--pf-bleed-block-start', `${Math.max(Math.round(offset), 0)}px`);
        };
        const update = () => apply(measure());
        // First measured with every other component (Drupal.palefireMeasure),
        // before the page is drawn.
        Drupal.palefireMeasure(measure, apply);
        if ('ResizeObserver' in window) {
          // .pf-body resizes when the window does, and when anything above
          // the section (title, tabs, messages) changes height. The
          // breadcrumb sits outside it, so it is watched separately.
          const observer = new ResizeObserver(update);
          observer.observe(body);
          const crumb = body.parentElement.querySelector(':scope > .pf-breadcrumb');
          if (crumb) {
            observer.observe(crumb);
          }
        }
      });
    },
  };

  /**
   * The mobile menu drawer (#pf-primary-menu, a Bootstrap offcanvas below
   * lg). Bootstrap handles Escape, the focus trap and returning focus to
   * the Menu button. This adds:
   * - <html data-pf-panel="menu"> while it is open, so the backdrop is the
   *   same wash of the page color as the utility drawers'
   *   (_utility-panels.scss).
   * - The sections as an accordion: each section's heading button
   *   (.pf-primary-nav__heading, menu--main.html.twig) shows or hides its
   *   pages underneath it. Several can be open at once.
   * The header sits outside Swup's container, so this runs once.
   */
  Drupal.behaviors.palefireMenuDrawer = {
    attach(context) {
      once('pf-menu-drawer', '#pf-primary-menu', context).forEach((drawer) => {
        drawer.addEventListener('show.bs.offcanvas', () => {
          root.dataset.pfPanel = 'menu';
        });
        drawer.addEventListener('hidden.bs.offcanvas', () => {
          if (root.dataset.pfPanel === 'menu') {
            delete root.dataset.pfPanel;
          }
        });
        drawer.addEventListener('click', (event) => {
          const heading = event.target.closest('.pf-primary-nav__heading');
          if (heading && drawer.contains(heading)) {
            heading.setAttribute('aria-expanded', heading.getAttribute('aria-expanded') === 'true' ? 'false' : 'true');
          }
        });
      });
    },
  };

  /**
   * Guide accordions: numbers each panel's blocks (the text's paragraphs,
   * lists and tables, then each resource) in page order, so they fade in
   * one after another when the accordion opens (.pf-seq / --pf-seq,
   * _guide.scss). Capped at 5: anything later arrives with the sixth.
   */
  Drupal.behaviors.palefireAccordionSequence = {
    attach(context) {
      once('pf-accordion-seq', '.pf-accordion__panel', context).forEach((panel) => {
        const blocks = panel.querySelectorAll(':scope > .pf-guide-prose > *, :scope > .pf-resources > li, :scope > :not(.pf-guide-prose, .pf-resources)');
        blocks.forEach((block, i) => {
          block.classList.add('pf-seq');
          block.style.setProperty('--pf-seq', String(Math.min(i, 5)));
        });
      });
    },
  };

  /**
   * Opens a utility drawer over the open menu drawer, keeping the menu
   * underneath (Bootstrap would close it: one offcanvas at a time). While
   * it is up, <html class="pf-over-menu"> lifts the drawer and its backdrop
   * above the menu and makes it as wide as the menu, so it reads as a page
   * inside the menu: it slides in from the right while the menu's contents
   * ease left and fade (.pf-menu-covered, _utility-panels.scss). "‹ Menu",
   * Escape or a tap on the backdrop go back to the menu: focus returns to
   * the tile that opened it, and the menu's focus trap (Bootstrap keeps
   * one active at a time) is restored. Its × closes both drawers, sliding
   * them out together, and focus goes to the Menu button.
   */
  function openOverMenu(panel, tile) {
    const bs = window.bootstrap;
    const menu = document.getElementById('pf-primary-menu');
    const back = panel.querySelector('[data-pf-panel-back]');
    let closeAll = false;

    const onBack = () => bs.Offcanvas.getOrCreateInstance(panel).hide();
    const onClose = (event) => {
      if (event.target.closest('[data-bs-dismiss="offcanvas"]')) {
        closeAll = true;
        root.classList.add('pf-menu-closing');
        const menuDrawer = menu && bs.Offcanvas.getInstance(menu);
        if (menuDrawer) {
          menu.addEventListener('hidden.bs.offcanvas', () => {
            root.classList.remove('pf-menu-covered');
            const toggle = document.querySelector('[data-bs-target="#pf-primary-menu"]');
            if (toggle) {
              toggle.focus();
            }
          }, { once: true });
          menuDrawer.hide();
        }
      }
    };
    // Going back: the menu returns as the drawer starts to leave.
    const onHide = (event) => {
      if (event.target === panel && !closeAll) {
        root.classList.remove('pf-menu-covered');
      }
    };

    const onHidden = (event) => {
      if (event.target !== panel) {
        return;
      }
      document.removeEventListener('hidden.bs.offcanvas', onHidden);
      panel.removeEventListener('hide.bs.offcanvas', onHide);
      panel.removeEventListener('click', onClose);
      if (back) {
        back.removeEventListener('click', onBack);
        back.hidden = true;
      }
      // Back to its usual start (off to the left) with no transition.
      panel.style.transition = 'none';
      root.classList.remove('pf-over-menu', 'pf-menu-closing');
      panel.getBoundingClientRect();
      panel.style.transition = '';
      const menuDrawer = menu && bs.Offcanvas.getInstance(menu);
      if (closeAll || !menuDrawer || !menu.classList.contains('show')) {
        return;
      }
      // Back on the menu: its backdrop wash, its focus trap, the tile.
      root.dataset.pfPanel = 'menu';
      const trap = menuDrawer._focustrap;
      if (trap && trap.activate) {
        trap.deactivate();
        trap.activate();
      }
      tile.focus();
    };

    // Pause the menu's focus trap first: the drawer's own trap focuses
    // the drawer before it takes over, and the menu's would pull focus
    // back into the menu.
    const menuDrawer = menu && bs.Offcanvas.getInstance(menu);
    if (menuDrawer && menuDrawer._focustrap) {
      menuDrawer._focustrap.deactivate();
    }

    if (back) {
      back.hidden = false;
      back.addEventListener('click', onBack);
    }
    panel.addEventListener('click', onClose);
    panel.addEventListener('hide.bs.offcanvas', onHide);
    // Move the drawer to its new start (off to the right) without a
    // transition, and settle it there before Bootstrap slides it in, or
    // it would come from the left.
    panel.style.transition = 'none';
    root.classList.add('pf-over-menu', 'pf-menu-covered');
    panel.getBoundingClientRect();
    panel.style.transition = '';
    // On document, so it runs after the drawer's own hidden handlers
    // (utility-panels.js clears data-pf-panel there).
    document.addEventListener('hidden.bs.offcanvas', onHidden);
    // Through utility-panels.js where it is loaded: a panel last opened
    // from lg up has a modeless instance, made modal again here.
    (Drupal.palefirePanel ? Drupal.palefirePanel(panel) : bs.Offcanvas.getOrCreateInstance(panel)).show(tile);
    // Its backdrop was just added (Bootstrap appends it synchronously):
    // lift it over the menu, so the menu dims under the new layer.
    const backdrops = document.querySelectorAll('.offcanvas-backdrop');
    if (backdrops.length) {
      backdrops[backdrops.length - 1].classList.add('pf-backdrop--over-menu');
    }
  }

  /**
   * Mobile menu quick links. Below lg the header bar keeps only Search and
   * the Menu button; the other utility icons (Hours, Ask Us, My Accounts,
   * Settings) are copied into the menu drawer as labelled tiles. A tile
   * opens its drawer over the menu (openOverMenu), not in its place, so
   * people can go back to the menu. The bar icons are hidden only once the
   * copies exist (.pf-header--actions-in-menu), so without JavaScript
   * nothing goes missing (and a tile is still a link to its page). The
   * header sits outside Swup's container, so this runs once per page load.
   */
  Drupal.behaviors.palefireMenuActions = {
    attach(context) {
      once('pf-menu-actions', '[data-pf-menu-actions]', context).forEach((nav) => {
        const header = nav.closest('.pf-header');
        const list = nav.querySelector('.pf-menu-actions__list');
        if (!header || !list) {
          return;
        }
        header.querySelectorAll('.pf-utility-nav .pf-utility-nav__link').forEach((link) => {
          if (link.dataset.pfPanelTrigger === 'search') {
            return;
          }
          const copy = link.cloneNode(true);
          copy.className = 'pf-menu-actions__link';
          copy.removeAttribute('id');
          // Opened by openOverMenu, not Bootstrap's data API (which would
          // close the menu first).
          if (copy.hasAttribute('data-bs-toggle')) {
            copy.dataset.pfOverMenu = copy.getAttribute('data-bs-target') || '';
            copy.removeAttribute('data-bs-toggle');
            copy.removeAttribute('data-bs-target');
          }
          const label = copy.querySelector('.pf-utility-nav__label');
          if (label) {
            label.className = 'pf-menu-actions__label';
          }
          const item = document.createElement('li');
          item.className = 'pf-menu-actions__item';
          item.appendChild(copy);
          list.appendChild(item);
        });
        if (list.children.length) {
          nav.hidden = false;
          header.classList.add('pf-header--actions-in-menu');
        }
        list.addEventListener('click', (event) => {
          const tile = event.target.closest('[data-pf-over-menu]');
          const panel = tile && tile.dataset.pfOverMenu ? document.querySelector(tile.dataset.pfOverMenu) : null;
          if (!panel || !window.bootstrap) {
            return;
          }
          event.preventDefault();
          // On phones with the mobile dock, Hours is the dock's week: the
          // menu closes and the dock opens it (dock.js).
          if (panel.id === 'pf-panel-hours' && Drupal.palefireDock && Drupal.palefireDock.openHours()) {
            const menu = document.getElementById('pf-primary-menu');
            const menuDrawer = menu && window.bootstrap.Offcanvas.getInstance(menu);
            if (menuDrawer) {
              menuDrawer.hide();
            }
            return;
          }
          openOverMenu(panel, tile);
        });
      });
    },
  };

  /**
   * Analytics: which controls people use. An element marked
   * data-pf-track="<component>" sends one "pf_interaction" event to Google Tag
   * Manager's dataLayer (pf_component, pf_action) when a link, button or tab
   * inside it is used, or a radio, checkbox or select inside it changes. The
   * action is the control's data-pf-track-action, a map room's
   * data-map-region, the marked element's own data-pf-track-action (one name
   * for all its links, as the dock's contents), or the control's visible
   * words; for a choice, its name and value
   * ("theme twilight", "pf-a11y-motion on"). Never the contents of a text
   * field. Only when GTM is on the page. Drupal.palefireTrack() sends one by
   * hand (the Ask form, once its question is sent).
   */
  const track = (component, action) => {
    if (Array.isArray(window.dataLayer) && component && action) {
      window.dataLayer.push({
        event: 'pf_interaction',
        pf_component: String(component).slice(0, 40),
        pf_action: String(action).slice(0, 60),
      });
    }
  };
  Drupal.palefireTrack = track;
  // Visible words: the text without screen-reader-only notes such as "(opens
  // in a new tab)"; a control with no visible words falls back to its name.
  const words = (el) => {
    let text = el.textContent || '';
    el.querySelectorAll('.visually-hidden').forEach((note) => {
      text = text.replace(note.textContent, '');
    });
    return text.replace(/\s+/g, ' ').trim() || (el.getAttribute('aria-label') || el.textContent || '').replace(/\s+/g, ' ').trim();
  };
  once('pf-track', 'html').forEach(() => {
    // Capture, so a component that stops a click still counts.
    document.addEventListener('click', (event) => {
      const el = event.target instanceof Element ? event.target.closest('a, button, [role="button"], [role="tab"]') : null;
      const scope = el && el.closest('[data-pf-track]');
      if (scope) {
        track(scope.dataset.pfTrack, el.dataset.pfTrackAction || el.dataset.mapRegion || scope.dataset.pfTrackAction || words(el));
      }
    }, true);
    document.addEventListener('change', (event) => {
      const input = event.target;
      const scope = input instanceof Element ? input.closest('[data-pf-track]') : null;
      if (!scope || !input.name || !(input.type === 'radio' || input.type === 'checkbox' || input.tagName === 'SELECT')) {
        return;
      }
      track(scope.dataset.pfTrack, `${input.name} ${input.type === 'checkbox' ? (input.checked ? 'on' : 'off') : input.value}`);
    }, true);
  });
})(Drupal, once);
