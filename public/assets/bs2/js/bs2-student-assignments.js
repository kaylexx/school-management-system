const assignmentPage = document.querySelector('[data-student-assignments]');
if (assignmentPage) {
  const content = assignmentPage.querySelector('[data-assignments-content]');
  const pending = assignmentPage.querySelector('[data-assignments-pending]');
  const loading = assignmentPage.querySelector('[data-assignments-loading]');
  const panel = assignmentPage.querySelector('[data-assignment-panel]');
  let request;
  let searchTimer;
  let filtersOpen = false;

  function enhanceFilters() {
    const submit = content.querySelector('[data-assignments-submit]');
    const toggle = content.querySelector('[data-assignments-toggle]');
    if (submit) submit.hidden = true;
    if (toggle) {
      toggle.hidden = false;
      toggle.setAttribute('aria-expanded', String(filtersOpen));
    }
  }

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
      (trigger?.isConnected ? trigger : matchingRow || content.querySelector('#assignments-search'))?.focus();
    }

    close?.addEventListener('click', dismiss);
    dialog.addEventListener('cancel', dismiss);
    return true;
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
      const summary = document.querySelector('.bs2-page-header__description');
      if (summary) summary.textContent = view.querySelector('.bs2-page-header__description')?.textContent ?? '';
      window.history.replaceState(null, '', url);
      enhanceFilters();
      const focus = document.getElementById(field || 'assignments-search') || content.querySelector('h2');
      if (focus instanceof HTMLElement) {
        if (focus.matches('h2')) focus.tabIndex = -1;
        if (active?.id === field || !field) focus.focus({ preventScroll: true });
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

  function filter(form, field) {
    const url = new URL(form.action);
    for (const [name, value] of new FormData(form)) {
      if (value !== '') url.searchParams.set(name, value);
    }
    refresh(url, { field });
  }

  assignmentPage.addEventListener('input', (event) => {
    if (event.target.id !== 'assignments-search') return;
    window.clearTimeout(searchTimer);
    const field = event.target;
    searchTimer = window.setTimeout(() => filter(field.form, field.id), 300);
  });
  assignmentPage.addEventListener('change', (event) => {
    if (event.target.matches('#assignment-filter-fields select')) filter(event.target.form, event.target.id);
  });
  assignmentPage.addEventListener('submit', (event) => {
    if (!event.target.matches('.student-assignments__filters')) return;
    event.preventDefault();
    filter(event.target, document.activeElement?.id);
  });
  assignmentPage.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-assignments-toggle]');
    if (toggle) {
      filtersOpen = !filtersOpen;
      toggle.setAttribute('aria-expanded', String(filtersOpen));
      return;
    }
    const link = event.target.closest('[data-assignment-open], [data-assignments-content] .ui-state__action a');
    if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    refresh(new URL(link.href), { trigger: link.matches('[data-assignment-open]') ? link : null });
  });

  enhanceFilters();
  showPanel(null, true);
}