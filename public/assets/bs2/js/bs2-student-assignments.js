// S-04 Assignments: filters refresh the list in place; opening a piece of work shows the side panel.
const assignmentPage = document.querySelector('[data-student-assignments]');
if (assignmentPage) {
  const form = assignmentPage.querySelector('.student-assignments__tools');
  const filters = document.getElementById('assignment-filters');
  const toggle = assignmentPage.querySelector('[data-assignments-toggle]');
  const count = assignmentPage.querySelector('[data-assignments-count]');
  const content = assignmentPage.querySelector('[data-assignments-content]');
  const pending = assignmentPage.querySelector('[data-assignments-pending]');
  const loading = assignmentPage.querySelector('[data-assignments-loading]');
  const panel = assignmentPage.querySelector('[data-assignment-panel]');
  let request;
  let searchTimer;

  // Desktop: the selects sit beside the search and apply on change. Phones: they move to the Filters side panel.
  if (form) {
    form.setAttribute('data-work-ready', '');
    form.setAttribute('data-bs2-autosubmit-ready', '');
    if (toggle) toggle.hidden = false;
  }
  const filtersModal = () => Boolean(filters?.open && filters.matches(':modal'));

  function showPanel(trigger, removeWorkFromUrl = false) {
    const dialog = panel.querySelector('dialog');
    if (!dialog || typeof dialog.showModal !== 'function') return false;
    const close = dialog.querySelector('a[aria-label="Close"]');
    if (dialog.open) dialog.close();
    dialog.setAttribute('data-bs2-modal-ready', '');
    dialog.showModal();
    close?.focus();

    function dismiss(event) {
      event.preventDefault();
      dialog.close();
      const matchingRow = Array.from(content.querySelectorAll('[data-assignment-open]'))
        .find((row) => row.dataset.assignmentOpen === panel.dataset.workId && row.getClientRects().length > 0);
      if (removeWorkFromUrl && close) window.history.replaceState(null, '', close.href);
      panel.replaceChildren();
      (trigger?.isConnected ? trigger : matchingRow || document.getElementById('assignments-search'))?.focus();
    }

    close?.addEventListener('click', dismiss);
    dialog.addEventListener('cancel', dismiss);
    dialog.addEventListener('click', (event) => { if (event.target === dialog) dismiss(event); });
    return true;
  }

  // Keep the toolbar in step with the list that came back (for example after Clear filters).
  function syncForm(view, typing) {
    const fresh = view.querySelector('.student-assignments__tools');
    if (!form || !fresh) return;
    for (const field of form.querySelectorAll('input[name], select[name]')) {
      const match = fresh.querySelector(`[name="${field.name}"]`);
      if (!match || (typing && field.id === "assignments-search")) continue;
      if (field.tagName === 'SELECT') field.replaceChildren(...Array.from(match.options).map((o) => o.cloneNode(true)));
      field.value = match.value;
    }
    const on = fresh.querySelector('[data-assignments-toggle] .bs2-visually-hidden');
    toggle?.querySelector('.bs2-visually-hidden')?.remove();
    if (on && toggle) toggle.append(on.cloneNode(true));
    const clear = fresh.querySelector('[data-assignments-clear]');
    form.querySelector('[data-assignments-clear]')?.setAttribute('href', clear?.getAttribute('href') ?? form.action);
  }

  async function refresh(url, { trigger = null, field = null } = {}) {
    window.clearTimeout(searchTimer);
    request?.abort();
    const controller = new AbortController();
    request = controller;
    const timeout = window.setTimeout(() => controller.abort(), 10000);
    pending.replaceChildren(loading.content.cloneNode(true));
    pending.hidden = false;
    content.setAttribute('aria-busy', 'true');

    try {
      const response = await fetch(url, { credentials: 'same-origin', signal: controller.signal });
      if (response.status === 401 || response.redirected) {
        window.location.assign(response.url);
        return;
      }
      const view = new DOMParser().parseFromString(await response.text(), 'text/html');
      if (trigger && response.ok) {
        const detail = view.querySelector('[data-assignment-panel]');
        if (detail?.querySelector('dialog')) {
          panel.dataset.workId = detail.dataset.workId;
          panel.replaceChildren(...detail.children);
          if (showPanel(trigger)) return;
        }
      }
      if (trigger) {
        window.location.assign(url);
        return;
      }

      const updated = view.querySelector('[data-assignments-content]');
      if (!updated) throw new Error('Assignments unavailable');

      // A slower response must not discard text entered while the request was in flight.
      const active = document.activeElement;
      if (field === 'assignments-search' && active?.id === field && active.value !== (url.searchParams.get('q') || '')) return;
      content.replaceChildren(...updated.children);
      if (count) {
        count.textContent = updated.dataset.count || '';
        count.hidden = !updated.dataset.count;
      }
      syncForm(view, field === "assignments-search");
      const summary = document.querySelector('.bs2-page-header__description');
      if (summary) summary.textContent = view.querySelector('.bs2-page-header__description')?.textContent ?? '';
      window.history.replaceState(null, '', url);
      const focus = document.getElementById(field || 'assignments-search');
      if (focus instanceof HTMLElement && (active?.id === field || !field || active === document.body)) focus.focus({ preventScroll: true });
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

  function filter(field) {
    const url = new URL(form.action);
    for (const [name, value] of new FormData(form)) {
      if (value !== '') url.searchParams.set(name, value);
    }
    refresh(url, { field });
  }

  assignmentPage.addEventListener('input', (event) => {
    if (event.target.id !== 'assignments-search') return;
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => filter('assignments-search'), 300);
  });
  assignmentPage.addEventListener('change', (event) => {
    // In the phone side panel the choice waits for "Show work".
    if (event.target.matches('#assignment-filter-fields select') && !filtersModal()) filter(event.target.id);
  });
  form?.addEventListener('submit', (event) => {
    event.preventDefault();
    if (filtersModal()) {
      filters.close();
      filter('assignments-filters-open');
      return;
    }
    filter(document.activeElement?.id);
  });
  filters?.addEventListener('click', (event) => { if (event.target === filters) filters.close(); });
  assignmentPage.addEventListener('click', (event) => {
    if (event.target.closest('[data-assignments-toggle]')) {
      filters?.showModal();
      return;
    }
    if (event.target.closest('[data-assignments-close]')) {
      filters?.close();
      return;
    }
    const link = event.target.closest('[data-assignment-open], [data-assignments-clear], [data-assignments-content] .ui-state__action a');
    if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    const clearing = link.matches('[data-assignments-clear]');
    if (clearing && filtersModal()) filters.close();
    refresh(new URL(link.href), { trigger: link.matches('[data-assignment-open]') ? link : null, field: clearing ? 'assignments-filters-open' : null });
  });

  showPanel(null, true);
}
