'use strict';

for (const form of document.querySelectorAll('[data-account-form]')) {
  const button = form.querySelector('button[type=submit]');
  const status = form.querySelector('[data-account-status]');
  const isResend = form.hasAttribute('data-account-resend');
  const idleLabel = button.textContent;
  let timer;

  function waitToResend() {
    clearInterval(timer);
    const until = Date.now() + 60000;
    button.disabled = true;
    button.textContent = idleLabel + ' (60 seconds)';
    timer = setInterval(() => {
      const left = Math.max(0, Math.ceil((until - Date.now()) / 1000));
      button.textContent = left ? idleLabel + ' (' + left + ' seconds)' : idleLabel;
      if (!left) {
        clearInterval(timer);
        button.disabled = false;
      }
    }, 1000);
  }

  if (isResend) waitToResend();
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const body = new FormData(form);
    button.disabled = true;
    form.setAttribute('aria-busy', 'true');
    status.textContent = 'Please wait.';
    let waiting = false;
    try {
      const response = await fetch(form.action, {method: 'POST', body});
      const result = await response.json();
      const message = result.message || result.response || 'The request could not be completed.';
      status.textContent = message;
      const target = result.redirectUrl || result.action;
      if (response.ok && typeof target === 'string') {
        const next = new URL(target, window.location.href);
        if (next.origin === window.location.origin && next.pathname.startsWith(new URL('.', window.location.href).pathname)) {
          window.location.assign(next);
          return;
        }
      }
      if (!response.ok || result.status === 'error') {
        if (form.elements.password) form.elements.password.value = '';
        if (form.elements.confirm_password) form.elements.confirm_password.value = '';
      }
      if (isResend && response.ok && result.status === 'success') {
        waiting = true;
        waitToResend();
      }
    } catch {
      status.textContent = 'The request could not be completed. Try again.';
    } finally {
      form.removeAttribute('aria-busy');
      if (!waiting) button.disabled = false;
      status.focus();
    }
  });
}
