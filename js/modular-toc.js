/**
 * @file
 * Palefire live table of contents for modular_page.
 *
 * Rewrite of the Origami TOC in bento.js. Changes from that version:
 * - Top-level links are rendered on the server (palefire_modular TOC
 *   block), so they exist without JS and the ids are stable. Only the
 *   h3 sub-links are added here: every h3 on modes the block lists under
 *   "Include h3 sub-links on these modes" (depth 2), and on any other mode
 *   just the h3s that opt in with data-toc (the landing search and building
 *   map headings), so those show up whatever the page's mode.
 * - The active section is whichever one crosses a fixed "activation line"
 *   (ACTIVATION_LINE of the viewport below the sticky header). Origami
 *   used threshold 0.6, which a section taller than ~1.67 viewports can
 *   never reach, so tall sections never became active.
 * - No jQuery, no Bootstrap Collapse, no MutationObserver. Sub-lists
 *   expand with CSS, and the indicator moves only when the active link
 *   changes or the list resizes, not on every scroll event.
 * - Indicator: as in Origami, the gold bar covers the whole active item,
 *   meaning the section link plus its open sub-list, so it slides between
 *   sections and grows or shrinks as sub-lists open and close. Origami
 *   re-measured on every scroll and class change, so the bar trailed the
 *   Bootstrap collapse animation. This version works out where the item
 *   will be once the open/close finishes and animates there with the same
 *   duration and easing as the sub-list (--pf-toc-speed / --pf-toc-ease),
 *   so the two move together.
 * - Section changes are announced with a `palefire:sectionchange` event
 *   rather than body-class rewriting, so dark mode, background crossfades
 *   and similar features can subscribe on their own.
 * - Dark chrome (Origami body.dark-mode): while a dark section is active
 *   the TOC sidebar AND the top bar switch to their dark palette. See
 *   applyChromeTheme() at the bottom of this file.
 * - Initial state is set directly. Origami's DOMContentLoaded listener
 *   was registered inside jQuery-ready, after that event had already
 *   fired, so it never ran.
 * - Swup: the TOC detaches cleanly on 'unload' (observers and window
 *   listeners are removed), so a page that has been swapped out can no
 *   longer fire section changes or leave the header dark.
 */
(function (Drupal, once) {
  'use strict';

  // How far down the viewport (below the header) a section must reach to
  // turn active: three-quarters, on every screen. A section (its TOC link,
  // and on guides its lit heading) comes on as its heading arrives in the
  // lower part of the screen, not once it has climbed to the middle. (Was
  // 0.3, then 0.5 with 0.75 on portrait screens only.)
  const ACTIVATION_LINE = 0.75;
  // Depth 2: every h3, plus anything marked data-toc.
  const SUB_HEADING_SELECTOR = 'h3, [data-toc]';
  // Depth 1: only what asks to be listed (h3[data-toc], or any element with
  // data-toc such as the LibCal day carousel's next events).
  const OPT_IN_SELECTOR = '[data-toc]';
  const SKIP_SELECTOR = '[data-toc-skip]';
  // On the heading of the current section and sub-section, so the page can
  // mirror the TOC (guides color it like the active link, _guide.scss).
  const CURRENT_HEADING = 'is-toc-current';

  // nav element -> teardown function (see initToc()).
  const instances = new WeakMap();

  // Below lg the TOC is an offcanvas (#pf-modular-sidebar). While it is
  // open, <html data-pf-panel="toc"> gives its backdrop the same page-color
  // wash as the menu and utility drawers (_utility-panels.scss) instead of
  // Bootstrap's black. iOS Safari tints its bottom toolbar from the fixed
  // layer at the bottom of the screen and ignores that layer's opacity, so
  // the black backdrop painted the toolbar solid black (2026-10-17).
  // Delegated from the document: the offcanvas sits inside Swup's
  // container and is replaced on every visit; Bootstrap's events bubble.
  const TOC_DRAWER = 'pf-modular-sidebar';
  const ROOT = document.documentElement;

  function isTocDrawer(event) {
    return event.target instanceof Element && event.target.id === TOC_DRAWER;
  }

  document.addEventListener('show.bs.offcanvas', (event) => {
    if (isTocDrawer(event)) {
      ROOT.dataset.pfPanel = 'toc';
    }
  });

  document.addEventListener('hidden.bs.offcanvas', (event) => {
    if (isTocDrawer(event) && ROOT.dataset.pfPanel === 'toc') {
      delete ROOT.dataset.pfPanel;
    }
  });

  // A Swup visit can swap the drawer out while it is open, so no
  // hidden.bs.offcanvas fires: drop a flag no open drawer backs up.
  function clearStaleTocFlag() {
    if (ROOT.dataset.pfPanel === 'toc' && !document.querySelector('#' + TOC_DRAWER + '.show, #' + TOC_DRAWER + '.showing')) {
      delete ROOT.dataset.pfPanel;
    }
  }

  Drupal.behaviors.palefireModularToc = {
    attach(context) {
      clearStaleTocFlag();
      once('pf-toc', '[data-pf-toc]', context).forEach((nav) => {
        const teardown = initToc(nav);
        if (teardown) {
          instances.set(nav, teardown);
        }
      });
      // A page without a live TOC (not a modular_page, Form mode, or no
      // titled sections) must not inherit the previous page's dark chrome
      // after a Swup visit. The header lives outside #swup, so nothing else
      // resets it.
      if (!document.querySelector('[data-pf-toc]')) {
        applyChromeTheme(null);
      }
    },
    detach(context, settings, trigger) {
      if (trigger !== 'unload') {
        return;
      }
      once.remove('pf-toc', '[data-pf-toc]', context).forEach((nav) => {
        const teardown = instances.get(nav);
        if (teardown) {
          teardown();
        }
        instances.delete(nav);
      });
      // The chrome theme is not reset here: the incoming page sets it on
      // attach, so the header never flashes light between two dark pages.
    },
  };

  // Positions come from palefire.js's cache (Drupal.palefireLayout), not
  // from measuring every scroll frame, which forced a restyle and layout
  // of the page each time.
  const layout = Drupal.palefireLayout;

  function headerHeight() {
    return layout.header();
  }

  function initToc(nav) {
    const depth = parseInt(nav.dataset.depth || '1', 10);
    const list = nav.querySelector('.pf-toc__list');
    const rail = nav.querySelector('.pf-toc__rail') || list;
    const indicator = nav.querySelector('.pf-toc__indicator');
    const entries = [];

    nav.querySelectorAll('.pf-toc__link[href^="#"]').forEach((link) => {
      const section = document.getElementById(decodeURIComponent(link.hash.slice(1)));
      const li = link.closest('li');
      if (!section) {
        li.hidden = true;
        return;
      }
      const entry = { link: link, li: li, section: section, title: section.querySelector('.pf-section__title'), subs: [], subwrap: null, sublist: null };
      buildSubList(entry, depth > 1 ? SUB_HEADING_SELECTOR : OPT_IN_SELECTOR);
      entries.push(entry);
    });
    if (!entries.length) {
      applyChromeTheme(null);
      return null;
    }

    let active = null;
    let activeSub = null;

    // Exhibitions show one gallery at a time (js/exhibition.js): the others
    // are [hidden], and the title page, folded to a running head while a
    // gallery is open, is marked data-toc-inactive. The page-edge cases
    // below pick from what is shown. On every other page all are shown.
    const isShown = (entry) => !entry.section.closest('[hidden]') && !entry.section.hasAttribute('data-toc-inactive');
    const firstShown = () => entries.find(isShown) || entries[0];
    const lastShown = () => [...entries].reverse().find(isShown) || entries[entries.length - 1];
    let locked = false;
    let destroyed = false;
    // Removes every window listener added below in one go on teardown.
    const listeners = new AbortController();
    const { signal } = listeners;
    // <html> mirrors the open rail (.pf-toc-open) for the landing's
    // Contents crumb (_landing-features.scss), in place of
    // :root:has(.pf-toc.is-open), which re-checked the whole page.
    const openWatch = new MutationObserver(() => {
      ROOT.classList.toggle('pf-toc-open', nav.classList.contains('is-open'));
    });
    openWatch.observe(nav, { attributes: true, attributeFilter: ['class'] });

    /* ---------------- Active state ---------------- */

    function setActive(entry) {
      if (destroyed || !entry || entry === active) {
        return;
      }
      if (active) {
        active.li.classList.remove('is-active');
        active.link.removeAttribute('aria-current');
        if (active.title) {
          active.title.classList.remove(CURRENT_HEADING);
        }
        if (active.subwrap) {
          active.subwrap.inert = true;
        }
      }
      active = entry;
      entry.li.classList.add('is-active');
      entry.link.setAttribute('aria-current', 'location');
      if (entry.title) {
        entry.title.classList.add(CURRENT_HEADING);
      }
      if (entry.subwrap) {
        entry.subwrap.inert = false;
      }
      setActiveSub(null);
      queueIndicator();
      updateCrumb();

      // A link can point inside a section (the landing's "Home" and "Map",
      // PalefireHooks::heroTocIds()): the chrome follows the section that
      // holds it, and the index is that section's place on the page.
      const host = entry.section.closest('.pf-section') || entry.section;
      const sections = Array.from(document.querySelectorAll('.pf-sections > .pf-section'));
      const index = sections.includes(host) ? sections.indexOf(host) : entries.indexOf(entry);
      document.dispatchEvent(new CustomEvent('palefire:sectionchange', {
        detail: { id: host.id, index: index, section: host, nav: nav },
      }));
    }

    function setActiveSub(sub) {
      if (sub === activeSub) {
        return;
      }
      if (activeSub) {
        activeSub.link.classList.remove('is-active');
        activeSub.link.removeAttribute('aria-current');
        activeSub.heading.classList.remove(CURRENT_HEADING);
      }
      activeSub = sub;
      if (sub) {
        sub.link.classList.add('is-active');
        sub.link.setAttribute('aria-current', 'location');
        sub.heading.classList.add(CURRENT_HEADING);
      }
      queueIndicator();
    }

    /* ---------------- Section tracking ---------------- */

    // A zero-height root at the activation line. A section is active
    // while it spans the line, however tall it is.
    let observer = null;
    function observe() {
      if (destroyed) {
        return;
      }
      if (observer) {
        observer.disconnect();
      }
      const top = headerHeight() + (window.innerHeight - headerHeight()) * ACTIVATION_LINE;
      const bottom = window.innerHeight - top - 1;
      observer = new IntersectionObserver((records) => {
        if (locked) {
          return;
        }
        records.forEach((record) => {
          if (record.isIntersecting) {
            setActive(entries.find((e) => e.section === record.target));
          }
        });
      }, { rootMargin: -top + 'px 0px ' + -bottom + 'px 0px', threshold: 0 });
      entries.forEach((entry) => observer.observe(entry.section));
    }

    // Covers the page edges the line can't reach (a short last section,
    // the very top) and tracks h3s in the active section. A few rect reads
    // per frame for one section's headings is cheap.
    let ticking = false;
    function onScroll() {
      if (ticking) {
        return;
      }
      ticking = true;
      requestAnimationFrame(() => {
        ticking = false;
        if (locked || destroyed) {
          return;
        }
        if (window.scrollY <= 2) {
          setActive(firstShown());
        }
        else if (window.innerHeight + window.scrollY >= layout.pageHeight() - 2) {
          setActive(lastShown());
        }
        trackSubHeadings();
      });
    }

    // The entry's sub-heading at or above the line, or null. Reads
    // window.scrollY, which lays the page out if anything has changed since
    // it last was: ask before writing.
    function subAtLine(entry) {
      if (!entry || !entry.subs.length) {
        return null;
      }
      const line = headerHeight() + (window.innerHeight - headerHeight()) * ACTIVATION_LINE;
      let current = null;
      // data-toc-passive items (side-by-side carousel events) are listed
      // but never highlighted by scroll position.
      for (const sub of entry.subs) {
        if (sub.passive) {
          continue;
        }
        if (layout.top(sub.heading) <= line) {
          current = sub;
        }
        else {
          break;
        }
      }
      return current;
    }

    function trackSubHeadings() {
      if (!active || !active.subs.length) {
        return;
      }
      setActiveSub(subAtLine(active));
    }

    /* ---------------- Indicator ---------------- */

    // The bar covers only the link for what is on screen: the active h3
    // sub-link when there is one, otherwise the section link. It never
    // spans a whole open sub-list (2026-10-16), which made a tall,
    // unreadable bar on guide pages with many h3s.
    //
    // Its target is where that link will sit once every sub-list has
    // finished opening or closing, worked out from the current layout:
    //   section link: its current top, minus the sub-lists above it that
    //                 are still open or closing (they will end at 0).
    //   sub-link:     the same, plus the sub-list's start below the section
    //                 link, plus the sub-link's offset inside the list. The
    //                 list lays out at full height even while its grid row
    //                 is still opening, so that offset is already final.
    //   height:       the link's own height (one or two lines).
    // The bar's transform/height transitions share the sub-list's duration
    // and easing, so a jump into a newly opened list lands with the list.
    // Re-measuring partway through gives the same answer, so
    // ResizeObserver calls during the animation don't change its course.
    // Measured, then placed, with every other component's measurements
    // (Drupal.palefireMeasure, palefire.js), so a section change never
    // makes the browser lay the page out between other changes.
    let indicatorQueued = false;
    let readying = false;
    function queueIndicator() {
      if (indicatorQueued || !indicator || destroyed) {
        return;
      }
      indicatorQueued = true;
      Drupal.palefireMeasure(measureIndicator, placeIndicator);
    }

    // { top, height }, { hidden: true } or null (nothing to place).
    function measureIndicator() {
      indicatorQueued = false;
      if (!active || destroyed) {
        return null;
      }
      const railRect = rail.getBoundingClientRect();
      if (!railRect.height) {
        return { hidden: true };
      }
      const linkRect = active.link.getBoundingClientRect();
      let top = linkRect.top - railRect.top;
      for (const entry of entries) {
        if (entry === active) {
          break;
        }
        if (entry.subwrap) {
          top -= entry.subwrap.getBoundingClientRect().height;
        }
      }
      let height = linkRect.height;
      const sub = activeSub && active.subs.includes(activeSub) ? activeSub : null;
      if (sub && active.sublist) {
        const subRect = sub.link.getBoundingClientRect();
        top += active.subwrap.getBoundingClientRect().top - linkRect.top
          + subRect.top - active.sublist.getBoundingClientRect().top;
        height = subRect.height;
      }
      return { top, height };
    }

    function placeIndicator(spot) {
      if (!spot || destroyed) {
        return;
      }
      if (spot.hidden) {
        // Hidden (display: none). Start over without animating once the
        // TOC is shown again.
        nav.classList.remove('is-ready');
        return;
      }
      indicator.style.transform = 'translateY(' + Math.round(spot.top) + 'px)';
      indicator.style.height = Math.round(spot.height) + 'px';

      if (!nav.classList.contains('is-ready') && !readying) {
        // First placement: snap into place, then enable transitions from
        // the next frame (the place is drawn by then, so nothing slides).
        readying = true;
        requestAnimationFrame(() => {
          readying = false;
          if (!destroyed) {
            nav.classList.add('is-ready');
          }
        });
      }
    }

    /* ---------------- Clicks ---------------- */

    // The links are plain anchors, so without JS they jump as usual. With
    // it, a click doesn't add a history entry: the address still gets the
    // section's #hash (to share or reload), but replaced, so Back leaves the
    // page instead of stepping back through every jump. scrollIntoView()
    // keeps what the anchor did: the CSS smooth scroll (instant with
    // reduced motion) and each section's scroll-margin. JS also marks the
    // link active right away and holds tracking until the scroll settles,
    // so the highlight doesn't flicker through every section in between.
    // Modified clicks (new tab, new window) are left to the browser.
    // The first link (Home on the hero) and "Back to top" do the same
    // thing: the page's very top, and the address without a #hash.
    nav.addEventListener('click', (event) => {
      const link = event.target.closest('a[href^="#"]');
      if (!link) {
        return;
      }
      const plain = event.button === 0 && !(event.metaKey || event.ctrlKey || event.shiftKey || event.altKey);
      if (link.classList.contains('pf-toc__top') || link === entries[0].link) {
        if (plain) {
          event.preventDefault();
          history.replaceState(history.state, '', location.pathname + location.search);
        }
        setActive(firstShown());
        setActiveSub(null);
        closeOffcanvas(nav);
        if (plain) {
          hushPeek();
          glideTo(0, () => {});
        }
        else {
          lockUntilScrollEnds(() => {});
        }
        return;
      }
      const entry = entries.find((e) => e.link === link || e.subs.some((s) => s.link === link));
      if (!entry) {
        return;
      }
      const target = document.getElementById(decodeURIComponent(link.hash.slice(1)));
      const jump = target && plain;
      if (jump) {
        event.preventDefault();
        history.replaceState(history.state, '', link.hash);
        hushPeek();
      }
      setActive(entry);
      setActiveSub(entry.subs.find((s) => s.link === link) || null);
      const arrived = () => {
        const heading = target && (target.matches('h1, h2, h3') ? target : target.querySelector('h2'));
        if (heading) {
          heading.focus({ preventScroll: true });
        }
      };
      if (!jump) {
        lockUntilScrollEnds(arrived);
      }
      closeOffcanvas(nav);
      // After the phone drawer has started closing, as the anchor's own
      // jump did. Worked out here rather than with scrollIntoView(), so
      // every section lands the same way:
      // - Under the header as it will be on arrival. The scroll-padding
      //   is the header's height now: from the top of the page that is the
      //   full header, which then shrinks on the way down, so a section
      //   that isn't a snap point (nothing re-aligns it) stopped lower by
      //   the difference. Past the point where the header compacts
      //   (.pf-header-sentinel, palefire.js) it aims under the compact one.
      // - At its place: a target inside the hero's map (its heading) may be
      //   drawn higher while the map reveals itself (_landing-hero.scss).
      // - An event (Events carousel) lands on its day: its date, weather
      //   and image card, not its row, which sits at the card's foot.
      // Each target's scroll-margin still applies; the scroll itself is the
      // eased glide (glideTo).
      if (jump) {
        const map = target.closest('.pf-landing__visit > .pf-map');
        const by = map ? map.getBoundingClientRect().top - map.parentElement.getBoundingClientRect().top : 0;
        const margin = parseFloat(getComputedStyle(target).scrollMarginTop) || 0;
        // (A day that isn't the slide on screen has no box: the carousel then.)
        const day = target.closest('.libcal-day');
        const place = day ? (day.getClientRects().length ? day : day.closest('.libcal-day-carousel')) : target;
        const at = (head) => window.scrollY + place.getBoundingClientRect().top - by - head - margin;
        const now = parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 0;
        const compact = (Drupal.palefireCompactHeaderHeight && Drupal.palefireCompactHeaderHeight()) || 0;
        const sentinel = document.querySelector('.pf-header-sentinel');
        let top = at(now);
        if (compact && sentinel && at(compact) > sentinel.offsetHeight) {
          top = at(compact);
        }
        glideTo(Math.max(0, top), arrived);
      }
    }, { signal });

    // TOC jumps glide like the landing's snap (Drupal.palefireGlide,
    // palefire.js): one calm ease-in-out instead of the browser's
    // front-loaded smooth scroll, stopped by a wheel, touch or key press.
    // Tracking holds until the glide ends (scrollend would fire after each
    // of its frames), then `done` runs. Without the helper, the browser's
    // smooth scroll and the usual lock.
    function glideTo(top, done) {
      if (!Drupal.palefireGlide) {
        lockUntilScrollEnds(done);
        window.scrollTo({ top });
        return;
      }
      locked = true;
      Drupal.palefireGlide(top, () => {
        locked = false;
        if (!destroyed) {
          done();
        }
      }, { interruptible: true });
    }

    function lockUntilScrollEnds(done) {
      locked = true;
      let timer = null;
      const finish = () => {
        window.removeEventListener('scrollend', finish);
        window.removeEventListener('scroll', debounce);
        clearTimeout(timer);
        locked = false;
        if (!destroyed) {
          done();
        }
      };
      // `scrollend` where supported, otherwise a scroll debounce.
      const debounce = () => {
        clearTimeout(timer);
        timer = setTimeout(finish, 150);
      };
      if ('onscrollend' in window) {
        window.addEventListener('scrollend', finish, { once: true, signal });
      }
      else {
        window.addEventListener('scroll', debounce, { passive: true, signal });
      }
      timer = setTimeout(finish, 1200);
    }

    /* ---------------- Reading rail ---------------- */

    // lg and up, on every mode but guides, the TOC is a rail at the page
    // edge instead of a sidebar (_toc-rail.scss; page.html.twig puts
    // .pf-modular--toc-rail on the row). One segment per section, as long
    // as the section is, filled as far as the activation line has read
    // into it (--pf-rail-p). When the segments can't all be 24px tall
    // (2.5.8), they become even ticks (.pf-toc--ticks).
    // The current section's name shows beside its segment only while its
    // heading rises from the activation line to PEEK_END of the screen
    // (--pf-rail-peek: full for the first half of the way, fading to 0 over
    // the second), so it never sits over the text being read. It stays
    // hidden where it would cover text (a section too short for its heading
    // to rise, at the page's foot), and after a jump (a TOC link, an
    // address with a #hash) until the reader scrolls PEEK_SLACK px: they
    // just chose that section. Hover, focus and a first tap open the index
    // panel (buildPanel()).
    const PEEK_END = 0.45;
    const PEEK_SLACK = 48;
    const PEEK_OVER = 'p, li, dt, dd, h1, h2, h3, h4, h5, h6, blockquote, figcaption, td, th';
    const RAIL_MIN = 28; // a 24px target plus the 4px gap
    // How long the names stay after the pointer leaves the rail (ms), so
    // slipping off a row doesn't close them. A timer, not a CSS delay:
    // Reduce motion zeroes transition delays (_a11y-settings.scss).
    const RAIL_HOLD = 400;
    const railRow = nav.closest('.pf-modular--toc-rail');
    const railMedia = window.matchMedia('(min-width: 992px)');
    const railOn = () => !!railRow && railMedia.matches && ROOT.dataset.pfMode !== 'guide';
    let railTicking = false;
    let railFrame = false;
    let lastPointer = 'mouse';
    let holdTimer = 0;
    let panelList = null; // the index panel's list (buildPanel())
    let dismissedOn = null; // the entry the pointer was on when the panel closed
    let hushed = false;
    let hushedAt = null; // where the jump landed (null while it glides)
    let railPeek = null; // --pf-rail-peek as last written

    // What each segment stands for on the page: from its section's top to
    // the next shown section's top (the last, to its own foot), so the rail
    // reads straight down even where sections nest. Oral History's lead
    // (#home) holds Start your research (the Quick Start) and, after it, the
    // series: measured as boxes, Home ran past Start and Start showed read
    // while Home was still being read. Now Home ends where Start begins and
    // Start runs on to Hours. A section whose next one starts above it (out
    // of order) keeps its own box. boxOf gives a box in page coordinates.
    function railSpans(boxOf) {
      const boxes = entries.map((entry) => (isShown(entry) ? boxOf(entry.section) : null));
      return boxes.map((box, i) => {
        if (!box || !box.height) {
          return box;
        }
        const next = boxes.slice(i + 1).find((other) => other && other.height);
        const end = next && next.top > box.top ? next.top : box.top + box.height;
        return { top: box.top, height: Math.max(1, end - box.top) };
      });
    }

    // Weights from the sections' heights, on load and when they resize,
    // never on scroll.
    // In two rounds of Drupal.palefireMeasure (palefire.js), both in the
    // same frame and with every other component: the sections' heights
    // give the segments their weights, then the segments' places give each
    // name its room.
    let railReady = false;
    function readRail() {
      railFrame = false;
      if (destroyed || !railOn()) {
        return null;
      }
      return {
        spans: railSpans((el) => {
          const rect = el.getBoundingClientRect();
          return { top: rect.top + window.scrollY, height: rect.height };
        }),
        listHeight: list.clientHeight,
      };
    }

    function weighRail(read) {
      if (!read || destroyed) {
        return;
      }
      const shown = entries.filter((entry) => !entry.li.hidden);
      shown.forEach((entry, i) => {
        // A gallery that isn't open (exhibitions) has no height: give it a
        // screen's worth, so it still has a segment to aim at.
        const span = read.spans[entries.indexOf(entry)];
        const height = isShown(entry) && span ? span.height : window.innerHeight;
        entry.li.style.setProperty('--pf-rail-w', Math.max(1, Math.round(height)));
        entry.li.style.setProperty('--pf-rail-i', i);
      });
      nav.classList.toggle('pf-toc--ticks', shown.length * RAIL_MIN > read.listHeight);
      // The current name runs down beside the rail from its segment's top:
      // it may take what's left of the rail (--pf-rail-room), no more.
      Drupal.palefireMeasure(() => {
        if (destroyed) {
          return null;
        }
        const bottom = list.getBoundingClientRect().bottom;
        return {
          rooms: shown.map((entry) => Math.max(0, Math.floor(bottom - entry.li.getBoundingClientRect().top))),
          fill: readRailFill(),
        };
      }, (rail) => {
        if (!rail || destroyed) {
          return;
        }
        shown.forEach((entry, i) => {
          entry.li.style.setProperty('--pf-rail-room', `${rail.rooms[i]}px`);
        });
        paintRail(rail.fill);
        // Transitions on once the first sizes are drawn (.is-rail-ready),
        // so the segments don't animate in on load.
        if (!railReady) {
          railReady = true;
          requestAnimationFrame(() => nav.classList.add('is-rail-ready'));
        }
      });
    }

    function queueRail() {
      if (!railFrame && !destroyed) {
        railFrame = true;
        Drupal.palefireMeasure(readRail, weighRail);
      }
    }

    // Runs every scroll frame. Everything is read first (rects, scrollY,
    // the peek's hit test) and only what changed is written after, so the
    // frame never forces a style or layout pass of its own.
    function updateRail() {
      railTicking = false;
      paintRail(readRailFill());
    }

    // The rail's fills and the name's peek, or null while there is no rail.
    function readRailFill() {
      if (destroyed || !railOn()) {
        return null;
      }
      const head = headerHeight();
      const span = window.innerHeight - head;
      const line = head + span * ACTIVATION_LINE;
      const spans = railSpans((el) => layout.box(el));
      const fills = spans.map((box) => (box && box.height ? Math.min(1, Math.max(0, (line - (box.top - window.scrollY)) / box.height)) : 0));
      let peek = 0;
      if (active && isShown(active)) {
        const top = layout.top(active.title || active.section);
        const end = head + span * PEEK_END;
        peek = Math.min(1, Math.max(0, (top - end) / ((line - end) / 2)));
        // Not yet at the line (the first section on load, a section made
        // current at the page's foot): nothing to announce.
        if (top > line) {
          peek = 0;
        }
      }
      if (hushed) {
        if (locked) {
          hushedAt = null;
        }
        else if (hushedAt === null) {
          hushedAt = window.scrollY;
        }
        else if (Math.abs(window.scrollY - hushedAt) > PEEK_SLACK) {
          hushed = false;
        }
      }
      // The landing bar names the section instead (crumb, below).
      if (crumb || hushed || (peek > 0 && peekCovers(active))) {
        peek = 0;
      }
      return { fills, peek };
    }

    function paintRail(fill) {
      if (!fill || destroyed) {
        return;
      }
      const { fills, peek } = fill;
      entries.forEach((entry, i) => {
        const p = fills[i].toFixed(3);
        const read = fills[i] >= 1;
        const current = entry === active;
        if (entry.railP !== p) {
          entry.railP = p;
          entry.li.style.setProperty('--pf-rail-p', p);
        }
        if (entry.railRead !== read || entry.railCurrent !== current) {
          entry.railRead = read;
          entry.railCurrent = current;
          entry.li.classList.toggle('is-read', read);
          if (entry.row) {
            entry.row.classList.toggle('is-read', read);
            entry.row.classList.toggle('is-current', current);
          }
        }
      });
      const peekValue = peek.toFixed(3);
      if (railPeek !== peekValue) {
        railPeek = peekValue;
        nav.style.setProperty('--pf-rail-peek', peekValue);
      }
    }

    function hushPeek() {
      hushed = true;
      hushedAt = null;
    }

    // Whether the current name, beside its segment, would sit over text:
    // sampled down its middle, as it runs vertically (the label lets the
    // pointer through, so the hit is what lies under it).
    function peekCovers(entry) {
      const label = entry.link.querySelector('.pf-toc__label');
      if (!label) {
        return false;
      }
      const box = label.getBoundingClientRect();
      const x = box.left + box.width / 2;
      return [0.05, 0.35, 0.65, 0.95].some((at) => {
        const hit = document.elementFromPoint(x, box.top + box.height * at);
        return !!hit && !nav.contains(hit) && !!hit.closest(PEEK_OVER);
      });
    }

    function onRailScroll() {
      if (!railTicking) {
        railTicking = true;
        requestAnimationFrame(updateRail);
      }
    }

    if (railRow) {
      // The label is its own element, so the link can be the segment's
      // whole height and the name can sit beside it.
      entries.forEach((entry) => {
        if (!entry.link.querySelector('.pf-toc__label')) {
          const label = document.createElement('span');
          label.className = 'pf-toc__label';
          label.append(...entry.link.childNodes);
          entry.link.append(label);
        }
      });
      buildPanel();
      window.addEventListener('scroll', onRailScroll, { passive: true, signal });
      window.addEventListener('resize', queueRail, { passive: true, signal });
      railMedia.addEventListener('change', queueRail, { signal });
      document.addEventListener('palefire:tocrefresh', queueRail, { signal });
      // The observer can change the section after the last scroll frame.
      document.addEventListener('palefire:sectionchange', (event) => {
        if (event.detail.nav === nav) {
          onRailScroll();
        }
      }, { signal });
      Drupal.palefireFontsLoaded(queueRail);

      // Touch (iPad landscape, touch laptops) has no hover: the first tap
      // opens the panel, the next follows a link. A tap elsewhere, Esc or
      // following a link closes it.
      nav.addEventListener('pointerdown', (event) => {
        lastPointer = event.pointerType;
      }, { signal });
      nav.addEventListener('click', (event) => {
        if (!railOn() || !event.target.closest('.pf-toc__link')) {
          return;
        }
        if (lastPointer === 'touch' && !nav.classList.contains('is-open')) {
          event.preventDefault();
          event.stopImmediatePropagation();
          nav.classList.add('is-open');
          revealRow(entries.find((entry) => entry.link === event.target.closest('.pf-toc__link')));
          return;
        }
        // Followed: close the panel until the pointer leaves the rail or
        // moves to another section.
        dismiss(entries.find((entry) => entry.link === event.target.closest('.pf-toc__link')));
      }, { capture: true, signal });
      document.addEventListener('pointerdown', (event) => {
        if (!nav.contains(event.target)) {
          nav.classList.remove('is-open');
        }
      }, { signal });

      // 1.4.13: Esc hides names shown by hover, focus or a tap, until the
      // pointer leaves the rail and focus moves out of it. On the document:
      // a hover reveal has no focus inside the rail.
      document.addEventListener('keydown', (event) => {
        const shown = nav.matches(':hover') || nav.contains(document.activeElement) || nav.classList.contains('is-open');
        if (event.key === 'Escape' && shown && railOn()) {
          dismiss(entries.find((entry) => entry.li.classList.contains('is-hot')));
        }
      }, { signal });
      const undismiss = () => {
        if (!nav.matches(':hover') && !nav.contains(document.activeElement)) {
          nav.classList.remove('is-dismissed');
        }
      };

      // Hover, held: .is-hover goes on as the pointer enters and comes off
      // RAIL_HOLD after it leaves, unless it comes back first (_toc-rail.scss
      // shows the names for it as for :hover).
      nav.addEventListener('pointerenter', (event) => {
        if (event.pointerType !== 'touch') {
          clearTimeout(holdTimer);
          if (!nav.classList.contains('is-hover')) {
            nav.classList.add('is-hover');
            revealRow(active);
          }
        }
      }, { signal });
      nav.addEventListener('pointerleave', (event) => {
        undismiss();
        if (event.pointerType !== 'touch') {
          clearTimeout(holdTimer);
          holdTimer = setTimeout(() => {
            nav.classList.remove('is-hover');
            setHot(null);
          }, RAIL_HOLD);
        }
      }, { signal });
      nav.addEventListener('focusout', () => requestAnimationFrame(() => {
        undismiss();
        if (!nav.contains(document.activeElement)) {
          setHot(null);
        }
      }), { signal });
    }

    // The index panel: a visual copy of the links, one even row per
    // section, beside the rail (_toc-rail.scss). aria-hidden and out of the
    // tab order, so screen readers and the keyboard use the rail's own
    // links; focusing one lights its row. A plain click on a row clicks its
    // rail link, so the jump (glide, history, focus) is the same; a
    // modified click opens the row's own href. A row and its segment light
    // together (.is-hot), whichever the pointer is on.
    function buildPanel() {
      const panel = document.createElement('div');
      panel.className = 'pf-toc__panel';
      panel.setAttribute('aria-hidden', 'true');
      const head = document.createElement('p');
      head.className = 'pf-toc__panel-head';
      head.textContent = (nav.querySelector('.pf-toc__heading') || {}).textContent || '';
      panelList = document.createElement('ol');
      panelList.className = 'pf-toc__panel-list';
      entries.forEach((entry) => {
        const li = document.createElement('li');
        li.hidden = entry.li.hidden;
        const row = document.createElement('a');
        row.className = 'pf-toc__row';
        row.href = entry.link.getAttribute('href');
        row.tabIndex = -1;
        const index = railRowIndex(entry);
        if (index.num) {
          const num = document.createElement('span');
          num.className = 'pf-toc__row-num';
          num.textContent = index.num;
          row.append(num);
        }
        row.append(index.label || entry.link.textContent.replace(/\s+/g, ' ').trim());
        li.append(row);
        panelList.append(li);
        entry.row = row;
        row.addEventListener('pointerenter', () => {
          reopen(entry);
          setHot(entry);
        }, { signal });
        row.addEventListener('click', (event) => {
          if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
          }
          event.preventDefault();
          event.stopPropagation();
          entry.link.click();
        }, { signal });
        entry.link.addEventListener('pointerenter', () => {
          reopen(entry);
          setHot(entry);
          revealRow(entry);
        }, { signal });
        entry.link.addEventListener('focus', () => {
          setHot(entry);
          revealRow(entry);
        }, { signal });
      });
      panel.append(head, panelList);
      nav.append(panel);
    }

    // A row's number and name, from the index rule that opens its section,
    // so the panel reads as the page does. Empty without one (Home). The
    // Quick Start's rule is its first tab's (01.1): the panel lists the
    // section (01).
    function railRowIndex(entry) {
      const id = (entry.link.getAttribute('href') || '').slice(1);
      const target = id ? document.getElementById(id) : null;
      if (!target) {
        return {};
      }
      const guide = target.matches('.pf-quick-guide');
      const rule = guide ? target.querySelector('.pf-index-rule') : target.querySelector(':scope > .pf-index-rule, :scope > .pf-section__inner > .pf-index-rule');
      if (!rule) {
        return {};
      }
      const text = (selector) => ((rule.querySelector(selector) || {}).textContent || '').replace(/\s+/g, ' ').trim();
      const num = text('.pf-index-rule__num');
      return { num: guide ? num.split('.')[0] : num, label: text('.pf-index-rule__label') };
    }

    function setHot(target) {
      entries.forEach((entry) => {
        entry.li.classList.toggle('is-hot', entry === target);
        if (entry.row) {
          entry.row.classList.toggle('is-hot', entry === target);
        }
      });
    }

    // Scroll a long panel so the row is in view (opening on the current
    // section, or following the pointer down the rail).
    function revealRow(entry) {
      if (!panelList || !entry || !entry.row) {
        return;
      }
      const top = entry.row.offsetTop - panelList.offsetTop;
      const bottom = top + entry.row.offsetHeight;
      if (top < panelList.scrollTop || bottom > panelList.scrollTop + panelList.clientHeight) {
        panelList.scrollTop = top - (panelList.clientHeight - entry.row.offsetHeight) / 2;
      }
    }

    function closeRail() {
      clearTimeout(holdTimer);
      nav.classList.remove('is-open', 'is-hover');
      setHot(null);
    }

    // Closed by a click or Esc: it stays closed while the pointer is on the
    // same section (1.4.13), and opens again on another one.
    function dismiss(entry) {
      closeRail();
      dismissedOn = entry || null;
      nav.classList.add('is-dismissed');
    }

    function reopen(entry) {
      if (nav.classList.contains('is-dismissed') && entry !== dismissedOn) {
        nav.classList.remove('is-dismissed');
        nav.classList.add('is-hover');
        dismissedOn = null;
      }
    }

    /* ---------------- Landing bar: pinned, with the section ---------------- */

    // On a page whose landing has the breadcrumb bar (includes/
    // landing.html.twig) or an exhibition, whose title page has the same
    // bar (page.html.twig, .pf-exhibit-head), the bar stays under the
    // header for the whole page, and its last crumb names the current
    // section, in place of the rail's vertical name. Not the first entry
    // (Home): it would repeat the page's title. The crumb is a button that
    // opens the contents: the rail's index panel from lg (focus moves to
    // the section's rail link; Esc brings it back), the TOC drawer below.
    // The bar is sticky inside the landing or the title page
    // (_landing-features.scss, _exhibition.scss; the showcase's head,
    // _exhibit-showcase.scss), so it can't outlast it:
    // once that would push it up, it turns fixed in the same place
    // (.is-pinned), and a spacer of its size holds its place, so nothing
    // moves. <html>.pf-bar-pinned lifts a landing's first section over the
    // ones after it, as the bar is inside it.
    const bar = document.querySelector('.pf-landing > .pf-landing__bar, .pf-exhibit-head > .pf-landing__bar, .pf-showcase-head > .pf-landing__bar');
    const crumbList = bar ? bar.querySelector('.breadcrumb') : null;
    let crumb = null;
    let crumbLabel = null;
    let crumbShown = null;
    let crumbOpened = false;
    let contentsOpener = null;
    let anchorOpener = null;
    let anchorFrame = 0;
    const ANCHOR_GAP = 8;
    let spacer = null;
    let pinned = false;
    let pinFrame = false;
    let pinMeasure = { version: -1 };
    let pinPlace = '';

    function updateCrumb() {
      if (!crumb) {
        return;
      }
      // On a cover's first screen, where the rail and its toggle wait: "Contents".
      const first = !!active && active === entries[0] && !!document.querySelector('.pf-landing--cover');
      const show = !!active && (active !== entries[0] || first);
      let text = show ? active.link.textContent.replace(/\s+/g, ' ').trim() : '';
      if (first) {
        text = Drupal.t('Contents');
      }
      crumb.hidden = !show;
      crumb.classList.toggle('pf-breadcrumb__section--first', first);
      if (!show || text === crumbLabel.textContent) {
        crumbShown = show ? crumbShown : null;
        return;
      }
      Drupal.palefireSetText(crumbLabel, text);
      // Rises in, as the page's other changes of place do. Not on load.
      const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches || ROOT.classList.contains('pf-a11y-motion');
      if (crumbShown !== null && !still && crumbLabel.animate) {
        crumbLabel.animate([
          { opacity: 0, transform: 'translateY(0.4em)' },
          { opacity: 1, transform: 'none' },
        ], { duration: 350, easing: 'cubic-bezier(0.2, 0.7, 0.2, 1)' });
      }
      crumbShown = text;
    }

    // Opened from the hero's Contents button, the rail's panel sits by that
    // button: under it if the panel fits, else over it, else on the roomier
    // side with its list scrolling. It follows the button as the page scrolls
    // and closes once the button is gone. Anchored stays on after closing, so
    // the panel fades out where it is; the next opening any other way clears it.
    function placeAnchor() {
      anchorFrame = 0;
      if (destroyed || !anchorOpener) {
        return;
      }
      const panel = nav.querySelector('.pf-toc__panel');
      if (!panel || !panelList || !railOn()) {
        clearAnchor();
        return;
      }
      const box = anchorOpener.getBoundingClientRect();
      const limit = (bar ? bar.getBoundingClientRect().bottom : headerHeight()) + ANCHOR_GAP;
      if (box.bottom <= limit || box.top >= window.innerHeight) {
        anchorOpener = null;
        dismiss(null);
        return;
      }
      panel.style.maxHeight = 'none';
      const natural = panel.offsetHeight;
      panel.style.maxHeight = '';
      const below = window.innerHeight - box.bottom - ANCHOR_GAP * 2;
      const above = box.top - ANCHOR_GAP - limit;
      const under = natural <= below || (natural > above && below >= above);
      const height = Math.min(natural, under ? below : above);
      const frame = (panel.offsetParent || nav).getBoundingClientRect();
      const top = under ? box.bottom + ANCHOR_GAP : box.top - ANCHOR_GAP - height;
      const rtl = getComputedStyle(nav).direction === 'rtl';
      nav.style.setProperty('--pf-anchor-top', (top - frame.top) + 'px');
      nav.style.setProperty('--pf-anchor-start', (rtl ? frame.right - box.right : box.left - frame.left) + 'px');
      nav.style.setProperty('--pf-anchor-height', height + 'px');
      nav.style.setProperty('--pf-anchor-from', under ? '-0.5rem' : '0.5rem');
      nav.classList.add('is-anchored');
    }

    function clearAnchor() {
      anchorOpener = null;
      nav.classList.remove('is-anchored');
    }

    function queueAnchor() {
      if (!anchorFrame && anchorOpener && nav.classList.contains('is-open')) {
        anchorFrame = requestAnimationFrame(placeAnchor);
      }
    }

    function openContents(event) {
      const opener = event && event.currentTarget;
      // Below md on Special Collections pages, the mobile dock's Contents
      // (dock.js) instead of the drawer.
      if (Drupal.palefireDock && Drupal.palefireDock.openContents(opener)) {
        return;
      }
      if (railOn()) {
        if (opener && opener.matches('[data-pf-landing-contents]')) {
          anchorOpener = opener;
          placeAnchor();
        }
        else {
          clearAnchor();
        }
        nav.classList.remove('is-dismissed');
        nav.classList.add('is-open');
        dismissedOn = null;
        crumbOpened = true;
        contentsOpener = opener;
        revealRow(active);
        if (active) {
          active.link.focus({ preventScroll: true });
        }
        return;
      }
      const drawer = document.getElementById(TOC_DRAWER);
      const Offcanvas = window.bootstrap && window.bootstrap.Offcanvas;
      if (drawer && Offcanvas) {
        // Bootstrap only returns focus to its own data-api toggles. Leave it
        // alone if something outside the drawer already took it.
        if (opener) {
          drawer.addEventListener('hidden.bs.offcanvas', () => {
            const now = document.activeElement;
            if (opener.isConnected && (!now || now === document.body || drawer.contains(now))) {
              opener.focus({ preventScroll: true });
            }
          }, { once: true, signal });
        }
        Offcanvas.getOrCreateInstance(drawer).show();
      }
    }

    function updatePin() {
      pinFrame = false;
      if (destroyed || !bar) {
        return;
      }
      // Measured once per layout (palefire.js clears it), not every frame:
      // where the sticky bar would start to be pushed up, as a scroll
      // position. The landing's content box ends a bar (and its margin)
      // under the header. The bar is sticky, so its own height is read,
      // never its place.
      if (pinMeasure.version !== layout.version()) {
        const landing = bar.parentElement;
        const held = pinned ? spacer : bar;
        const height = held.getBoundingClientRect().height;
        const gap = parseFloat(getComputedStyle(held).marginBottom) || 0;
        const box = layout.box(landing);
        const end = box.top + box.height - (parseFloat(getComputedStyle(landing).paddingBottom) || 0);
        pinMeasure = { version: layout.version(), height, at: end - height - gap };
      }
      const pin = pinMeasure.at - window.scrollY <= headerHeight();
      if (pin !== pinned) {
        if (pin) {
          spacer.style.height = pinMeasure.height + 'px';
        }
        spacer.hidden = !pin;
        bar.classList.toggle('is-pinned', pin);
        ROOT.classList.toggle('pf-bar-pinned', pin);
        pinned = pin;
        pinPlace = '';
      }
      if (pinned) {
        // The spacer stands where the bar was; written only when it moves.
        const box = layout.box(spacer);
        const place = box.left + '/' + box.width;
        if (place !== pinPlace) {
          pinPlace = place;
          bar.style.setProperty('--pf-bar-left', box.left - window.scrollX + 'px');
          bar.style.setProperty('--pf-bar-width', box.width + 'px');
        }
      }
    }

    // With the other components' measurements (palefire.js). It only reads
    // (from the layout cache, once per layout) until the bar pins or lets go.
    function queuePin() {
      if (!pinFrame && !destroyed) {
        pinFrame = true;
        Drupal.palefireMeasure(updatePin, null);
      }
    }

    if (crumbList) {
      crumb = document.createElement('li');
      crumb.className = 'breadcrumb-item pf-breadcrumb__section';
      crumb.hidden = true;
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'pf-breadcrumb__toc';
      button.setAttribute('aria-controls', TOC_DRAWER);
      crumbLabel = document.createElement('span');
      crumbLabel.className = 'pf-breadcrumb__section-label';
      const name = document.createElement('span');
      name.className = 'visually-hidden';
      name.textContent = ', ' + Drupal.t('table of contents');
      const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
      icon.setAttribute('viewBox', '0 0 16 16');
      icon.setAttribute('aria-hidden', 'true');
      icon.setAttribute('focusable', 'false');
      icon.innerHTML = '<path d="M4 6l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>';
      button.append(crumbLabel, name, icon);
      crumb.append(button);
      crumbList.append(crumb);
      button.addEventListener('click', openContents, { signal });
      // The hero's Contents button (includes/landing.html.twig) and an
      // exhibition gallery's (paragraph--exhibit-page.html.twig): the same menu.
      new Set([...bar.parentElement.querySelectorAll('[data-pf-landing-contents]'), ...document.querySelectorAll('.pf-sections [data-pf-landing-contents]')]).forEach((heroButton) => {
        heroButton.setAttribute('aria-controls', TOC_DRAWER);
        heroButton.addEventListener('click', openContents, { signal });
        heroButton.hidden = false;
      });
      window.addEventListener('scroll', queueAnchor, { passive: true, signal });
      window.addEventListener('resize', queueAnchor, { passive: true, signal });
      // The rail's own hover and focus open the panel in its usual place.
      const leaveAnchor = () => {
        if (!nav.classList.contains('is-open')) {
          clearAnchor();
        }
      };
      nav.addEventListener('pointerenter', leaveAnchor, { signal });
      nav.addEventListener('focusin', leaveAnchor, { signal });
      // Esc in the panel it opened: back to the button that opened it. (The
      // rail's own Esc handler, above, closes the panel.)
      nav.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && crumbOpened) {
          crumbOpened = false;
          (contentsOpener || button).focus();
        }
      }, { signal });
      nav.addEventListener('focusout', () => requestAnimationFrame(() => {
        if (!nav.contains(document.activeElement)) {
          crumbOpened = false;
        }
      }), { signal });

      spacer = document.createElement('div');
      spacer.className = 'pf-landing__bar-spacer';
      spacer.hidden = true;
      spacer.setAttribute('aria-hidden', 'true');
      bar.before(spacer);
      window.addEventListener('scroll', queuePin, { passive: true, signal });
      window.addEventListener('resize', queuePin, { passive: true, signal });
      queuePin();
    }

    /* ---------------- Wire up ---------------- */

    observe();
    window.addEventListener('scroll', onScroll, { passive: true, signal });
    let resizeTimer = null;
    window.addEventListener('resize', () => {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(observe, 150);
    }, { signal });
    let resizeObserver = null;
    if ('ResizeObserver' in window) {
      resizeObserver = new ResizeObserver(queueIndicator);
      resizeObserver.observe(list);
    }
    let railObserver = null;
    if (railRow && 'ResizeObserver' in window) {
      railObserver = new ResizeObserver(queueRail);
      railObserver.observe(list);
      entries.forEach((entry) => railObserver.observe(entry.section));
    }

    // Initial state: the URL hash if there is one, otherwise whatever is
    // under the line now. Transitions stay off (no .is-ready on the nav)
    // until the first placement, so the page loads with the bar already
    // in place and the active sub-list already open.
    // Measured in the next frame with every other component (palefire.js),
    // before the page is drawn: which section is under the line, and where
    // its sub-headings are (trackSubHeadings() then reads them from the
    // layout cache).
    const hashed = location.hash && entries.find((e) => '#' + e.section.id === location.hash);
    Drupal.palefireMeasure(() => {
      if (destroyed) {
        return null;
      }
      const entry = (hashed && isShown(hashed) ? hashed : null) || entryAtLine(entries) || firstShown();
      return { entry, sub: subAtLine(entry) };
    }, (first) => {
      if (!first || destroyed) {
        return;
      }
      setActive(first.entry);
      if (hashed) {
        hushPeek();
      }
      setActiveSub(first.sub);
    });
    // Sized before the first page fade ends; transitions start after
    // (.is-rail-ready), so the segments don't animate in on load.
    if (railRow) {
      queueRail();
    }

    // Sub-links are clamped to two lines. Show the full heading as a
    // tooltip only where the text is actually cut off.
    const titleTruncated = () => Drupal.palefireMeasure(() => entries.reduce((all, entry) => all.concat(entry.subs), []).map((sub) => {
      const box = sub.link.querySelector('.pf-toc__sublabel') || sub.link;
      return [sub, box.scrollWidth > box.clientWidth + 1 || box.scrollHeight > box.clientHeight + 1];
    }), (cuts) => cuts.forEach(([sub, cut]) => {
      const title = cut ? sub.label : '';
      if (sub.link.title !== title) {
        sub.link.title = title;
      }
    }));
    titleTruncated();

    // Line the TOC title up with the breadcrumb (lg and up, where the
    // sidebar sits beside the content). Both start 2rem down in CSS, but
    // the sidebar and <main> don't start at exactly the same height (header
    // spacer, region wrappers), so measure once at the top of the page and
    // nudge the title by the difference. Re-measured on resize and font load,
    // only while the page is at the top, where the sticky sidebar is in
    // its own place.
    const sidebar = nav.closest('.pf-sidebar');
    const title = nav.querySelector('.pf-toc__heading');
    const wide = window.matchMedia('(min-width: 992px)');
    let nudge = 0;
    // The difference, or null where there is nothing to line up.
    const titleOffset = () => {
      // The head's breadcrumb, or the Landing hero's sub-header bar
      // (includes/landing.html.twig), which has it instead.
      const crumb = document.querySelector('.pf-modular__head .breadcrumb-item, .pf-landing__bar .breadcrumb-item')
        || document.querySelector('.pf-modular__head > :first-child');
      if (destroyed || !sidebar || !title || !crumb || !wide.matches || window.scrollY > 1) {
        return null;
      }
      const lineHeight = parseFloat(getComputedStyle(title).lineHeight) || title.getBoundingClientRect().height;
      const crumbBox = crumb.getBoundingClientRect();
      const crumbLine = crumb.matches('h1') ? parseFloat(getComputedStyle(crumb).lineHeight) || crumbBox.height : crumbBox.height;
      return (crumbBox.top + crumbLine / 2) - (title.getBoundingClientRect().top + lineHeight / 2);
    };
    const nudgeTitle = (delta) => {
      if (delta === null || Math.abs(delta) < 0.5) {
        return;
      }
      nudge = Math.max(-48, Math.min(48, nudge + delta));
      sidebar.style.setProperty('--pf-toc-title-nudge', nudge.toFixed(1) + 'px');
    };
    const alignTitle = () => Drupal.palefireMeasure(titleOffset, nudgeTitle);
    alignTitle();
    Drupal.palefireFontsLoaded(alignTitle);
    window.addEventListener('resize', alignTitle, { passive: true, signal });
    wide.addEventListener('change', alignTitle, { signal });

    // `palefire:tocrefresh`: a component that builds its content after the
    // TOC (the LibCal day carousel fetches its days) asks for its section's
    // sub-list again. Dispatch it on (or inside) the section, bubbling. The
    // new list opens from closed, the same way a list opens on a section
    // change, and the bar grows with it.
    document.addEventListener('palefire:tocrefresh', (event) => {
      const source = event.target instanceof Element ? event.target : null;
      entries.filter((entry) => !source || entry.section.contains(source)).forEach((entry) => {
        if (activeSub && entry.subs.includes(activeSub)) {
          setActiveSub(null);
        }
        if (entry.subwrap) {
          entry.subwrap.remove();
        }
        entry.subs = [];
        entry.subwrap = null;
        entry.sublist = null;
        buildSubList(entry, depth > 1 ? SUB_HEADING_SELECTOR : OPT_IN_SELECTOR);
        const wrap = entry.subwrap;
        if (!wrap) {
          return;
        }
        wrap.inert = entry !== active;
        if (entry === active && nav.classList.contains('is-ready')) {
          wrap.classList.add('is-entering');
          // eslint-disable-next-line no-unused-expressions
          wrap.offsetHeight;
          requestAnimationFrame(() => wrap.classList.remove('is-entering'));
        }
      });
      titleTruncated();
      trackSubHeadings();
      queueIndicator();
    }, { signal });
    Drupal.palefireFontsLoaded(() => {
      if (destroyed) {
        return;
      }
      titleTruncated();
      queueIndicator();
    });

    // Swup 'unload': stop tracking a page that is being swapped out.
    return function teardown() {
      destroyed = true;
      listeners.abort();
      openWatch.disconnect();
      ROOT.classList.remove('pf-toc-open');
      clearTimeout(resizeTimer);
      if (observer) {
        observer.disconnect();
      }
      if (resizeObserver) {
        resizeObserver.disconnect();
      }
      if (railObserver) {
        railObserver.disconnect();
      }
      // Queued measurements (railFrame, pinFrame) see `destroyed` and stop.
      clearTimeout(holdTimer);
      ROOT.classList.remove('pf-bar-pinned');
    };
  }

  function entryAtLine(entries) {
    const line = headerHeight() + (window.innerHeight - headerHeight()) * ACTIVATION_LINE;
    // The last match: a target inside another (the landing's "Map" inside
    // its section) wins over the one around it.
    const hits = entries.filter((entry) => {
      const rect = entry.section.getBoundingClientRect();
      return rect.top <= line && rect.bottom > line;
    });
    return hits[hits.length - 1];
  }

  /**
   * One sub-link per matching item in the section (all h3s at depth 2,
   * [data-toc] items at depth 1), ignoring headings in embedded components
   * (landing tiles, carousel slides, the map legend) marked data-toc-skip.
   * An element with data-toc is listed even inside a data-toc-skip area.
   *
   * Optional attributes on a listed element:
   * - data-toc-label: link text (default: the element's text).
   * - data-toc-detail: extra text for screen readers, e.g. a date.
   * - data-toc-passive: listed, but not highlighted by scroll position.
   */
  function tocLabel(el) {
    return (el.dataset.tocLabel || el.textContent).replace(/\s+/g, ' ').trim();
  }

  function buildSubList(entry, selector) {
    const headings = Array.from(entry.section.querySelectorAll(selector))
      .filter((h) => (h.hasAttribute('data-toc') || !h.closest(SKIP_SELECTOR)) && tocLabel(h) !== '');
    if (!headings.length) {
      return;
    }

    const wrap = document.createElement('div');
    wrap.className = 'pf-toc__subwrap';
    wrap.inert = true;
    const sub = document.createElement('ol');
    sub.className = 'pf-toc__sub';

    headings.forEach((heading) => {
      const label = tocLabel(heading);
      if (!heading.id) {
        heading.id = uniqueId(entry.section.id + '-' + slug(label));
      }
      if (!heading.hasAttribute('tabindex')) {
        heading.setAttribute('tabindex', '-1');
      }
      const li = document.createElement('li');
      const link = document.createElement('a');
      link.className = 'pf-toc__sublink';
      link.href = '#' + heading.id;
      // The label gets its own span so the two-line clamp (_toc.scss)
      // doesn't touch the link's padding or the visually-hidden detail.
      const text = document.createElement('span');
      text.className = 'pf-toc__sublabel';
      text.textContent = label;
      link.appendChild(text);
      if (heading.dataset.tocDetail) {
        const detail = document.createElement('span');
        detail.className = 'visually-hidden';
        detail.textContent = ', ' + heading.dataset.tocDetail;
        link.appendChild(detail);
      }
      li.appendChild(link);
      sub.appendChild(li);
      entry.subs.push({ link: link, heading: heading, label: label, passive: heading.hasAttribute('data-toc-passive') });
    });

    wrap.appendChild(sub);
    entry.li.appendChild(wrap);
    entry.subwrap = wrap;
    entry.sublist = sub;
  }

  function closeOffcanvas(nav) {
    const panel = nav.closest('.offcanvas-lg.show, .offcanvas.show');
    const Offcanvas = window.bootstrap && window.bootstrap.Offcanvas;
    if (panel && Offcanvas) {
      Offcanvas.getOrCreateInstance(panel).hide();
    }
  }

  function slug(text) {
    return String(text).toLowerCase().trim().replace(/[^\w]+/g, '-').replace(/^-+|-+$/g, '') || 'part';
  }

  function uniqueId(base) {
    let id = base;
    for (let i = 2; document.getElementById(id); i++) {
      id = base + '-' + i;
    }
    return id;
  }

  /* ------------------------------------------------------------------
   * Dark chrome: the Origami body.dark-mode port.
   *
   * Origami added .dark-mode to <body> while a dark section was active,
   * and #header plus .modularSidebar restyled themselves from that class.
   * Palefire splits the same job in two:
   *
   *   body[data-section-theme="dark"]   TOC + sidebar colors, through the
   *                                     --pf-toc-* / --pf-sidebar-bg tokens
   *                                     (_modular-tokens.scss).
   *   .pf-header[data-bs-theme="dark"]  Top bar. Bootstrap 5.3's own dark
   *   .pf-modular__sidebar[...]         palette, so menu text, dropdowns,
   *                                     the navbar toggler icon and the
   *                                     mobile offcanvas (and its close
   *                                     button) all switch with no
   *                                     hand-written colors. Glass alpha
   *                                     and hover color: _chrome-dark.scss.
   *
   * Pass null to reset everything to the light default.
   * ---------------------------------------------------------------- */
  function applyChromeTheme(theme, nav) {
    // With a reading swatch (<html data-pf-theme>, and every guide) each
    // section is the swatch's color, so the chrome follows the swatch
    // (dark ones: html.pf-reading-dark) instead of the section.
    const root = document.documentElement;
    const themed = root.hasAttribute('data-pf-theme') || root.getAttribute('data-pf-mode') === 'guide';
    const dark = themed ? root.classList.contains('pf-reading-dark') && theme !== null : theme === 'dark';
    const body = document.body;
    if (theme) {
      body.dataset.sectionTheme = dark ? 'dark' : (themed ? 'light' : theme);
    }
    else {
      delete body.dataset.sectionTheme;
      delete body.dataset.sectionIndex;
      delete body.dataset.activeSection;
    }
    const sidebar = nav ? nav.closest('.pf-modular__sidebar') : null;
    document.querySelectorAll('.pf-header').forEach((el) => setBsTheme(el, dark));
    if (sidebar) {
      setBsTheme(sidebar, dark);
    }
  }

  function setBsTheme(el, dark) {
    if (dark) {
      el.setAttribute('data-bs-theme', 'dark');
    }
    else {
      el.removeAttribute('data-bs-theme');
    }
  }

  /* ------------------------------------------------------------------
   * Default subscriber: expose the active section to CSS on <body>, the
   * same role Origami's [slug][n] / firstSlide / dark-mode classes played.
   *   body[data-section-index="1"]        (was .firstSlide)
   *   body[data-section-theme="dark"]     (was .dark-mode)
   * ---------------------------------------------------------------- */
  // "light-map" sections (field_section_theme "Light, dark at the map") are
  // light until their building map is in view, then dark: building-map.js
  // adds .is-map-dark to the section and sends palefire:mapview, the same
  // signal that dims the landing's background video.
  function sectionTheme(section) {
    const theme = section.dataset.sectionTheme || 'light';
    if (theme === 'light-map') {
      return section.classList.contains('is-map-dark') ? 'dark' : 'light';
    }
    return theme;
  }
  let activeNav = null;

  document.addEventListener('palefire:sectionchange', (event) => {
    const section = event.detail.section;
    activeNav = event.detail.nav;
    document.body.dataset.sectionIndex = String(event.detail.index + 1);
    document.body.dataset.activeSection = event.detail.id;
    applyChromeTheme(sectionTheme(section), event.detail.nav);
  });

  document.addEventListener('palefire:mapview', (event) => {
    const section = event.detail.section;
    if (section && section.id && document.body.dataset.activeSection === section.id) {
      applyChromeTheme(sectionTheme(section), activeNav);
    }
  });

  // Reading colors changed in Settings (dark on or off): re-apply to the active
  // section.
  document.addEventListener('palefire:a11ychange', () => {
    const id = document.body.dataset.activeSection;
    const section = id ? document.getElementById(id) : null;
    if (section) {
      applyChromeTheme(sectionTheme(section), activeNav);
    }
  });
})(Drupal, once);
