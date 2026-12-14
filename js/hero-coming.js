/**
 * @file
 * Upcoming under the landing hero's search (includes/landing.html.twig,
 * hero_coming): the page is cached for a day, so a row whose event has
 * ended since is removed, and the whole list with the last one.
 */
(function (Drupal, once) {
  'use strict';

  Drupal.behaviors.palefireHeroComing = {
    attach(context) {
      once('pf-hero-coming', '[data-pf-hero-coming]', context).forEach((list) => {
        const now = new Date();
        list.querySelectorAll('.pf-hero-coming__item').forEach((item) => {
          const end = new Date(item.dataset.end);
          if (!Number.isNaN(end.getTime()) && end <= now) {
            item.remove();
          }
        });
        if (!list.querySelector('.pf-hero-coming__item')) {
          list.closest('.pf-landing__lead--coming')?.classList.remove('pf-landing__lead--coming');
          list.remove();
        }
      });
    },
  };
})(Drupal, once);
