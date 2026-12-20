/*
 * Baltimore Schools 2.0: Parent portal behaviours (F-04).
 * On phones the Subject and Show filters fold behind "Filters" (390 frame) unless one is in use.
 * Without script they stay open, so every filter still works.
 */
(function () {
  'use strict';
  if (!window.matchMedia || !window.matchMedia('(max-width: 767.98px)').matches) return;
  var panels = document.querySelectorAll('details.ui-work-filters__more:not([data-bs2-keep-open])');
  Array.prototype.forEach.call(panels, function (panel) { panel.removeAttribute('open'); });
}());

/*
 * F-08 Your account: the save bar counts unsaved changes across the cards of the details form (fields join it
 * through the form attribute) and names the cards. With unsaved changes, following a link or sending another form
 * first asks "Leave without saving?" (Keep editing or Leave). Without script the page still saves normally.
 */
(function () {
  'use strict';
  var form = document.querySelector('form[data-bs2-account]');
  var status = document.getElementById('account-status');
  var dialog = document.getElementById('leave-dialog');
  if (!form || !status) return;
  var initial = status.innerHTML;
  var fields = Array.prototype.filter.call(form.elements, function (f) {
    return !f.disabled && f.type !== 'hidden' && f.type !== 'submit' && f.type !== 'button' && /^(INPUT|SELECT|TEXTAREA)$/.test(f.tagName);
  });
  var changedFields = function () {
    return fields.filter(function (f) {
      return (f.type === 'checkbox' || f.type === 'radio') ? f.checked !== f.defaultChecked : f.value !== f.defaultValue;
    });
  };
  var cardName = function (f) {
    var card = f.closest('.ui-card');
    var title = card && card.querySelector('h2, h3');
    return title ? title.textContent.trim() : '';
  };
  var update = function () {
    var changed = changedFields();
    if (changed.length === 0) { status.innerHTML = initial; return; }
    var cards = [];
    changed.forEach(function (f) { var n = cardName(f); if (n && cards.indexOf(n) < 0) cards.push(n); });
    status.textContent = '';
    var strong = document.createElement('strong');
    strong.textContent = changed.length + (changed.length === 1 ? ' unsaved change' : ' unsaved changes');
    var small = document.createElement('small');
    small.textContent = cards.join(', ');
    status.appendChild(strong);
    status.appendChild(small);
  };
  fields.forEach(function (f) {
    f.addEventListener('input', update);
    f.addEventListener('change', update);
  });

  if (!dialog || typeof dialog.showModal !== 'function') return;
  var go = null;
  var text = document.getElementById('leave-dialog-text');
  var ask = function (then) {
    var n = changedFields().length;
    if (n === 0) return false;
    go = then;
    if (text) text.textContent = n + (n === 1 ? ' change will be lost.' : ' changes will be lost.');
    dialog.showModal();
    return true;
  };
  document.addEventListener('click', function (event) {
    var link = event.target.closest && event.target.closest('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || link.target === '_blank') return;
    if (link.closest('dialog')) return;
    var href = link.getAttribute('href');
    if (!href || href.charAt(0) === '#') return;
    if (ask(function () { window.location.href = link.href; })) event.preventDefault();
  });
  document.addEventListener('submit', function (event) {
    var other = event.target;
    if (other === form || other.closest('dialog') || other.hasAttribute('data-bs2-leaving')) return;
    if (ask(function () { other.setAttribute('data-bs2-leaving', ''); other.submit(); })) event.preventDefault();
  }, true);
  dialog.querySelector('[data-bs2-keep]').addEventListener('click', function () { go = null; dialog.close(); });
  dialog.querySelector('[data-bs2-leave]').addEventListener('click', function () {
    var then = go;
    go = null;
    dialog.close();
    if (then) then();
  });
}());
