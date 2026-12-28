/*
 * S-08 Documents (notes 159:8723). Works without script; this adds:
 * 1. Search narrows the list as the student types (the q field still works on Enter without script).
 * 2. Phones: Filters opens the Type choice in a side panel; it applies on Show documents. On wider
 *    screens a changed Type applies at once (bs2-portal.js, data-bs2-autosubmit).
 * 3. A changed filter shows "Loading documents" while the page is fetched.
 * 4. Print on the report page uses the browser's print.
 */
(function () {
  'use strict';
  Array.prototype.forEach.call(document.querySelectorAll('[data-bs2-js]'), function (el) { el.hidden = false; });

  Array.prototype.forEach.call(document.querySelectorAll('[data-s08-print]'), function (button) {
    button.addEventListener('click', function () { window.print(); });
  });

  var tools = document.getElementById('work-tools');
  if (!tools) return;
  tools.setAttribute('data-work-ready', '');
  var filters = document.getElementById('work-filters');
  var opener = tools.querySelector('[data-work-filters-open]');
  var loading = document.querySelector('[data-work-loading]');
  var list = document.querySelector('[data-work-list]');
  var nomatch = document.querySelector('[data-work-nomatch]');

  // In the phone panel a changed select waits for Show documents.
  filters.addEventListener('change', function (event) { if (filters.open) event.stopPropagation(); }, true);
  opener.addEventListener('click', function () {
    if (typeof filters.showModal !== 'function') return;
    filters.showModal();
    var first = filters.querySelector('select');
    if (first) first.focus();
  });
  filters.addEventListener('close', function () { if (document.contains(opener)) opener.focus(); });
  Array.prototype.forEach.call(filters.querySelectorAll('[data-work-close]'), function (b) {
    b.addEventListener('click', function () { filters.close(); });
  });

  var showLoading = function () {
    if (!loading) return;
    loading.hidden = false;
    if (list) list.hidden = true;
    if (nomatch) nomatch.hidden = true;
  };
  tools.addEventListener('submit', showLoading);
  Array.prototype.forEach.call(tools.querySelectorAll('select'), function (select) {
    select.addEventListener('change', function () { if (!filters.open) showLoading(); });
  });

  // Live search over the rendered rows; the table and the phone list are in the same order.
  var search = document.getElementById('q');
  var count = tools.querySelector('[data-work-count]');
  var rows = document.querySelectorAll('.ui-worktable [data-work-row]');
  var cards = document.querySelectorAll('.ui-workcards [data-work-row]');
  var all = parseInt(count.getAttribute('data-all'), 10) || 0;
  var label = function (n) { return n + (n === 1 ? ' document' : ' documents'); };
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
      count.textContent = (shown === all ? label(all) : shown + ' of ' + label(all)) + ', newest first';
    });
  }
})();
