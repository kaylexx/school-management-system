'use strict';

const academicDialog = document.querySelector('[data-academic-dialog-dismiss], #academic-subject-dialog');
if (academicDialog && typeof academicDialog.showModal === 'function') {
  academicDialog.removeAttribute('open');
  academicDialog.showModal();
  academicDialog.addEventListener('cancel', () => {
    const dismiss = academicDialog.dataset.academicDialogDismiss;
    if (dismiss) {
      window.location.assign(dismiss);
      return;
    }
    const url = new URL(window.location.href);
    for (const key of ['add', 'subject', 'archive']) url.searchParams.delete(key);
    window.location.assign(url);
  });
}