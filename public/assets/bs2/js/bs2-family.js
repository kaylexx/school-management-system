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
