// Browser checks of the V2-15 screens: T-08 Messages, T-03 Auto-absence, the T-02 Tell families card, P-05
// Communications with its review, detail and reviewer dialogs, the P-05 conversation pages and the P-07 Family card.
// Runs only inside "php tools/communications_preview_dev.php check", which loads the fictional preview, runs this
// under the shared fixture lock and removes it afterwards. Signs in as the QA teacher and the QA principal
// (passwords read from an ignored file and never printed). Screens at 1440 and 390 go to <outDir>.
//   node tools/design/cdp_communications.mjs <base> <outDir>
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { join } from 'node:path';
import { openBrowser } from './cdp_lib.mjs';

const [baseArg = 'http://localhost:8091', outDir = '.'] = process.argv.slice(2);
const BASE = baseArg.replace(/\/$/, '');
const ROOT = new URL('../../', import.meta.url);
const QA = JSON.parse(readFileSync('C:/XAMPP/htdocs/pgcps/storage/dev/qa-accounts.json', 'utf8'));
const STATE = JSON.parse(readFileSync(new URL('storage/dev/communications-preview.json', ROOT), 'utf8'));
mkdirSync(outDir, { recursive: true });
const result = { base: BASE, checks: [], screens: [] };
const check = (name, ok, detail = '') => result.checks.push({ name, ok: !!ok, ...(detail ? { detail } : {}) });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
// Read-only counts from the dev database (the preview's own rows), through PHP so the app's configuration is used.
const sql = (query, params = []) => JSON.parse(execFileSync('C:/xampp/php/php.exe', ['-r',
  'require "portal/lib/db.php"; $s=db()->prepare($argv[1]); $s->execute(json_decode($argv[2], true)); echo json_encode($s->fetchAll(PDO::FETCH_ASSOC));',
  query, JSON.stringify(params)], { cwd: new URL('.', ROOT).pathname.replace(/^\/([A-Za-z]:)/, '$1'), encoding: 'utf8' }));

const [c1, c2, , , c5] = STATE.conversations;
const [done, now] = STATE.sessions;
const a9 = STATE.fixture.classes['9A'];
const b9 = STATE.fixture.classes['9B'];
const T = `${BASE}/portal/v2/teacher`;
const P = `${BASE}/portal/v2/principal`;

const b = await openBrowser({ port: 9393, limitMs: 420000 });
const text = (sel) => b.evalJs(`(document.querySelector(${JSON.stringify(sel)})?.innerText || '').trim().replace(/\\s+/g, ' ')`);
const status = () => b.evalJs(`performance.getEntriesByType('navigation')[0]?.responseStatus ?? 0`);
const submit = (form) => b.navigating(`document.querySelector(${JSON.stringify(form)}).submit()`);
const navCount = (label) => b.evalJs(`(() => { const a = [...document.querySelectorAll('.bs2-nav__item')].find((x) => x.querySelector('.bs2-nav__text')?.dataset.label === ${JSON.stringify(label)}); return a?.querySelector('.bs2-nav__count')?.textContent.trim() || '0'; })()`);
const audit = () => b.evalJs(`(() => ({ over: document.documentElement.scrollWidth > window.innerWidth + 1,
  unlabeled: [...document.querySelectorAll('input:not([type=hidden]), select, textarea')].filter((e) => !e.labels?.length && !e.getAttribute('aria-label') && !e.closest('[hidden]')).map((e) => e.name || e.id),
  h1: document.querySelectorAll('h1').length }))()`);
const clean = (name) => check(`${name}: no console error or CSP violation, nothing outside localhost`,
  !b.log.console.length && !b.log.errors.length && !b.log.csp.length && !b.log.outside.length, [...b.log.console, ...b.log.errors, ...b.log.csp, ...b.log.outside].join(' | '));
const capture = async (file, width) => {
  const h = await b.evalJs('Math.ceil(document.documentElement.scrollHeight)');
  await b.viewport(width, Math.max(900, h));
  await sleep(150);
  await b.shot(join(outDir, file), false);
  await b.viewport(width, 900);
  result.screens.push({ file, width });
};
const screens = async (pages) => {
  for (const [name, url] of pages) {
    for (const width of [1440, 390]) {
      const [path, hash] = url.split('#');
      await b.load(`${path}${path.includes('?') ? '&' : '?'}w=${width}${hash ? '#' + hash : ''}`, width);
      const a = await audit();
      const code = await status();
      await capture(`${name}-${width}.png`, width);
      check(`${name} at ${width}: 200, one h1, no overflow, labelled controls`, code === 200 && a.h1 === 1 && !a.over && !a.unlabeled.length, JSON.stringify({ code, ...a }));
      clean(`${name} at ${width}`);
    }
  }
};
const signIn = async (who) => {
  await b.send('Network.clearBrowserCookies');
  await b.load(`${BASE}/portal/index.php`, 1440);
  await b.setValue('#username', QA[who].email);
  await b.setValue('#password', QA[who].password);
  await b.navigating(`document.querySelector('form[data-account-form] button[type=submit]').click()`);
};

try {
  // ---------------------------------------------------------------- Teacher
  await signIn('teacher');
  await b.load(`${T}/messages.php`, 1440);
  check('T-08 lists the 4 family conversations; New (2) counts replies waiting for an answer', (await b.evalJs(`document.querySelectorAll('.ui-msglist__row').length`)) === 4
    && (await text('.ui-tabs [href$="tab=new"]')) === 'New (2)', await text('.ui-tabs'));
  check('the menu shows 2 conversations with unread messages', (await navCount('Messages')) === '2');
  check('unread rows carry the word New, not colour alone', (await b.evalJs(`[...document.querySelectorAll('.ui-msglist__row.is-unread .ui-msglist__new')].map((e) => e.textContent).join(',')`)) === 'New,New');
  await b.load(`${T}/messages.php`, 1440);
  check('the first conversation shown by default is not marked read (it is not opened on a phone)', (await navCount('Messages')) === '2');
  check('new messages are announced politely in a status region', (await b.evalJs(`document.querySelector('[role=status][aria-live=polite]')?.textContent || ''`)).includes('2 conversations have new messages'));

  await b.load(`${T}/messages.php?c=${c2}`, 1440);
  check('opening a conversation shows the family, the student, the class and the reason', (await text('#conversation-title')) === 'Jo Vale'
    && (await text('#conversation .ui-card__sub')).includes('Class 9A · Correction'), await text('#conversation .ui-card__sub'));
  check('opening it marks it read (menu count 1)', (await navCount('Messages')) === '1');
  check('the reply hint says how it travels: a text for a family who chose texts', (await text('#reply-body-hint')).startsWith('Goes to Jo Vale as a text message.'), await text('#reply-body-hint'));
  await b.evalJs(`document.querySelector('#reply-body').removeAttribute('required')`);
  await submit('.ui-thread__reply');
  check('an empty response is refused (422) with the reason', (await status()) === 422 && (await text('.ui-thread__reply .ui-alert__text')).includes('Write a message'), await text('.ui-thread__reply .ui-alert'));
  await b.setValue('#reply-body', 'Thank you, I will ask for a correction of Thursday. (fictional)');
  await submit('.ui-thread__reply');
  check('Send response: "Response sent", test environment named', (await text('.ui-alert--success')).startsWith('Response sent') && (await text('.ui-alert--success')).includes('Test environment'), await text('.ui-alert--success'));
  const queued = sql("SELECT o.state FROM notify_outbox o WHERE o.event_kind='message' AND o.event_id=(SELECT MAX(item_id) FROM message_item WHERE conversation_id=?)", [c2]);
  check('the response queued one text for Jo Vale (waiting for the simulated worker)', queued.length === 1 && queued[0].state === 'waiting', JSON.stringify(queued));
  await b.load(`${T}/messages.php?tab=responded`, 1440);
  check('the answered conversation moves under Responded', (await b.evalJs(`[...document.querySelectorAll('.ui-msglist__row')].some((r) => r.innerText.includes('Jo Vale'))`)));

  await b.load(`${T}/messages.php?write=1#write-dialog`, 1440);
  const noa = a9.students[4];
  await b.setValue('#write-student', String(noa));
  await b.setValue('#write-topic', 'attendance');
  const drafted = await b.evalJs(`document.querySelector('#write-body').value`);
  check('Write to a family: a reason fills a first draft with the student\u2019s first name', /^About \S+\u2019s attendance: $/.test(drafted), drafted);
  check('the panel names the family and how it travels, with a live length count', (await text('#write-body-hint')).startsWith('Goes to Noa Brook as a text message.') && (await text('#write-body-hint')).includes('of 160 characters'), await text('#write-body-hint'));
  await b.setValue('#write-body', drafted + 'please tell us if Friday is not right. (fictional)');
  await submit('[data-bs2-write]');
  check('Send message: "Message sent to Noa Brook" and the new conversation opens', (await text('.ui-alert--success')).startsWith('Message sent to Noa Brook') && (await text('#conversation-title')) === 'Noa Brook', await text('.ui-alert--success'));
  await b.load(`${T}/messages.php?write=1#write-dialog`, 1440);
  await b.setValue('#write-student', String(noa));
  await b.evalJs(`document.querySelector('#write-body').removeAttribute('required')`);
  await submit('[data-bs2-write]');
  check('a message without a reason and text is refused on its fields (422)', (await status()) === 422 && (await text('#write-topic-error')) === 'Choose a reason.' && (await text('#write-body-error')) === 'Write a message.',
    (await text('#write-topic-error')) + ' | ' + (await text('#write-body-error')));
  check('students without a verified family are not offered, and the panel says how many', (await text('#write-student-hint')).includes('no verified family account'), await text('#write-student-hint'));

  await b.load(`${T}/messages.php?c=${c1}&w=390`, 390);
  const phone = await b.evalJs(`({ list: getComputedStyle(document.querySelector('.ui-messages__list')).display, back: getComputedStyle(document.querySelector('.ui-messages__back')).display, focus: document.activeElement?.id })`);
  check('on a phone an open conversation is its own view: list hidden, Back to messages, focus on its title', phone.list === 'none' && phone.back !== 'none' && phone.focus === 'conversation-title', JSON.stringify(phone));
  await b.load(`${T}/messages.php`, 1440);
  check('From the principal lists the message to teachers of the school', (await text('#notices-title')) === 'From the principal' && (await text('.ui-tell-card .ui-list')).includes('Staff meeting moved'));

  // T-03 Auto-absence.
  await b.load(`${T}/auto-absence.php`, 1440);
  check('T-03: 6 students without a mark, 10 minutes after the start', (await text(`#lesson-${now}-title`)) === '6 students without a mark'
    && (await text(`[aria-labelledby="lesson-${now}-title"] .ui-card__sub`)).includes('Auto-absence is possible since'), await text(`[aria-labelledby="lesson-${now}-title"] .ui-card__sub`));
  check('nothing is written by the suggestion: the lesson has no saved marks', sql('SELECT COUNT(*) n FROM attendance_session_revision WHERE session_id=?', [now])[0].n == 0);
  check('Families: only when the teacher tells them (no automatic message)', (await text('[aria-labelledby="how-title"] .ui-facts')).includes('Only when you tell them'));
  await b.load(`${T}/auto-absence.php?confirm=${now}#confirm-dialog`, 1440);
  check('Mark 6 students absent? names every student before anything is written', (await b.evalJs(`document.querySelectorAll('#confirm-dialog .ui-dialog__names li').length`)) === 6);
  await capture('t03-confirm-1440.png', 1440);
  await submit('#confirm-dialog form');
  check('confirming writes Absent into a draft: "6 students marked absent"', (await text('.ui-alert--success')).startsWith('6 students marked absent'), await text('.ui-alert--success'));
  const head = sql('SELECT change_kind FROM attendance_session_revision WHERE session_id=? ORDER BY revision_no DESC LIMIT 1', [now]);
  check('the lesson stays a draft (Make final stays in Take attendance)', head[0]?.change_kind === 'draft', JSON.stringify(head));
  check('Marked automatically today lists the 6 students', (await b.evalJs(`document.querySelectorAll('[aria-labelledby="marked-title"] .ui-list__row').length`)) === 6);
  check('no absence message was queued by the suggestion', sql("SELECT COUNT(*) n FROM notify_outbox o JOIN absence_notice a ON a.notice_id=o.event_id WHERE o.event_kind='absence' AND a.session_id=?", [now])[0].n == 0);

  // T-02 Tell families on the lesson made final with two students absent.
  await b.load(`${T}/attendance.php?session=${done}`, 1440);
  check('Tell families lists the 2 absent students of the final lesson', (await b.evalJs(`document.querySelectorAll('[aria-labelledby="tell-title"] input[name="students[]"]').length`)) === 2);
  check('each row says how the family is reached (a text, or the portal only)', (await text('[aria-labelledby="tell-title"]')).includes('1 family gets a text message') && (await text('[aria-labelledby="tell-title"]')).includes('portal only'));
  await capture('t02-tell-families-1440.png', 1440);
  await submit('[aria-labelledby="tell-title"] form');
  const told = await text('.ui-alert--success');
  check('Tell families: one text waits 30 minutes and goes only if still Absent', told.startsWith('Families will be told') && told.includes('1 text message waits until') && told.includes('still Absent'), told);
  const wait = sql("SELECT o.state, TIMESTAMPDIFF(MINUTE, UTC_TIMESTAMP(), o.not_before) mins FROM notify_outbox o JOIN absence_notice a ON a.notice_id=o.event_id WHERE o.event_kind='absence' AND a.session_id=?", [done]);
  check('the absence text is waiting, due about 30 minutes after the last save', wait.length === 1 && wait[0].state === 'waiting' && Number(wait[0].mins) <= 30, JSON.stringify(wait));
  check('told students show their result instead of a choice', (await text('[aria-labelledby="tell-title"]')).includes('Told at'));

  await screens([['t08-messages', `${T}/messages.php`], ['t08-conversation', `${T}/messages.php?c=${c1}`], ['t08-write', `${T}/messages.php?write=1#write-dialog`],
    ['t03-auto-absence', `${T}/auto-absence.php`], ['t02-tell-families', `${T}/attendance.php?session=${done}`]]);

  await b.load(`${P}/communications.php`, 1440);
  check('a teacher cannot open P-05 (403)', (await status()) === 403);

  // ---------------------------------------------------------------- Principal
  await signIn('principal');
  await b.load(`${P}/communications.php`, 1440);
  check('P-05: the menu counts 1 conversation with a new message', (await navCount('Communications')) === '1');
  check('Families you can reach: 5 of 8 with a phone number, no number shown', (await text('[aria-labelledby="reach-title"] .ui-facts')).includes('5 of 8') && !/555-01/.test(await text('main')));
  check('Review a conversation is offered to the named reviewer', (await text('#review-title')) === 'Review a conversation');
  check('Message rules: kept for "Not set yet" while the district has not set it', (await text('[aria-labelledby="rules-title"]')).includes('Not set yet'));
  await b.setValue('#to', 'families-class');
  await b.setValue('#class', String(a9.id));
  await b.setValue('#body', 'Reminder: the science fair is on [day]. (fictional)');
  await submit('[data-bs2-compose]');
  check('words left in square brackets are refused (422)', (await status()) === 422 && (await text('#body-error')).includes('square brackets'), await text('#body-error'));
  await b.setValue('#class', String(a9.id));
  await b.setValue('#body', 'The class trip to the museum is on Friday. Please return the signed form by Wednesday. (fictional)');
  await submit('[data-bs2-compose]');
  const reviewFacts = await text('#review-message .ui-facts');
  check('Review message shows the real numbers: 5 families, 3 get a text', reviewFacts.includes('Families 5') && reviewFacts.includes('3 families') && reviewFacts.includes('portal only'), reviewFacts);
  await capture('p05-review-1440.png', 1440);
  await b.navigating(`document.querySelector('#review-message form button.ui-btn--primary').click()`);
  const sentNote = await text('.ui-alert--success');
  check('Send to 5 families: "Sent to 5 families: 3 text messages"', sentNote.startsWith('Sent to 5 families: 3 text messages'), sentNote);
  const newest = sql('SELECT announcement_id, recipients FROM announcement WHERE school_id=(SELECT school_id FROM announcement WHERE announcement_id=?) ORDER BY announcement_id DESC LIMIT 1', [STATE.announcements[0]])[0];
  STATE.announcements.push(Number(newest.announcement_id));
  writeFileSync(new URL('storage/dev/communications-preview.json', ROOT), JSON.stringify(STATE, null, 2));
  check('the detail of the message opens after sending, with its text results', (await text('#detail-dialog-title')).startsWith('The class trip to the museum is on Friday') && (await text('#detail-dialog .ui-facts')).includes('3 waiting'), await text('#detail-dialog .ui-facts'));
  await capture('p05-detail-1440.png', 1440);
  await b.evalJs(`document.querySelector('#withdraw-reason').value = ''`);
  await submit('#detail-dialog form');
  check('Take back without a reason is refused', (await text('#detail-dialog .ui-alert__text')).includes('reason'), await text('#detail-dialog .ui-alert'));
  await b.setValue('#withdraw-reason', 'Wrong date. (fictional)');
  await submit('#detail-dialog form');
  check('Take back: readers lose it and the waiting texts are cancelled', (await text('.ui-alert--success')).startsWith('Message taken back')
    && sql("SELECT COUNT(*) n FROM notify_outbox WHERE event_kind='announcement' AND event_id=? AND state='cancelled' AND outcome='withdrawn'", [newest.announcement_id])[0].n == 3);
  await b.load(`${P}/communications.php`, 1440);
  check('Sent messages marks it Taken back', (await text('[aria-labelledby="sent-title"] tbody tr:first-child')).includes('Taken back'), await text('[aria-labelledby="sent-title"] tbody tr:first-child'));
  await b.setValue('#to', 'students-class');
  await b.setValue('#class', String(b9.id));
  await b.setValue('#body', 'Bring your library book on Monday. (fictional)');
  await submit('[data-bs2-compose]');
  check('Review announcement asks for Show until (161:20911)', (await text('#review-message-title')) === 'Review announcement' && (await b.evalJs(`!!document.querySelector('#review-message #show_until')`)));
  await b.evalJs(`document.querySelector('#show_until').removeAttribute('required')`);
  await submit('#review-message form');
  check('a message to students needs a Show until date (at most 30 days)', (await status()) === 422 && (await text('#show_until-error')).includes('MM/DD/YYYY'), await text('#show_until-error'));

  // Reviewer access (DR-03).
  await b.load(`${P}/communications.php?review=1&person=Quinn#review-dialog`, 1440);
  check('Open a conversation finds conversations by a person\u2019s name only', (await b.evalJs(`document.querySelectorAll('#conversation option:not([value=""])').length`)) === 1);
  await capture('p05-open-conversation-1440.png', 1440);
  await b.evalJs(`document.querySelector('#reason').removeAttribute('required')`);
  await submit('#review-dialog form[method=post]');
  check('opening without a kind of reason and a reason is refused', (await status()) === 422 && (await text('#reason_kind-error')) !== '' && (await text('#reason-error')) !== '');
  await b.setValue('#reason_kind', 'parent_request');
  await b.setValue('#reason', 'A parent asked the school to check the conversation. (fictional)');
  await submit('#review-dialog form[method=post]');
  check('the reviewer reads it once, read only, with the reason shown', (await text('.ui-alert__title')) === 'You read this as a reviewer' && !(await b.evalJs(`!!document.querySelector('textarea, button[type=submit].ui-btn--primary')`))
    && (await text('#conversation-title')).includes('Sam Quinn'), await text('.ui-alert'));
  check('This access and Earlier access are shown', (await text('[aria-labelledby="access-title"]')).includes('When you leave') && (await text('[aria-labelledby="earlier-title"]')).includes('Nobody before you'));
  await capture('p05-reviewer-1440.png', 1440);
  const reviewerUrl = await b.evalJs('location.href');
  check('the look is recorded with its reason kind', sql("SELECT COUNT(*) n FROM comm_event WHERE action='review_opened' AND conversation_id=?", [c1])[0].n == 1);
  await b.load(reviewerUrl, 1440);
  check('reloading needs a new reason: 403 "This access has ended"', (await status()) === 403 && (await text('.ui-state__title')) === 'This access has ended');

  // The principal's own conversation, and writing to a family from the student record.
  await b.load(`${P}/conversation.php?c=${c5}`, 1440);
  check('the principal reads a family\u2019s message; the menu count clears', (await text('#conversation-title')) === 'Ari Moss' && (await navCount('Communications')) === '0');
  await b.setValue('#reply-body', 'Yes. I will call you on Monday morning. (fictional)');
  await submit('.ui-thread__reply');
  check('the principal answers: "Response sent"', (await text('.ui-alert--success')).startsWith('Response sent'));
  await b.load(`${P}/student.php?id=${b9.students[0]}`, 1440);
  check('the student record shows the verified family and Write to the family', (await text('[aria-labelledby="family-title"]')).includes('Ari Moss'));
  await b.load(`${P}/conversation.php?student=${b9.students[0]}`, 1440);
  await b.setValue('#topic', 'general');
  await b.setValue('#body', 'The bus stop moves to Oak Street next week. (fictional)');
  await submit('[data-bs2-count]');
  check('Write to the family starts a conversation with the verified family', (await text('.ui-alert--success')).startsWith('Message sent to Ari Moss') && (await text('#conversation-title')) === 'Ari Moss');
  await b.load(`${P}/conversation.php?c=${c2}`, 1440);
  check('the principal cannot open a conversation they are not in (participants only)', (await status()) === 404);

  await screens([['p05-communications', `${P}/communications.php`], ['p05-families-without-number', `${P}/communications.php?nophone=1#nophone-dialog`],
    ['p05-detail', `${P}/communications.php?a=${STATE.announcements[0]}#detail-dialog`], ['p05-conversation', `${P}/conversation.php?c=${c5}`],
    ['p05-write-family', `${P}/conversation.php?student=${b9.students[1]}`]]);
} catch (e) {
  check('the run finished without a script error', false, String(e?.stack || e));
} finally {
  await b.close();
}
const failed = result.checks.filter((c) => !c.ok);
writeFileSync(join(outDir, 'cdp_communications.json'), JSON.stringify(result, null, 2));
console.log(`${result.checks.length - failed.length}/${result.checks.length} checks passed`);
for (const f of failed) {
  console.log(`FAIL ${f.name}${f.detail ? ' — ' + f.detail : ''}`);
}
process.exit(failed.length ? 1 : 0);
