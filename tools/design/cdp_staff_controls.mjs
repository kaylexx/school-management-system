// Focused browser checks of the P-08 staff controls that had only service tests: Invite teacher with the optional
// Subject and Employee ID (Codex migration 038) and the teacher Account card (Turn off / Turn on through Codex's
// principal_change_school_teacher_status()). Uses tools/staff_preview_dev.php (one fictional teacher at the QA
// school); "down" removes the teacher, its account history and the invitation requests made here. Signs in as the
// QA principal (password read from an ignored file and never printed). Screens at 1440 and 390.
//   node tools/design/cdp_staff_controls.mjs <base> <outDir>
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { openBrowser } from './cdp_lib.mjs';

const [baseArg = 'http://localhost:8091', outDir = '.'] = process.argv.slice(2);
const BASE = baseArg.replace(/\/$/, '');
const QA = JSON.parse(readFileSync('C:/XAMPP/htdocs/pgcps/storage/dev/qa-accounts.json', 'utf8'));
const STATE = JSON.parse(readFileSync(new URL('../../storage/dev/staff-preview.json', import.meta.url), 'utf8'));
const P = `${BASE}/portal/v2/principal`;
mkdirSync(outDir, { recursive: true });
const result = { base: BASE, checks: [], screens: [] };
const check = (name, ok, detail = '') => result.checks.push({ name, ok: !!ok, ...(detail ? { detail } : {}) });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

const b = await openBrowser({ port: 9386, limitMs: 300000 });
const text = (sel) => b.evalJs(`(document.querySelector(${JSON.stringify(sel)})?.innerText || '').trim().replace(/\\s+/g, ' ')`);
const status = () => b.evalJs(`performance.getEntriesByType('navigation')[0]?.responseStatus ?? 0`);
const press = (form) => b.navigating(`document.querySelector(${JSON.stringify(form)}).requestSubmit()`);
const audit = () => b.evalJs(`(() => ({ over: document.documentElement.scrollWidth > window.innerWidth + 1,
  unlabeled: [...document.querySelectorAll('input:not([type=hidden]), select, textarea')].filter((e) => !e.labels?.length && !e.getAttribute('aria-label') && !e.closest('[hidden]')).map((e) => e.name || e.id),
  h1: document.querySelectorAll('h1').length, dialog: !!document.querySelector('dialog[open]') }))()`);
const capture = async (file, width) => {
  const h = await b.evalJs('Math.ceil(document.documentElement.scrollHeight)');
  await b.viewport(width, Math.max(900, h));
  await sleep(150);
  await b.shot(join(outDir, file), false);
  await b.viewport(width, 900);
};
const screens = async (pages) => {
  for (const [name, page] of pages) {
    for (const width of [1440, 390]) {
      // A width parameter before any #hash, so the second load of the same page is a real navigation.
      const [path, hash] = page.split('#');
      await b.load(`${P}/${path}${path.includes('?') ? '&' : '?'}w=${width}${hash ? '#' + hash : ''}`, width);
      const a = await audit();
      const code = await status();
      await capture(`${name}-${width}.png`, width);
      result.screens.push({ name, width, file: `${name}-${width}.png`, status: code });
      check(`${name} at ${width}: 200, one h1, no overflow, labelled controls`, code === 200 && a.h1 === 1 && !a.over && !a.unlabeled.length, JSON.stringify({ code, ...a }));
      check(`${name} at ${width}: no console error or CSP violation, nothing outside localhost`,
        !b.log.console.length && !b.log.errors.length && !b.log.csp.length && !b.log.outside.length,
        [...b.log.console, ...b.log.errors, ...b.log.csp, ...b.log.outside].join(' | '));
    }
  }
};

const record = `teacher.php?id=${STATE.teacher}`;
const invite = (n) => `qa-invite-${STATE.tag}-${n}@example.test`;
try {
  await b.load(`${BASE}/portal/index.php`, 1440);
  await b.setValue('#username', QA.principal.email);
  await b.setValue('#password', QA.principal.password);
  await b.navigating(`document.querySelector('form[data-account-form] button[type=submit]').click()`);

  // Invite teacher: Subject and Employee ID.
  await b.load(`${P}/teachers.php?invite=1`, 1440);
  const form = await b.evalJs(`(() => { const s = document.querySelector('#invite_subject'); return { open: !!document.querySelector('#invite-dialog[open]'),
    subjectLabel: document.querySelector('label[for=invite_subject]')?.textContent.trim(), options: s ? s.options.length : 0, disabled: !!s?.disabled,
    employeeLabel: document.querySelector('label[for=employee]')?.textContent.trim(), hint: (document.querySelector('#employee')?.getAttribute('aria-describedby') || '').split(' ').map((id) => document.getElementById(id)?.textContent.trim()).join(' ') }; })()`);
  check('Invite teacher opens as a dialog with Subject (optional) and Employee ID (optional)', form.open && form.subjectLabel === 'Subject (optional)' && form.employeeLabel === 'Employee ID (optional)', JSON.stringify(form));
  check('the Employee ID hint says it does not confirm employment', form.hint.includes('does not confirm employment'), form.hint);
  check('the subject list offers the district subjects', form.options > 1 && !form.disabled, JSON.stringify(form));
  await b.setValue('#first', 'Ada');
  await b.setValue('#last', 'Example');
  await b.setValue('#email', 'ada@school.example');
  await press('#invite-dialog form');
  check('a non-fictional address is refused (422) and the fields keep their values', (await status()) === 422 && (await text('#invite-dialog .ui-alert__title')) === 'Invitation not requested'
    && (await b.evalJs(`document.querySelector('#first').value`)) === 'Ada', await text('#invite-dialog .ui-alert'));
  await b.setValue('#email', invite(1));
  const subjectName = await b.evalJs(`(() => { const s = document.querySelector('#invite_subject'); s.selectedIndex = 1; s.dispatchEvent(new Event('change')); return s.options[1].textContent.trim(); })()`);
  await b.setValue('#employee', 'EMP-QA-0042');
  await press('#invite-dialog form');
  check('Send invitation with a subject and an Employee ID: Invitation requested', (await text('.ui-alert__title')).startsWith('Invitation requested for Ada Example'), await text('.ui-alert'));
  const row = await b.evalJs(`[...document.querySelectorAll('li')].map((l) => l.innerText.replace(/\\s+/g, ' ')).find((t) => t.includes(${JSON.stringify(invite(1))})) || ''`);
  check('the waiting request shows the subject and Employee ID', row.includes(subjectName) && row.includes('Employee ID EMP-QA-0042'), row);
  await b.load(`${P}/teachers.php?invite=1`, 1440);
  await b.setValue('#first', 'Ada');
  await b.setValue('#last', 'Example');
  await b.setValue('#email', invite(1));
  await press('#invite-dialog form');
  check('a second request for the same waiting address is refused (409)', (await status()) === 409 && (await text('#invite-dialog .ui-alert')).length > 0, await text('#invite-dialog .ui-alert'));
  await b.load(`${P}/teachers.php?invite=1`, 1440);
  await b.setValue('#first', 'Bo');
  await b.setValue('#last', 'Sample');
  await b.setValue('#email', invite(2));
  await press('#invite-dialog form');
  const plain = await b.evalJs(`[...document.querySelectorAll('li')].map((l) => l.innerText.replace(/\\s+/g, ' ')).find((t) => t.includes(${JSON.stringify(invite(2))})) || ''`);
  check('without the optional fields the request shows neither', plain !== '' && !plain.includes('Employee ID'), plain);
  await screens([['P-08-invite', 'teachers.php?invite=1'], ['P-08-invitations', 'teachers.php']]);

  // Account card of the preview teacher.
  await b.load(`${P}/${record}`, 1440);
  check('the Account card shows Active and Turn off account', (await text('[aria-labelledby=account-title] .ui-status')) === 'Active' && (await text('[aria-labelledby=account-title] .ui-card__foot')) === 'Turn off account',
    await text('[aria-labelledby=account-title]'));
  check('a teacher without lessons: "Teacher" with no trailing dot, Classes "None yet", and an empty state instead of an empty table',
    (await text('.ui-record__sub')) === 'Teacher' && (await text('main')).includes('None yet') && (await text('[aria-labelledby=lessons-title] .ui-state__title')) === 'No reviewed lessons yet'
    && !(await b.evalJs(`!!document.querySelector('[aria-labelledby=lessons-title] table')`)), await text('.ui-record__sub'));
  await screens([['P-08-account', record], ['P-08-turn-off', `${record}&status=off#status-dialog`]]);
  await b.load(`${P}/${record}&status=off#status-dialog`, 1440);
  check('Turn off asks first: "Turn off this account?" says records stay, with a reason list', (await text('#status-dialog h2')) === 'Turn off this account?'
    && (await text('#status-dialog')).includes('can no longer sign in. Records stay.') && (await b.evalJs(`document.querySelector('#reason').options.length`)) > 1);
  await press('#status-dialog form');
  check('turning off without a reason is refused (422) on the dialog', (await status()) === 422 && (await text('#status-dialog .ui-alert')).includes('Choose why'), await text('#status-dialog .ui-alert'));
  await b.evalJs(`(() => { const s = document.querySelector('#reason'); s.selectedIndex = 1; })()`);
  await press('#status-dialog form');
  check('with a reason the account is turned off and the card says so', (await text('.ui-alert__title')).startsWith('Account turned off')
    && (await text('[aria-labelledby=account-title] .ui-status')) === 'Turned off' && (await text('[aria-labelledby=account-title] .ui-card__foot')) === 'Turn on account', await text('.ui-alert'));
  await screens([['P-08-turned-off', record]]);
  await b.load(`${P}/${record}&status=off#status-dialog`, 1440);
  await b.evalJs(`(() => { const s = document.querySelector('#reason'); s.selectedIndex = 1; })()`);
  await press('#status-dialog form');
  check('turning off an account that is already off answers 409 and changes nothing', (await status()) === 409 && (await text('#status-dialog .ui-alert')).includes('already turned off'), await text('#status-dialog .ui-alert'));
  await b.load(`${P}/${record}&status=on#status-dialog`, 1440);
  check('Turn on asks first: "Turn on this account?"', (await text('#status-dialog h2')) === 'Turn on this account?');
  await press('#status-dialog form');
  check('the account is on again', (await text('.ui-alert__title')).startsWith('Account turned on') && (await text('[aria-labelledby=account-title] .ui-status')) === 'Active', await text('.ui-alert'));

  // A teacher outside the school answers 404.
  await b.load(`${P}/teacher.php?id=999999999`, 1440);
  check('a teacher id outside the school answers 404', (await status()) === 404);
} catch (error) {
  check('script completed', false, String(error?.stack || error));
} finally {
  await b.close();
}
const failed = result.checks.filter((c) => !c.ok);
writeFileSync(join(outDir, 'staff-controls-checks.json'), JSON.stringify(result, null, 2));
for (const c of result.checks) console.log(`${c.ok ? 'PASS' : 'FAIL'} ${c.name}${c.ok ? '' : ' :: ' + (c.detail || '')}`);
console.log(`${result.checks.length - failed.length}/${result.checks.length} passed`);
process.exit(failed.length ? 1 : 0);
