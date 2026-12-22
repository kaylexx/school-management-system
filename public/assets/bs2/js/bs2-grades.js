/*
 * Baltimore Schools 2.0, T-04 Enter grades and Results (portal/v2/teacher/grades.php; notes 120:22023).
 * The page works without this script as a plain form. With it:
 * - the pickers apply at once and show "Loading scores" while the next page loads;
 * - search filters the rows by name or ID; the save still covers the whole class;
 * - typing a score shows its percentage and letter (the scale on the page) and marks the row as changed;
 *   a score outside 0 to the maximum says so under its field at once (the server checks again when saving);
 * - the count line and the save bar count saved, not graded, unsaved and wrong scores; Send for review
 *   hides while there are unsaved changes;
 * - leaving with unsaved changes asks "Leave without saving?" first (Keep editing or Leave).
 */
(function () {
  'use strict';
  Array.prototype.forEach.call(document.querySelectorAll('[data-bs2-js]'), function (el) { el.hidden = false; });
  var form = document.querySelector('form[data-bs2-grades]');
  var picker = document.querySelector('form.ui-grade-pick');
  var rows = Array.prototype.slice.call(document.querySelectorAll('[data-grade-row]'));
  var search = document.getElementById('grade-search');
  var none = document.querySelector('[data-no-results]');
  var leaving = false;
  var plural = function (n, one, many) { return n + ' ' + (n === 1 ? one : many); };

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

  var max = form ? parseFloat(form.getAttribute('data-max')) : 0;
  var maxLabel = form ? form.getAttribute('data-max-label') : '';
  var bands = [];
  if (form) {
    try {
      var raw = JSON.parse(form.getAttribute('data-bands') || '{}');
      Object.keys(raw).forEach(function (label) { bands.push([label, parseFloat(raw[label])]); });
      bands.sort(function (a, b) { return b[1] - a[1]; });
    } catch (e) { bands = []; }
  }
  var valid = /^\d{1,4}(\.\d{1,2})?$/;
  var clock = document.querySelector('template[data-clock]');

  var setResult = function (cell, value) {
    while (cell.firstChild) cell.removeChild(cell.firstChild);
    var gv = document.createElement('span');
    gv.className = 'ui-gv';
    if (value === null) {
      gv.className += ' ui-gv--pending';
      if (clock) gv.appendChild(clock.content.cloneNode(true));
      var text = document.createElement('span');
      text.textContent = 'Not graded yet';
      gv.appendChild(text);
    } else {
      var pct = Math.round(value / max * 1000) / 10;
      var strong = document.createElement('strong');
      strong.textContent = pct.toString() + '%';
      gv.appendChild(strong);
      for (var i = 0; i < bands.length; i++) {
        if (pct >= bands[i][1]) {
          var letter = document.createElement('span');
          letter.textContent = bands[i][0];
          gv.appendChild(letter);
          break;
        }
      }
    }
    cell.appendChild(gv);
  };

  var dirtyCount = function () { return 0; };
  if (form) {
    var dirtyText = form.querySelector('[data-dirty-count]');
    var counts = form.querySelector('[data-grade-counts]');
    var send = form.querySelector('[data-send-link]');
    var update = function () {
      var dirty = 0;
      var wrong = 0;
      var saved = 0;
      rows.forEach(function (row) {
        var input = row.querySelector('input');
        var value = input.value.trim();
        var before = row.getAttribute('data-saved');
        var ok = value === '' || (valid.test(value) && parseFloat(value) <= max);
        var changed = value !== before && !(ok && value !== '' && before !== '' && parseFloat(value) === parseFloat(before));
        if (changed) dirty++;
        if (!ok) wrong++;
        if (before !== '') saved++;
        row.classList.toggle('ui-scoresheet__row--dirty', changed && ok);
        row.classList.toggle('ui-scoresheet__row--error', !ok);
        var error = row.querySelector('.ui-score__error');
        if (ok) {
          input.removeAttribute('aria-invalid');
          input.removeAttribute('aria-describedby');
          error.hidden = true;
        } else {
          input.setAttribute('aria-invalid', 'true');
          input.setAttribute('aria-describedby', error.id);
          error.textContent = 'Enter 0 to ' + maxLabel + '.';
          error.hidden = false;
        }
        var status = row.querySelector('[data-status]');
        status.textContent = !ok ? 'Not saved' : (changed ? 'Unsaved change' : (before === '' ? 'Not graded yet' : 'Saved'));
        status.classList.toggle('ui-scoresheet__status--pending', ok && !changed && before === '');
        if (row.hasAttribute('data-touched')) {
          // A wrong entry is not a result: the saved one stays, or none.
          var shown = ok ? value : before;
          setResult(row.querySelector('[data-result]'), shown === '' ? null : parseFloat(shown));
        }
      });
      if (counts) counts.textContent = saved + ' saved · ' + (rows.length - saved) + ' not graded yet' + (wrong > 0 ? ' · ' + wrong + ' to correct' : '');
      dirtyText.textContent = (dirty === 0 ? 'No unsaved changes' : plural(dirty, 'unsaved change', 'unsaved changes'))
        + (wrong > 0 ? ' · ' + plural(wrong, 'score to correct', 'scores to correct') : '');
      if (send) send.hidden = dirty > 0;
      return dirty;
    };
    dirtyCount = update;
    rows.forEach(function (row) {
      row.querySelector('input').addEventListener('input', function () {
        row.setAttribute('data-touched', '');
        update();
      });
    });
    form.addEventListener('submit', function () { leaving = true; });
  }

  // Leave without saving? (the Confirm dialog of the Form action bar).
  var leaveDialog = document.getElementById('leave-dialog');
  var pendingLeave = null;
  var askLeave = function (go) {
    var dirty = dirtyCount();
    if (dirty === 0 || leaving || !leaveDialog || typeof leaveDialog.showModal !== 'function') { go(); return; }
    pendingLeave = go;
    leaveDialog.querySelector('[data-leave-text]').textContent = plural(dirty, 'score is', 'scores are') + ' not saved and will be lost.';
    leaveDialog.showModal();
  };
  if (leaveDialog) {
    leaveDialog.querySelector('[data-close]').addEventListener('click', function () { leaveDialog.close(); });
    leaveDialog.querySelector('[data-confirm-leave]').addEventListener('click', function () {
      leaving = true;
      leaveDialog.close();
      if (pendingLeave) pendingLeave();
    });
    leaveDialog.addEventListener('close', function () { if (!leaving) pendingLeave = null; });
  }
  document.addEventListener('click', function (event) {
    var link = event.target.closest('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey
        || link.target === '_blank' || link.getAttribute('href').charAt(0) === '#' || link.closest('dialog')) return;
    if (dirtyCount() === 0) return;
    event.preventDefault();
    askLeave(function () { window.location.assign(link.href); });
  });

  // The pickers apply at once, after asking about unsaved scores, and show the loading state meanwhile.
  if (picker) {
    var loading = document.querySelector('[data-grade-loading]');
    var body = document.querySelector('[data-grade-body]');
    var pickText = function (name) {
      var field = picker.querySelector('select[name=' + name + ']');
      return field && !field.disabled && field.selectedIndex >= 0 ? field.options[field.selectedIndex].text : '';
    };
    var go = function (select) {
      leaving = true;
      var work = picker.querySelector('select[name=work]');
      if (select.name !== 'work' && work) work.disabled = true; // a new class or subject starts from its own assignments
      if (loading && body) {
        var what = [pickText('class'), pickText('work')].filter(function (t) { return t !== ''; });
        var text = loading.querySelector('.ui-state__text');
        if (text) text.textContent = 'Fetching ' + what.join(' and ') + '.';
        body.hidden = true;
        loading.hidden = false;
      }
      picker.submit();
    };
    Array.prototype.forEach.call(picker.querySelectorAll('select'), function (select) {
      var previous = select.value;
      select.addEventListener('change', function () {
        askLeave(function () { go(select); });
        if (!leaving && leaveDialog) {
          leaveDialog.addEventListener('close', function restore() {
            leaveDialog.removeEventListener('close', restore);
            if (!leaving) select.value = previous;
          });
        }
      });
    });
  }

  window.addEventListener('beforeunload', function (event) {
    if (!leaving && dirtyCount() !== 0) {
      event.preventDefault();
      event.returnValue = '';
    }
  });
}());
