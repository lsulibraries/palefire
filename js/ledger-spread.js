/**
 * @file
 * The ledger’s spread (Yours to Explore, paragraph--tile-showcase.html.twig):
 * one wide photo with a row's figure on it, the rows as an index of links
 * under it. Pointing at an entry (after a short wait, so a sweep across
 * the index doesn't flash photos) or focusing it shows its photo, figure,
 * note and citation; the choice stays when the pointer leaves. A click
 * follows the link. On touch the first tap on an entry chooses it and the
 * next follows it, so a phone can browse the four before going to one.
 *
 * Photos past the first wait in data-src until the section comes near the
 * screen, then load in order. A choice shows once its photo has decoded.
 * Without this script the first row's photo, note and citation show, and
 * every entry is a plain link.
 */
(function (Drupal, once) {
  'use strict';

  const WAIT = 120; // ms an entry is pointed at before it is chosen

  function init(spread) {
    const items = Array.from(spread.querySelectorAll('[data-spread-item]'));
    const slides = Array.from(spread.querySelectorAll('[data-spread-slide]'));
    const notes = Array.from(spread.querySelectorAll('[data-spread-note]'));
    const cites = Array.from(spread.querySelectorAll('[data-spread-cite]'));
    if (!items.length || items.length !== slides.length) return;

    let current = Math.max(0, items.findIndex((item) => item.classList.contains('is-active')));
    let wanted = current;
    let timer = 0;

    const ready = slides.map(() => null);
    const load = (i) => {
      if (ready[i]) return ready[i];
      const img = slides[i].querySelector('img');
      if (!img) {
        ready[i] = Promise.resolve(true);
        return ready[i];
      }
      if (img.dataset.src) {
        img.src = img.dataset.src;
        img.removeAttribute('data-src');
      }
      ready[i] = img.decode().then(() => true, () => false);
      return ready[i];
    };

    const set = (list, i) => list.forEach((el, n) => el.classList.toggle('is-on', n === i));

    // The plate: the chosen photo faded behind the section, the same file
    // as the stage's (already loaded), crossfading between two layers.
    const plates = Array.from(spread.querySelectorAll('[data-spread-plate]'));
    let plateOn = 1;
    let plateShown = null;
    const plate = (i) => {
      const img = slides[i].querySelector('img');
      const url = img && !img.dataset.src ? (img.currentSrc || img.src) : '';
      if (plates.length !== 2 || url === plateShown) return;
      plateShown = url;
      const next = plates[1 - plateOn];
      next.style.backgroundImage = url ? `url("${url}")` : '';
      next.classList.toggle('is-on', !!url);
      plates[plateOn].classList.remove('is-on');
      plateOn = 1 - plateOn;
    };

    const show = (i) => {
      wanted = i;
      load(i).then(() => {
        if (wanted !== i || current === i) return;
        current = i;
        plate(i);
        set(slides, i);
        set(notes, i);
        set(cites, i);
        items.forEach((item, n) => item.classList.toggle('is-active', n === i));
      });
    };

    const choose = (i, delay) => {
      clearTimeout(timer);
      if (delay) {
        wanted = i;
        timer = setTimeout(() => show(i), WAIT);
      }
      else {
        show(i);
      }
    };

    // A tap focuses the link before its click, and focus chooses: so the
    // click asks which entry was chosen when the finger came down.
    let tapFrom = null;
    items.forEach((item, i) => {
      item.addEventListener('pointerdown', (event) => {
        tapFrom = event.pointerType === 'touch' ? wanted : null;
      });
      item.addEventListener('pointerenter', (event) => {
        if (event.pointerType !== 'touch') choose(i, true);
      });
      item.addEventListener('focus', () => choose(i, false));
      item.addEventListener('click', (event) => {
        if (tapFrom !== null && tapFrom !== i) {
          event.preventDefault();
          choose(i, false);
        }
        tapFrom = null;
      });
    });
    spread.querySelector('.pf-spread__index')?.addEventListener('pointerleave', () => {
      clearTimeout(timer);
      wanted = current;
    });

    // The other photos, once the section is near the screen.
    const near = new IntersectionObserver((records) => {
      if (!records.some((record) => record.isIntersecting)) return;
      near.disconnect();
      load(current).then(() => plate(current));
      slides.reduce((chain, slide, i) => chain.then(() => load(i)), Promise.resolve());
    }, { rootMargin: '400px 0px' });
    near.observe(spread);
  }

  Drupal.behaviors.palefireLedgerSpread = {
    attach(context) {
      once('pf-ledger-spread', '[data-pf-spread]', context).forEach(init);
    },
  };
})(Drupal, once);
