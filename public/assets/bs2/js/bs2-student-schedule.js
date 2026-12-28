const schedule = document.querySelector('[data-student-schedule]');
if (schedule) {
  const content = schedule.querySelector('[data-schedule-content]');
  const pending = schedule.querySelector('[data-schedule-pending]');
  const loading = schedule.querySelector('[data-schedule-loading]');
  let request;

  schedule.addEventListener('click', async (event) => {
    const link = event.target.closest('.ui-tabs a, .student-schedule__weeks a, .ui-state__action a');
    if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

    event.preventDefault();
    request?.abort();
    const controller = new AbortController();
    request = controller;
    const timeout = window.setTimeout(() => controller.abort(), 10000);
    pending.replaceChildren(loading.content.cloneNode(true));
    pending.hidden = false;
    content.setAttribute('aria-busy', 'true');

    try {
      const response = await fetch(link.href, { credentials: 'same-origin', signal: controller.signal });
      if (response.redirected || response.status === 401) {
        window.location.assign(response.url);
        return;
      }
      const page = new DOMParser().parseFromString(await response.text(), 'text/html');
      const updated = page.querySelector('[data-schedule-content]');
      if (!updated) throw new Error('Timetable unavailable');

      const description = document.querySelector('.bs2-page-header__description');
      if (description) description.textContent = page.querySelector('.bs2-page-header__description')?.textContent ?? '';
      content.replaceChildren(...updated.children);
      window.history.replaceState(null, '', link.href);
      const target = Array.from(content.querySelectorAll('h2')).find((heading) => heading.getClientRects().length > 0);
      if (target) {
        target.tabIndex = -1;
        target.focus({ preventScroll: true });
      }
    } catch {
      if (request === controller) window.location.assign(link.href);
    } finally {
      window.clearTimeout(timeout);
      if (request === controller) {
        pending.hidden = true;
        content.removeAttribute('aria-busy');
      }
    }
  });
}