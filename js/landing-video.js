(function (Drupal, once) {
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  // Settings drawer (utility-panels.js): html.pf-a11y-motion stands in for
  // the OS setting; html.pf-a11y-pausevideo starts the clip paused.
  const html = document.documentElement;
  const reduceMotion = () => reduce.matches || html.classList.contains('pf-a11y-motion');
  const startPaused = () => reduceMotion() || html.classList.contains('pf-a11y-pausevideo');
  // Crossfade between clips; keep in step with --pf-landing-fade
  // (_landing.scss).
  const FADE_MS = 1000;
  Drupal.behaviors.palefireLandingVideo = {
    attach(context) {
      once('landing-video', '[data-landing-video]', context).forEach((wrap) => {
        const first = wrap.querySelector('video');
        // The button is the media layer's sibling (includes/landing.html.twig),
        // so look it up from the landing box.
        const landing = wrap.closest('[data-pf-landing]') || wrap.parentElement;
        const btn = landing.querySelector('[data-landing-video-toggle]');
        if (!first || !btn) return;
        const label = btn.querySelector('[data-landing-video-label]') || btn;
        const sources = JSON.parse(wrap.dataset.sources || '[]');
        if (!sources.length) return;
        let paused = startPaused();
        let inView = false;
        const setState = () => {
          btn.dataset.state = paused ? 'paused' : 'playing';
          label.textContent = paused ? Drupal.t('Play background video') : Drupal.t('Pause background video');
        };

        // Two <video> layers, so a playlist never cuts to black: while one
        // plays, the other has already loaded the next clip. Just before the
        // current clip ends the next one starts under it and fades in
        // (opacity, _landing.scss), then the old layer loads the clip
        // after that. One clip: a single layer with the native loop.
        const videos = [first];
        if (sources.length > 1) {
          const second = first.cloneNode(false);
          second.removeAttribute('poster');
          second.setAttribute('aria-hidden', 'true');
          first.after(second);
          videos.push(second);
          wrap.classList.add('is-buffered');
        }
        videos.forEach((v) => { v.muted = true; v.defaultMuted = true; });
        first.loop = sources.length === 1;
        let cur = 0; // index into videos
        let clip = 0; // index into sources
        let swapping = false;
        const video = () => videos[cur];
        const spare = () => videos[1 - cur];
        const nextClip = () => (clip + 1) % sources.length;
        const preload = () => {
          if (videos.length < 2) return;
          const v = spare();
          v.preload = 'auto';
          v.src = sources[nextClip()];
          v.load();
        };
        const play = (v = video()) => { if (!paused && inView && !wrap.hasAttribute('data-pf-film-rest')) v.play().catch(() => {}); };
        const pauseAll = () => videos.forEach((v) => v.pause());

        // Progress bar (the gold line along the button's bottom edge): how
        // far through the current clip. A drop (next clip, loop) jumps back
        // without animating the bar backwards.
        let shown = 0;
        const progress = (event) => {
          // On the stage the bar follows the film's five seconds.
          if (wrap.hasAttribute('data-pf-film-sequence')) return;
          if (event && event.target !== video()) return;
          const v = video();
          const p = v.duration ? Math.min(1, v.currentTime / v.duration) : 0;
          if (p < shown) {
            btn.classList.add('is-rewinding');
            btn.style.setProperty('--pf-landing-progress', p.toFixed(4));
            // eslint-disable-next-line no-unused-expressions
            btn.offsetWidth;
            btn.classList.remove('is-rewinding');
          } else {
            btn.style.setProperty('--pf-landing-progress', p.toFixed(4));
          }
          shown = p;
        };

        // Hand over to the spare layer. It only becomes the visible layer
        // once it is really playing, so a slow network shows the last frame
        // of the old clip (an ended video keeps it), never black.
        const swap = () => {
          if (swapping || videos.length < 2) return;
          swapping = true;
          const from = video();
          const to = spare();
          to.currentTime = 0;
          const show = () => {
            to.removeEventListener('playing', show);
            cur = 1 - cur;
            clip = nextClip();
            to.classList.add('is-current');
            from.classList.remove('is-current');
            progress();
            window.setTimeout(() => {
              from.pause();
              swapping = false;
              preload();
            }, FADE_MS);
          };
          to.addEventListener('playing', show);
          if (paused || !inView) {
            // Paused mid-handover: finish it now, on the next clip's first frame.
            to.removeEventListener('playing', show);
            show();
            return;
          }
          to.play().catch(() => { to.removeEventListener('playing', show); swapping = false; });
        };
        videos.forEach((v) => {
          ['timeupdate', 'loadedmetadata', 'seeked'].forEach((type) => v.addEventListener(type, progress));
          v.addEventListener('timeupdate', () => {
            if (v !== video() || !v.duration || paused) return;
            if (v.duration - v.currentTime <= (reduceMotion() ? 0.15 : FADE_MS / 1000)) swap();
          });
          v.addEventListener('ended', () => { if (v === video()) swap(); });
        });

        btn.addEventListener('click', () => {
          paused = !paused;
          setState();
          if (paused) pauseAll();
          else play();
        });
        // Settings drawer: turning on "Pause background videos" or
        // "Reduce motion" pauses a playing clip at once. Turning them off
        // leaves it paused; the visitor presses Play when they want it.
        document.addEventListener('palefire:a11ychange', () => {
          if (wrap.isConnected && !paused && startPaused()) {
            paused = true;
            setState();
            pauseAll();
          }
        });
        // In the first section, centre the button on the breadcrumb's line
        // (.pf-modular__head, page.html.twig) instead of 1rem below the
        // section's top. Measured against the button's positioned parent
        // (.pf-landing), so it holds at any scroll position; re-run when
        // either resizes. The breadcrumb is above the landing, so the value
        // is negative. Measured on the whole list, so on the glass strip it
        // matches the strip's top and bottom (_landing-swiss.scss); not
        // rounded, since the strip can sit on a fractional pixel.
        // Side to side, the button's outer edge is on the head's content
        // edge, mirroring the strip's, so both line up with the lead panel
        // (the head's padding is the breadcrumb's gutter, which differs
        // from the section's on wide screens).
        // Read, then written, with every other component's measurements
        // (Drupal.palefireMeasure, palefire.js).
        const measureAlign = () => {
          const head = document.querySelector('.pf-modular__head');
          const crumb = head && head.querySelector('.breadcrumb');
          const host = btn.offsetParent;
          if (!crumb || !host || !wrap.closest('.pf-sections > .pf-section:first-child')) {
            return null;
          }
          const c = crumb.getBoundingClientRect();
          const h = head.getBoundingClientRect();
          const hb = host.getBoundingClientRect();
          const hs = getComputedStyle(head);
          return {
            top: (c.top + c.height / 2 - hb.top - btn.offsetHeight / 2).toFixed(2),
            end: (hs.direction === 'rtl'
              ? (h.left + parseFloat(hs.paddingLeft)) - hb.left
              : hb.right - (h.right - parseFloat(hs.paddingRight))).toFixed(2),
          };
        };
        const applyAlign = (spot) => {
          if (spot) {
            btn.style.setProperty('--pf-landing-toggle-top', `${spot.top}px`);
            btn.style.setProperty('--pf-landing-toggle-end', `${spot.end}px`);
          }
          else {
            btn.style.removeProperty('--pf-landing-toggle-top');
            btn.style.removeProperty('--pf-landing-toggle-end');
          }
        };
        const align = () => Drupal.palefireMeasure(measureAlign, applyAlign);
        align();
        Drupal.palefireFontsLoaded(align);
        if ('ResizeObserver' in window) {
          const ro = new ResizeObserver(align);
          // offsetParent makes the browser style the page: read with the rest.
          Drupal.palefireMeasure(() => [btn.offsetParent, document.querySelector('.pf-modular__head')], (els) => {
            els.forEach((el) => el && ro.observe(el));
          });
        }
        else {
          window.addEventListener('resize', align, { passive: true });
        }
        setState();
        first.classList.add('is-current');
        first.src = sources[0];
        // The next clip loads only once the landing has first been in view,
        // so a visitor who never scrolls to it (or opens the page in a
        // background tab) doesn't download it.
        let warmed = false;
        const warm = () => {
          if (warmed) return;
          warmed = true;
          preload();
        };
        // Watch the landing box, not the media layer, where the layer is
        // position: fixed: it always covers the viewport, so it never
        // reported leaving it and the clip kept playing off screen. In the
        // hero's cover band (.pf-landing--cover) the layer scrolls with the
        // page, so it is watched itself: the clip stops once the band has
        // gone, not when the whole landing has.
        // In view means on screen and in the visible tab: a hidden tab
        // pauses the clip and showing it again resumes it (unless the
        // visitor paused it themselves).
        const cover = wrap.closest('.pf-landing--cover');
        let onScreen = false;
        const sync = () => {
          inView = onScreen && !document.hidden;
          if (inView) {
            warm();
            play();
          }
          else pauseAll();
        };
        new IntersectionObserver(([e]) => {
          onScreen = e.isIntersecting;
          sync();
        }, { threshold: cover ? 0 : 0.25 }).observe(cover ? wrap : landing);
        document.addEventListener('visibilitychange', () => {
          if (wrap.isConnected) sync();
        });
      });
    },
  };
})(Drupal, once);
