document.querySelector('[data-student-grades]')?.addEventListener('click', async function (event) {
  const link = event.target.closest('[data-student-grades-retry] a');
  if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

  const panel = event.currentTarget;
  const retry = panel.querySelector('[data-student-grades-retry]');
  const loading = panel.querySelector('[data-student-grades-loading]');
  if (!retry || !loading) return;

  event.preventDefault();
  retry.hidden = true;
  const pending = document.createElement('div');
  pending.append(loading.content.cloneNode(true));
  retry.after(pending);

  try {
    const response = await fetch(link.href, {
      credentials: 'same-origin',
      cache: 'no-store',
      signal: AbortSignal.timeout(10000)
    });
    if (response.status === 401 || response.redirected) {
      window.location.assign(response.url);
      return;
    }
    if (!response.ok) throw new Error('Could not refresh grades');

    const documentView = new DOMParser().parseFromString(await response.text(), 'text/html');
    const updated = documentView.querySelector('[data-student-grades]');
    if (!updated) throw new Error('Grades section unavailable');

    panel.replaceChildren(...updated.children);
    const heading = panel.querySelector('[data-student-grades-retry] h3, h2');
    if (heading) {
      heading.tabIndex = -1;
      heading.focus();
    }
  } catch {
    pending.remove();
    retry.hidden = false;
    link.focus();
  }
});