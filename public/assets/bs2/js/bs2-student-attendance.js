const attendancePage = document.querySelector('[data-student-attendance]');
if (attendancePage) {
  const content = attendancePage.querySelector('[data-attendance-content]');
  const pending = attendancePage.querySelector('[data-attendance-pending]');
  const loading = attendancePage.querySelector('[data-attendance-loading]');
  let request;

  function enhanceFilters() {
    const submit = content.querySelector('[data-attendance-submit]');
    if (submit) submit.hidden = true;
  }

  async function updateAttendance(url, focusId) {
    request?.abort();
    const controller = new AbortController();
    request = controller;
    const timeout = window.setTimeout(() => controller.abort(), 10000);
    pending.replaceChildren(loading.content.cloneNode(true));
    pending.hidden = false;
    content.setAttribute('aria-busy', 'true');

    try {
      const response = await fetch(url, { credentials: 'same-origin', signal: controller.signal });
      if (response.redirected || response.status === 401) {
        window.location.assign(response.url);
        return;
      }
      const updatedPage = new DOMParser().parseFromString(await response.text(), 'text/html');
      const updated = updatedPage.querySelector('[data-attendance-content]');
      if (!updated) throw new Error('Attendance unavailable');
      const description = document.querySelector('.bs2-page-header__description');
      if (description) description.textContent = updatedPage.querySelector('.bs2-page-header__description')?.textContent ?? '';

      content.replaceChildren(...updated.children);
      window.history.replaceState(null, '', url);
      enhanceFilters();
      const focus = (focusId && document.getElementById(focusId)) || content.querySelector('h2');
      if (focus instanceof HTMLElement) {
        if (focus.matches('h2')) focus.tabIndex = -1;
        focus.focus({ preventScroll: true });
      }
    } catch {
      if (request === controller) window.location.assign(url);
    } finally {
      window.clearTimeout(timeout);
      if (request === controller) {
        pending.hidden = true;
        content.removeAttribute('aria-busy');
      }
    }
  }

  attendancePage.addEventListener('change', (event) => {
    const field = event.target.closest('#attendance-week, #attendance-subject');
    if (!field) return;
    const url = new URL(field.form.action);
    for (const [name, value] of new FormData(field.form)) {
      if (value) url.searchParams.set(name, value);
    }
    updateAttendance(url, field.id);
  });

  attendancePage.addEventListener('click', (event) => {
    const link = event.target.closest('.ui-state__action a');
    if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    updateAttendance(new URL(link.href), 'attendance-week');
  });

  enhanceFilters();
}