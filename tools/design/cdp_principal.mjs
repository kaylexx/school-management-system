// V2-05 browser checks of the Principal screens on a local server of this checkout, with the preview
// data of tools/principal_preview_dev.php. Signs in as the QA principal (the password is read from the
// QA file and never printed), captures each screen at 1440 and 390, and runs the correction workflows.
//   node tools/design/cdp_principal.mjs <base> <outDir>
// It never changes the password: the password form is only checked with a wrong current password.
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { openBrowser } from './cdp_lib.mjs';

const [baseArg = 'http://127.0.0.1:8091', outDir = '.'] = process.argv.slice(2);
const BASE = baseArg.replace(/\/$/, '');
const QA = 'C:/XAMPP/htdocs/pgcps/storage/dev/qa-accounts.json';
const P = `${BASE}/portal/v2/principal`;
mkdirSync(outDir, { recursive: true });
const result = { base: BASE, checks: [], screens: [] };
const check = (name, ok, detail = '') => result.checks.push({ name, ok: !!ok, ...(detail ? { detail } : {}) });

const b = await openBrowser({ port: 9351, limitMs: 420000 });
const text = (sel) => b.evalJs(`(document.querySelector(${JSON.stringify(sel)})?.textContent || '').trim().replace(/\\s+/g, ' ')`);
const path = () => b.evalJs('location.pathname + location.search');
const status = async () => b.evalJs(`performance.getEntriesByType('navigation')[0]?.responseStatus ?? 0`);
const audit = () => b.evalJs(`(() => {
  const over = document.documentElement.scrollWidth > window.innerWidth + 1;
  const unlabeled = [...document.querySelectorAll('input:not([type=hidden]), select, textarea')]
    .filter((e) => !e.labels?.length && !e.getAttribute('aria-label')).map((e) => e.name || e.id);
  const h1 = [...document.querySelectorAll('h1')].map((h) => h.textContent.trim());
  const small = [...document.querySelectorAll('a.ui-btn, button.ui-btn, .bs2-icon-btn')].filter((e) => { const r = e.getBoundingClientRect(); return r.width && r.height < 40; }).length;
  return { over, unlabeled, h1, small, title: document.title };
})()`);

try {
  const qa = JSON.parse(readFileSync(QA, 'utf8'));
  await b.load(`${BASE}/portal/index.php`, 1440);
  await b.setValue('#username', qa.principal.email);
  await b.setValue('#password', qa.principal.password);
  await b.navigating(`document.querySelector('form[data-account-form] button[type=submit]').click()`);
  check('QA principal signs in', !(await path()).endsWith('/portal/index.php'), await path());

  const pages = [
    ['P-01', 'index.php'], ['P-03', 'attendance.php'], ['P-03-lesson', 'lesson.php?session=' + (await (async () => { await b.load(`${P}/attendance.php`); return b.evalJs(`(document.querySelector('a[href*="lesson.php?session="]')?.href || '').split('session=')[1]?.split('&')[0] || '0'`); })())],
    ['P-07', 'students.php'], ['P-07-record', 'student.php?id=' + (await (async () => { await b.load(`${P}/students.php`); return b.evalJs(`(document.querySelector('a[href*="student.php?id="]')?.href || '').split('id=')[1] || '0'`); })())],
    ['P-08', 'teachers.php'], ['P-08-record', 'teacher.php?id=' + (await (async () => { await b.load(`${P}/teachers.php`); return b.evalJs(`(document.querySelector('a[href*="teacher.php?id="]')?.href || '').split('id=')[1] || '0'`); })())],
    ['P-11', 'account.php'],
  ];
  for (const [name, page] of pages) {
    for (const width of [1440, 390]) {
      await b.load(`${P}/${page}`, width);
      const a = await audit();
      const code = await status();
      const file = `${name}-${width}.png`;
      await b.shot(join(outDir, file));
      result.screens.push({ name, width, file, status: code, h1: a.h1 });
      check(`${name} at ${width}: 200, one h1, no overflow, labelled controls`, code === 200 && a.h1.length === 1 && !a.over && !a.unlabeled.length,
        JSON.stringify({ code, ...a }));
      check(`${name} at ${width}: no console error or CSP violation`, !b.log.console.length && !b.log.errors.length && !b.log.csp.length,
        [...b.log.console, ...b.log.errors, ...b.log.csp].join(' | '));
    }
  }

  // Unknown or foreign records answer "not found".
  for (const page of ['lesson.php?session=999999', 'student.php?id=1', 'teacher.php?id=1']) {
    await b.load(`${P}/${page}`, 1440);
    check(`${page} answers 404 with the not-found state`, (await status()) === 404 && (await text('.ui-state__title')).length > 0, await text('.ui-state__title'));
  }

  // Request decision (?request=) opens a modal dialog; Apply writes a correction.
  await b.load(`${P}/attendance.php`, 1440);
  const requestHref = await b.evalJs(`document.querySelector('#requests-title')?.closest('section').querySelector('a[href*="request="]')?.getAttribute('href') || ''`);
  check('P-03 lists the waiting request with a link to its lesson', requestHref.includes('lesson.php'), requestHref);
  await b.load(new URL(requestHref, `${P}/`).href, 1440);
  const modal = await b.evalJs(`(() => { const d = document.querySelector('dialog[data-bs2-modal]'); return { open: !!d?.open, ready: d?.hasAttribute('data-bs2-modal-ready'), focus: d?.contains(document.activeElement) }; })()`);
  check('the request dialog opens as a modal with focus inside', modal.open && modal.ready && modal.focus, JSON.stringify(modal));
  await b.shot(join(outDir, 'P-03-request-dialog-1440.png'), false);
  await b.setValue('#reason', 'Confirmed with the teacher (fictional).');
  await b.navigating(`document.querySelector('button[name=decision][value=apply]').click()`);
  check('applying the request returns to the lesson with a notice', (await text('.ui-alert__title')).includes(' is now '), await text('.ui-alert__title'));
  check('the corrected mark and its history are shown', (await text('#corrections-title')) !== '' && (await b.evalJs(`document.querySelector('#corrections-title').closest('section').textContent.includes('Late to Present')`)));

  // Direct correction: a reason is required; then the mark changes and the history grows.
  const correctHref = await b.evalJs(`document.querySelector('a[href*="correct="]')?.getAttribute('href') || ''`);
  await b.load(new URL(correctHref, `${P}/`).href, 390);
  await b.shot(join(outDir, 'P-03-correct-dialog-390.png'), false);
  await b.evalJs(`document.querySelector('input[name=mark][value=absent]').checked = true; document.querySelector('#reason').removeAttribute('required')`);
  await b.navigating(`document.querySelector('#correct-dialog form button[type=submit]').click()`);
  check('a correction without a reason is refused and tied to the field', (await status()) === 422
    && (await b.evalJs(`document.querySelector('#reason')?.getAttribute('aria-invalid') === 'true'`)), await text('#reason-error'));
  await b.setValue('#reason', 'Seen leaving before the register (fictional).');
  await b.evalJs(`document.querySelector('input[name=mark][value=absent]').checked = true`);
  await b.navigating(`document.querySelector('#correct-dialog form button[type=submit]').click()`);
  check('a correction with a reason is saved', (await text('.ui-alert__title')).endsWith(' is now Absent'), await text('.ui-alert__title'));
  check('the saved mark now reads Absent', await b.evalJs(`document.querySelector('#marks-title').closest('section').querySelector('.ui-mark--absent') !== null`));
  await b.shot(join(outDir, 'P-03-lesson-after-390.png'));

  // Forged form token is refused.
  const forged = await b.evalJs(`fetch(location.pathname + location.search, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'action=correct-mark&csrf=' + 'a'.repeat(64) + '&student=1&mark=present&reason=x&revision=0' }).then((r) => r.status)`);
  check('a correction with a forged form token is refused', forged === 400, String(forged));

  // Late finalization (owner policy 2026-12-18) on the earlier lesson that was never marked.
  await b.load(`${P}/attendance.php`, 1440);
  const lessonIds = await b.evalJs(`[...new Set([...document.querySelectorAll('a[href*="lesson.php?session="]')].map((a) => a.href.split('session=')[1].split(/[&#]/)[0]))]`);
  let lateId = '';
  for (const id of lessonIds) {
    await b.load(`${P}/lesson.php?session=${id}`, 1440);
    if (await b.evalJs(`!!document.querySelector('a[href*="late=1"]')`)) { lateId = id; break; }
  }
  check('an earlier lesson that is not final offers "Allow late finalization"', lateId !== '', JSON.stringify(lessonIds));
  if (lateId) {
    await b.load(`${P}/lesson.php?session=${lateId}&late=1`, 390);
    const lateModal = await b.evalJs(`(() => { const d = document.querySelector('#late-dialog'); return { open: !!d?.open, focus: d?.contains(document.activeElement) }; })()`);
    check('the late finalization dialog opens as a modal with focus inside', lateModal.open && lateModal.focus, JSON.stringify(lateModal));
    await b.shot(join(outDir, 'P-03-late-dialog-390.png'), false);
    await b.evalJs(`document.querySelector('#late_reason').removeAttribute('required')`);
    await b.navigating(`document.querySelector('#late-dialog form button[type=submit]').click()`);
    check('allowing late finalization without a reason is refused and tied to the field', (await status()) === 422
      && (await b.evalJs(`document.querySelector('#late_reason')?.getAttribute('aria-invalid') === 'true'`)), await text('#late_reason-error'));
    await b.setValue('#late_reason', 'Network outage during the lesson (fictional).');
    await b.navigating(`document.querySelector('#late-dialog form button[type=submit]').click()`);
    check('with a reason the teacher is allowed to finish late, with a date', (await text('.ui-alert__title')).startsWith('Late finalization allowed until'), await text('.ui-alert__title'));
    check('the card shows who allowed it, until when and why', await b.evalJs(`(() => { const c = document.getElementById('late-title')?.closest('section')?.textContent || ''; return c.includes('Allowed by') && c.includes('Network outage'); })()`));
    await b.shot(join(outDir, 'P-03-late-1440.png'));
    await b.navigating(`document.querySelector('input[name=action][value=withdraw-late]').form.querySelector('button').click()`);
    check('the principal can withdraw the permission; the history keeps it', (await text('.ui-alert__title')).startsWith('Late finalization withdrawn')
      && (await b.evalJs(`(document.getElementById('late-title')?.closest('section')?.textContent || '').includes('Withdrawn')`)), await text('.ui-alert__title'));
    await b.load(`${P}/lesson.php?session=${lateId}`, 390);
    const la = await audit();
    check('P-03 lesson with the late card at 390: one h1, no overflow, labelled controls', la.h1.length === 1 && !la.over && !la.unlabeled.length, JSON.stringify(la));
    await b.shot(join(outDir, 'P-03-late-390.png'));
  }

  // P-07 record: turn the student's account off, then on again (the preview tool's "down" undoes both).
  const studentPage = pages.find(([n]) => n === 'P-07-record')[1];
  for (const width of [390, 1440]) {
    await b.load(`${P}/${studentPage}&status=off&w=${width}#status-dialog`, width);
    const d = await b.evalJs(`(() => { const d = document.querySelector('#status-dialog'); return { open: !!d?.open, title: d?.querySelector('h2')?.textContent.trim(),
      text: d?.querySelector('.ui-dialog__text')?.textContent.trim(), over: document.documentElement.scrollWidth > innerWidth + 1 }; })()`);
    await b.shot(join(outDir, `P-07-turn-off-${width}.png`), false);
    result.screens.push({ name: 'P-07-turn-off', width, file: `P-07-turn-off-${width}.png` });
    check(`Turn off at ${width}: "Turn off this account?" says records stay`, d.open && d.title === 'Turn off this account?' && d.text.endsWith('can no longer sign in. Records stay.') && !d.over, JSON.stringify(d));
  }
  await b.navigating(`document.querySelector('#status-dialog form').submit()`);
  check('turning off without a reason is refused', (await status()) === 422 && (await text('#status-dialog .ui-alert')).includes('Choose why'), await text('#status-dialog .ui-alert'));
  await b.evalJs(`document.querySelector('#reason').value = 'left_school'`);
  await b.navigating(`document.querySelector('#status-dialog form').submit()`);
  check('the account is turned off with a notice', (await text('.ui-alert__title')).endsWith('can no longer sign in. Records stay.')
    && (await text('[aria-labelledby=account-title] .ui-status')) === 'Turned off', await text('.ui-alert__title') + ' / ' + await text('[aria-labelledby=account-title] .ui-status'));
  await b.load(`${P}/${studentPage}&status=on#status-dialog`, 1440);
  check('turning on asks first: "Turn on this account?"', (await text('#status-dialog-title')) === 'Turn on this account?');
  await b.navigating(`document.querySelector('#status-dialog form').submit()`);
  check('the account is on again', (await text('.ui-alert__title')).endsWith('can sign in again.') && (await text('[aria-labelledby=account-title] .ui-status')) === 'Active',
    await text('.ui-alert__title'));

  // P-10 Administration is in the navigation.
  await b.load(`${P}/administration.php`, 1440);
  check('Administration opens from the navigation under Management', (await status()) === 200
    && await b.evalJs(`!!document.querySelector('a[aria-current="page"][href$="administration.php"]')`));

  // P-08 Invite teacher: dialog, field errors, a request, a duplicate, and the list (removed by the preview tool's "down").
  const inviteEmail = `invite-preview-${Date.now()}@example.test`;
  for (const width of [390, 1440]) {
    await b.load(`${P}/teachers.php?invite=1&w=${width}#invite-dialog`, width);
    const dialog = await b.evalJs(`(() => { const d = document.querySelector('#invite-dialog'); return { open: !!d?.open, title: d?.querySelector('h2')?.textContent.trim(),
      fields: [...(d?.querySelectorAll('input:not([type=hidden])') || [])].map((i) => i.labels?.[0]?.textContent.trim()), over: document.documentElement.scrollWidth > innerWidth + 1 }; })()`);
    await b.shot(join(outDir, `P-08-invite-${width}.png`));
    result.screens.push({ name: 'P-08-invite', width, file: `P-08-invite-${width}.png` });
    check(`Invite teacher at ${width}: the dialog opens with first name, last name and email`, dialog.open && dialog.title === 'Invite teacher'
      && dialog.fields.join('|').startsWith('First name|Last name|Email address') && !dialog.over, JSON.stringify(dialog));
  }
  await b.setValue('#first', 'Priya');
  await b.setValue('#last', 'Anand');
  await b.setValue('#email', 'priya.anand@school.example');
  await b.navigating(`document.querySelector('#invite-dialog button[type=submit]').click()`);
  check('a real-looking address is refused and nothing is sent', (await status()) === 422 && (await text('#invite-dialog .ui-alert')).includes('fictional')
    && (await b.evalJs(`document.querySelector('#first').value`)) === 'Priya', await text('#invite-dialog .ui-alert'));
  await b.setValue('#email', inviteEmail);
  await b.navigating(`document.querySelector('#invite-dialog button[type=submit]').click()`);
  check('a valid request returns to Teachers with a notice', (await text('.ui-alert__title')).startsWith('Invitation requested for Priya Anand'), await text('.ui-alert__title'));
  check('the request is listed as Waiting', await b.evalJs(`(() => { const c = document.querySelector('[aria-labelledby=invitations-title]'); return !!c && c.textContent.includes(${JSON.stringify(inviteEmail)}) && c.textContent.includes('Waiting'); })()`));
  await b.shot(join(outDir, 'P-08-invited-1440.png'));
  result.screens.push({ name: 'P-08-invited', width: 1440, file: 'P-08-invited-1440.png' });
  await b.load(`${P}/teachers.php?invite=1&again=1#invite-dialog`, 1440);
  await b.setValue('#first', 'Priya');
  await b.setValue('#last', 'Anand');
  await b.setValue('#email', inviteEmail);
  await b.navigating(`document.querySelector('#invite-dialog button[type=submit]').click()`);
  check('a second request for a waiting address is refused', (await status()) === 409 && (await text('#invite-dialog .ui-alert')).includes('already pending'), await text('#invite-dialog .ui-alert'));
  const forgedInvite = await b.evalJs(`fetch('teachers.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'action=invite&csrf=' + 'a'.repeat(64) + '&first=A&last=B&email=forged@example.test' }).then((r) => r.status)`);
  check('an invitation with a forged form token is refused', forgedInvite === 400, String(forgedInvite));
  check('the invite flow logs no script error or CSP violation (the expected 400/409 responses aside)', !b.log.console.filter((m) => !m.startsWith('Failed to load resource')).length && !b.log.errors.length && !b.log.csp.length,
    [...b.log.console, ...b.log.errors, ...b.log.csp].join(' | '));

  // P-11: field errors, and a wrong current password (the password is never changed here).
  await b.load(`${P}/account.php`, 1440);
  await b.setValue('#first_name', '');
  await b.navigating(`document.querySelector('button[form=profile-form]').click()`);
  check('P-11 refuses an empty first name, tied to the field', (await status()) === 422
    && (await b.evalJs(`document.querySelector('#first_name').getAttribute('aria-invalid') === 'true'`)), await text('#first_name-error'));
  await b.load(`${P}/account.php`, 1440);
  await b.setValue('#current_password', 'not-the-password-1');
  await b.setValue('#new_password', 'fictional-pass-99');
  await b.setValue('#new_password_again', 'fictional-pass-99');
  await b.navigating(`document.querySelector('#current_password').form.querySelector('button[type=submit]').click()`);
  check('P-11 refuses a wrong current password and keeps the session', (await status()) === 422 && (await text('#current_password-error')).includes('not right'), await text('#current_password-error'));

  // Signed out: pages send the visitor to sign-in.
  await b.navigating(`document.querySelector('form[action$="sign-out.php"] button[type=submit]').click()`);
  await b.load(`${P}/index.php`, 1440);
  check('after sign-out the dashboard is closed', (await path()).includes('/portal/index.php') || (await status()) === 401 || (await status()) === 403, await path());
} catch (error) {
  check('script completed', false, String(error && error.message));
} finally {
  await b.close();
}
writeFileSync(join(outDir, 'principal-checks.json'), JSON.stringify(result, null, 2));
const failed = result.checks.filter((c) => !c.ok);
for (const c of result.checks) console.log(`${c.ok ? 'PASS' : 'FAIL'} ${c.name}${c.ok || !c.detail ? '' : ' :: ' + c.detail}`);
console.log(`${result.checks.length - failed.length}/${result.checks.length} passed`);
process.exit(failed.length ? 1 : 0);
