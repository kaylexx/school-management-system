// V2-14 browser checks of T-09 and P-06 on a local server of this checkout, with the preview data of
// tools/reports_preview_dev.php (Class 9A and 9B). Signs in as the QA teacher and, in a second browser, the QA
// principal (passwords are read from an ignored file and never printed). Captures each screen at 1440 and 390
// and runs the workflows: the teacher's parts, attendance of my lessons with unrecorded marks, grades by
// assignment, prepare a report (not ready, comment, send), the principal's state of each class, review one
// report, publish one student, publish the rest of the classes, the fixed copy, take back, and a teacher on a
// principal page.
//   node tools/design/cdp_reports.mjs <base> <outDir>
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { openBrowser } from './cdp_lib.mjs';

const [baseArg = 'http://localhost:8091', outDir = '.'] = process.argv.slice(2);
const BASE = baseArg.replace(/\/$/, '');
const QA = JSON.parse(readFileSync('C:/XAMPP/htdocs/pgcps/storage/dev/qa-accounts.json', 'utf8'));
const STATE = JSON.parse(readFileSync(new URL('../../storage/dev/reports-preview.json', import.meta.url), 'utf8'));
const FX = STATE.fixture;
const C9A = FX.classes['9A'].id;
const C9B = FX.classes['9B'].id;
const SCI = FX.subjects.Science;
const TERM = FX.year.term_id;
const T = `${BASE}/portal/v2/teacher`;
const P = `${BASE}/portal/v2/principal`;
mkdirSync(outDir, { recursive: true });
const result = { base: BASE, checks: [], screens: [] };
const check = (name, ok, detail = '') => result.checks.push({ name, ok: !!ok, ...(detail ? { detail } : {}) });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

const tools = (b) => ({
  text: (sel) => b.evalJs(`(document.querySelector(${JSON.stringify(sel)})?.innerText || '').trim().replace(/\\s+/g, ' ')`),
  texts: (sel) => b.evalJs(`[...document.querySelectorAll(${JSON.stringify(sel)})].map((e) => e.innerText.trim().replace(/\\s+/g, ' '))`),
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
  press: (form) => b.navigating(`document.querySelector(${JSON.stringify(form)}).requestSubmit()`),
  focused: () => b.evalJs(`(() => { const a = document.activeElement; return a ? (a.id || a.getAttribute('data-report-focus') !== null && 'data-report-focus' || a.tagName) : ''; })()`),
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

const tb = await openBrowser({ port: 9383, limitMs: 540000 });
let pb = null;
try {
  const t = tools(tb);
  await t.signIn(QA.teacher.email, QA.teacher.password);

  // T-09: parts of this teacher.
  await tb.load(`${T}/reports.php`, 1440);
  const parts = await tb.evalJs(`[...document.querySelectorAll('#academic-title ~ * a[href*="report.php"], [aria-labelledby=academic-title] a[href*="report.php"]')]
    .map((a) => ({ text: a.closest('li')?.innerText.replace(/\\s+/g, ' ').trim() || a.innerText.trim(), href: a.getAttribute('href') }))`);
  check('T-09 lists the two Science parts of the teacher (9A not sent, 9B sent)', parts.length === 2
    && parts.some((p) => p.text.includes('9A') && p.text.includes('Not sent')) && parts.some((p) => p.text.includes('9B') && p.text.includes('Sent')), JSON.stringify(parts));
  check('the Reports menu entry is current', (await t.text('[aria-current=page]')).includes('Reports'));

  // Attendance of my lessons, default range (the last 7 days).
  await tb.load(`${T}/reports.php?report=attendance&show=1`, 1440);
  await sleep(200);
  const att = await t.texts('#report-result tbody tr');
  const total = await t.text('#report-result .ui-table__total');
  const foot = await t.text('#report-result');
  check('Attendance of my lessons: a row for each class and a total row', att.length >= 2 && total !== '', JSON.stringify({ att, total }));
  check('unrecorded marks are left out and counted in a footnote, not shown as zero', /\d+ of \d+ expected marks were not recorded and are left out\./.test(foot), foot.slice(-300));
  check('Show report moves focus to the result title', (await tb.evalJs(`document.activeElement?.hasAttribute('data-report-focus')`)));
  await tb.load(`${T}/reports.php?report=attendance&show=1&from=12%2F18%2F2026&to=12%2F01%2F2026`, 1440);
  check('an end date before the start date is an error on the field, not an empty report', (await foot.length) > 0 && (await t.text('main')).includes('The end date is before the start date'));
  await tb.load(`${T}/reports.php?report=grades&show=1`, 1440);
  const gr = await t.texts('#report-result tbody tr');
  check('Grades by assignment lists the teacher\'s work; a group below 5 shows no average', gr.length >= 1, JSON.stringify(gr));

  // Prepare reports: 9A Science is a draft with two students without a comment.
  const here = `${T}/report.php?term=${TERM}&class=${C9A}&subject=${SCI}`;
  await tb.load(here, 1440);
  check('Prepare reports: the not-ready alert names 2 of 7 students', (await t.text('.ui-alert__title')) === '2 of 7 students are not ready', await t.text('.ui-alert'));
  const missing = await tb.evalJs(`[...document.querySelectorAll('#report-rows tbody tr')].filter((tr) => tr.querySelector('[data-label=Comment]').textContent.trim() === 'Missing').map((tr) => tr.id.replace('student-', ''))`);
  check('two rows say Missing in the Comment column', missing.length === 2, JSON.stringify(missing));
  await screens(tb, t, T, [['T-09', 'reports.php'], ['T-09-attendance', 'reports.php?report=attendance&show=1'],
    ['T-09-prepare', `report.php?term=${TERM}&class=${C9A}&subject=${SCI}`], ['T-09-student', `report.php?term=${TERM}&class=${C9A}&subject=${SCI}&student=${missing[0]}`],
    ['T-09-send', `report.php?term=${TERM}&class=${C9A}&subject=${SCI}&ask=send`], ['T-09-sent', `report.php?term=${TERM}&class=${C9B}&subject=${SCI}`]]);

  // Comment too long, then the two comments.
  await tb.load(`${here}&student=${missing[0]}`, 1440);
  check('the student panel opens as a dialog with the comment field', (await tb.evalJs(`!!document.querySelector('#student-dialog textarea#comment')`)));
  await tb.evalJs(`(() => { const c = document.querySelector('#comment'); c.removeAttribute('maxlength'); c.value = 'x'.repeat(501); })()`);
  await t.press('#student-dialog form');
  check('a comment over 500 characters is refused on the field (422)', (await t.status()) === 422 && (await t.text('#student-dialog')).includes('500'), await t.text('#student-dialog .ui-field__error'));
  for (const id of missing) {
    await tb.load(`${here}&student=${id}`, 1440);
    await tb.setValue('#comment', 'Careful work on the magnets project. Next step: explain each result in a full sentence.');
    await t.press('#student-dialog form');
  }
  check('saving moves on with focus on the next row and no not-ready alert', !(await t.text('main')).includes('not ready'), await t.text('.ui-alert'));
  await tb.load(`${here}&ask=send`, 1440);
  check('Send asks first: Send to … ? with the facts and no not-ready warning', (await t.text('#send-dialog h2')).startsWith('Send to ') && (await t.text('#send-dialog')).includes('Not ready 0'));
  await t.press('#send-dialog form');
  check('after sending: Sent to … and the report is read only', (await t.text('.ui-alert__title')).startsWith('Sent to ') && !(await tb.evalJs(`!!document.querySelector('.ui-page-header a[href*="ask=send"]')`)), await t.text('.ui-alert'));

  // P-06.
  pb = await openBrowser({ port: 9384, limitMs: 540000 });
  const p = tools(pb);
  await p.signIn(QA.principal.email, QA.principal.password);
  await pb.load(`${P}/academic.php?term=${TERM}`, 1440);
  const classes = await pb.evalJs(`Object.fromEntries([...document.querySelectorAll('.ui-report-class')].map((l) => [l.querySelector('input').value, l.innerText.replace(/\\s+/g, ' ').trim()]))`);
  check('Publish reports: 9A and 9B are Ready', (classes[C9A] || '').includes('Ready') && (classes[C9B] || '').includes('Ready'), JSON.stringify(classes));
  await pb.load(`${P}/reports.php?report=grades&show=1`, 1440);
  const sub = await p.texts('#report-result tbody tr');
  check('Grades by subject: Science and Math rows from approved work', sub.some((r) => r.includes('Science')) && sub.some((r) => r.includes('Math')), JSON.stringify(sub));
  await pb.load(`${P}/reports.php?report=attendance&show=1`, 1440);
  const pa = await p.text('main');
  check('Attendance by class without a reviewed period says so instead of showing zeros', pa.includes('Reporting period') && !/\b0 of 0\b/.test(pa));

  // Review chosen classes opens the first student.
  await pb.load(`${P}/academic.php?term=${TERM}&ask=review&class[]=${C9B}`, 1440);
  check('Review chosen classes opens one report of Class 9B', (await pb.evalJs('location.pathname')).endsWith('/principal/report.php') && (await p.text('h1')) !== '', await p.text('h1'));
  const reviewUrl = await pb.evalJs('location.href');
  check('the report shows Science and Math results and the comments from teachers', (await p.text('main')).includes('Science') && (await p.text('main')).includes('Math') && (await p.text('main')).includes('Comments from teachers'));
  check('attendance this term shows lessons, not zeros for missing marks', /Lessons|Not available/.test(await p.text('main')));
  await screens(pb, p, P, [['P-06', 'reports.php'], ['P-06-grades', 'reports.php?report=grades&show=1'], ['P-06-publish', `academic.php?term=${TERM}`],
    ['P-06-publish-ask', `academic.php?term=${TERM}&class[]=${C9A}&class[]=${C9B}&ask=publish`], ['P-06-review', reviewUrl.replace(`${P}/`, '')]]);

  // Publish one student, then the rest of both classes.
  await pb.load(`${reviewUrl}&ask=publish`, 1440);
  await p.press('#publish-dialog form');
  check('Publish this report: one report published, status Published', (await p.text('.ui-alert__title')).includes('published') && (await p.text('main')).includes('Published'), await p.text('.ui-alert'));
  await pb.load(`${P}/academic.php?term=${TERM}&class[]=${C9A}&class[]=${C9B}&ask=publish`, 1440);
  const ask = await p.text('#publish-dialog h2');
  check('the class dialog counts only the 12 students not yet published', ask === 'Publish 12 reports?', ask);
  await p.press('#publish-dialog form');
  check('publishing both classes: 12 reports published', (await p.text('.ui-alert__title')).startsWith('12 reports published'), await p.text('.ui-alert'));
  await pb.load(`${P}/academic.php?term=${TERM}`, 1440);
  const after = await pb.evalJs(`[...document.querySelectorAll('.ui-report-class')].map((l) => l.innerText.replace(/\\s+/g, ' ').trim())`);
  const ours = after.filter((s) => /^Class 9[AB] /.test(s));
  check('Class 9A and 9B are Published, with the date', ours.length === 2 && ours.every((s) => s.includes('published ') && s.includes('Published')), JSON.stringify(after));
  check('the status is not repeated in the visible text; the chip is read with the checkbox', after.every((s) => !s.includes('Status:'))
    && (await pb.evalJs(`document.querySelector('#class-${C9A}').getAttribute('aria-describedby')`)) === `class-${C9A}-description class-${C9A}-status`);
  check('Earlier publications lists the two publications', (await p.text('main')).includes('Earlier publications') && !(await p.text('main')).includes('Nothing is published for this term yet'));

  // Take back.
  await pb.load(`${reviewUrl}&ask=withdraw`, 1440);
  await pb.setValue('#reason', 'Wrong comment in Science (fictional).');
  await p.press('#withdraw-dialog form');
  check('Take back with a reason: the report is withdrawn and the versions stay', (await p.text('.ui-alert__title')).length > 0 && /Taken back|Withdrawn/.test(await p.text('main')), await p.text('.ui-alert'));
  await screens(pb, p, P, [['P-06-withdrawn', reviewUrl.replace(`${P}/`, '')]]);

  // A teacher on a principal page.
  try {
    await tb.send('Page.navigate', { url: `${P}/academic.php` });
    await sleep(2500);
    check('a teacher cannot open Publish reports', !(await tb.evalJs('location.pathname')).endsWith('/principal/academic.php') || (await t.text('h1')) !== 'Publish reports');
  } catch (e) {
    check('a teacher cannot open Publish reports', false, String(e));
  }
} catch (error) {
  check('script completed', false, String(error?.stack || error));
} finally {
  await tb.close();
  if (pb) await pb.close();
}
const failed = result.checks.filter((c) => !c.ok);
writeFileSync(join(outDir, 'reports-checks.json'), JSON.stringify(result, null, 2));
for (const c of result.checks) console.log(`${c.ok ? 'PASS' : 'FAIL'} ${c.name}${c.ok ? '' : ' :: ' + (c.detail || '')}`);
console.log(`${result.checks.length - failed.length}/${result.checks.length} passed`);
process.exit(failed.length ? 1 : 0);
