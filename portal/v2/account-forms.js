'use strict';

for (const form of document.querySelectorAll('[data-account-form]')) {
  const button = form.querySelector('button[type=submit]');
  const status = form.querySelector('[data-account-status]');
  const alert = form.querySelector('[data-account-alert]');
  const isResend = form.hasAttribute('data-account-resend');

  function waitToResend() {
    button.disabled = true;
    window.setTimeout(() => { button.disabled = false; }, 60000);
  }

  function clearErrors() {
    alert.hidden = true;
    form.querySelectorAll('[data-account-error]').forEach(error => error.remove());
    form.querySelectorAll('[data-account-invalid]').forEach(field => {
      field.removeAttribute('aria-invalid');
      field.removeAttribute('data-account-invalid');
      const before = field.dataset.accountDescription;
      if (before) field.setAttribute('aria-describedby', before);
      else field.removeAttribute('aria-describedby');
    });
  }

  function showErrors(message, errors, detail) {
    const target = alert.querySelector('.ui-alert__detail');
    const title = alert.querySelector('.ui-alert__title');
    if (title) title.textContent = detail ? message : 'Check your details';
    if (target) target.textContent = detail || message;
    else alert.textContent = message;
    alert.hidden = false;
    for (const [name, text] of Object.entries(errors || {})) {
      const field = form.elements.namedItem(name);
      if (!(field instanceof HTMLElement) || !field.id || typeof text !== 'string') continue;
      const error = document.createElement('p');
      error.id = field.id + '-server-error';
      error.className = 'ui-field__error';
      error.dataset.accountError = '';
      error.textContent = text;
      field.dataset.accountDescription = field.getAttribute('aria-describedby') || '';
      field.dataset.accountInvalid = '';
      field.setAttribute('aria-invalid', 'true');
      field.setAttribute('aria-describedby', [field.dataset.accountDescription, error.id].filter(Boolean).join(' '));
      field.closest('.ui-field, .ui-check')?.append(error);
    }
    alert.focus();
  }

  if (isResend) waitToResend();
  form.addEventListener('submit', async event => {
    event.preventDefault();
    clearErrors();
    const body = new FormData(form);
    button.disabled = true;
    form.setAttribute('aria-busy', 'true');
    status.textContent = 'Please wait.';
    let waiting = false;
    try {
      const response = await fetch(form.action, {method: 'POST', body});
      const result = await response.json();
      const message = result.message || result.response || 'The request could not be completed.';
      if (!response.ok || result.status === 'error') {
        status.textContent = '';
        if (form.elements.password) form.elements.password.value = '';
        if (form.elements.confirm_password) form.elements.confirm_password.value = '';
        showErrors(message, result.errors, result.detail);
        return;
      }
      const target = result.redirectUrl || result.action;
      if (typeof target === 'string') {
        const endpoint = new URL(form.action);
        const next = new URL(target, endpoint);
        if (next.origin === endpoint.origin && next.pathname.startsWith(new URL('.', endpoint).pathname)) {
          window.location.assign(next);
          return;
        }
      }
      status.textContent = message;
      if (isResend) {
        waiting = true;
        waitToResend();
      }
    } catch {
      status.textContent = '';
      showErrors('The request could not be completed. Try again.');
    } finally {
      form.removeAttribute('aria-busy');
      if (!waiting) button.disabled = false;
    }
  });
}
