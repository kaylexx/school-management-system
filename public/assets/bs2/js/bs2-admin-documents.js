// A-08 district documents (159:16040): the School and Status filters apply when they change, so the
// Apply filters button is only for pages without JavaScript. Search applies on Enter or the search icon.
(() => {
    const form = document.querySelector('.document-filters');
    if (!form) return;
    const apply = form.querySelector(':scope > .ui-btn');
    if (apply) apply.hidden = true;
    // Below 761 px the School and Status filters sit behind Filters, open only while one is set.
    const more = form.querySelector('.document-more');
    if (more && window.matchMedia('(max-width: 760px)').matches && !more.hasAttribute('data-active')) more.open = false;
    form.addEventListener('change', (event) => {
        if (event.target.matches('select')) form.requestSubmit();
    });
})();
