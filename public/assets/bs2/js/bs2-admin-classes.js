'use strict';

const form = document.querySelector('.class-search');
if (form) {
  const wide = window.matchMedia('(min-width: 768px)');
  const extra = form.querySelector('.class-extra');
  extra.hidden = false;
  // Phones: Filters shows the filters below the search; open at once when one is already set.
  const set = !!form.elements.grade_filter.value || !!form.elements.status_filter.value;
  const show = expanded => {
    extra.setAttribute('aria-expanded', String(expanded));
    form.classList.toggle('expanded', expanded);
  };
  show(set);
  extra.addEventListener('click', () => {
    const expanded = extra.getAttribute('aria-expanded') !== 'true';
    show(expanded);
    if (expanded) form.elements.school.focus();
  });
  form.addEventListener('change', event => {
    if (wide.matches && event.target.matches('select')) form.requestSubmit();
  });
  form.querySelector('input[type="search"]').addEventListener('search', event => { if (!event.target.value) form.requestSubmit(); });
  form.classList.add('enhanced');
}
