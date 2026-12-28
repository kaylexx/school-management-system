'use strict';

const directory = document.querySelector('.users-filter');
if (directory) {
    const filters = directory.querySelector('details');
    const desktop = window.matchMedia('(min-width: 761px)');
    const syncFilters = () => { filters.open = desktop.matches; };
    syncFilters();
    desktop.addEventListener('change', syncFilters);
    const apply = directory.querySelector('.users-apply');
    const syncButton = () => { apply.hidden = desktop.matches; };
    syncButton();
    desktop.addEventListener('change', syncButton);
    directory.addEventListener('change', event => {
        if (desktop.matches && event.target.matches('select')) directory.requestSubmit();
    });
    directory.addEventListener('submit', () => {
        document.querySelector('.users-progress').hidden = false;
    });
    window.addEventListener('pageshow', () => {
        document.querySelector('.users-progress').hidden = true;
    });
}
const choices = document.querySelector('.users-invite form[method="get"]');
if (choices) {
    choices.querySelector('button').hidden = true;
    choices.addEventListener('change', () => choices.requestSubmit());
}