/**
 * @file
 * Combined Search: the search ribbon (js/ribbon.js) behind the head.
 *
 * - It spills past the content column to the window's edges and fades out on
 *   every side, so it never ends on a line (_index-ribbon.scss).
 * - While a search is out (an in-place search, .pf-index.is-searching, or a
 *   late section still coming) the wave quickens a little and brightens, and
 *   eases back once they're in. Each source that comes back (the in-place
 *   results, then each late section) sends a ripple along it.
 * - It starts once the browser is idle, so it costs nothing while the page
 *   loads, and fades in.
 */
((Drupal, once) => {
  const ribbon = (root) => {
    const head = root.querySelector('.pf-index__head');
    if (!head || !Drupal.palefireRibbon || !Drupal.palefireRibbon.supported()) {
      return;
    }
    const host = document.createElement('div');
    host.className = 'pf-ribbon pf-index-ribbon';
    host.setAttribute('aria-hidden', 'true');
    head.prepend(host);

    const start = () => {
      if (!host.isConnected) {
        return;
      }
      const wave = Drupal.palefireRibbon.create(host, root);
      // What was still loading last time, to see what has landed since. A
      // section taken away unfinished (a new search) sends nothing.
      let loading = new Set();
      let swapping = false;
      const searching = () => {
        const now = new Set(root.querySelectorAll('[data-pf-index-late].is-searching'));
        const swapped = root.classList.contains('is-searching');
        loading.forEach((holder) => {
          if (!now.has(holder) && holder.isConnected) {
            wave.ripple();
          }
        });
        if (swapping && !swapped) {
          wave.ripple();
        }
        loading = now;
        swapping = swapped;
        wave.setBusy(swapped || now.size > 0);
      };
      const watched = new MutationObserver(searching);
      watched.observe(root, { attributes: true, attributeFilter: ['class'], subtree: true });
      const stop = wave.stop;
      wave.stop = () => {
        watched.disconnect();
        stop();
      };
      searching();
    };
    if (window.requestIdleCallback) {
      window.requestIdleCallback(start, { timeout: 1500 });
    }
    else {
      window.setTimeout(start, 300);
    }
  };

  Drupal.behaviors.palefireIndexRibbon = {
    attach(context) {
      once('pf-index-ribbon', '[data-pf-index]', context).forEach(ribbon);
    },
  };
})(Drupal, once);
