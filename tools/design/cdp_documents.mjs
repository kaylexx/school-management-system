// V2-12 browser checks of T-11 and P-12 on a local server of this checkout, with the preview data of
// tools/documents_preview_dev.php. Signs in as the QA teacher and, in a second browser, the QA principal
// (passwords are read from an ignored file and never printed). Captures each screen at 1440 and 390 and runs
// the workflows: add (field errors, wrong file type, send), returned document, change (new version), take
// back, the file through PHP only, guessed addresses, review, Already decided, return, release with the
// number of people, withdraw, replace the file, a new version, district documents read only.
//   node tools/design/cdp_documents.mjs <base> <outDir>
import { readFileSync, writeFileSync, mkdirSync, mkdtempSync } from 'node:fs';
import { join } from 'node:path';
import { tmpdir } from 'node:os';
import { openBrowser } from './cdp_lib.mjs';

const [baseArg = 'http://localhost:8091', outDir = '.'] = process.argv.slice(2);
const BASE = baseArg.replace(/\/$/, '');
const QA = JSON.parse(readFileSync('C:/XAMPP/htdocs/pgcps/storage/dev/qa-accounts.json', 'utf8'));
readFileSync(new URL('../../storage/dev/documents-preview.json', import.meta.url));
const T = `${BASE}/portal/v2/teacher`;
const P = `${BASE}/portal/v2/principal`;
mkdirSync(outDir, { recursive: true });
const result = { base: BASE, checks: [], screens: [] };
const check = (name, ok, detail = '') => result.checks.push({ name, ok: !!ok, ...(detail ? { detail } : {}) });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

// Fictional files for uploads.
const files = mkdtempSync(join(tmpdir(), 'bs2-doc-files-'));
const pdf = (line) => {
  const stream = `BT /F1 18 Tf 72 720 Td (${line}) Tj ET`;
  const objs = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
    `<< /Length ${stream.length} >>\nstream\n${stream}\nendstream`, '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'];
  let out = '%PDF-1.4\n';
  const offs = objs.map((o, i) => { const at = out.length; out += `${i + 1} 0 obj\n${o}\nendobj\n`; return at; });
  const x = out.length;
  out += `xref\n0 ${objs.length + 1}\n0000000000 65535 f \n` + offs.map((o) => `${String(o).padStart(10, '0')} 00000 n \n`).join('');
  return out + `trailer\n<< /Size ${objs.length + 1} /Root 1 0 R >>\nstartxref\n${x}\n%%EOF\n`;
};
const GOOD = join(files, 'magnets-worksheet.pdf');
const FAKE = join(files, 'not-really.pdf');
const NEWER = join(files, 'student-handbook-2.pdf');
writeFileSync(GOOD, pdf('Magnets worksheet (fictional)'));
writeFileSync(FAKE, 'Plain text pretending to be a PDF.\n');
writeFileSync(NEWER, pdf('Student handbook, version 2 (fictional)'));

const tools = (b) => ({
  text: (sel) => b.evalJs(`(document.querySelector(${JSON.stringify(sel)})?.innerText || '').trim().replace(/\\s+/g, ' ')`),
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
  choose: async (selector, path) => {
    const { result: node } = await b.send('Runtime.evaluate', { expression: `document.querySelector(${JSON.stringify(selector)})` });
    await b.send('DOM.setFileInputFiles', { objectId: node.objectId, files: [path] });
    await b.evalJs(`document.querySelector(${JSON.stringify(selector)}).dispatchEvent(new Event('change', { bubbles: true }))`);
  },
  press: (form, op) => b.navigating(`(() => { const f = document.querySelector(${JSON.stringify(form)}); f.requestSubmit(${op ? `f.querySelector('button[value=${op}]')` : ''}); })()`),
  head: (url) => b.evalJs(`fetch(${JSON.stringify(url)}).then(async (r) => ({ status: r.status, type: r.headers.get('content-type'), disposition: r.headers.get('content-disposition'),
    nosniff: r.headers.get('x-content-type-options'), cache: r.headers.get('cache-control'), start: (await r.text()).slice(0, 5) }))`),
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
const rows = (b) => b.evalJs(`Object.fromEntries([...document.querySelectorAll('tbody tr')].map((tr) => [tr.querySelector('strong').textContent.trim(),
  (tr.querySelector('a[href*="id="]')?.href || '').split('id=')[1]]))`);

const tb = await openBrowser({ port: 9381, limitMs: 540000 });
let pb = null;
try {
  const t = tools(tb);
  await t.signIn(QA.teacher.email, QA.teacher.password);
  await tb.load(`${T}/documents.php`, 1440);
  const mine = await rows(tb);
  check('T-11 lists the 4 documents the teacher prepared', Object.keys(mine).length === 4 && (await t.text('.ui-filters__count')) === '4 documents. 1 was returned to you', JSON.stringify(mine));
  const chips = await tb.evalJs(`[...document.querySelectorAll('tbody .ui-status')].map((s) => s.textContent.trim())`);
  check('T-11 statuses: Waiting for review, Returned, Draft, Released', ['Waiting for review', 'Returned', 'Draft', 'Released'].every((c) => chips.includes(c)), chips.join(', '));
  check('the draft without a choice says Not chosen yet', (await tb.evalJs(`[...document.querySelectorAll('tbody tr')].find((tr) => tr.textContent.includes('Reading list'))?.textContent.includes('Not chosen yet')`)));
  check('the Documents menu entry is current, under My classes', (await t.text('[aria-current=page]')).includes('Documents'));
  await screens(tb, t, T, [['T-11', 'documents.php'], ['T-11-add', 'documents.php?new=1'], ['T-11-returned', `document.php?id=${mine['Science project: instructions']}`],
    ['T-11-review', `document.php?id=${mine['Lab safety rules']}`]]);
  await tb.load(`${T}/documents.php?status=returned`, 1440);
  check('T-11 status filter: returned only', (await tb.evalJs(`document.querySelectorAll('tbody tr').length`)) === 1);
  await tb.load(`${T}/documents.php?q=zzz`, 1440);
  check('T-11 search without a match shows No document matches', (await t.text('.ui-state__title')) === 'No document matches');

  // Add: errors, wrong type, then send.
  await tb.load(`${T}/documents.php?new=1`, 1440);
  check('Who can see it is a radio group with nothing chosen', (await tb.evalJs(`document.querySelectorAll('fieldset input[name=visibility]').length === 3 && !document.querySelector('input[name=visibility]:checked')`)));
  await t.press('#doc-dialog form', 'send');
  check('sending an empty panel: 422 and an error summary naming the fields', (await t.status()) === 422 && (await t.text('#doc-dialog .ui-alert__title')).startsWith('Check ')
    && (await t.text('#doc-dialog .ui-alert')).includes('File') && (await t.text('#doc-dialog .ui-alert')).includes('Who can see it'), await t.text('#doc-dialog .ui-alert'));
  await tb.setValue('#title', 'Magnets: worksheet');
  await tb.evalJs(`document.querySelector('#doc_type').value='learning'; document.querySelector('#doc_class').selectedIndex=1; document.querySelector('#doc_class').dispatchEvent(new Event('change'))`);
  await tb.evalJs(`document.querySelector('#visibility-both').checked = true`);
  await t.choose('#file', FAKE);
  check('the chosen file name is announced beside the field', (await t.text('[data-doc-file-name]')).startsWith('not-really.pdf'));
  await t.press('#doc-dialog form', 'send');
  check('a text file with a .pdf ending is refused: This type of file is not allowed', (await t.status()) === 422 && (await t.text('#doc-dialog .ui-alert__title')) === 'This type of file is not allowed'
    && (await tb.evalJs(`document.querySelector('#title').value`)) === 'Magnets: worksheet');
  await t.choose('#file', GOOD);
  await t.press('#doc-dialog form', 'send');
  check('Add document and Send for review: the document page says who reviews it', (await tb.evalJs('location.pathname')).endsWith('/teacher/document.php')
    && (await t.text('.ui-alert__title')).startsWith('Sent to ') && (await t.text('.ui-record__top .ui-status')) === 'Waiting for review', await t.text('.ui-alert'));
  const magnets = (await tb.evalJs('location.search')).split('id=')[1];

  // Returned: change makes version 2, then send.
  const project = mine['Science project: instructions'];
  await tb.load(`${T}/document.php?id=${project}`, 1440);
  check('returned document: the reason, Change and Send for review', (await t.text('.ui-alert__title')).endsWith('returned this document') && (await t.text('.ui-alert')).includes('help with the project at home')
    && (await tb.evalJs(`[...document.querySelectorAll('.ui-record__actions a, .ui-record__actions button')].map((e) => e.textContent.trim()).join('|')`)) === 'Change|Send for review');
  await tb.load(`${T}/document.php?id=${project}&change=1`, 1440);
  await tb.evalJs(`document.querySelector('#visibility-both').checked = true`);
  await t.press('#doc-dialog form', 'send');
  check('changing a returned document and sending it makes version 2', (await t.text('.ui-alert__title')).startsWith('Sent to ') && (await t.text('[aria-labelledby=history-title]')).includes('Version 2 made by')
    && (await t.text('[aria-labelledby=file-card-title]')).includes('Version 2'));

  // Take back.
  const lab = mine['Lab safety rules'];
  await tb.load(`${T}/document.php?id=${lab}&ask=take_back`, 1440);
  await t.capture('T-11-take-back-1440.png', 1440);
  await t.press('#take-back-dialog form');
  check('Take back: a draft again', (await t.text('.ui-alert__title')) === 'Taken back' && (await t.text('.ui-record__top .ui-status')) === 'Draft');
  await t.press('.ui-record__actions form');
  check('Send for review again from the document page', (await t.text('.ui-record__top .ui-status')) === 'Waiting for review');

  // The file only through PHP, and guessed addresses.
  const file = await t.head(`${T}/document.php?id=${lab}&file=1`);
  check('the file is sent through PHP: PDF, attachment, nosniff, no-store', file.status === 200 && file.type === 'application/pdf' && file.disposition.startsWith('attachment;')
    && file.nosniff === 'nosniff' && file.cache.includes('no-store') && file.start === '%PDF-', JSON.stringify(file));
  const storage = await t.head(`${BASE}/storage/documents/`);
  check('the storage folder is not listed by the web server', storage.status !== 200 || !storage.start.includes('<'), JSON.stringify(storage));
  await tb.load(`${T}/document.php?id=999999`, 1440);
  check('a guessed document address: 404 You cannot open this document', (await t.status()) === 404 && (await t.text('.ui-state__title')) === 'You cannot open this document');
  check('a guessed file address: 404 as well', (await t.head(`${T}/document.php?id=999999&file=1`)).status === 404);

  // Principal.
  pb = await openBrowser({ port: 9382, limitMs: 540000 });
  const p = tools(pb);
  await p.signIn(QA.principal.email, QA.principal.password);
  await pb.load(`${P}/documents.php`, 1440);
  const review = await rows(pb);
  check('P-12 To review lists the sent documents, not the drafts', ['Lab safety rules', 'Geometry: practice set', 'Magnets: worksheet', 'Science project: instructions'].every((k) => review[k])
    && !review['Reading list, spring'] && (await p.text('.ui-tabs [aria-current=page]')) === `To review (${Object.keys(review).length})`, JSON.stringify(Object.keys(review)));
  await tb.load(`${T}/document.php?id=${review['Geometry: practice set']}`, 1440);
  check('a teacher cannot open another teacher\'s document', (await t.status()) === 404);
  await pb.load(`${P}/documents.php?tab=school`, 1440);
  const school = await rows(pb);
  await pb.load(`${P}/documents.php?tab=district`, 1440);
  const district = await rows(pb);
  check('From the district lists the district calendar', !!district['District calendar 2026-27'], JSON.stringify(Object.keys(district)));
  await screens(pb, p, P, [['P-12-review', 'documents.php'], ['P-12-school', 'documents.php?tab=school'], ['P-12-district', 'documents.php?tab=district'],
    ['P-12-add', 'documents.php?new=1'], ['P-12-document', `document.php?id=${lab}`], ['P-12-release', `document.php?id=${lab}&ask=release`]]);

  await pb.load(`${P}/document.php?id=${lab}`, 1440);
  const reach = await p.text('[aria-labelledby=reach-title]');
  check('Who will see it: 8 students of Class 8C, 4 parents, 4 without an approved link', reach.includes('Students of Class 8C 8') && reach.includes('Parents with an approved link 4')
    && reach.includes('4 students have no approved family link'), reach);
  await pb.load(`${P}/document.php?id=${lab}&ask=release`, 1440);
  check('the release dialog starts at its title and names the people', (await p.text('#release-dialog .ui-facts')).includes('8 students and 4 parents'));
  await p.press('#release-dialog form');
  check('Release: "Lab safety rules is released. 8 students and 4 parents can open it now."', (await p.text('.ui-alert__title')) === 'Lab safety rules is released. 8 students and 4 parents can open it now.'
    && (await p.text('.ui-record__top .ui-status')) === 'Released', await p.text('.ui-alert'));
  await tb.load(`${T}/document.php?id=${lab}`, 1440);
  check('released: read only for the teacher', (await t.text('.ui-record__top .ui-status')) === 'Released' && !(await tb.evalJs(`!!document.querySelector('.ui-record__actions a, .ui-record__actions button')`)));

  // Two decisions at once: return through a second request, then the stale release.
  const geometry = review['Geometry: practice set'];
  await pb.load(`${P}/document.php?id=${geometry}&ask=release`, 1440);
  const other = await pb.evalJs(`(() => { const d = new FormData(document.querySelector('#release-dialog form')); d.set('op', 'return'); d.set('reason', 'Please add the answers page (fictional).');
    return fetch(location.href, { method: 'POST', body: d, redirect: 'manual' }).then((r) => r.status || 303); })()`);
  await p.press('#release-dialog form');
  check('two people at once: the second decision gets Already decided and the current status', (await p.status()) === 409 && (await p.text('.ui-alert__title')) === 'Already decided'
    && (await p.text('.ui-alert')).includes('was returned at'), JSON.stringify({ other, a: await p.text('.ui-alert') }));
  await pb.load(`${P}/document.php?id=${geometry}`, 1440);
  check('the returned teacher document is no longer the principal\'s to open', (await p.status()) === 404);

  // Return needs a reason.
  await pb.load(`${P}/document.php?id=${magnets}&ask=return`, 1440);
  await p.press('#return-dialog form');
  check('returning without a reason: 422 with a field error', (await p.status()) === 422 && (await p.text('#reason-error')) !== '');
  await pb.setValue('#reason', 'Please name the class in the title (fictional).');
  await p.press('#return-dialog form');
  check('return with a reason goes back to Documents with a notice', (await pb.evalJs('location.pathname')).endsWith('/documents.php') && (await p.text('.ui-alert__title')).startsWith('Returned to '));

  // Withdraw, replace the file, new version.
  const trip = school['Trip form, science museum'];
  await pb.load(`${P}/document.php?id=${trip}&ask=withdraw`, 1440);
  await p.capture('P-12-withdraw-1440.png', 1440);
  check('the withdraw dialog says who loses access', (await p.text('#withdraw-dialog .ui-alert__title')).endsWith('lose access at once'));
  await pb.setValue('#reason', 'The trip moved to spring (fictional).');
  await p.press('#withdraw-dialog form');
  check('Withdraw: access stops, the record stays', (await p.text('.ui-record__top .ui-status')) === 'Withdrawn' && (await p.text('[aria-labelledby=history-title]')).includes('Withdrawn by'));
  const handbook = school['Student handbook'];
  await pb.load(`${P}/document.php?id=${handbook}&ask=replace`, 1440);
  await p.choose('#file', NEWER);
  await p.press('#replace-dialog form');
  check('Replace the file: version 2 is the one people open', (await p.text('.ui-alert__title')).startsWith('File replaced') && (await p.text('[aria-labelledby=file-card-title]')).includes('student-handbook-2.pdf'));
  const parking = school['Parking during building work'];
  await pb.load(`${P}/document.php?id=${parking}&ask=new_version`, 1440);
  await p.press('#new-version-dialog form');
  check('a withdrawn document comes back only as a new version: a draft with the panel open', (await p.text('.ui-record__top .ui-status')) === 'Draft' && (await pb.evalJs(`!!document.getElementById('doc-dialog')`)));

  // Principal adds a document for the families of one student.
  await pb.load(`${P}/documents.php?new=1`, 1440);
  await pb.setValue('#title', 'Meeting invitation');
  await pb.evalJs(`document.querySelector('#doc_type').value='letter'; const a = document.querySelector('#audience'); a.value='families'; a.dispatchEvent(new Event('change'));`);
  check('Families of chosen students: only parents is chosen and fixed', (await pb.evalJs(`document.querySelector('#visibility-parents').checked && document.querySelector('#visibility-both').disabled`))
    && (await pb.evalJs(`document.querySelector('[data-doc-for="classes"]').hidden`)));
  await pb.evalJs(`(() => { const d = document.querySelector('.ui-doc-pick'); d.open = true; d.querySelector('input[type=checkbox]').checked = true; })()`);
  await p.choose('#file', GOOD);
  await p.press('#doc-dialog form', 'release');
  check('Release from the panel opens the one confirmation with the number of parents', (await pb.evalJs(`!!document.getElementById('release-dialog')`))
    && /\d+ parents?$/.test(await p.text('#release-dialog .ui-facts div:nth-child(2) dd')), await p.text('#release-dialog .ui-facts'));

  // District document read only; a teacher on a principal page.
  await pb.load(`${P}/document.php?id=${district['District calendar 2026-27']}`, 1440);
  check('a district document is read only for the principal', (await p.text('.ui-alert__title')) === 'From the district' && !(await pb.evalJs(`!!document.querySelector('.ui-record__actions a')`)));
  try {
    await tb.send('Page.navigate', { url: `${P}/documents.php` });
    await sleep(2500);
    check('a teacher cannot open P-12', !((await t.text('h1')) === 'Documents' && (await tb.evalJs('location.pathname')).endsWith('/principal/documents.php')));
  } catch (e) {
    check('a teacher cannot open P-12', false, String(e));
  }
} catch (error) {
  check('script completed', false, String(error?.stack || error));
} finally {
  await tb.close();
  if (pb) await pb.close();
}
const failed = result.checks.filter((c) => !c.ok);
writeFileSync(join(outDir, 'documents-checks.json'), JSON.stringify(result, null, 2));
for (const c of result.checks) console.log(`${c.ok ? 'PASS' : 'FAIL'} ${c.name}${c.ok ? '' : ' :: ' + (c.detail || '')}`);
console.log(`${result.checks.length - failed.length}/${result.checks.length} passed`);
process.exit(failed.length ? 1 : 0);
