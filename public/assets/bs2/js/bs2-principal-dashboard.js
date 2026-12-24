const principalMain = document.getElementById('main');
if (principalMain?.querySelector('[data-principal-dashboard]')) {
  let request;
  const schoolContext = document.querySelector('.bs2-topbar .bs2-context__text small');
  if (schoolContext) schoolContext.textContent = 'School workspace';

  function enhancePeriod() {
    const submit = principalMain.querySelector('[data-principal-period-submit]');
    if (submit) submit.hidden = true;
  }

  async function changePeriod(url) {
    request?.abort();
    const controller = new AbortController();
    request = controller;
    const timeout = window.setTimeout(() => controller.abort(), 10000);
    const pending = principalMain.querySelector('[data-principal-dashboard-pending]');
    const template = principalMain.querySelector('[data-principal-dashboard-loading]');
    const content = principalMain.querySelector('[data-principal-dashboard-content]');
    pending.replaceChildren(template.content.cloneNode(true));
    pending.hidden = false;
    content.setAttribute('aria-busy', 'true');

    try {
      const response = await fetch(url, { credentials: 'same-origin', signal: controller.signal });
      if (response.redirected || response.status === 401) {
        window.location.assign(response.url);
        return;
      }
      const page = new DOMParser().parseFromString(await response.text(), 'text/html');
      const updated = page.querySelector('[data-principal-dashboard-content]');
      const oldPeriod = principalMain.querySelector('[data-principal-period]');
      const newPeriod = page.querySelector('[data-principal-period]');
      if (!updated || Boolean(oldPeriod) !== Boolean(newPeriod)) {
        window.location.assign(url);
        return;
      }

      if (oldPeriod && newPeriod) {
        oldPeriod.querySelector('select').replaceChildren(...newPeriod.querySelector('select').children);
      }
      content.replaceChildren(...updated.children);
      window.history.replaceState(null, '', url);
      enhancePeriod();
      const stateHeading = content.querySelector('.ui-state__title');
      if (stateHeading) {
        stateHeading.tabIndex = -1;
        stateHeading.focus();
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

  principalMain.addEventListener('change', (event) => {
    const field = event.target.closest('[data-principal-period] select');
    if (!field) return;
    const url = new URL(field.form.action);
    url.searchParams.set('period', field.value);
    changePeriod(url);
  });
  principalMain.addEventListener('click', (event) => {
    const link = event.target.closest('[data-principal-dashboard] .ui-state__action a');
    if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    changePeriod(new URL(link.href));
  });

  enhancePeriod();
}