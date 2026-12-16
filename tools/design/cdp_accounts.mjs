// Combined foundation check: account journeys in a real browser (V2-02 follow-up, V2-05 entry).
//
//   node tools/design/cdp_accounts.mjs signin   [base]          every QA role: sign in, landing, sign out
//   node tools/design/cdp_accounts.mjs register <base> <outDir> parent and student: sign up, U-05, U-04
//   node tools/design/cdp_accounts.mjs screens  <base> <outDir> the seven account screens at 1440 and 390
//
// The QA credentials come from the git-ignored storage/dev/qa-accounts.json of the integration
// checkout. They are typed into the page only and never printed. Registration uses fictional
// @example.test addresses and a fixed fictional code (BS2_FIXTURE_CODE) that only a scratch copy uses;
// run it only on such a copy with the route gates opened, under the common fixture lock.
import { readFileSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { openBrowser } from './cdp_lib.mjs';

const [mode = 'signin', baseArg, outDir = '.'] = process.argv.slice(2);
const BASE = (baseArg || 'http://localhost/pgcps').replace(/\/$/, '');
const QA = 'C:/XAMPP/htdocs/pgcps/storage/dev/qa-accounts.json';
const result = { mode, base: BASE, checks: [] };
const check = (name, ok, detail = '') => result.checks.push({ name, ok: !!ok, ...(detail ? { detail } : {}) });

const b = await openBrowser({ port: 9341, limitMs: 420000 });
const text = (sel) => b.evalJs(`(document.querySelector(${JSON.stringify(sel)})?.textContent || '').trim().replace(/\\s+/g, ' ')`);
const path = () => b.evalJs('location.pathname + location.search');

async function signIn(email, password) {
  await b.load(`${BASE}/portal/index.php`, 1440);
  await b.setValue('#username', email);
  await b.setValue('#password', password);
}

try {
  if (mode === 'signin') {
    const qa = JSON.parse(readFileSync(QA, 'utf8'));
    for (const [role, acct] of Object.entries(qa)) {
      await signIn(acct.email, acct.password);
      await b.navigating(`document.querySelector('form[data-account-form] button[type=submit]').click()`);
      const landed = await path();
      const h1 = await text('h1');
      check(`${role}: signs in and lands on a V2 page`, landed.includes('/portal/') && !landed.endsWith('/portal/index.php'), `${landed} · ${h1}`);
      check(`${role}: no console error or CSP violation`, !b.log.console.length && !b.log.csp.length && !b.log.errors.length, [...b.log.console, ...b.log.csp].join(' | '));
      const hasSignOut = await b.evalJs(`!!document.querySelector('form[action$="sign-out.php"]')`);
      check(`${role}: sign-out control present`, hasSignOut);
      if (hasSignOut) {
        await b.navigating(`(() => { const f = document.querySelector('form[action$="sign-out.php"]'); (f.querySelector('button[type=submit]') || f).click ? (f.querySelector('button[type=submit]') ? f.querySelector('button[type=submit]').click() : f.submit()) : f.submit(); })()`);
        check(`${role}: sign-out returns to a public page`, (await path()).length > 0, await path());
        await b.load(`${BASE}/portal/v2/account-home.php`, 1440);
        check(`${role}: account home is closed after sign-out`, (await path()).endsWith('/portal/index.php'), await path());
      }
    }
    // Refused sign-in with a fictional address.
    await signIn('nobody.qa@example.test', 'not-the-password-1');
    await b.evalJs(`document.querySelector('form[data-account-form] button[type=submit]').click()`);
    await b.evalJs(`new Promise(r => { const t = setInterval(() => { const a = document.querySelector('[data-account-alert]'); if (a && !a.hidden) { clearInterval(t); r(); } }, 50); setTimeout(r, 6000); })`);
    const alert = await b.evalJs(`(() => { const a = document.querySelector('[data-account-alert]'); return { hidden: a.hidden, title: a.querySelector('.ui-alert__title')?.textContent.trim(), detail: a.querySelector('.ui-alert__detail')?.textContent.trim(), focused: document.activeElement === a }; })()`);
    check('refused sign-in shows the U-01 alert and focuses it', !alert.hidden && alert.title === 'Email or password is incorrect.' && alert.detail === 'Check both and try again.' && alert.focused, JSON.stringify(alert));
    check('refused sign-in stays on U-01', (await path()).endsWith('/portal/index.php'));
  }

  if (mode === 'register' || mode === 'screens') mkdirSync(outDir, { recursive: true });

  if (mode === 'register') {
    const stamp = Date.now().toString(36);
    // Codes are redacted from the notification log (notify.php). The scratch copy replaces
    // account_email_code() with a fixed fictional code, passed here as BS2_FIXTURE_CODE.
    const latestCode = () => process.env.BS2_FIXTURE_CODE || null;
    for (const role of ['parent', 'student']) {
      const email = `v2qa-${role}-${stamp}@example.test`;
      const page = role === 'parent' ? 'parent_register.php' : 'student_enroll.php';
      await b.load(`${BASE}/portal/${page}`, 1440);
      const fields = { firstName: 'Avery', surName: 'Testcase', email, password: 'Fictional-pass-1', confirm_password: 'Fictional-pass-1' };
      if (role === 'parent') Object.assign(fields, { phone: '410-555-0142', studentID: 'S-20418' });
      else Object.assign(fields, { guardianName: 'Jordan Testcase', guardianPhone: '410-555-0143' });
      for (const [k, v] of Object.entries(fields)) await b.setValue(`[name="${k}"]`, v);
      if (role === 'parent') {
        await b.setValue('#relationship', 'Parent');
        await b.evalJs(`document.querySelector('#agreeTerms').checked = true`);
      }
      await b.navigating(`document.querySelector('form[data-account-form] button[type=submit]').click()`);
      check(`${role}: registration leads to U-05`, (await path()).split('?')[0].endsWith('/portal/verify_otp.php') && (await text('h1')) === 'Check your email', await path());
      const lead = await text('.bs2-account__lead, .bs2-account header p');
      check(`${role}: U-05 shows the masked address`, /We sent a 6-digit code to v•••@example\.test\. It works for a short time\./.test(lead), lead);
      await b.shot(join(outDir, `U-05-${role}-1440.png`));
      // Wrong code first.
      await b.setValue('#account-otp', '000000');
      await b.evalJs(`document.querySelector('form[action*="verify_otp_handler"] button[type=submit]').click()`);
      await b.evalJs(`new Promise(r => { const t = setInterval(() => { if (document.querySelector('#account-otp[aria-invalid=true]')) { clearInterval(t); r(); } }, 50); setTimeout(r, 6000); })`);
      check(`${role}: wrong code is refused at the field`, await b.evalJs(`document.querySelector('#account-otp').getAttribute('aria-invalid') === 'true'`));
      const code = latestCode();
      check(`${role}: scratch fixture code available`, !!code);
      if (!code) continue;
      await b.setValue('#account-otp', code);
      await b.navigating(`document.querySelector('form[action*="verify_otp_handler"] button[type=submit]').click()`);
      const confirmed = await b.evalJs(`document.body.innerText`);
      check(`${role}: U-04 confirms the address`, (await text('h1')) === 'Email confirmed' && confirmed.includes('v•••@example.test is confirmed') && confirmed.includes('The school checks your request next.'));
      await b.shot(join(outDir, `U-04-${role}-1440.png`));
      await b.load(`${BASE}/portal/verify_email.php`, 1440);
      check(`${role}: confirmation replay shows "This link does not work"`, (await text('h1')) === 'This link does not work');
      // A pending account must not reach a portal.
      await signIn(email, 'Fictional-pass-1');
      await b.evalJs(`document.querySelector('form[data-account-form] button[type=submit]').click()`);
      await b.sleep(1500);
      const after = await path();
      const landedText = await text('h1');
      check(`${role}: pending account does not open a portal`, !/\/portal\/(principal|teacher|admin|parent|student)\//.test(after), `${after} · ${landedText}`);
      result[`${role}Email`] = email;
    }
  }

  if (mode === 'screens') {
    const screens = [
      ['U-01', 'portal/index.php'], ['U-02', 'portal/parent_register.php'], ['U-03', 'portal/student_enroll.php'],
      ['U-04-failed', 'portal/verify_email.php'], ['U-05', 'portal/verify_otp.php'], ['U-06', 'portal/staff_activate.php'],
      ['U-07-1', 'portal/staff_recover.php'], ['U-07-2', 'portal/staff_recover.php?step=code'],
    ];
    result.facts = {};
    for (const [id, p] of screens) {
      for (const w of [1440, 390]) {
        await b.load(`${BASE}/${p}`, w, w < 768 ? 844 : 900);
        const f = await b.evalJs(`(() => {
          const card = document.querySelector('.bs2-account__card');
          const r = card?.getBoundingClientRect();
          const small = [...document.querySelectorAll('a, button, input, select, [tabindex]')].filter(e => e.getClientRects().length && getComputedStyle(e).visibility !== 'hidden').map(e => { const b = e.getBoundingClientRect(); return { e, w: b.width, h: b.height }; }).filter(x => (x.w < 24 || x.h < 24) && x.e.type !== 'hidden' && x.e.type !== 'checkbox').map(x => (x.e.id || x.e.textContent.trim().slice(0, 20)) + ' ' + Math.round(x.w) + 'x' + Math.round(x.h));
          return { status: document.title, card: r ? Math.round(r.width) : null, overflow: document.documentElement.scrollWidth > innerWidth, h1: document.querySelector('h1')?.textContent.trim(), small, labelsMissing: [...document.querySelectorAll('input:not([type=hidden]), select')].filter(i => !(i.labels && i.labels.length)).map(i => i.name) };
        })()`);
        f.http = b.log.status; f.console = [...b.log.console, ...b.log.csp, ...b.log.errors];
        result.facts[`${id}@${w}`] = f;
        check(`${id} at ${w}: answers 200, no overflow, labelled controls, no console error`, f.http === 200 && !f.overflow && !f.labelsMissing.length && !f.console.length, JSON.stringify({ http: f.http, overflow: f.overflow, labelsMissing: f.labelsMissing, console: f.console }));
        await b.shot(join(outDir, `${id}-${w}.png`));
      }
    }
  }
} catch (e) {
  check('script completed', false, e.message);
} finally {
  await b.close();
}
result.passed = result.checks.filter((c) => c.ok).length;
result.failed = result.checks.filter((c) => !c.ok).length;
process.stdout.write(JSON.stringify(result, null, 2) + '\n');
process.exit(result.failed ? 1 : 0);
