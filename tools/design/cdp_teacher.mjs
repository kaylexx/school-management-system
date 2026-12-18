// V2-04 browser checks of the Teacher screens on a local server of this checkout, with the preview
// data of tools/teacher_preview_dev.php. Signs in as the preview teacher (the password is read from the
// ignored state file and never printed), captures each screen at 1440 and 390 and runs the workflows:
// marking, Mark all present, Reset, search, a lost connection, someone saving first, saving, the leave
// guard, the save bar and the focused row, correction requests and the denied states.
//   node tools/design/cdp_teacher.mjs <base> <outDir>
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { openBrowser } from './cdp_lib.mjs';

const [baseArg = 'http://localhost:8091', outDir = '.'] = process.argv.slice(2);
const BASE = baseArg.replace(/\/$/, '');
const STATE = new URL('../../storage/dev/teacher-preview.json', import.meta.url);
const T = `${BASE}/portal/v2/teacher`;
mkdirSync(outDir, { recursive: true });
const result = { base: BASE, checks: [], screens: [] };
const check = (name, ok, detail = '') => result.checks.push({ name, ok: !!ok, ...(detail ? { detail } : {}) });

const state = JSON.parse(readFileSync(STATE, 'utf8'));
const b = await openBrowser({ port: 9362, limitMs: 480000 });
const text = (sel) => b.evalJs(`(document.querySelector(${JSON.stringify(sel)})?.textContent || '').trim().replace(/\\s+/g, ' ')`);
const status = () => b.evalJs(`performance.getEntriesByType('navigation')[0]?.responseStatus ?? 0`);
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const audit = () => b.evalJs(`(() => {
  const over = document.documentElement.scrollWidth > window.innerWidth + 1;
  const unlabeled = [...document.querySelectorAll('input:not([type=hidden]), select, textarea')]
    .filter((e) => !e.labels?.length && !e.getAttribute('aria-label') && !e.closest('[hidden]')).map((e) => e.name || e.id);
  const groups = [...document.querySelectorAll('fieldset.ui-markset')].filter((f) => !document.getElementById(f.getAttribute('aria-labelledby'))).length;
  const h1 = [...document.querySelectorAll('h1')].map((h) => h.textContent.trim());
  return { over, unlabeled, groups, h1 };
})()`);
// Full-page capture with the viewport as tall as the page, so the sticky save bar sits at its end.
const capture = async (file, width) => {
  const h = await b.evalJs('Math.ceil(document.documentElement.scrollHeight)');
  await b.viewport(width, Math.max(900, h));
  await sleep(150);
  await b.shot(join(outDir, file), false);
  await b.viewport(width, 900);
};

try {
  await b.load(`${BASE}/portal/index.php`, 1440);
  await b.setValue('#username', state.email);
  await b.setValue('#password', state.password);
  await b.navigating(`document.querySelector('form[data-account-form] button[type=submit]').click()`);
  await b.load(`${T}/index.php`, 1440);
  check('the preview teacher signs in and opens the overview', (await status()) === 200, await text('h1'));
  const lessons = await b.evalJs(`[...document.querySelectorAll('.ui-lesson__link')].map((a) => a.getAttribute('href').split('session=')[1])`);
  const [first, current, later] = lessons;
  const foreign = state.sessions[state.sessions.length - 1];
  await b.load(`${T}/students.php`, 1440);
  const student = await b.evalJs(`(document.querySelector('a[href*="student.php?id="]')?.href || '').split('id=')[1] || '0'`);

  const pages = [
    ['T-01', 'index.php'], ['T-02', `attendance.php?session=${current}`], ['T-02-saved', `attendance.php?session=${first}`],
    ['T-02-later', `attendance.php?session=${later}`], ['T-06', 'students.php'], ['T-06-record', `student.php?id=${student}`],
    ['T-07', 'schedule.php'], ['T-10', 'account.php'],
  ];
  for (const [name, page] of pages) {
    for (const width of [1440, 390]) {
      await b.load(`${T}/${page}`, width);
      const a = await audit();
      const code = await status();
      const file = `${name}-${width}.png`;
      await capture(file, width);
      result.screens.push({ name, width, file, status: code });
      check(`${name} at ${width}: 200, one h1, no overflow, labelled controls and radio groups`,
        code === 200 && a.h1.length === 1 && !a.over && !a.unlabeled.length && !a.groups, JSON.stringify({ code, ...a }));
      check(`${name} at ${width}: no console error or CSP violation, nothing outside localhost`,
        !b.log.console.length && !b.log.errors.length && !b.log.csp.length && !b.log.outside.length,
        [...b.log.console, ...b.log.errors, ...b.log.csp, ...b.log.outside].join(' | '));
    }
  }

  // Denied states.
  await b.load(`${T}/attendance.php?session=${foreign}`, 1440);
  check("another teacher's lesson answers 403 with 'You cannot open this class'", (await status()) === 403 && (await text('.ui-state__title')) === 'You cannot open this class');
  await capture('T-02-denied-1440.png', 1440);
  await b.load(`${T}/student.php?id=1`, 1440);
  check("a student outside the teacher's classes answers 403", (await status()) === 403 && (await text('.ui-state__title')) === 'You cannot open this student');

  // T-02 on the running lesson (a draft with three students without a mark).
  const P = `${T}/attendance.php?session=${current}`;
  await b.load(P, 1440);
  const counts = () => b.evalJs(`Object.fromEntries([...document.querySelectorAll('[data-count]')].map((e) => [e.dataset.count, +e.textContent]))`);
  const before = await counts();
  check('the counts start from the saved draft: three without a mark', before.unmarked === 3, JSON.stringify(before));
  const lateBefore = before.late;
  await b.evalJs(`document.querySelector('[data-mark-all]').click()`);
  const filled = await counts();
  check('Mark all present fills only the unmarked rows; Late and Absent stay', filled.unmarked === 0 && filled.late === lateBefore && filled.present === before.present + 3, JSON.stringify(filled));
  check('the save bar counts three unsaved changes', (await text('[data-dirty-count]')) === '3 unsaved changes', await text('[data-dirty-count]'));
  await b.evalJs(`document.querySelector('[data-reset]').click()`);
  check('Reset asks first', await b.evalJs(`document.getElementById('reset-dialog').open`), await text('[data-reset-text]'));
  await b.evalJs(`document.querySelector('[data-confirm-reset]').click()`);
  check('Reset returns to the saved marks', JSON.stringify(await counts()) === JSON.stringify(before) && (await text('[data-dirty-count]')) === 'No unsaved changes');
  await b.setValue('#roster-search', 'zzz-no-match');
  check('a search without matches says so; the counts still cover the class', await b.evalJs(`!document.querySelector('[data-no-results]').hidden`) && JSON.stringify(await counts()) === JSON.stringify(before));
  await b.setValue('#roster-search', '');

  // The save bar never covers the focused row (IB-02).
  await b.viewport(1440, 900);
  const covered = await b.evalJs(`(() => {
    const radios = [...document.querySelectorAll('.ui-markset input')];
    const bar = document.querySelector('[data-savebar]');
    let worst = -1;
    for (const r of radios.filter((x, i) => i % 4 === 0).slice(8, 20)) {
      r.focus();
      const row = r.closest('[data-roster-row]').getBoundingClientRect();
      worst = Math.max(worst, row.bottom - bar.getBoundingClientRect().top);
    }
    return worst;
  })()`);
  check('with keyboard focus, the focused row is never under the save bar', covered <= 0, `overlap ${covered}px`);

  // Leave guard: a link with unsaved marks asks first.
  await b.evalJs(`document.querySelector('[data-mark-all]').click()`);
  await b.evalJs(`document.querySelector('a[href*="students.php"]').click()`);
  await sleep(200);
  check('leaving with unsaved marks opens "Leave without saving?"', await b.evalJs(`document.getElementById('leave-dialog').open && location.href.includes('attendance.php')`), await text('[data-leave-text]'));
  await b.evalJs(`document.querySelector('#leave-dialog [data-close]').click()`);
  check('Keep marking stays on the page with the marks', (await counts()).unmarked === 0);

  // Connection lost: nothing leaves the page.
  await b.send('Network.emulateNetworkConditions', { offline: true, latency: 0, downloadThroughput: -1, uploadThroughput: -1 });
  await b.evalJs(`document.querySelector('[data-save]').click()`);
  await sleep(800);
  const offline = await b.evalJs(`({ url: location.href, alert: document.querySelector('[data-feedback] .ui-alert__title')?.textContent, role: document.querySelector('[data-feedback] .ui-alert')?.getAttribute('role'), unmarked: +document.querySelector('[data-count=unmarked]').textContent, dirty: document.querySelector('[data-dirty-count]').textContent })`);
  await b.send('Network.emulateNetworkConditions', { offline: false, latency: 0, downloadThroughput: -1, uploadThroughput: -1 });
  check('with the connection lost, "Attendance not saved" is announced and the marks stay', offline.alert === 'Attendance not saved' && offline.role === 'alert'
    && offline.unmarked === 0 && offline.dirty === '3 unsaved changes' && offline.url.includes(`session=${current}`), JSON.stringify(offline));
  await capture('T-02-not-saved-1440.png', 1440);

  // Someone saves first (here: the same lesson saved from another window): the page keeps its marks.
  const other = await b.evalJs(`(async () => {
    const form = document.getElementById('attendance-form');
    const data = new FormData(form);
    for (const [k] of [...data]) if (k.startsWith('mark[')) data.set(k, 'present');
    const first = [...data.keys()].find((k) => k.startsWith('mark['));
    data.set(first, 'late');
    const html = await (await fetch('${P}')).text();
    data.set('revision', /name="revision" value="(\\d+)"/.exec(html)[1]);
    for (const k of [...data.keys()].filter((k) => k.startsWith('mark['))) { const n = k; if (n !== first) { data.set(n, ''); } }
    const r = await fetch(form.getAttribute('action'), { method: 'POST', body: data, headers: { 'X-BS2-Request': 'fetch' } });
    return r.status;
  })()`);
  check('another window saves a draft first', other === 200, String(other));
  await b.evalJs(`(() => { document.querySelector('[data-feedback]').replaceChildren(); document.querySelector('[data-save]').click(); })()`);
  for (let i = 0; i < 50 && await b.evalJs(`document.querySelector('[data-save]').hasAttribute('aria-busy') || !document.querySelector('[data-feedback] .ui-alert__title')`); i++) await sleep(200);
  const clash = await b.evalJs(`({ title: document.querySelector('[data-feedback] .ui-alert__title')?.textContent, unmarked: +document.querySelector('[data-count=unmarked]').textContent, revision: document.querySelector('[data-revision]').value })`);
  check('"Someone saved this class first": their marks load, the unsaved ones stay chosen', clash.title === 'Someone saved this class first' && clash.unmarked === 0, JSON.stringify(clash));
  await capture('T-02-conflict-1440.png', 1440);
  await b.navigating(`document.querySelector('[data-save]').click()`);
  check('saving again succeeds as a draft, no message sent', (await text('.bs2-alerts .ui-alert__title')) === 'Attendance saved as a draft' && (await text('.bs2-alerts')).includes('No message was sent'), await text('.bs2-alerts'));
  // Owner policy (2026-12-17): a complete draft becomes final only through an explicit confirmation.
  const confirm = await b.evalJs(`(() => { const d = document.querySelector('#final-dialog'); return { open: !!d?.open, focus: d?.contains(document.activeElement), title: d?.querySelector('h2')?.textContent, text: d?.querySelector('.ui-dialog__text')?.textContent, marks: !!document.querySelector('.ui-markset') }; })()`);
  check('every student has a mark: "Make attendance final?" opens as a modal dialog with the counts; the lesson is still a draft', confirm.open && confirm.focus && confirm.title === 'Make attendance final?' && /Present, \d+ Late, \d+ Absent/.test(confirm.text || '') && confirm.marks, JSON.stringify(confirm));
  await capture('T-02-final-dialog-1440.png', 1440);
  await capture('T-02-final-dialog-390.png', 390);
  await b.navigating(`[...document.querySelectorAll('#final-dialog a')].find((a) => a.textContent.trim() === 'Keep as draft').click()`);
  check('"Keep as draft" closes it; the save bar offers "Make attendance final" again', await b.evalJs(`!document.querySelector('#final-dialog') && !!document.querySelector('.ui-markset') && !!document.querySelector('[data-final-link]') && !document.querySelector('[data-final-link]').hidden`));
  await b.evalJs(`(() => { const r = document.querySelector('[data-roster-row] input[value="late"]'); r.click(); })()`);
  check('an unsaved change hides "Make attendance final" (only saved marks can be confirmed)', await b.evalJs(`document.querySelector('[data-final-link]').hidden`));
  await b.evalJs(`document.querySelector('[data-reset]').click()`);
  await b.evalJs(`document.querySelector('[data-confirm-reset]').click()`);
  await b.navigating(`document.querySelector('[data-final-link]').click()`);
  await b.navigating(`document.querySelector('#final-dialog form').requestSubmit()`);
  check('confirming makes it final: "Attendance is final", no message sent', (await text('.bs2-alerts .ui-alert__title')).startsWith('Attendance is final') && (await text('.bs2-alerts')).includes('No message was sent'), await text('.bs2-alerts'));
  check('the final lesson is read only, with "Ask for a correction"', await b.evalJs(`!document.querySelector('.ui-markset') && !!document.querySelector('a[href*="ask="]')`));
  await capture('T-02-saved-1440.png', 1440);

  // Correction request on the final lesson (IB-36).
  await b.load(new URL(await b.evalJs(`document.querySelector('a[href*="ask="]').getAttribute('href')`), `${T}/`).href, 1440);
  const modal = await b.evalJs(`(() => { const d = document.querySelector('#ask-dialog'); return { open: !!d?.open, focus: d?.contains(document.activeElement) }; })()`);
  check('"Ask for a correction" opens a modal dialog with focus inside', modal.open && modal.focus, JSON.stringify(modal));
  await capture('T-02-ask-dialog-1440.png', 1440);
  await b.evalJs(`document.querySelector('#ask-dialog input[name=mark]:not([disabled])').checked = true`);
  check('the browser asks for a reason before sending', await b.evalJs(`!document.querySelector('#ask-dialog form').checkValidity() && document.querySelector('#reason').validity.valueMissing`));
  await b.navigating(`(() => { const f = document.querySelector('#ask-dialog form'); f.noValidate = true; f.requestSubmit(); })()`);
  check('a request without a reason is refused with a field error', (await status()) === 422 && (await text('#reason-error')).length > 0, await text('#reason-error'));
  await b.evalJs(`document.querySelector('#ask-dialog input[name=mark]:not([disabled])').checked = true`);
  await b.setValue('#reason', 'Arrived during the warm-up; I marked too early.');
  await b.navigating(`document.querySelector('#ask-dialog form').requestSubmit()`);
  check('the request is sent and shown as Waiting', (await text('.bs2-alerts .ui-alert__title')) === 'Your request was sent to the principal' && (await text('#requests-title')) !== '' && (await b.evalJs(`document.querySelector('#requests-title').closest('section').textContent.includes('Waiting')`)));
  await capture('T-02-request-1440.png', 1440);
  await b.navigating(`document.querySelector('button[form^="withdraw-"]').click()`);
  check('Take back withdraws the request; the history keeps it', (await text('.bs2-alerts .ui-alert__title')) === 'Your request was taken back' && (await b.evalJs(`document.querySelector('#requests-title').closest('section').textContent.includes('Taken back')`)));

  // The lesson corrected by the principal shows the correction to the teacher.
  await b.load(`${T}/attendance.php?session=${first}`, 1440);
  check('a correction by the principal is visible to the teacher', await b.evalJs(`document.querySelector('#requests-title')?.closest('section').textContent.includes('Corrected by the principal')`));

  // A lesson that has not started cannot be marked.
  await b.load(`${T}/attendance.php?session=${later}`, 1440);
  check('a later lesson is read only and says when it starts', !(await b.evalJs(`!!document.querySelector('.ui-markset')`)) && (await text('.bs2-alerts .ui-alert__title')).startsWith('This lesson starts at'));

  // Late finalization (owner policy 2026-12-18): an earlier unfinished day stays read only until the
  // principal allows it (here through the preview tool's "allow-late", which calls the same service).
  if (state.late_demo) {
    await b.load(`${T}/attendance.php?session=${state.late_demo}`, 1440);
    check('an earlier unfinished lesson is read only and says only the principal can allow it',
      !(await b.evalJs(`!!document.querySelector('.ui-markset')`)) && (await text('.bs2-alerts')).includes('Only your principal'), await text('.bs2-alerts'));
    execFileSync('C:/xampp/php/php.exe', ['tools/teacher_preview_dev.php', 'allow-late'], { cwd: fileURLToPath(new URL('../..', import.meta.url)), stdio: 'ignore' });
    await b.load(`${T}/attendance.php?session=${state.late_demo}`, 1440);
    check('after the principal allows it, the teacher can complete the earlier lesson and sees until when',
      (await b.evalJs(`!!document.querySelector('.ui-markset')`)) && (await text('.bs2-alerts .ui-alert__title')).startsWith('Late finalization allowed until'), await text('.bs2-alerts'));
    await capture('T-02-late-1440.png', 1440);
    await b.load(`${T}/attendance.php?session=${state.late_demo}`, 390);
    const a = await audit();
    check('the late lesson at 390: one h1, no overflow, labelled controls', a.h1.length === 1 && !a.over && !a.unlabeled.length && !a.groups, JSON.stringify(a));
    await capture('T-02-late-390.png', 390);
  } else {
    check('late finalization preview (needs a day after Wednesday)', true, 'skipped: no earlier unfinished lesson this week');
  }

  // Schedule on a phone: one day at a time.
  await b.load(`${T}/schedule.php`, 390);
  check('T-07 at 390 shows the day tabs and today', await b.evalJs(`getComputedStyle(document.querySelector('.ui-timetable')).display === 'none' && !!document.querySelector('.ui-tabs [aria-current=page]')`));
  await b.load(`${T}/schedule.php`, 1440);
  check('T-07 at 1440 is one table with day and period headers', await b.evalJs(`document.querySelectorAll('.ui-timetable__table thead th[scope=col]').length === 6 && document.querySelectorAll('.ui-timetable__table tbody th[scope=row]').length >= 3`));

  // Account: a wrong current password changes nothing.
  await b.load(`${T}/account.php`, 1440);
  await b.setValue('#current_password', 'not-the-password');
  await b.setValue('#new_password', 'another-pass-1');
  await b.setValue('#new_password_again', 'another-pass-1');
  await b.navigating(`document.querySelector('input[name=action][value=password]').form.requestSubmit()`);
  check('T-10: a wrong current password is refused with a field error', (await status()) === 422 && (await text('#current_password-error')) === 'The current password is not right.');
} catch (error) {
  check('script completed', false, String(error?.stack || error));
} finally {
  await b.close();
}
const failed = result.checks.filter((c) => !c.ok);
writeFileSync(join(outDir, 'teacher-checks.json'), JSON.stringify(result, null, 2));
for (const c of result.checks) console.log(`${c.ok ? 'PASS' : 'FAIL'} ${c.name}${c.ok ? '' : ' :: ' + (c.detail || '')}`);
console.log(`${result.checks.length - failed.length}/${result.checks.length} passed`);
process.exit(failed.length ? 1 : 0);
