'use strict';

// A-09 toolbar: selects apply at once from 768 px; on phones Filters shows them below the search.
const form = document.querySelector('.room-search');
if (form) {
  const wide = window.matchMedia('(min-width: 768px)');
  const extra = form.querySelector('.room-extra');
  extra.hidden = false;
  const show = expanded => {
    extra.setAttribute('aria-expanded', String(expanded));
    form.classList.toggle('expanded', expanded);
  };
  show(!!form.elements.status_filter.value);
  extra.addEventListener('click', () => {
    const expanded = extra.getAttribute('aria-expanded') !== 'true';
    show(expanded);
    if (expanded) form.querySelector('select').focus();
  });
  form.addEventListener('change', event => {
    if (wide.matches && event.target.matches('select')) form.requestSubmit();
  });
  form.querySelector('input[type="search"]').addEventListener('search', event => {
    if (!event.target.value) form.requestSubmit();
  });
  form.classList.add('enhanced');
}
