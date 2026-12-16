// Development preview only (tools/design/shell_preview.php?view=account-form): submits the form with
// fetch(), as the account screens do, so the browser check sees whether the CSP lets it through.
'use strict';
for (const form of document.querySelectorAll('form[data-preview-fetch]')) {
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const status = form.querySelector('[data-preview-status]');
    try {
      const response = await fetch(form.action, { method: 'POST', body: new FormData(form) });
      status.textContent = (await response.json()).message;
      status.dataset.code = String(response.status);
    } catch {
      status.textContent = 'The request was blocked.';
      status.dataset.code = 'blocked';
    }
  });
}
