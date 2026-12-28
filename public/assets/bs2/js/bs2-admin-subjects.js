(() => {
  const form = document.querySelector('.subject-search');
  if (!form) return;

  const filters = form.querySelector('details');
  const desktop = window.matchMedia('(min-width: 768px)');
  const updateFilters = () => {
    filters.open = desktop.matches;
  };
  updateFilters();
  desktop.addEventListener('change', updateFilters);

  form.addEventListener('change', event => {
    if (event.target.id === 'school') form.elements.grade.value = 'all';
    if (desktop.matches && event.target.matches('select')) form.requestSubmit();
  });
  const search = form.querySelector('input[type="search"]');
  search.addEventListener('search', () => {
    if (!search.value) form.requestSubmit();
  });
  const loading = document.querySelector('.subject-loading');
  let timer;
  form.addEventListener('submit', () => {
    timer = window.setTimeout(() => { loading.hidden = false; }, 250);
  });
  window.addEventListener('pagehide', () => {
    window.clearTimeout(timer);
    loading.hidden = true;
  });
  form.classList.add('enhanced');
})();
