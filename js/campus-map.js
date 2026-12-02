/**
 * @file
 * Hill on campus, wide screens: pins the drawing to the Find us title.
 *
 * From 60rem the campus drawing (includes/hill-campus-map.svg.twig) fills
 * the column at a fixed size with Hill a set distance above the banner's
 * title (scss/campus-map.scss). CSS can't know where the title sits (the
 * rows under it change height with the window), so this hands the title's
 * offset to the CSS as --pf-cm-title, and again whenever the column
 * resizes. Without it the CSS falls back to an estimate.
 */

((Drupal, once) => {
  Drupal.behaviors.pfCampusMap = {
    attach(context) {
      once('pf-cm-pin', '.pf-hero-banner__media--campus', context).forEach((media) => {
        const text = media.closest('.pf-hero-banner')?.querySelector('.pf-hero-banner__text');
        const list = media.closest('.pf-hero-banners');
        if (!text || !list || !('ResizeObserver' in window)) {
          return;
        }
        // Both offsets are from the list (the li and link are static), so
        // the difference is the title's place in the column, transforms
        // (the rows' reveal) left out.
        const pin = () => {
          media.style.setProperty('--pf-cm-title', `${text.offsetTop - media.offsetTop}px`);
        };
        pin();
        new ResizeObserver(pin).observe(list);
      });
    },
  };
})(Drupal, once);
