const attendance = document.querySelector('[data-p03]');
if (attendance) {
  const content = attendance.querySelector('[data-p03-content]');
  const pending = attendance.querySelector('[data-p03-pending]');
  const template = attendance.querySelector('[data-p03-loading]');
  let request;

  async function loadAttendance(url, push) {
    const active = document.activeElement;
    const focusName = active?.matches('[data-p03-filters] select') ? active.name : null;
    request?.abort();
    const controller = new AbortController();
    request = controller;
    const timeout = window.setTimeout(() => controller.abort(), 10000);
    pending.replaceChildren(template.content.cloneNode(true));
    pending.hidden = false;
    content.hidden = true;
    content.setAttribute('aria-busy', 'true');

    try {
      const response = await fetch(url, { credentials: 'same-origin', signal: controller.signal });
      if (response.redirected) {
        location.assign(response.url);
        return;
      }
      const page = new DOMParser().parseFromString(await response.text(), 'text/html');
      const updated = page.querySelector('[data-p03-content]');
      if (!updated) {
        location.assign(url);
        return;
      }
      if (request !== controller) return;
      const description = document.querySelector('.bs2-page-header__description');
      if (description) description.textContent = page.querySelector('.bs2-page-header__description')?.textContent ?? '';
      content.replaceChildren(...updated.children);
      if (push) history.pushState(null, '', url);
      content.hidden = false;
      const state = content.querySelector('.ui-state__title');
      if (push && state) {
        state.tabIndex = -1;
        state.focus();
      } else if (focusName) {
        content.querySelector('[data-p03-filters]')?.elements.namedItem(focusName)?.focus();
      }
    } catch {
      if (request === controller) location.assign(url);
    } finally {
      clearTimeout(timeout);
      if (request === controller) {
        pending.hidden = true;
        content.hidden = false;
        content.removeAttribute('aria-busy');
      }
    }
  }

  attendance.addEventListener('change', (event) => {
    const field = event.target.closest('[data-p03-filters] select');
    if (!field) return;
    if (field.name === 'period') field.form.elements.namedItem('grade').value = '';
    if (field.name !== 'class') field.form.elements.namedItem('class').value = '';
    field.form.requestSubmit();
  });
  attendance.addEventListener('submit', (event) => {
    const form = event.target.closest('[data-p03-filters]');
    if (!form) return;
    event.preventDefault();
    const url = new URL(form.action);
    for (const [name, value] of new FormData(form)) {
      if (value !== '') url.searchParams.set(name, value);
    }
    loadAttendance(url, true);
  });
  window.addEventListener('popstate', () => loadAttendance(location.href, false));
}
