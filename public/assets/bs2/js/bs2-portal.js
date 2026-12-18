/*
 * Baltimore Schools 2.0: behaviours of the portal components (templates/ui/portal.php).
 * Pages work without it: a dialog that the page asked for is rendered open in the page flow, and
 * filter forms keep their submit button.
 * 1. Dialogs marked data-bs2-modal become modal: focus moves into them, Escape or Close leaves the
 *    dialog by following its data-bs2-return link (the page without the dialog), so the URL stays honest.
 * 2. Forms marked data-bs2-autosubmit apply a changed select or segment at once; their submit button is hidden.
 *    A form also marked data-bs2-guard is applied by its page script, which asks before unsaved work is lost.
 * 3. Forms marked data-bs2-dirty count their unsaved changes in a status line.
 */
(function () {
  'use strict';
  var dialogs = document.querySelectorAll('dialog[data-bs2-modal]');
  Array.prototype.forEach.call(dialogs, function (dialog) {
    if (typeof dialog.showModal !== 'function') return;
    dialog.close();
    dialog.setAttribute('data-bs2-modal-ready', '');
    dialog.showModal();
    var first = dialog.querySelector('[aria-invalid="true"], input:not([type=hidden]):not([disabled]), textarea, select, button');
    if (first) first.focus();
    dialog.addEventListener('cancel', function (event) {
      var back = dialog.getAttribute('data-bs2-return');
      if (back) {
        event.preventDefault();
        window.location.assign(back);
      }
    });
  });
  var forms = document.querySelectorAll('form[data-bs2-autosubmit]');
  Array.prototype.forEach.call(forms, function (form) {
    form.setAttribute('data-bs2-autosubmit-ready', '');
    if (form.hasAttribute('data-bs2-guard')) return;
    Array.prototype.forEach.call(form.querySelectorAll('select'), function (select) {
      select.addEventListener('change', function () { form.submit(); });
    });
    // A segmented control picks what the form shows: its selects belong to the old choice and are not sent.
    Array.prototype.forEach.call(form.querySelectorAll('input[type=radio]'), function (radio) {
      radio.addEventListener('change', function () {
        Array.prototype.forEach.call(form.querySelectorAll('select'), function (field) { field.disabled = true; });
        form.submit();
      });
    });
  });
  // 3. A form marked data-bs2-dirty="<status id>" counts its changed fields in that status line (P-11 save bar).
  var dirtyForms = document.querySelectorAll('form[data-bs2-dirty]');
  Array.prototype.forEach.call(dirtyForms, function (form) {
    var status = document.getElementById(form.getAttribute('data-bs2-dirty'));
    if (!status) return;
    var initial = status.innerHTML;
    var fields = form.querySelectorAll('input:not([type=hidden]):not([disabled]), textarea, select');
    var update = function () {
      var changed = Array.prototype.filter.call(fields, function (f) { return f.value !== f.defaultValue; }).length;
      if (changed === 0) { status.innerHTML = initial; return; }
      status.textContent = '';
      var strong = document.createElement('strong');
      strong.textContent = changed + (changed === 1 ? ' unsaved change' : ' unsaved changes');
      var small = document.createElement('small');
      small.textContent = 'Personal details';
      status.appendChild(strong);
      status.appendChild(small);
    };
    form.addEventListener('input', update);
  });
})();
