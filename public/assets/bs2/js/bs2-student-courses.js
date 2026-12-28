const coursesMain = document.getElementById('main');
if (coursesMain?.querySelector('[data-student-courses]')) {
  let activeRequest;

  coursesMain.addEventListener('click', async (event) => {
    const link = event.target.closest('.student-courses__table a, .student-courses__list a, .student-courses__back, .bs2-breadcrumbs a, .ui-state__action a');
    if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const target = new URL(link.href);
    if (target.origin !== location.origin || target.pathname !== location.pathname) return;

    event.preventDefault();
    activeRequest?.abort();
    const controller = new AbortController();
    activeRequest = controller;
    const timeout = window.setTimeout(() => controller.abort(), 10000);
    const pending = coursesMain.querySelector('[data-courses-pending]');
    const loading = coursesMain.querySelector('[data-course-loading]');
    const content = coursesMain.querySelector('[data-courses-content]');
    pending.replaceChildren(loading.content.cloneNode(true));
    pending.hidden = false;
    content.setAttribute('aria-busy', 'true');

    try {
      const response = await fetch(target, { credentials: 'same-origin', signal: controller.signal });
      if (response.status === 401 || response.redirected) {
        window.location.assign(response.url);
        return;
      }
      const next = new DOMParser().parseFromString(await response.text(), 'text/html');
      const updated = next.querySelector('#main');
      if (!updated?.querySelector('[data-student-courses]')) throw new Error('Course view unavailable');

      coursesMain.replaceChildren(...updated.children);
      if (target.href !== location.href) window.history.pushState(null, '', target);
      document.title = next.title;
      const heading = coursesMain.querySelector('h1');
      if (heading) {
        heading.tabIndex = -1;
        heading.focus();
      }
    } catch {
      if (activeRequest === controller) window.location.assign(target);
    } finally {
      window.clearTimeout(timeout);
      if (activeRequest === controller) {
        pending.hidden = true;
        content.removeAttribute('aria-busy');
      }
    }
  });

  window.addEventListener('popstate', () => window.location.reload());
}