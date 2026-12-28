const gradesPage = document.querySelector('[data-student-grades-page]');
if (gradesPage) {
  const content = gradesPage.querySelector('[data-student-grades-content]');
  const pending = gradesPage.querySelector('[data-student-grades-pending]');
  const loading = gradesPage.querySelector('[data-student-grades-loading]');
  let request;

  function enhance() {
    const submit = content.querySelector('[data-student-grades-submit]');
    if (submit) submit.hidden = true;
  }

  async function updateGrades(url, focusSelector) {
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
      const documentView = new DOMParser().parseFromString(await response.text(), 'text/html');
      const updated = documentView.querySelector('[data-student-grades-content]');
      if (!updated) throw new Error('Grades unavailable');

      content.replaceChildren(...updated.children);
      window.history.replaceState(null, '', url);
      enhance();
      const focus = content.querySelector(focusSelector) || content.querySelector('h2');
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

  gradesPage.addEventListener('change', (event) => {
    const field = event.target.closest('#grades-subject, #grades-type');
    if (!field) return;
    const url = new URL(field.form.action);
    for (const select of field.form.querySelectorAll('select')) {
      if (select.value) url.searchParams.set(select.name, select.value);
    }
    updateGrades(url, '#' + field.id);
  });

  gradesPage.addEventListener('click', (event) => {
    const link = event.target.closest('.ui-state__action a');
    if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    updateGrades(new URL(link.href), '#grades-subject');
  });

  enhance();
}