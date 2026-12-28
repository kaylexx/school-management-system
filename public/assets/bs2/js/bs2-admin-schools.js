'use strict';

const schoolSearch = document.querySelector('.school-search');
if (schoolSearch) {
    const loader = document.querySelector('.school-loading');
    schoolSearch.addEventListener('submit', () => { loader.hidden = false; });
    window.addEventListener('pageshow', () => { loader.hidden = true; });
}

const office = document.querySelector('#school-editor form');
if (office) {
    const date = office.elements.namedItem('confirmed_on');
    const details = ['phone','email','hours'];
    const verification = office.querySelector('.school-verify');
    const identity = ['name','address','principal'];
    const controls = name => office.elements.namedItem(name);
    const initial = Object.fromEntries([...details,...identity].map(key => [key,controls(key).value]));
    const checkIdentity = () => {
        if (!verification) return;
        const changed = controls('action').value === 'school-register' ||
            identity.some(key => controls(key).value !== initial[key]);
        verification.hidden = !changed;
        controls('approval').required = changed;
        controls('confirm').required = changed;
    };
    office.addEventListener('input', event => {
        if (details.includes(event.target.name)) date.value = '';
        checkIdentity();
    });
    checkIdentity();
}

const scaleTable = document.querySelector('.scale-table');
if (scaleTable && scaleTable.closest('form')) {
    const form = scaleTable.closest('form');
    const body = scaleTable.tBodies[0];
    const summary = form.querySelector('[data-changes]');
    const add = form.querySelector('.scale-more');
    const error = form.querySelector('.scale-validation');
    const approval = document.querySelector('.school-scale a[href*="panel=approve"]');
    const preview = document.querySelectorAll('[data-score]');
    const draftText = summary.textContent;

    function refresh() {
        const grades = [];
        let invalid = '';
        let count = 0;
        for (const field of form.querySelectorAll('input:not([type="hidden"])')) {
            if (field.value !== field.defaultValue) count++;
        }
        for (const row of body.rows) {
            const [letter,percent] = row.querySelectorAll('input');
            const label = letter.value.trim().toUpperCase();
            row.cells[2].textContent = '—';
            letter.setCustomValidity('');
            percent.setCustomValidity('');
            if (!label && !percent.value) continue;
            const min = percent.valueAsNumber;
            if (!/^[A-Z][A-Z0-9+-]{0,9}$/.test(label)) {
                letter.setCustomValidity('Enter a letter, such as A or B+.');
            } else if (!Number.isInteger(min) || min < 0 || min > 100) {
                percent.setCustomValidity('Enter a whole percentage from 0 to 100.');
            } else if (grades.some(item => item.min === min || item.label === label)) {
                percent.setCustomValidity('Letters overlap. Each letter and start must be unique.');
            }
            invalid ||= letter.validationMessage || percent.validationMessage;
            grades.push({label,min,row});
        }
        grades.sort((a,b) => b.min-a.min);
        if (!invalid && (grades.length < 2 || grades.at(-1).min !== 0)) {
            invalid = 'Use at least two letters, including a band starting at 0%.';
        }
        error.textContent = invalid;
        if (!invalid) {
            grades.forEach((entry,i) => {
                const max = i === 0 ? 100 : grades[i-1].min-1;
                entry.row.cells[2].textContent = 'up to ' + max + '%';
            });
        }
        for (const output of preview) {
            const value = Number(output.dataset.score);
            const grade = !invalid && grades.find(item => item.min <= value);
            output.textContent = value + '%' + (grade ? ' ' + grade.label : '');
        }
        summary.textContent = count ? count + (count===1 ? ' unsaved change' : ' unsaved changes') : draftText;
        if (approval) approval.hidden = count > 0;
        add.hidden = body.rows.length >= 101;
    }

    add.addEventListener('click', () => {
        const index = body.rows.length;
        if (index >= 101) return;
        const row = body.rows[index-1].cloneNode(true);
        for (const field of row.querySelectorAll('input')) {
            field.value = field.defaultValue = '';
            field.name = field.name.replace(/\[\d+\]/, '['+index+']');
            field.setAttribute('aria-label',field.getAttribute('aria-label').replace(/\d+$/,String(index+1)));
        }
        body.append(row);
        refresh();
        row.querySelector('input').focus();
    });
    form.addEventListener('input', refresh);
    form.addEventListener('submit', event => {
        refresh();
        if (error.textContent) {
            event.preventDefault();
            error.tabIndex = -1;
            error.focus();
        }
    });
    refresh();
}
