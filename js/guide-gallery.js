/**
 * @file
 * An image group in a guide (.pf-exhibit-group--guide), or any list marked
 * data-pf-gallery (a room's photos, paragraph--location-photos): a picture opens in
 * the full-screen viewer (js/viewer.js) with its caption beside it, and the
 * arrows step through the rest of its group. Exhibitions do this in
 * js/exhibition.js, which a guide doesn't load.
 *
 * A list marked data-pf-gallery="exhibit" (the Collections cabinet's
 * drawers, includes/collections-cabinet.html.twig) opens on the exhibitions'
 * stage instead (kind 'exhibit', .is-staged), as an exhibition's pictures
 * open: grown out of the picture clicked, each link's data-title as the
 * title and its data-caption as the label, the group's name (its
 * data-pf-gallery-name, else its section's title) beside the count, and the
 * arrows stopping at the first and the last picture.
 *
 * Without the script, or with a modifier key, the link opens the picture's
 * largest version.
 *
 * Drupal.palefireGuideGallery.open(link, from) opens a link from another
 * script, grown out of the picture given (the Collections cabinet's
 * gallery, js/cabinet.js). Closing on a link that is hidden (the
 * cabinet's drawers keep all but the first so) puts focus back on the
 * group's first link.
 */
(function (Drupal, once) {
  'use strict';

  const viewer = Drupal.palefireViewer;
  const GROUP = '.pf-exhibit-group--guide, [data-pf-gallery]';
  // A link to another site: the exhibitions' arrow (markOutside(), js/exhibition.js).
  const OUT = '<svg class="pf-exhibit-out" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square" aria-hidden="true" focusable="false"><path d="M5 11 11 5M6 5h5v5"/></svg>';
  let state = null;

  // The viewer's copy of a thumbnail: the size already loaded first, then
  // the largest the srcset offers for the stage. data-full is the original,
  // swapped in on zoom.
  function stageImg(link) {
    const thumb = link.querySelector('img');
    const img = document.createElement('img');
    img.className = 'pf-viewer__img pf-viewer__zoomable';
    img.alt = thumb ? thumb.alt : '';
    if (link.dataset.width) {
      img.width = parseInt(link.dataset.width, 10);
      img.height = parseInt(link.dataset.height, 10);
    }
    img.src = thumb && thumb.currentSrc ? thumb.currentSrc : link.href;
    img.decoding = 'async';
    img.dataset.full = link.href;
    if (thumb && thumb.getAttribute('srcset')) {
      const large = new Image();
      large.decoding = 'async';
      large.sizes = '(min-width: 62rem) 62vw, 100vw';
      large.onload = () => {
        if (img.isConnected && !img.closest('.is-zoomed')) {
          img.src = large.currentSrc;
        }
      };
      large.srcset = thumb.getAttribute('srcset');
    }
    return img;
  }

  // Where a picture is from (data-source, data-call, data-links: its
  // record, finding aid or exhibition), as the rows an exhibition's
  // caption gives in the panel (fillLabel() in js/exhibition.js): Source,
  // Call no. and View, its links as stacked slabs, each opening in a new
  // tab with the arrow at its end (.pf-viewer__slabs, as an exhibition's).
  function creditList(link) {
    let links = [];
    try {
      links = JSON.parse(link.dataset.links || '[]');
    }
    catch (e) {
      links = [];
    }
    const list = document.createElement('dl');
    list.className = 'pf-viewer__credit';
    const row = (name, nodes) => {
      const item = document.createElement('div');
      const term = document.createElement('dt');
      const value = document.createElement('dd');
      term.textContent = name;
      value.append(...nodes);
      item.append(term, value);
      list.append(item);
    };
    if (link.dataset.source) {
      row(Drupal.t('Source'), [document.createTextNode(link.dataset.source)]);
    }
    if (link.dataset.call) {
      row(Drupal.t('Call no.'), [document.createTextNode(link.dataset.call)]);
    }
    const slabs = document.createElement('ul');
    slabs.className = 'pf-viewer__slabs';
    links.filter((item) => item && item.text && item.url).forEach((item) => {
      const li = document.createElement('li');
      const a = document.createElement('a');
      a.className = 'pf-viewer__slab';
      a.href = item.url;
      a.target = '_blank';
      a.relList.add('noopener');
      const text = document.createElement('span');
      text.className = 'pf-viewer__slab-text';
      text.textContent = item.text;
      const note = document.createElement('span');
      note.className = 'visually-hidden';
      note.textContent = ' ' + Drupal.t('(opens in a new tab)');
      a.append(text, note);
      a.insertAdjacentHTML('beforeend', OUT.replace('pf-exhibit-out', 'pf-viewer__slab-out'));
      li.append(a);
      slabs.append(li);
    });
    if (slabs.children.length) {
      row(Drupal.t('View'), [slabs]);
    }
    return list.children.length ? list : null;
  }

  function fill(index) {
    const view = viewer.get();
    const n = state.links.length;
    state.index = state.staged ? Math.max(0, Math.min(n - 1, index)) : (index + n) % n;
    const link = state.links[state.index];
    const frame = document.createElement('div');
    frame.className = 'pf-viewer__frame';
    frame.append(stageImg(link));
    view.media.replaceChildren(frame);

    const figure = link.closest('figure');
    const caption = figure ? figure.querySelector(':scope > figcaption') : null;
    view.dialog.removeAttribute('aria-labelledby');
    view.dialog.setAttribute('aria-label', Drupal.t('Image viewer'));
    if (state.staged && link.dataset.title) {
      view.title.textContent = link.dataset.title;
      view.title.hidden = false;
      view.label.replaceChildren();
      if (link.dataset.caption) {
        const p = document.createElement('p');
        p.textContent = link.dataset.caption;
        view.label.append(p);
      }
      const credit = creditList(link);
      if (credit) {
        view.label.append(credit);
      }
      view.label.hidden = !view.label.childNodes.length;
    }
    else {
      view.title.hidden = true;
      view.label.replaceChildren(...(caption ? Array.from(caption.cloneNode(true).childNodes) : []));
      view.label.hidden = !caption;
    }
    view.body.replaceChildren();
    view.gallery.textContent = state.staged ? state.name : '';
    view.count.textContent = n > 1 ? Drupal.t('Image @n of @total', { '@n': state.index + 1, '@total': n }) : '';
    viewer.sync({ steps: n, bare: !state.staged && !caption && n < 2, ends: state.staged ? [state.index === 0, state.index === n - 1] : [] });
  }

  const handler = {
    step: (delta) => fill(state.index + delta),
    close: () => viewer.close(state.links[state.index].querySelector('img')),
    closed: () => {
      const link = state && state.links[state.index];
      state = null;
      if (link && link.isConnected) {
        const shown = link.closest('[hidden]') ? link.closest(GROUP).querySelector('a[data-pf-lightbox]') : link;
        shown.focus({ preventScroll: true });
      }
    },
  };

  function open(link, from = null) {
    const group = link.closest(GROUP);
    state = {
      links: Array.from(group.querySelectorAll('a[data-pf-lightbox]')),
      index: 0,
      staged: group.dataset.pfGallery === 'exhibit',
      name: '',
    };
    if (state.staged) {
      const section = group.closest('section');
      const title = section && section.querySelector('.pf-section__title');
      state.name = (group.dataset.pfGalleryName || (title ? title.textContent : '')).replace(/\s+/g, ' ').trim();
    }
    viewer.show(handler, () => fill(state.links.indexOf(link)), { from: from || link.querySelector('img'), kind: state.staged ? 'exhibit' : '' });
  }

  Drupal.palefireGuideGallery = { open };

  Drupal.behaviors.palefireGuideGallery = {
    attach(context) {
      once('pf-guide-gallery', ':is(.pf-exhibit-group--guide, [data-pf-gallery]) a[data-pf-lightbox]', context).forEach((link) => {
        link.addEventListener('click', (event) => {
          if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || !window.HTMLDialogElement) {
            return;
          }
          event.preventDefault();
          open(link);
        });
      });
    },
  };
})(Drupal, once);
