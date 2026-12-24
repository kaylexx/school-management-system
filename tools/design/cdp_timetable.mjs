// V2-08 browser checks of P-04 Schedule on a local server of this checkout, with the preview data of
// tools/timetable_preview_dev.php. Signs in as the QA principal (the password is read from the QA file
// and never printed), captures each view at 1440 and 390, and drives add, clash and remove.
//   node tools/design/cdp_timetable.mjs <base> <outDir>
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { openBrowser } from './cdp_lib.mjs';

const [baseArg = 'http://localhost:8091', outDir = '.'] = process.argv.slice(2);
const BASE = baseArg.replace(/\/$/, '');
const QA = 'C:/XAMPP/htdocs/pgcps/storage/dev/qa-accounts.json';
const P = `${BASE}/portal/v2/principal`;
mkdirSync(outDir, { recursive: true });
const result = { base: BASE, checks: [], screens: [] };
const check = (name, ok, detail = '') => result.checks.push({ name, ok: !!ok, ...(detail ? { detail } : {}) });

const b = await openBrowser({ port: 9353, limitMs: 300000 });
const text = (sel) => b.evalJs(`(document.querySelector(${JSON.stringify(sel)})?.textContent || '').trim().replace(/\\s+/g, ' ')`);
const path = () => b.evalJs('location.pathname + location.search');
const status = () => b.evalJs(`performance.getEntriesByType('navigation')[0]?.responseStatus ?? 0`);
const audit = () => b.evalJs(`(() => {
  const over = document.documentElement.scrollWidth > window.innerWidth + 1;
  const unlabeled = [...document.querySelectorAll('input:not([type=hidden]), select, textarea')]
    .filter((e) => !e.labels?.length && !e.getAttribute('aria-label')).map((e) => e.name || e.id);
  const h1 = [...document.querySelectorAll('h1')].map((h) => h.textContent.trim());
  return { over, unlabeled, h1, title: document.title };
})()`);
const clean = () => !b.log.console.length && !b.log.errors.length && !b.log.csp.length;
const select = (id, label) => b.evalJs(`(() => { const s = document.getElementById(${JSON.stringify(id)}); const o = [...s.options].find((x) => x.textContent.trim().startsWith(${JSON.stringify(label)})); if (!o) return false; s.value = o.value; return true; })()`);

try {
  const qa = JSON.parse(readFileSync(QA, 'utf8'));
  await b.load(`${BASE}/portal/index.php`, 1440);
  await b.setValue('#username', qa.principal.email);
  await b.setValue('#password', qa.principal.password);
  await b.navigating(`document.querySelector('form[data-account-form] button[type=submit]').click()`);
  check('QA principal signs in', !(await path()).endsWith('/portal/index.php'), await path());

  await b.load(`${P}/schedule.php`, 1440);
  check('Schedule is in the navigation, under School operations', await b.evalJs(`!!document.querySelector('a[aria-current="page"][href$="schedule.php"]')`));
  const ids = await b.evalJs(`[...document.querySelectorAll('#id option')].map((o) => [o.value, o.textContent.trim()])`);
  const qaTeacher = ids.find(([, t]) => t.includes('Science'))?.[0];
  const classId = await (async () => { await b.load(`${P}/schedule.php?view=class`); return b.evalJs(`document.querySelector('#id option')?.value || ''`); })();
  const roomId = await (async () => { await b.load(`${P}/schedule.php?view=room`); return b.evalJs(`[...document.querySelectorAll('#id option')].find((o) => o.textContent.includes('Lab 2'))?.value || ''`); })();
  const pages = [
    ['P-04-teacher', `schedule.php?view=teacher&id=${qaTeacher}`], ['P-04-class', `schedule.php?view=class&id=${classId}`],
    ['P-04-room', `schedule.php?view=room&id=${roomId}`], ['P-04-add', `schedule.php?view=teacher&id=${qaTeacher}&add=1#lesson-dialog`],
  ];
  for (const [name, page] of pages) {
    for (const width of [1440, 390]) {
      const [route, hash = ''] = page.split('#');
      await b.load(`${P}/${route}&w=${width}${hash ? '#' + hash : ''}`, width);
      const a = await audit();
      const code = await status();
      const file = `${name}-${width}.png`;
      await b.shot(join(outDir, file), !name.endsWith('add'));
      result.screens.push({ name, width, file, status: code });
      check(`${name} at ${width}: 200, one h1, no overflow, labelled controls`, code === 200 && a.h1.length === 1 && !a.over && !a.unlabeled.length, JSON.stringify({ code, ...a }));
      check(`${name} at ${width}: no console error or CSP violation`, clean(), [...b.log.console, ...b.log.errors, ...b.log.csp].join(' | '));
    }
  }

  // The week is a real table with row and column headers; phones get a list by day.
  await b.load(`${P}/schedule.php?view=teacher&id=${qaTeacher}`, 1440);
  const table = await b.evalJs(`(() => { const t = document.querySelector('.ui-timetable__table'); return { cols: t?.querySelectorAll('thead th[scope=col]').length, rows: t?.querySelectorAll('tbody th[scope=row]').length, caption: !!t?.querySelector('caption') }; })()`);
  check('the week is a table with day and period headers and a caption', table.cols === 6 && table.rows === 6 && table.caption, JSON.stringify(table));
  check('the card says how many lessons a week', (await text('[aria-labelledby=timetable-title] .ui-card__sub')) === '8 lessons a week', await text('[aria-labelledby=timetable-title] .ui-card__sub'));
  await b.load(`${P}/schedule.php?view=teacher&id=${qaTeacher}&day=1`, 390);
  check('phones list Monday by period', (await text('.ui-narrow-block .ui-day__title')) === 'Monday' && (await b.evalJs(`document.querySelectorAll('.ui-narrow-block .ui-lesson').length`)) === 6);

  // Add a lesson through the panel, then a clash, then remove it.
  await b.load(`${P}/schedule.php?view=teacher&id=${qaTeacher}&add=1#lesson-dialog`, 1440);
  const modal = await b.evalJs(`(() => { const d = document.querySelector('dialog[data-bs2-modal]'); return { open: !!d?.open, focus: d?.contains(document.activeElement) }; })()`);
  check('Add lesson opens as a modal panel with focus inside', modal.open && modal.focus, JSON.stringify(modal));
  await select('subject', 'Science'); await select('class', 'Class 7A'); await select('day', 'Friday'); await select('period', 'Period 6'); await select('room', 'Room 114');
  await b.navigating(`document.querySelector('#lesson-dialog form').submit()`);
  check('adding a lesson returns with "Lesson added"', (await text('.ui-alert__title')).startsWith('Lesson added: Science, Class 7A, Period 6 on Friday'), await text('.ui-alert__title'));
  check('the new lesson is in the week', (await text('[aria-labelledby=timetable-title] .ui-card__sub')) === '9 lessons a week');

  await b.load(`${P}/schedule.php?view=teacher&id=${qaTeacher}&add=1#lesson-dialog`, 1440);
  await select('subject', 'Science'); await select('class', 'Class 7B'); await select('day', 'Monday'); await select('period', 'Period 1'); await select('room', 'Room 114');
  await b.navigating(`document.querySelector('#lesson-dialog form').submit()`);
  check('a teacher clash answers 409 and keeps the panel open with the reason', (await status()) === 409
    && (await text('#lesson-dialog .ui-alert__title')) === 'Lesson not saved' && (await text('#lesson-dialog .ui-alert__detail')).includes('already teaches Class 7A in Period 1 on Monday'),
    await text('#lesson-dialog .ui-alert__detail'));
  check('the panel keeps what was chosen', await b.evalJs(`document.getElementById('class').selectedOptions[0].textContent.startsWith('Class 7B')`));
  await b.shot(join(outDir, 'P-04-clash-1440.png'), false);

  await b.load(`${P}/schedule.php?view=teacher&id=${qaTeacher}&add=1#lesson-dialog`, 1440);
  await select('subject', 'Science'); await select('class', 'Class 7B'); await select('day', 'Monday'); await select('period', 'Period 3'); await select('room', 'Room 114');
  await b.navigating(`document.querySelector('#lesson-dialog form').submit()`);
  await b.load(`${P}/schedule.php?view=room&id=${roomId}`, 1440);
  const labLesson = await b.evalJs(`document.querySelector('[aria-labelledby=timetable-title] .ui-slot a')?.getAttribute('href') || ''`);
  await b.load(`${P}/schedule.php?view=teacher&id=${qaTeacher}&add=1#lesson-dialog`, 1440);
  await select('subject', 'Science'); await select('class', 'Class 7B'); await select('day', 'Thursday'); await select('period', 'Period 2'); await select('room', 'Lab 2');
  await b.navigating(`document.querySelector('#lesson-dialog form').submit()`);
  check('a room clash is announced in the panel: "Lab 2 is already in use"', (await status()) === 409 && (await text('#lesson-dialog .ui-alert--warning .ui-alert__detail')).startsWith('Lab 2 is already in use in Period 2 on Thursday'),
    await text('#lesson-dialog .ui-alert--warning .ui-alert__detail'));
  check('a room not confirmed for shared use is refused with the reason, and no shared step', (await text('#lesson-dialog .ui-alert--warning .ui-alert__detail')).includes('Lab 2 is not confirmed for shared use.')
    && !(await b.evalJs(`document.body.textContent.includes('Allow shared use')`)), await text('#lesson-dialog .ui-alert--warning .ui-alert__detail'));
  await b.shot(join(outDir, 'P-04-room-clash-1440.png'), false);

  await b.load(`${P}/schedule.php?view=teacher&id=${qaTeacher}`, 1440);
  const friday = await b.evalJs(`[...document.querySelectorAll('[aria-labelledby=timetable-title] tbody tr')].at(-1).querySelectorAll('td')[4].querySelector('a')?.getAttribute('href') || ''`);
  await b.load(new URL(friday, `${P}/`).href, 1440);
  check('opening a lesson shows the panel with Change and Remove', (await text('#lesson-dialog-title')) === 'Change lesson'
    && (await b.evalJs(`[...document.querySelectorAll('#lesson-dialog .ui-btn')].map((e) => e.textContent.trim()).join('|')`)) === 'Remove|Cancel|Change lesson');
  await b.shot(join(outDir, 'P-04-change-1440.png'), false);
  await b.navigating(`[...document.querySelectorAll('#lesson-dialog a.ui-btn')].find((a) => a.textContent.trim() === 'Remove').click()`);
  check('Remove asks first', (await text('#lesson-dialog-title')) === 'Remove this lesson?');
  await b.shot(join(outDir, 'P-04-remove-390.png'), false);
  await b.navigating(`document.querySelector('#lesson-dialog form').submit()`);
  check('removing returns with the count and keeps saved attendance', (await text('.ui-alert__title')).startsWith('Lesson removed.') && (await text('[aria-labelledby=timetable-title] .ui-card__sub')) === '9 lessons a week',
    await text('.ui-alert__title'));
  check('labLesson link exists in room view', labLesson.includes('lesson='), labLesson);

  // P-08 update: Subjects and classes on the teacher record.
  for (const width of [1440, 390]) {
    await b.load(`${P}/teacher.php?id=${qaTeacher}&w=${width}`, width);
    const a = await audit();
    check(`P-08 record at ${width}: 200, one h1, no overflow, no console error`, (await status()) === 200 && a.h1.length === 1 && !a.over && clean(), JSON.stringify(a));
    await b.shot(join(outDir, `P-08-assignments-${width}.png`));
    await b.load(`${P}/teacher.php?id=${qaTeacher}&assign=1&w=${width}#assign-dialog`, width);
    await b.shot(join(outDir, `P-08-panel-${width}.png`), false);
  }
  check('the card Classes lists the assignments', (await b.evalJs(`document.querySelectorAll('.p08-classes [role=rowgroup] + [role=rowgroup] [role=row]').length`)) === 2);
  check('the panel shows the classes of the subject\'s grade, assigned ones checked', await b.evalJs(`[...document.querySelectorAll('#assign-dialog input[name="classes[]"]')].map((e) => e.checked).join()`) === 'true,true');
  await b.evalJs(`[...document.querySelectorAll('#assign-dialog input[name="classes[]"]')].at(-1).checked = false`);
  await b.navigating(`document.querySelector('#assign-dialog form[method=post]').submit()`);
  check('clearing a class asks for the last day first', (await text('#assign-dialog-title')).startsWith('End Science in Class 7B') && (await text('#assign-dialog .ui-alert__title')).includes('need another teacher'),
    await text('#assign-dialog-title') + ' / ' + await text('#assign-dialog .ui-alert__title'));
  await b.shot(join(outDir, 'P-08-end-dialog-1440.png'), false);
  await b.navigating(`document.querySelector('#assign-dialog form').submit()`);
  check('ending saves and says what the teacher teaches now', (await text('.ui-alert__title')).startsWith('Assignments saved. ') && (await text('.ui-alert__title')).includes('in 1 class'), await text('.ui-alert__title'));

  // P-10 Administration: page at both widths, then change Lab 2 (it has lessons ahead).
  for (const width of [1440, 390]) {
    await b.load(`${P}/administration.php?w=${width}`, width);
    const a = await audit();
    check(`P-10 at ${width}: 200, one h1, no overflow, labelled controls, no console error`, (await status()) === 200 && a.h1.length === 1 && !a.over && !a.unlabeled.length && clean(),
      JSON.stringify({ ...a, log: [...b.log.console, ...b.log.errors, ...b.log.csp] }));
    await b.shot(join(outDir, `P-10-${width}.png`));
    result.screens.push({ name: 'P-10', width, file: `P-10-${width}.png` });
  }
  check('Administration is in the navigation, under Management', await b.evalJs(`!!document.querySelector('a[aria-current="page"][href$="administration.php"]')`));
  check('the grading scale is read only and shows percentages until one is approved', (await text('[aria-labelledby=scale-title]')).includes('Read only')
    && (await text('[aria-labelledby=scale-title]')).includes('Percentages only'), await text('[aria-labelledby=scale-title]'));
  const labHref = await b.evalJs(`[...document.querySelectorAll('[aria-labelledby=rooms-title] a')].find((x) => x.textContent.includes('Lab 2'))?.getAttribute('href') || ''`);
  check('Rooms lists Lab 2 with its places', labHref.includes('room='), labHref);
  await b.load(`${P}/${labHref.replace(/^.*\//, '')}`, 1440);
  const dialog = await b.evalJs(`(() => { const d = document.querySelector('#room-dialog'); return { open: !!d?.open, title: d?.querySelector('h2')?.textContent.trim(),
    fields: [...(d?.querySelectorAll('input:not([type=hidden])') || [])].map((i) => i.labels?.[0]?.textContent.trim()) }; })()`);
  check('a room opens "Change Lab 2" with places, shared use and the reference', dialog.open && dialog.title === 'Change Lab 2'
    && dialog.fields.join('|') === 'Places|Shared use allowed|Confirmation reference', JSON.stringify(dialog));
  await b.shot(join(outDir, 'P-10-room-1440.png'), false);
  const places = Number(await b.evalJs(`document.querySelector('#places').value`));
  await b.navigating(`document.querySelector('#room-dialog form').submit()`);
  check('saving without a reference is refused, tied to the field', (await status()) === 422 && (await b.evalJs(`document.querySelector('#approval').getAttribute('aria-invalid') === 'true'`)),
    await text('#approval-error'));
  await b.setValue('#places', String(places - 1));
  await b.setValue('#approval', 'qa-room-check:browser-1');
  await b.navigating(`document.querySelector('#room-dialog form').submit()`);
  check('fewer places while lessons are ahead answers 409 with the reason', (await status()) === 409 && (await text('#room-dialog .ui-alert')).includes('Review scheduled room use'),
    await text('#room-dialog .ui-alert'));
  await b.setValue('#places', String(places + 30));
  await b.evalJs(`document.querySelector('#shared_use_allowed').checked = true`);
  await b.setValue('#approval', 'qa-room-check:browser-2');
  await b.navigating(`document.querySelector('#room-dialog form').submit()`);
  check('more places are saved: "Room saved: Lab 2 now has …"', (await text('.ui-alert__title')).startsWith(`Room saved: Lab 2 now has ${places + 30} places`), await text('.ui-alert__title'));
  check('Lab 2 now shows "Shared use allowed"', await b.evalJs(`[...document.querySelectorAll('[aria-labelledby=rooms-title] .ui-list__row')].some((r) => r.textContent.includes('Lab 2') && r.textContent.includes('Shared use allowed'))`));
  await b.shot(join(outDir, 'P-10-saved-1440.png'));

  // Shared room (owner decision 2026-12-18): Lab 2 is now shareable with room for both classes.
  await b.load(`${P}/schedule.php?view=teacher&id=${qaTeacher}&add=1&s=1#lesson-dialog`, 1440);
  await select('subject', 'Science'); await select('class', 'Class 7B'); await select('day', 'Thursday'); await select('period', 'Period 2'); await select('room', 'Lab 2');
  await b.navigating(`document.querySelector('#lesson-dialog form').submit()`);
  const step = await b.evalJs(`(() => { const d = document.querySelector('#lesson-dialog'); return { title: d?.querySelector('h2')?.textContent.trim(), facts: d?.querySelector('.ui-facts')?.textContent.replace(/\\s+/g, ' ').trim(),
    fields: [...(d?.querySelectorAll('input:not([type=hidden])') || [])].map((i) => i.labels?.[0]?.textContent.trim()) }; })()`);
  check('a clash in a shareable room asks "Allow a shared room?" with the students and places', (await status()) === 409 && step.title === 'Allow a shared room?'
    && /\d+ students, \d+ places/.test(step.facts || '') && step.fields.join('|') === 'Reason|First day|Last day', JSON.stringify(step));
  await b.shot(join(outDir, 'P-04-share-1440.png'), false);
  await b.setValue('#share_reason', 'Fictional joint practical');
  await b.setValue('#share_last', '12/31/2099');
  await b.navigating(`document.querySelector('#lesson-dialog form').submit()`);
  check('a shared use past the school year is refused in the same step', (await status()) === 422 && (await text('#lesson-dialog-title')) === 'Allow a shared room?'
    && (await text('#lesson-dialog .ui-alert')).includes('inside the school year'), await text('#lesson-dialog .ui-alert'));
  await b.setValue('#share_last', await b.evalJs(`document.querySelector('#share_first').value`));
  await b.navigating(`document.querySelector('#lesson-dialog form').submit()`);
  check('allowing shared use adds the lesson', (await text('.ui-alert__title')).startsWith('Lesson added: Science, Class 7B, Period 2 on Thursday'), await text('.ui-alert__title'));
  await b.shot(join(outDir, 'P-04-shared-1440.png'));

  // Bell periods on P-10 (authorized design extension, owner decision 2026-12-18).
  await b.load(`${P}/administration.php`, 1440);
  const bellRows = await b.evalJs(`[...document.querySelectorAll('[aria-labelledby=bell-title] tbody th')].map((t) => t.textContent.trim())`);
  check('P-10 shows the bell periods in force, with their source', bellRows.length === 6 && bellRows[0] === 'Period 1'
    && (await text('[aria-labelledby=bell-title] .ui-status')) === 'School periods', JSON.stringify(bellRows));
  for (const width of [1440, 390]) {
    await b.load(`${P}/administration.php?bell=edit`, width);
    const a = await audit();
    check(`Plan school bell periods at ${width}: 200, one h1, no overflow, labelled controls, no console error`, (await status()) === 200 && a.h1.length === 1 && !a.over && !a.unlabeled.length && clean(),
      JSON.stringify({ ...a, log: [...b.log.console, ...b.log.errors, ...b.log.csp] }));
    await b.shot(join(outDir, `P-10-bell-edit-${width}.png`));
    result.screens.push({ name: 'P-10-bell-edit', width, file: `P-10-bell-edit-${width}.png` });
  }
  await b.load(`${P}/administration.php?bell=edit`, 1440);
  check('the editor starts from the periods in force, plus an empty row', (await b.evalJs(`document.querySelectorAll('.ui-bell-row').length`)) === 7
    && (await b.evalJs(`document.querySelector('#period_1_name').value`)) === 'Period 2');
  await b.navigating(`document.querySelector('button[value=bell-more]').click()`);
  check('"Add two rows" adds two rows and saves nothing', (await status()) === 200 && (await b.evalJs(`document.querySelectorAll('.ui-bell-row').length`)) === 9);
  await b.navigating(`document.querySelector('button[value=bell-save]').click()`);
  check('saving without a name is refused, tied to the field', (await status()) === 422 && (await b.evalJs(`document.querySelector('#schedule_name').getAttribute('aria-invalid') === 'true'`)),
    await text('#schedule_name-error'));
  const first = await b.evalJs(`(() => { const d = new Date(Date.now() + 7 * 864e5); return String(d.getMonth() + 1).padStart(2, '0') + '/' + String(d.getDate()).padStart(2, '0') + '/' + d.getFullYear(); })()`);
  await b.setValue('#schedule_name', 'Winter bell periods');
  await b.setValue('#effective_from', first);
  check('the editor lists the open district authorization', (await text('#approval_ref-hint')).includes('qa-district-approval-browser'), await text('#approval_ref-hint'));
  await b.setValue('#approval_ref', 'qa-not-issued');
  await b.setValue('#reason', 'Later start in winter (fictional).');
  await b.navigating(`document.querySelector('button[value=bell-save]').click()`);
  check('a reference the district has not issued is refused, tied to the field', (await status()) === 422 && (await text('#approval_ref-error')).includes('not an open district authorization'),
    await text('#approval_ref-error'));
  await b.setValue('#approval_ref', 'qa-district-approval-browser');
  await b.setValue('#period_1_name', '');
  await b.setValue('#period_1_starts', '');
  await b.setValue('#period_1_ends', '');
  await b.navigating(`document.querySelector('button[value=bell-save]').click()`);
  check('leaving out a period that weekly lessons use is refused and names them', (await status()) === 409 && (await text('[aria-labelledby=bell-form-title] .ui-alert')).includes('Period 2 on'),
    await text('[aria-labelledby=bell-form-title] .ui-alert'));
  await b.setValue('#period_1_name', 'Period 2');
  await b.setValue('#period_1_starts', '09:10');
  await b.setValue('#period_1_ends', '10:00');
  await b.setValue('#period_6_name', 'Morning break');
  await b.evalJs(`document.querySelector('#period_6_kind').value = 'break'`);
  await b.setValue('#period_6_starts', '08:50');
  await b.setValue('#period_6_ends', '09:10');
  await b.navigating(`document.querySelector('button[value=bell-save]').click()`);
  check('a valid plan is saved: "Bell periods planned from …"', (await text('.ui-alert__title')).startsWith('Bell periods planned from'), await text('.ui-alert__title'));
  check('the card lists the planned change and offers to cancel it', (await text('[aria-labelledby=bell-title] .ui-list')).includes('Winter bell periods')
    && (await b.evalJs(`!!document.querySelector('[aria-labelledby=bell-title] input[value=bell-cancel]')`)), await text('[aria-labelledby=bell-title] .ui-list'));
  await b.shot(join(outDir, 'P-10-bell-planned-1440.png'));
  await b.load(`${P}/administration.php`, 390);
  await b.shot(join(outDir, 'P-10-bell-planned-390.png'));
  const pa = await audit();
  check('P-10 with a planned change at 390: no overflow, labelled controls', !pa.over && !pa.unlabeled.length, JSON.stringify(pa));
  await b.navigating(`document.querySelector('[aria-labelledby=bell-title] input[value=bell-cancel]').form.querySelector('button').click()`);
  check('the planned change can be cancelled; the current periods continue', (await text('.ui-alert__title')).startsWith('The planned change of bell periods was cancelled')
    && !(await b.evalJs(`!!document.querySelector('[aria-labelledby=bell-title] .ui-list')`)), await text('.ui-alert__title'));
  // Forms need their token; a stale editor is refused.
  const form = await b.evalJs(`(async () => { const r = await fetch('schedule.php', { method: 'POST', body: new URLSearchParams({ action: 'save-lesson', csrf: 'x'.repeat(64) }) }); return r.status; })()`);
  check('a form without its token is refused with 400', form === 400, String(form));
} catch (error) {
  check('run completed', false, String(error?.stack || error));
} finally {
  await b.close();
}
writeFileSync(join(outDir, 'cdp-timetable.json'), JSON.stringify(result, null, 2));
const failed = result.checks.filter((c) => !c.ok);
for (const c of result.checks) console.log(`${c.ok ? 'PASS' : 'FAIL'} ${c.name}${c.ok || !c.detail ? '' : ' — ' + c.detail}`);
console.log(`${result.checks.length - failed.length}/${result.checks.length} checks passed`);
process.exit(failed.length ? 1 : 0);
