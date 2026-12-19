/*
 * V2-14 Reports (T-09, P-06): after Show report, or after saving a comment, focus moves to the element marked
 * data-report-focus (the report title, or the next student's Open link). On Publish reports the header button
 * repeats the number of chosen classes. Without this script the pages work the same; only focus and the live
 * count are missing.
 */
(function () {
  'use strict';
  var target = document.querySelector('[data-report-focus]');
  if (target && !document.querySelector('dialog[open]')) {
    var params = new URLSearchParams(window.location.search);
    if (params.has('show') || params.has('focus')) {
      target.focus();
      if (target.scrollIntoView) { target.scrollIntoView({ block: 'center' }); }
    }
  }
  var form = document.querySelector('[data-publish-form]');
  var button = document.querySelector('[data-publish-button] .ui-btn__label');
  if (form && button) {
    var update = function () {
      var n = form.querySelectorAll('input[name="class[]"]:checked').length;
      button.textContent = 'Publish ' + n + (n === 1 ? ' class' : ' classes');
    };
    form.addEventListener('change', update);
    update();
  }
})();
