/* Baltimore Schools 2.0: public website behaviour (Batch V2-01).
   Only the mobile menu needs script. Questions use <details>, links work without script.
   Menu: focus moves to Close and stays inside (modal dialog). Escape, Close or a link closes it.
   Escape and Close return focus to Menu. A link lets the browser move to its section. */
(function () {
  'use strict';
  var menu = document.getElementById('ps-menu');
  var opener = document.querySelector('[data-ps-menu-open]');
  if (!menu || !opener || typeof menu.showModal !== 'function') {
    return;
  }
  var closer = menu.querySelector('[data-ps-menu-close]');
  var returnFocus = true;

  opener.setAttribute('aria-expanded', 'false');

  opener.addEventListener('click', function () {
    returnFocus = true;
    menu.showModal();
    opener.setAttribute('aria-expanded', 'true');
    if (closer) {
      closer.focus();
    }
  });

  if (closer) {
    closer.addEventListener('click', function () {
      menu.close();
    });
  }

  menu.querySelectorAll('[data-ps-menu-link]').forEach(function (link) {
    link.addEventListener('click', function () {
      returnFocus = false;
      menu.close();
    });
  });

  menu.addEventListener('close', function () {
    opener.setAttribute('aria-expanded', 'false');
    if (returnFocus) {
      opener.focus();
    }
  });

  // The menu is for widths below 1024. Close it if the window becomes wider.
  var wide = window.matchMedia('(min-width: 1024px)');
  var onWide = function (e) {
    if (e.matches && menu.open) {
      menu.close();
    }
  };
  if (typeof wide.addEventListener === 'function') {
    wide.addEventListener('change', onWide);
  }
})();
