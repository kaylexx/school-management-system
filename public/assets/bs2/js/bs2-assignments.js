/*
 * T-05 Assignments (notes 122:10358); T-06 Roster uses the same toolbar and phone filter panel (#work-tools).
 * 1. Search narrows the list as the teacher types (the q field still works without script, on Enter).
 * 2. Phones: Filters opens the class and type filters in a side panel; they apply on Show assignments.
 * 3. Create assignment opens the side panel in the page; focus moves to Title and returns to the
 *    button on close. A panel rendered open by the server (Edit, a refused save) is made modal by
 *    bs2-portal.js and closes by going back to the list.
 * 4. A changed filter shows the loading state while the page is fetched.
 */
(function () {
  'use strict';
  Array.prototype.forEach.call(document.querySelectorAll('[data-bs2-js]'), function (el) { el.hidden = false; });
  var tools = document.getElementById('work-tools');
  var phone = window.matchMedia('(max-width: 767.98px)');

  function openPanel(dialog, opener, focusSel) {
    if (typeof dialog.showModal !== 'function') return false;
    dialog.setAttribute('data-bs2-modal-ready', ''); // the inline (no script) dialog style no longer applies
    dialog.showModal();
    var first = dialog.querySelector(focusSel);
    if (first) first.focus();
    var done = function () {
      dialog.removeEventListener('close', done);
      if (opener && document.contains(opener)) opener.focus();
    };
    dialog.addEventListener('close', done);
    return true;
  }

  if (tools) {
    tools.setAttribute('data-work-ready', '');
    var filters = document.getElementById('work-filters');
    var opener = tools.querySelector('[data-work-filters-open]');
    var loading = document.querySelector('[data-work-loading]');
    var list = document.querySelector('[data-work-list]');
    // In the phone panel a changed select waits for Show assignments; inline (desktop) it applies at once.
    filters.addEventListener('change', function (event) {
      if (filters.open) event.stopPropagation();
    }, true);
    opener.addEventListener('click', function () { openPanel(filters, opener, 'select'); });
    Array.prototype.forEach.call(filters.querySelectorAll('[data-work-close]'), function (b) {
      b.addEventListener('click', function () { filters.close(); });
    });
    var showLoading = function () {
      if (!loading) return;
      loading.hidden = false;
      if (list) list.hidden = true;
      var other = document.querySelectorAll('.ui-worklist ~ .ui-state, [data-work-nomatch], .ui-worklist__loading ~ .ui-state');
      Array.prototype.forEach.call(other, function (el) { el.hidden = true; });
    };
    tools.addEventListener('submit', showLoading);
    Array.prototype.forEach.call(tools.querySelectorAll('select'), function (select) {
      select.addEventListener('change', function () { if (!filters.open) showLoading(); });
    });

    // Live search over the rendered rows (both the table and the phone list carry data-title).
    var search = document.getElementById('q');
    var count = tools.querySelector('[data-work-count]');
    var nomatch = document.querySelector('[data-work-nomatch]');
    var rows = document.querySelectorAll('.ui-worktable [data-work-row]');
    var cards = document.querySelectorAll('.ui-workcards [data-work-row]');
    var total = parseInt(count.getAttribute('data-total'), 10) || 0;
    var label = function (n) { return n + (n === 1 ? ' assignment' : ' assignments'); };
    if (search && rows.length) {
      search.addEventListener('input', function () {
        var needle = search.value.trim().toLowerCase();
        var shown = 0;
        Array.prototype.forEach.call(rows, function (row, i) {
          var hit = needle === '' || row.getAttribute('data-title').indexOf(needle) !== -1;
          row.hidden = !hit;
          if (cards[i]) cards[i].hidden = !hit;
          if (hit) shown++;
        });
        if (list) list.hidden = shown === 0;
        if (nomatch) nomatch.hidden = shown !== 0;
        count.textContent = shown === total ? label(total) : shown + ' of ' + label(total);
      });
    }
  }

  // Create assignment from the header, in the page.
  var panel = document.getElementById('work-dialog');
  if (panel && !panel.hasAttribute('data-bs2-modal')) {
    var openers = document.querySelectorAll('a[href*="new=1"]');
    Array.prototype.forEach.call(openers, function (a) {
      a.addEventListener('click', function (event) {
        if (openPanel(panel, a, '#title')) event.preventDefault();
      });
    });
    Array.prototype.forEach.call(panel.querySelectorAll('[data-work-close]'), function (b) {
      b.addEventListener('click', function (event) { event.preventDefault(); panel.close(); });
    });
  }

  // The browser's own jump to the #fragment, after load, drops the focus that was set before it, so
  // focus is placed once that is done: Title in a panel the server opened (Edit, a refused save), or,
  // back from Edit or a save (#work-<id>), the row's action, so keyboard users continue where they were.
  window.addEventListener('load', function () {
    window.setTimeout(function () {
      var target = null;
      if (panel && panel.open) {
        target = panel.querySelector('[aria-invalid="true"]') || panel.querySelector('#title');
      } else {
        var hash = window.location.hash.match(/^#work-(\d+)$/);
        var row = hash && document.getElementById('work-' + hash[1]);
        if (row) {
          var index = Array.prototype.indexOf.call(document.querySelectorAll('.ui-worktable [data-work-row]'), row);
          var card = document.querySelectorAll('.ui-workcards [data-work-row]')[index];
          target = phone.matches && card ? card.querySelector('[data-work-action]') : row.querySelector('[data-work-action]');
        }
      }
      if (target) target.focus();
    }, 0);
  });
})();
