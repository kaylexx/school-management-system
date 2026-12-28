(() => {
  const form = document.querySelector('.subject-search');
  if (!form) return;

  const desktop = window.matchMedia('(min-width: 768px)');
  // Phones: Filters shows School and Grade below the search.
  const extra = form.querySelector('.subject-extra');
  extra.hidden = false;
  extra.addEventListener('click', () => {
    const expanded = extra.getAttribute('aria-expanded') !== 'true';
    extra.setAttribute('aria-expanded', String(expanded));
    form.classList.toggle('expanded', expanded);
    if (expanded) form.elements.school.focus();
  });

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
