const analytics = document.querySelector('[data-principal-analytics]');
const filters = analytics?.querySelector('[data-analytics-filters]');
if (filters) {
  const content = analytics.querySelector('[data-analytics-content]');
  const pending = analytics.querySelector('[data-analytics-pending]');
  const loading = analytics.querySelector('[data-analytics-loading]');
  filters.addEventListener('change', (event) => {
    if (!(event.target instanceof HTMLSelectElement)) return;
    if (event.target.name === 'grade') filters.elements.namedItem('class').value = '';
    filters.requestSubmit();
  });
  filters.addEventListener('submit', () => {
    pending.replaceChildren(loading.content.cloneNode(true));
    pending.hidden = false;
    content.setAttribute('aria-busy', 'true');
  });
  window.addEventListener('pageshow', () => {
    pending.hidden = true;
    content.removeAttribute('aria-busy');
  });
}
