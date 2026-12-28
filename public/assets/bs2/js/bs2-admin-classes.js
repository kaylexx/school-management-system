'use strict';

const form = document.querySelector('.class-search');
if (form) {
  const filters = form.querySelector('details');
  const wide = window.matchMedia('(min-width: 768px)');
  const extra = form.querySelector('.class-extra');
  extra.hidden = false;
  extra.addEventListener('click', () => {
    const expanded = extra.getAttribute('aria-expanded') !== 'true';
    extra.setAttribute('aria-expanded', String(expanded));
    form.classList.toggle('expanded', expanded);
    if (expanded) form.elements.year_filter.focus();
  });
  const resize = () => {
    filters.open = wide.matches || !!form.elements.grade_filter.value || !!form.elements.status_filter.value;
  };
  resize();
  wide.addEventListener('change', resize);
  form.addEventListener('change', event => {
    if (wide.matches && event.target.matches('select')) form.requestSubmit();
  });
  form.querySelector('input[type="search"]').addEventListener('search', event => { if (!event.target.value) form.requestSubmit(); });
  form.classList.add('enhanced');
}
