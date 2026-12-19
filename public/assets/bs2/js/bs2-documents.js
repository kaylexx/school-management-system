/*
 * V2-12 Add / Change document panel (T-11, P-12): shows only the choices of the chosen "For", the students of
 * the chosen class, and announces the chosen file with its size. "Families of chosen students" always means
 * only parents. Without this script every group stays visible; the server validates the same rules.
 */
(function () {
  'use strict';
  var form = document.querySelector('[data-doc-form]');
  if (!form) { return; }
  var audience = form.querySelector('[data-doc-audience] select');
  var classSelect = form.querySelector('[data-doc-class-select] select') || form.querySelector('input[type="hidden"][name="class"]');
  var radios = form.querySelectorAll('input[name="visibility"]');

  function sync() {
    var value = audience ? audience.value : '';
    form.querySelectorAll('[data-doc-for]').forEach(function (group) {
      group.hidden = (' ' + group.getAttribute('data-doc-for') + ' ').indexOf(' ' + value + ' ') === -1;
    });
    var cls = classSelect ? classSelect.value : '';
    form.querySelectorAll('[data-doc-class]').forEach(function (pick) {
      pick.hidden = !!classSelect && classSelect.tagName === 'SELECT' && pick.getAttribute('data-doc-class') !== cls;
    });
    var families = value === 'families';
    radios.forEach(function (radio) {
      if (families) { radio.checked = radio.value === 'parents'; }
      radio.disabled = families && radio.value !== 'parents';
    });
  }

  function size(bytes) {
    return bytes >= 1048576 ? (Math.round(bytes / 104857.6) / 10) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
  }

  var file = form.querySelector('[data-doc-file]');
  var name = form.querySelector('[data-doc-file-name]');
  if (file && name) {
    file.addEventListener('change', function () {
      var f = file.files && file.files[0];
      if (f) { name.textContent = f.name + ' · ' + size(f.size); }
    });
  }
  if (audience) { audience.addEventListener('change', sync); }
  if (classSelect && classSelect.tagName === 'SELECT') { classSelect.addEventListener('change', sync); }
  sync();
})();
