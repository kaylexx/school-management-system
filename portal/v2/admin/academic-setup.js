'use strict';

const academicDialog = document.getElementById('academic-subject-dialog');
if (academicDialog && typeof academicDialog.showModal === 'function') {
  academicDialog.removeAttribute('open');
  academicDialog.showModal();
  academicDialog.addEventListener('cancel', () => {
    const url = new URL(window.location.href);
    for (const key of ['add', 'subject', 'archive']) url.searchParams.delete(key);
    window.location.assign(url);
  });
}