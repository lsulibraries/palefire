/**
 * @file
 * Combined Search: the search ribbon (js/ribbon.js) behind the head.
 *
 * - It spills past the content column to the window's edges and fades out on
 *   every side, so it never ends on a line (_index-ribbon.scss).
 * - While a search is out (an in-place search, .pf-index.is-searching, or a
 *   late section still coming) the wave quickens, swells and brightens, and
 *   it eases back once they're in.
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
      const searching = () => wave.setBusy(root.classList.contains('is-searching') || !!root.querySelector('[data-pf-index-late].is-searching'));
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
