/*
 * Baltimore Schools 2.0, T-02 Take attendance (portal/v2/teacher/attendance.php).
 * The page works without this script as a plain form. With it:
 * - search filters the rows; counts and the save still cover the whole class;
 * - Mark all present fills only students without a mark (D-030); Reset goes back to the saved marks;
 * - the save bar counts unsaved changes; screen readers hear the counts after marking stops;
 * - Save sends the whole class at once. If the connection fails, nothing leaves the page. If someone
 *   saved first, their marks become the saved ones and the unsaved marks stay chosen;
 * - leaving with unsaved marks asks first (links, the class and period choice, the browser).
 */
(function () {
  'use strict';
  Array.prototype.forEach.call(document.querySelectorAll('[data-bs2-js]'), function (el) { el.hidden = false; });

  var rows = Array.prototype.slice.call(document.querySelectorAll('[data-roster-row]'));
  var search = document.getElementById('roster-search');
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

  var form = document.querySelector('form[data-bs2-attendance]');
  var guard = document.querySelector('form[data-bs2-guard]');
  if (!form) {
    // Nothing to lose on a read-only lesson: the class and period choice applies at once.
    if (guard) {
      Array.prototype.forEach.call(guard.querySelectorAll('select'), function (select) {
        select.addEventListener('change', function () { guard.submit(); });
      });
    }
    return;
  }

  var save = form.querySelector('[data-save]');
  var finalLink = document.querySelector('[data-final-link]');
  var spinner = save.querySelector('.ui-btn__spinner');
  var revision = form.querySelector('[data-revision]');
  var dirtyText = form.querySelector('[data-dirty-count]');
  var unmarkedText = form.querySelector('[data-unmarked-count]');
  var fillNote = document.querySelector('[data-fill-note]');
  var feedback = document.querySelector('[data-feedback]');
  var icons = document.querySelector('template[data-alert-icons]');
  var announce = document.createElement('p');
  announce.className = 'bs2-visually-hidden';
  announce.setAttribute('role', 'status');
  form.appendChild(announce);
  var leaving = false;
  var locked = false;
  var timer = null;

  var plural = function (n, one, many) { return n + ' ' + (n === 1 ? one : many); };
  var chosen = function (row) {
    var input = row.querySelector('input[type=radio]:checked');
    return input ? input.value : '';
  };
  var dirtyCount = function () {
    return rows.filter(function (row) { return chosen(row) !== row.getAttribute('data-saved'); }).length;
  };

  function refresh(quiet) {
    var counts = { present: 0, late: 0, absent: 0, unmarked: 0 };
    var dirty = 0;
    rows.forEach(function (row) {
      var mark = chosen(row);
      var changed = mark !== row.getAttribute('data-saved');
      counts[mark === '' ? 'unmarked' : mark]++;
      if (changed) dirty++;
      row.classList.toggle('ui-roster__row--dirty', changed);
      var source = row.querySelector('[data-source]'); // none on an Auto-marked (locked) row
      if (source) source.textContent = changed ? 'Unsaved change' : (mark === '' ? 'Not marked yet' : 'Manual');
    });
    Object.keys(counts).forEach(function (key) {
      var el = document.querySelector('[data-count="' + key + '"]');
      if (el) el.textContent = counts[key];
    });
    dirtyText.textContent = dirty === 0 ? 'No unsaved changes' : plural(dirty, 'unsaved change', 'unsaved changes');
    unmarkedText.textContent = counts.unmarked === 0 ? 'Every student has a mark' : plural(counts.unmarked, 'student without a mark', 'students without a mark');
    if (fillNote) fillNote.textContent = counts.unmarked === 0 ? 'Every student has a mark. Mark all present changes nothing.' : 'Mark all present fills the ' + plural(counts.unmarked, 'unmarked student', 'unmarked students') + '. Marks already chosen stay.';
    save.disabled = locked || dirty === 0;
    // "Make attendance final" confirms the saved draft only: hidden while any mark is unsaved.
    if (finalLink) finalLink.hidden = locked || dirty > 0;
    if (!quiet) {
      clearTimeout(timer);
      timer = setTimeout(function () {
        announce.textContent = counts.present + ' present, ' + counts.late + ' late, ' + counts.absent + ' absent, ' + counts.unmarked + ' unmarked. ' + dirtyText.textContent + '.';
      }, 1200);
    }
  }

  function setMark(row, value) {
    var input = row.querySelector('input[type=radio][value="' + value + '"]');
    if (input) input.checked = true;
  }

  function showFeedback(kind, title, text) {
    if (!feedback) return;
    feedback.textContent = '';
    var box = document.createElement('div');
    box.className = 'ui-alert ui-alert--' + kind;
    box.setAttribute('role', kind === 'error' ? 'alert' : 'status');
    var icon = icons ? icons.content.querySelector('[data-kind="' + kind + '"]') : null;
    if (icon) box.appendChild(icon.firstElementChild.cloneNode(true));
    var body = document.createElement('div');
    body.className = 'ui-alert__text';
    var t = document.createElement('p');
    t.className = 'ui-alert__title';
    t.textContent = title;
    body.appendChild(t);
    if (text) {
      var d = document.createElement('p');
      d.className = 'ui-alert__detail';
      d.textContent = text;
      body.appendChild(d);
    }
    box.appendChild(body);
    feedback.appendChild(box);
  }

  function lock() {
    locked = true;
    Array.prototype.forEach.call(form.querySelectorAll('.ui-markset input[type=radio]'), function (input) { input.disabled = true; });
    Array.prototype.forEach.call(document.querySelectorAll('[data-mark-all], [data-reset]'), function (b) { b.disabled = true; });
  }

  form.addEventListener('change', function (event) {
    if (event.target.matches('.ui-markset input')) refresh(false);
  });

  var markAll = document.querySelector('[data-mark-all]');
  if (markAll) {
    markAll.addEventListener('click', function () {
      rows.forEach(function (row) { if (chosen(row) === '') setMark(row, 'present'); });
      refresh(false);
    });
  }

  // Dialogs: Reset and Leave without saving.
  var resetDialog = document.getElementById('reset-dialog');
  var leaveDialog = document.getElementById('leave-dialog');
  var pendingLeave = null;
  var open = function (dialog) { if (dialog && typeof dialog.showModal === 'function') dialog.showModal(); };
  Array.prototype.forEach.call(document.querySelectorAll('dialog [data-close]'), function (button) {
    button.addEventListener('click', function () { button.closest('dialog').close(); });
  });
  var resetButton = document.querySelector('[data-reset]');
  if (resetButton) {
    resetButton.addEventListener('click', function () {
      var dirty = dirtyCount();
      if (dirty === 0) return;
      resetDialog.querySelector('[data-reset-text]').textContent = plural(dirty, 'unsaved mark goes', 'unsaved marks go') + ' back to the last saved ones.';
      open(resetDialog);
    });
    resetDialog.querySelector('[data-confirm-reset]').addEventListener('click', function () {
      rows.forEach(function (row) { setMark(row, row.getAttribute('data-saved')); });
      resetDialog.close();
      refresh(false);
      resetButton.focus();
    });
  }
  var askLeave = function (go) {
    var dirty = dirtyCount();
    if (dirty === 0 || leaving) { go(); return; }
    pendingLeave = go;
    leaveDialog.querySelector('[data-leave-text]').textContent = plural(dirty, 'mark is', 'marks are') + ' not saved and will be lost.';
    open(leaveDialog);
  };
  if (leaveDialog) {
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
        || link.target === '_blank' || link.getAttribute('href').charAt(0) === '#') return;
    if (dirtyCount() === 0) return;
    event.preventDefault();
    askLeave(function () { window.location.assign(link.href); });
  });
  if (guard) {
    Array.prototype.forEach.call(guard.querySelectorAll('select'), function (select) {
      var previous = select.value;
      select.addEventListener('change', function () {
        askLeave(function () { leaving = true; guard.submit(); });
        if (!leaving && dirtyCount() !== 0) {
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

  // Save: the whole class in one request. The page only leaves after the server has saved.
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if (locked || dirtyCount() === 0 || save.getAttribute('aria-busy') === 'true') return;
    save.setAttribute('aria-busy', 'true');
    save.disabled = true;
    if (spinner) spinner.hidden = false;
    save.querySelector('.ui-btn__label').textContent = 'Saving…';
    var done = function () {
      save.removeAttribute('aria-busy');
      if (spinner) spinner.hidden = true;
      save.querySelector('.ui-btn__label').textContent = 'Save attendance';
      refresh(true);
    };
    fetch(form.getAttribute('action'), {
      method: 'POST', body: new FormData(form), credentials: 'same-origin',
      headers: { 'X-BS2-Request': 'fetch', 'Accept': 'application/json' }
    }).then(function (response) {
      return response.json().then(function (body) { return { status: response.status, body: body }; });
    }).then(function (result) {
      var body = result.body || {};
      if (body.ok && body.redirect) {
        leaving = true;
        window.location.assign(body.redirect);
        return;
      }
      if (result.status === 409 && body.saved) {
        // Someone saved first: their marks become the saved baseline; the chosen marks stay.
        if (typeof body.revision === 'number') revision.value = String(body.revision);
        rows.forEach(function (row) {
          var id = row.querySelector('.ui-markset input').name.replace(/\D+/g, '');
          var mark = body.saved[id];
          row.setAttribute('data-saved', mark ? mark : '');
        });
        if (body.state === 'finalized' || body.code === 'not_today' || body.code === 'closed') lock();
        showFeedback(body.code === 'changed' ? 'warning' : 'info', body.title, body.text);
      } else {
        showFeedback('error', body.title || 'Attendance not saved', body.text || 'Your marks are still on this page. Check the connection and save again.');
      }
      done();
    }).catch(function () {
      showFeedback('error', 'Attendance not saved', 'Your marks are still on this page. Check the connection and save again.');
      done();
    });
  });

  refresh(true);
})();
