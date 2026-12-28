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
// "From the school": a longer announcement opens in the side panel without leaving the page (the link
// still works without script, as ?announcement=N). Close, Escape or the backdrop return focus to the link.
document.querySelector('.s01-news')?.addEventListener('click', async function (event) {
  const link = event.target.closest('.s01-news__link');
  if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
  if (typeof HTMLDialogElement !== 'function') return;
  event.preventDefault();
  try {
    const response = await fetch(link.href, { credentials: 'same-origin', cache: 'no-store', signal: AbortSignal.timeout(10000) });
    if (response.status === 401 || response.redirected) {
      window.location.assign(response.url);
      return;
    }
    if (!response.ok) throw new Error('Announcement unavailable');
    const panel = new DOMParser().parseFromString(await response.text(), 'text/html').getElementById('news-panel');
    if (!panel) throw new Error('Announcement unavailable');
    document.getElementById('news-panel')?.remove();
    const dialog = document.importNode(panel, true);
    dialog.removeAttribute('open');
    dialog.setAttribute('data-bs2-modal-ready', '');
    document.body.append(dialog);
    const close = dialog.querySelector('.bs2-icon-btn');
    close?.addEventListener('click', function (e) { e.preventDefault(); dialog.close(); });
    dialog.addEventListener('click', function (e) { if (e.target === dialog) dialog.close(); });
    dialog.addEventListener('close', function () { dialog.remove(); link.focus(); });
    dialog.showModal();
    close?.focus();
  } catch {
    window.location.assign(link.href);
  }
});
