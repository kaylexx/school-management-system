'use strict';

// The term picker applies on change; the button stays for browsers without scripts.
const picker = document.querySelector('.admin-reports__term');
if (picker) {
    picker.querySelector('button').hidden = true;
    picker.addEventListener('change', () => picker.requestSubmit());
}
