/*
 * Baltimore Schools 2.0, T-04 Enter grades (portal/v2/teacher/grades.php).
 * The page works without this script as a plain form. With it:
 * - search filters the rows; the save still covers the whole class;
 * - typing a score shows its percentage and letter (the scale on the page) and marks the row as changed;
 *   a score outside 0 to the maximum says so at once (the server checks again when saving);
 * - the save bar counts unsaved changes, and Send for review hides while there are any;
 * - leaving with unsaved changes asks first.
 */
(function () {
  'use strict';
  Array.prototype.forEach.call(document.querySelectorAll('[data-bs2-js]'), function (el) { el.hidden = false; });
  var form = document.querySelector('form[data-bs2-grades]');
  var rows = Array.prototype.slice.call(document.querySelectorAll('[data-grade-row]'));
  var search = document.getElementById('grade-search');
  var none = document.querySelector('[data-no-results]');
  if (search) {
    search.addEventListener('input', function () {
      var q = search.value.trim().toLowerCase();
      var shown = 0;
      rows.forEach(function (row) {
        var hit = q === '' || row.getAttribute('data-name').indexOf(q) !== -1;
        row.hidden = !hit;
        if (hit) shown++;
      });
      if (none) none.hidden = shown !== 0;
    });
  }
  if (!form) return;

  var max = parseFloat(form.getAttribute('data-max'));
  var bands = [];
  try {
    var raw = JSON.parse(form.getAttribute('data-bands') || '{}');
    Object.keys(raw).forEach(function (label) { bands.push([label, parseFloat(raw[label])]); });
    bands.sort(function (a, b) { return b[1] - a[1]; });
  } catch (e) { bands = []; }
  var dirtyText = form.querySelector('[data-dirty-count]');
  var send = form.querySelector('[data-send-link]');
  var leaving = false;
  var valid = /^\d{1,4}(\.\d{1,2})?$/;

  var label = function (pct) {
    var text = (Math.round(pct * 10) / 10).toString() + '%';
    for (var i = 0; i < bands.length; i++) {
      if (pct >= bands[i][1]) return [text, bands[i][0]];
    }
    return [text, ''];
  };
  var setResult = function (cell, value) {
    while (cell.firstChild) cell.removeChild(cell.firstChild);
    if (value === null) {
      var span = document.createElement('span');
      span.className = 'ui-grades__none';
      span.textContent = 'Not graded yet';
      cell.appendChild(span);
      return;
    }
    var parts = label(value / max * 100);
    var strong = document.createElement('strong');
    strong.textContent = parts[0];
    cell.appendChild(strong);
    if (parts[1] !== '') cell.appendChild(document.createTextNode(' ' + parts[1]));
  };
  var update = function () {
    var dirty = 0;
    var wrong = 0;
    rows.forEach(function (row) {
      var input = row.querySelector('input');
      var value = input.value.trim();
      var saved = row.getAttribute('data-saved');
      var ok = value === '' || (valid.test(value) && parseFloat(value) <= max);
      var changed = value !== saved && !(ok && value !== '' && saved !== '' && parseFloat(value) === parseFloat(saved));
      if (changed) dirty++;
      if (!ok) wrong++;
      row.classList.toggle('ui-grades__row--dirty', changed && ok);
      row.classList.toggle('ui-grades__row--error', !ok);
      if (ok) input.removeAttribute('aria-invalid'); else input.setAttribute('aria-invalid', 'true');
      row.querySelector('[data-status]').textContent = !ok ? 'Enter 0 to ' + form.getAttribute('data-max').replace(/\.?0+$/, '') : (changed ? 'Unsaved change' : (saved === '' ? 'Not graded yet' : 'Saved'));
      if (ok && row.hasAttribute('data-touched')) setResult(row.querySelector('[data-result]'), value === '' ? null : parseFloat(value));
    });
    dirtyText.textContent = (dirty === 0 ? 'No unsaved changes' : dirty + (dirty === 1 ? ' unsaved change' : ' unsaved changes'))
      + (wrong > 0 ? ' · ' + wrong + (wrong === 1 ? ' score to correct' : ' scores to correct') : '');
    if (send) send.hidden = dirty > 0;
    return dirty;
  };
  rows.forEach(function (row) {
    row.querySelector('input').addEventListener('input', function () {
      row.setAttribute('data-touched', '');
      update();
    });
  });
  form.addEventListener('submit', function () { leaving = true; });
  window.addEventListener('beforeunload', function (event) {
    if (!leaving && update() > 0) {
      event.preventDefault();
      event.returnValue = '';
    }
  });
}());
