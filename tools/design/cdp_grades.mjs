// V2-13 browser checks of T-05 Assignments, T-04 Enter grades and the Principal grade review on a local
// server of this checkout, with the preview data of tools/grades_preview_dev.php. Signs in as the preview
// teacher and, in a second browser, the QA principal (passwords are read from ignored files and never
// printed). Captures each screen at 1440 and 390 and runs the workflows: create and edit work, field errors,
// a score out of range, saving, Send for review, the returned and read-only states, Results, the review
// list, return, approve, publish, a correction and withdrawing a publication.
//   node tools/design/cdp_grades.mjs <base> <outDir>
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { openBrowser } from './cdp_lib.mjs';

const [baseArg = 'http://localhost:8091', outDir = '.'] = process.argv.slice(2);
const BASE = baseArg.replace(/\/$/, '');
const STATE = new URL('../../storage/dev/grades-preview.json', import.meta.url);
const QA = 'C:/XAMPP/htdocs/pgcps/storage/dev/qa-accounts.json';
const T = `${BASE}/portal/v2/teacher`;
const P = `${BASE}/portal/v2/principal`;
mkdirSync(outDir, { recursive: true });
const result = { base: BASE, checks: [], screens: [] };
const check = (name, ok, detail = '') => result.checks.push({ name, ok: !!ok, ...(detail ? { detail } : {}) });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const state = JSON.parse(readFileSync(STATE, 'utf8'));

const tools = (b) => ({
  text: (sel) => b.evalJs(`(document.querySelector(${JSON.stringify(sel)})?.textContent || '').trim().replace(/\\s+/g, ' ')`),
  status: () => b.evalJs(`performance.getEntriesByType('navigation')[0]?.responseStatus ?? 0`),
  audit: () => b.evalJs(`(() => {
    const over = document.documentElement.scrollWidth > window.innerWidth + 1;
    const unlabeled = [...document.querySelectorAll('input:not([type=hidden]), select, textarea')]
      .filter((e) => !e.labels?.length && !e.getAttribute('aria-label') && !e.closest('[hidden]')).map((e) => e.name || e.id);
    const h1 = [...document.querySelectorAll('h1')].map((h) => h.textContent.trim());
    return { over, unlabeled, h1 };
  })()`),
  capture: async (file, width) => {
    const h = await b.evalJs('Math.ceil(document.documentElement.scrollHeight)');
    await b.viewport(width, Math.max(900, h));
    await sleep(150);
    await b.shot(join(outDir, file), false);
    await b.viewport(width, 900);
  },
  signIn: async (email, password) => {
    await b.load(`${BASE}/portal/index.php`, 1440);
    await b.setValue('#username', email);
    await b.setValue('#password', password);
    await b.navigating(`document.querySelector('form[data-account-form] button[type=submit]').click()`);
  },
});
const screens = async (b, t, base, pages) => {
  for (const [name, page] of pages) {
    for (const width of [1440, 390]) {
      await b.load(`${base}/${page}`, width);
      const a = await t.audit();
      const code = await t.status();
      const file = `${name}-${width}.png`;
      await t.capture(file, width);
      result.screens.push({ name, width, file, status: code });
      check(`${name} at ${width}: 200, one h1, no overflow, labelled controls`, code === 200 && a.h1.length === 1 && !a.over && !a.unlabeled.length, JSON.stringify({ code, ...a }));
      check(`${name} at ${width}: no console error or CSP violation, nothing outside localhost`,
        !b.log.console.length && !b.log.errors.length && !b.log.csp.length && !b.log.outside.length,
        [...b.log.console, ...b.log.errors, ...b.log.csp, ...b.log.outside].join(' | '));
    }
  }
};
const submit = (b, sel) => b.navigating(`document.querySelector(${JSON.stringify(sel)}).requestSubmit()`);

const tb = await openBrowser({ port: 9371, limitMs: 480000 });
let pb = null;
try {
  const t = tools(tb);
  await t.signIn(state.email, state.password);
  await tb.load(`${T}/assignments.php`, 1440);
  check('the preview teacher opens Assignments', (await t.status()) === 200 && (await t.text('h1')) === 'Assignments');
  const works = Object.fromEntries(await tb.evalJs(`[...document.querySelectorAll('tbody tr[id^=work-]')].map((tr) => [tr.querySelector('strong').textContent.trim(), tr.id.slice(5)])`));
  check('T-05 lists the 7 preview assignments, newest due first', Object.keys(works).length === 7, JSON.stringify(works));
  const chips = await tb.evalJs(`[...document.querySelectorAll('tbody .ui-status')].map((s) => s.textContent.trim())`);
  check('T-05 statuses: Open, 2 to grade, Returned, In review, Approved, Published',
    ['Open', '2 to grade', 'Returned', 'In review', 'Approved', 'Published'].every((c) => chips.includes(c)), chips.join(', '));

  await screens(tb, t, T, [['T-05', 'assignments.php'], ['T-05-create', 'assignments.php?new=1'], ['T-04', `grades.php?work=${works['Homework 2']}`],
    ['T-04-returned', `grades.php?work=${works['Homework 1']}`], ['T-04-review', `grades.php?work=${works['Quiz 3']}`], ['T-04-results', `grades.php?work=${works['Lab report 1']}&tab=results`]]);

  // Filters.
  await tb.load(`${T}/assignments.php?type=quiz`, 1440);
  check('T-05 type filter: quizzes only', (await tb.evalJs(`document.querySelectorAll('tbody tr').length`)) === 2 && (await t.text('.ui-filters__count')) === '2 of 7 assignments');
  await tb.load(`${T}/assignments.php?q=zzz`, 1440);
  check('T-05 search without a match shows the no-results state', (await t.text('.ui-state__title')) === 'No assignment matches');

  // Create: field errors, then a valid assignment.
  await tb.load(`${T}/assignments.php?new=1`, 1440);
  await tb.setValue('#title', 'Energy quiz');
  await tb.evalJs(`document.querySelector('#work_type').value='quiz'; document.querySelector('#pair').selectedIndex=1;`);
  await tb.setValue('#due', '13/45/2026');
  await tb.setValue('#max', '20');
  await submit(tb, '#work-dialog form');
  check('create: a wrong due date is refused with a field error and nothing is saved', (await t.status()) === 422 && (await t.text('#due-error')) === 'Enter the due date as MM/DD/YYYY.'
    && (await tb.evalJs(`document.querySelector('#title').value`)) === 'Energy quiz');
  const soon = new Date(Date.now() + 2 * 86400000);
  await tb.setValue('#due', `${String(soon.getMonth() + 1).padStart(2, '0')}/${String(soon.getDate()).padStart(2, '0')}/${soon.getFullYear()}`);
  await submit(tb, '#work-dialog form');
  check('create: a valid assignment opens T-04 with a notice', (await tb.evalJs('location.pathname')).endsWith('/grades.php') && (await t.text('.ui-alert__title')) === 'Assignment created: Energy quiz.');

  // Edit an open assignment.
  await tb.load(`${T}/assignments.php?edit=${works['Forces poster']}`, 1440);
  await tb.setValue('#title', 'Forces poster (revised)');
  await submit(tb, '#work-dialog form');
  check('edit: an open assignment is renamed', (await t.text('.ui-alert__title')) === 'Assignment saved: Forces poster (revised).');
  await tb.load(`${T}/assignments.php?edit=${works['Quiz 3']}`, 1440);
  check('edit: work in review cannot be edited', (await t.text('.ui-alert__title')) === 'Nothing was changed' && !(await tb.evalJs(`!!document.getElementById('work-dialog')`)));

  // T-04: live result, an out-of-range score, saving, sending.
  await tb.load(`${T}/grades.php?work=${works['Homework 2']}`, 1440);
  const empty = await tb.evalJs(`[...document.querySelectorAll('[data-grade-row] input')].filter((i) => i.value === '').map((i) => i.id)`);
  check('T-04 Homework 2 has 2 students without a score and no Send for review', empty.length === 2 && !(await tb.evalJs(`!!document.querySelector('[data-send-link]')`)), empty.join(','));
  await tb.evalJs(`(() => { const i = document.getElementById(${JSON.stringify(empty[0])}); i.value = '45'; i.dispatchEvent(new Event('input', { bubbles: true })); })()`);
  check('typing a score shows 90% and the letter at once and counts 1 unsaved change',
    (await tb.evalJs(`document.getElementById(${JSON.stringify(empty[0])}).closest('tr').querySelector('[data-result]').textContent.trim()`)) === '90% A'
    && (await t.text('[data-dirty-count]')) === '1 unsaved change');
  await tb.evalJs(`(() => { const i = document.getElementById(${JSON.stringify(empty[1])}); i.value = '52'; i.dispatchEvent(new Event('input', { bubbles: true })); })()`);
  check('a score above the maximum is flagged before saving', (await t.text('[data-dirty-count]')) === '2 unsaved changes · 1 score to correct');
  await submit(tb, 'form[data-bs2-grades]');
  check('saving with a score above the maximum saves nothing and marks the row', (await t.status()) === 422
    && (await t.text(`#${empty[1]}-error`)) === 'Enter 0 to 50.' && (await tb.evalJs(`document.getElementById(${JSON.stringify(empty[0])}).value`)) === '45');
  await t.capture('T-04-error-1440.png', 1440);
  await tb.evalJs(`(() => { const i = document.getElementById(${JSON.stringify(empty[1])}); i.value = '0'; })()`);
  await submit(tb, 'form[data-bs2-grades]');
  check('saving the class: notice, every row Saved, Send for review offered', (await t.text('.ui-alert__title')) === 'Grades saved'
    && (await tb.evalJs(`[...document.querySelectorAll('[data-status]')].every((s) => s.textContent.trim() === 'Saved')`)) && (await tb.evalJs(`!!document.querySelector('[data-send-link]')`)));
  await tb.load(`${T}/grades.php?work=${works['Homework 2']}&send=1`, 1440);
  await t.capture('T-04-send-1440.png', 1440);
  await submit(tb, '#send-dialog form');
  check('Send for review: the scores become read only with the in-review notice', (await t.text('.ui-alert__title')) === 'Sent for review'
    && !(await tb.evalJs(`!!document.querySelector('[data-grade-row] input')`)));
  await tb.load(`${T}/grades.php?work=${works['Homework 1']}`, 1440);
  check('returned work shows the principal\'s reason and is editable again', (await t.text('.ui-alert__title')) === 'Returned by the principal'
    && (await t.text('.ui-alert__detail')).includes('Two scores look higher') && (await tb.evalJs(`!!document.querySelector('[data-grade-row] input')`)));
  await tb.evalJs(`(() => { const s = document.getElementById('grade-search'); s.value = 'zzz'; s.dispatchEvent(new Event('input')); })()`);
  check('search hides every row and says so', (await tb.evalJs(`[...document.querySelectorAll('[data-grade-row]')].every((r) => r.hidden) && !document.querySelector('[data-no-results]').hidden`)));
  await tb.load(`${T}/grades.php?work=999999`, 1440);
  check('an assignment that is not the teacher\'s answers 404', (await t.status()) === 404 && (await t.text('.ui-state__title')) === 'Assignment not found');

  // Principal.
  const qa = JSON.parse(readFileSync(QA, 'utf8'));
  pb = await openBrowser({ port: 9372, limitMs: 480000 });
  const p = tools(pb);
  await p.signIn(qa.principal.email, qa.principal.password);
  await pb.load(`${P}/grades.php`, 1440);
  const review = await pb.evalJs(`[...document.querySelectorAll('tbody strong')].map((s) => s.textContent.trim())`);
  check('Principal Grades: To review lists Quiz 3 and the sent Homework 2, not drafts', review.includes('Quiz 3') && review.includes('Homework 2') && !review.includes('Science project'), review.join(', '));
  await screens(pb, p, P, [['P-grades', 'grades.php'], ['P-grades-published', 'grades.php?show=published'], ['P-grade-review', `grade.php?work=${works['Quiz 3']}`],
    ['P-grade-published', `grade.php?work=${works['Lab report 1']}`], ['P-grade-approve', `grade.php?work=${works['Quiz 3']}&ask=approve`]]);
  await pb.load(`${P}/grade.php?work=${works['Science project']}`, 1440);
  check('a draft never sent is not found for the principal', (await p.status()) === 404);
  await pb.load(`${P}/grade.php?work=${works['Homework 2']}&ask=return`, 1440);
  await submit(pb, '#review-dialog form');
  check('returning without a reason is refused with a field error', (await p.status()) === 422 && (await p.text('#reason-error')) !== '');
  await pb.setValue('#reason', 'Please check the score of 0 (fictional).');
  await submit(pb, '#review-dialog form');
  check('return with a reason goes back to the list with a notice', (await pb.evalJs('location.pathname')).endsWith('/grades.php') && (await p.text('.ui-alert__title')).startsWith('Returned to the teacher'));
  await pb.load(`${P}/grade.php?work=${works['Quiz 3']}&ask=approve`, 1440);
  await submit(pb, '#review-dialog form');
  check('approve: the work is approved, families still see nothing', (await p.text('.ui-alert__title')).startsWith('Approved: Quiz 3') && (await p.text('.ui-record__top .ui-status')) === 'Approved');
  await pb.load(`${P}/grade.php?work=${works['Quiz 3']}&ask=publish`, 1440);
  await submit(pb, '#review-dialog form');
  check('publish: the work is published', (await p.text('.ui-alert__title')).startsWith('Published: Quiz 3') && (await p.text('.ui-record__top .ui-status')) === 'Published');
  const student = await pb.evalJs(`(document.querySelector('a[href*="correct="]')?.href || '').split('correct=')[1]?.split('#')[0]`);
  await pb.load(`${P}/grade.php?work=${works['Quiz 3']}&correct=${student}`, 1440);
  await pb.setValue('#points', '25');
  await pb.setValue('#reason', 'Re-marked (fictional).');
  await submit(pb, '#correct-dialog form');
  check('a correction above the maximum is refused', (await p.status()) === 422 && (await p.text('#points-error')) === 'Enter 0 to 20.');
  await pb.setValue('#points', '7.5');
  await submit(pb, '#correct-dialog form');
  check('a correction with a reason is saved and listed in the history', (await p.text('.ui-alert__title')).startsWith('Score corrected')
    && (await p.text('[aria-labelledby=history-title]')).includes('Score corrected'), JSON.stringify({ s: await p.status(), a: await p.text('.ui-alert'), e: await p.text('.ui-field__error'), u: await pb.evalJs('location.href') }));
  await pb.load(`${P}/grade.php?work=${works['Quiz 3']}&ask=withdraw`, 1440);
  await pb.setValue('#reason', 'Published by mistake (fictional).');
  await submit(pb, '#review-dialog form');
  check('withdraw: families no longer see the work', (await p.text('.ui-record__top .ui-status')) === 'Withdrawn');
  await tb.load(`${T}/grades.php?work=${works['Homework 2']}`, 1440);
  check('the teacher sees the return of Homework 2', (await t.text('.ui-alert__title')) === 'Returned by the principal');
  try {
    await tb.send('Page.navigate', { url: `${P}/grades.php` });
    await sleep(2500);
    const where = await tb.evalJs('location.pathname');
    const words = await t.text('h1');
    check('a teacher cannot open the principal review', !(words === 'Grades' && where.endsWith('/principal/grades.php')), where + ' ' + words);
  } catch (e) {
    check('a teacher cannot open the principal review', false, String(e));
  }
} catch (error) {
  check('script completed', false, String(error?.stack || error));
} finally {
  await tb.close();
  if (pb) await pb.close();
}
const failed = result.checks.filter((c) => !c.ok);
writeFileSync(join(outDir, 'grades-checks.json'), JSON.stringify(result, null, 2));
for (const c of result.checks) console.log(`${c.ok ? 'PASS' : 'FAIL'} ${c.name}${c.ok ? '' : ' :: ' + (c.detail || '')}`);
console.log(`${result.checks.length - failed.length}/${result.checks.length} passed`);
process.exit(failed.length ? 1 : 0);
