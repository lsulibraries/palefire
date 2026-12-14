/**
 * @file
 * A section's name on its index rule ("06 Faculty Fellows") as a link to the
 * section's own #anchor, so its address can be copied and shared.
 *
 * - Each .pf-index-rule__label inside a section is wrapped in a link to the
 *   nearest part of that section with an id (the section, or the hero's
 *   Quick Start tab, map and so on). Without this script the label stays the
 *   decoration it was.
 * - A plain click puts the anchor in the address bar without moving the
 *   page (the label is already on screen) and copies the address; a check
 *   takes the link mark's place for two seconds, with "Link copied" beside
 *   it on wider screens, and screen readers hear it. Where copying is not
 *   allowed, the address bar still has it, and the announcement says so.
 * - A modified click (new tab, new window) is the browser's own.
 */
((Drupal, once) => {
  const NS = 'http://www.w3.org/2000/svg';
  const MARKS = {
    link: 'M6.5 9.5a2.5 2.5 0 0 0 3.5 0l2.5-2.5A2.5 2.5 0 0 0 9 3.5L8 4.5M9.5 6.5a2.5 2.5 0 0 0-3.5 0L3.5 9A2.5 2.5 0 0 0 7 12.5l1-1',
    check: 'M3 8.5l3.25 3.25L13 5',
  };

  const mark = (name) => {
    const svg = document.createElementNS(NS, 'svg');
    svg.setAttribute('viewBox', '0 0 16 16');
    svg.setAttribute('focusable', 'false');
    svg.classList.add(`pf-index-rule__mark--${name}`);
    const path = document.createElementNS(NS, 'path');
    path.setAttribute('d', MARKS[name]);
    svg.append(path);
    return svg;
  };

  const enhance = (label) => {
    const rule = label.closest('.pf-index-rule');
    const section = rule && rule.closest('.pf-section');
    if (!section || label.closest('a')) {
      return;
    }
    let target = rule.parentElement;
    while (target && !target.id && target !== section) {
      target = target.parentElement;
    }
    if (!target || !target.id) {
      return;
    }

    const link = document.createElement('a');
    link.className = 'pf-index-rule__anchor';
    link.href = `#${encodeURIComponent(target.id)}`;
    label.before(link);
    label.removeAttribute('aria-hidden');
    const more = document.createElement('span');
    more.className = 'visually-hidden';
    more.textContent = Drupal.t(': link to this section');
    const marks = document.createElement('span');
    marks.className = 'pf-index-rule__mark';
    marks.setAttribute('aria-hidden', 'true');
    marks.append(mark('link'), mark('check'));
    const note = document.createElement('span');
    note.className = 'pf-index-rule__copied';
    note.setAttribute('aria-hidden', 'true');
    note.textContent = Drupal.t('Link copied');
    link.append(label, more, marks, note);

    let timer = 0;
    const copied = () => {
      link.classList.add('is-copied');
      window.clearTimeout(timer);
      timer = window.setTimeout(() => link.classList.remove('is-copied'), 2000);
      Drupal.announce(Drupal.t('Link copied.'));
    };
    const shown = () => Drupal.announce(Drupal.t('The link to this section is in the address bar.'));

    link.addEventListener('click', (event) => {
      if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
      }
      event.preventDefault();
      const url = new URL(window.location.href);
      url.hash = target.id;
      window.history.replaceState(window.history.state, '', url);
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(url.href).then(copied, shown);
      }
      else {
        shown();
      }
    });
  };

  Drupal.behaviors.palefireSectionLink = {
    attach(context) {
      once('pf-section-link', '.pf-section .pf-index-rule__label', context).forEach(enhance);
    },
  };
})(Drupal, once);
