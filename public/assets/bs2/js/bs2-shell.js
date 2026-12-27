/*
 * Baltimore Schools 2.0: small behaviours of the shared shell (V2_SHARED_SHELL_INTERFACE.md §3).
 * Pages work without it: navigation is plain links, forms post normally, the account chip is <details>.
 * 1. Drawer: native <dialog>. Focus goes to Close; Escape, Close, a link or a tap outside closes it;
 *    focus returns to Menu. It closes when the window reaches 1280 px.
 * 2. Account chip: opens the account menu and moves focus to its first item. Arrow keys, Home and End
 *    move between items; Escape closes it and returns focus to the chip; Tab or a click elsewhere closes it.
 * 3. Forms marked data-bs2-busy: the pressed button shows its busy state and a second press is ignored.
 */
(function () {
  'use strict';

  var drawer = document.getElementById('bs2-drawer');
  var menu = document.querySelector('[data-bs2-drawer-open]');

  if (drawer && menu && typeof drawer.showModal === 'function') {
    var closeButton = drawer.querySelector('[data-bs2-drawer-close]');

    menu.addEventListener('click', function () {
      drawer.showModal();
      menu.setAttribute('aria-expanded', 'true');
      if (closeButton) closeButton.focus();
    });
    if (closeButton) {
      closeButton.addEventListener('click', function () { drawer.close(); });
    }
    drawer.addEventListener('close', function () {
      menu.setAttribute('aria-expanded', 'false');
      if (menu.getClientRects().length) menu.focus();
    });
    drawer.addEventListener('click', function (event) {
      if (event.target.closest && event.target.closest('a')) {
        drawer.close();
        return;
      }
      if (event.target !== drawer) return;
      var box = drawer.getBoundingClientRect();
      if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) {
        drawer.close();
      }
    });
    var wide = window.matchMedia('(min-width: 1280px)');
    var onWide = function (event) {
      if (event.matches && drawer.open) {
        drawer.close();
        var main = document.getElementById('main');
        if (main) main.focus();
      }
    };
    if (wide.addEventListener) wide.addEventListener('change', onWide);
    else if (wide.addListener) wide.addListener(onWide);
  } else if (menu) {
    // No <dialog> support: leave the Menu button out; the content stays reachable.
    menu.hidden = true;
  }

  var chips = document.querySelectorAll('.bs2-account-chip');
  Array.prototype.forEach.call(chips, function (chip) {
    var items = function () { return Array.prototype.slice.call(chip.querySelectorAll('[role="menuitem"]')); };
    chip.addEventListener('toggle', function () {
      if (chip.open && items().length) items()[0].focus();
    });
    chip.addEventListener('keydown', function (event) {
      if (!chip.open) return;
      if (event.key === 'Escape') {
        chip.open = false;
        chip.querySelector('summary').focus();
        return;
      }
      if (event.key === 'Tab') {
        chip.open = false;
        return;
      }
      var list = items();
      var at = list.indexOf(document.activeElement);
      var next = null;
      if (event.key === 'ArrowDown') next = list[(at + 1) % list.length];
      else if (event.key === 'ArrowUp') next = list[(at - 1 + list.length) % list.length];
      else if (event.key === 'Home') next = list[0];
      else if (event.key === 'End') next = list[list.length - 1];
      if (next) {
        event.preventDefault();
        next.focus();
      }
    });
  });
  document.addEventListener('click', function (event) {
    Array.prototype.forEach.call(chips, function (chip) {
      if (chip.open && !chip.contains(event.target)) chip.open = false;
    });
  });

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form.hasAttribute || !form.hasAttribute('data-bs2-busy')) return;
    if (form.getAttribute('data-bs2-sent') === '1') {
      event.preventDefault();
      return;
    }
    form.setAttribute('data-bs2-sent', '1');
    var button = event.submitter || form.querySelector('button[type="submit"], button:not([type])');
    if (button && button.classList.contains('ui-btn')) {
      button.setAttribute('aria-busy', 'true');
      button.setAttribute('aria-disabled', 'true');
      if (!button.querySelector('.ui-btn__spinner')) {
        var spinner = document.createElement('span');
        spinner.className = 'ui-btn__spinner';
        spinner.setAttribute('aria-hidden', 'true');
        button.insertBefore(spinner, button.firstChild);
      }
    }
  });

  // A page restored from the back/forward cache can be submitted again.
  window.addEventListener('pageshow', function (event) {
    if (!event.persisted) return;
    Array.prototype.forEach.call(document.querySelectorAll('form[data-bs2-sent]'), function (form) {
      form.removeAttribute('data-bs2-sent');
      Array.prototype.forEach.call(form.querySelectorAll('.ui-btn[aria-busy]'), function (b) {
        b.removeAttribute('aria-busy');
        b.removeAttribute('aria-disabled');
        var s = b.querySelector('.ui-btn__spinner');
        if (s) s.remove();
      });
    });
  });
})();
