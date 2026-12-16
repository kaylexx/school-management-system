// Shell slice browser checks (templates/ui, templates/shell), without the Playwright MCP.
// Same approach as cdp_public.mjs: the local Playwright Chromium over the DevTools protocol, Node 22 WebSocket,
// every host except localhost and 127.0.0.1 blocked. Every wait is bounded.
//
//   php -S localhost:8091 -t <worktree>          (serves tools/design/shell_preview.php)
//   node tools/design/cdp_shell.mjs <outDir> [baseUrl]
//
// Output: JSON on stdout; JPEGs per view and width in <outDir>.
import { spawn } from 'node:child_process';
import { mkdirSync, writeFileSync, mkdtempSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const [outDir = 'docs/engineering/evidence/v2-02-shell', BASE = 'http://localhost:8091/tools/design/shell_preview.php', MODE = 'all'] = process.argv.slice(2);
// MODE 'fetch' runs only the SHELL-01 submission checks below, without the captures and other checks.
const CHROME = join(process.env.LOCALAPPDATA || '', 'ms-playwright', 'chromium-1255', 'chrome-win64', 'chrome.exe');
const PORT = 9334;
mkdirSync(outDir, { recursive: true });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const bounded = (p, ms, what) => Promise.race([p, sleep(ms).then(() => { throw new Error('timeout: ' + what); })]);
const chrome = spawn(CHROME, [
  '--headless=new', '--disable-gpu', '--hide-scrollbars', '--no-first-run', '--no-default-browser-check',
  '--disable-component-update', '--disable-background-networking', '--disable-sync', '--mute-audio',
  '--host-resolver-rules=MAP * ~NOTFOUND , EXCLUDE localhost',
  `--remote-debugging-port=${PORT}`, `--user-data-dir=${mkdtempSync(join(tmpdir(), 'bs2-cdp-'))}`, 'about:blank',
], { stdio: 'ignore' });
const hardStop = setTimeout(() => { chrome.kill(); process.stderr.write('hard timeout\n'); process.exit(2); }, 240000);

let wsUrl;
for (let i = 0; i < 50 && !wsUrl; i++) {
  try { wsUrl = (await (await fetch(`http://127.0.0.1:${PORT}/json/list`)).json()).find((t) => t.type === 'page')?.webSocketDebuggerUrl; } catch { /* starting */ }
  if (!wsUrl) await sleep(200);
}
if (!wsUrl) throw new Error('Chromium did not start');
const ws = new WebSocket(wsUrl);
await bounded(new Promise((r) => ws.addEventListener('open', r, { once: true })), 5000, 'websocket');
let seq = 0;
const pending = new Map();
const listeners = [];
ws.addEventListener('message', (ev) => {
  const m = JSON.parse(ev.data);
  if (m.id && pending.has(m.id)) { const p = pending.get(m.id); pending.delete(m.id); m.error ? p.reject(new Error(m.error.message)) : p.resolve(m.result); }
  else if (m.method) for (const l of [...listeners]) l(m);
});
const send = (method, params = {}) => bounded(new Promise((resolve, reject) => { const id = ++seq; pending.set(id, { resolve, reject }); ws.send(JSON.stringify({ id, method, params })); }), 15000, method);
const evalJs = async (expression) => {
  const r = await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
  if (r.exceptionDetails) throw new Error(r.exceptionDetails.exception?.description || r.exceptionDetails.text);
  return r.result.value;
};
let log;
const resetLog = () => { log = { console: [], errors: [], outside: [], bad: [], status: null }; };
resetLog();
listeners.push((m) => {
  if (m.method === 'Runtime.consoleAPICalled' && ['error', 'warning'].includes(m.params.type)) log.console.push(m.params.args.map((a) => a.value ?? a.description).join(' '));
  if (m.method === 'Runtime.exceptionThrown') log.errors.push(m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text);
  if (m.method === 'Log.entryAdded' && ['error', 'warning'].includes(m.params.entry.level)) log.console.push(`${m.params.entry.level}: ${m.params.entry.text}`);
  if (m.method === 'Network.requestWillBeSent') { const u = new URL(m.params.request.url); if (u.protocol.startsWith('http') && !['localhost', '127.0.0.1'].includes(u.hostname)) log.outside.push(u.href); }
  if (m.method === 'Network.responseReceived') { if (m.params.type === 'Document') log.status = m.params.response.status; else if (m.params.response.status >= 400) log.bad.push(`${m.params.response.status} ${m.params.response.url}`); }
  if (m.method === 'Network.loadingFailed' && !m.params.canceled) log.bad.push(`failed ${m.params.errorText}`);
});
for (const d of ['Page', 'Runtime', 'Log', 'Network']) await send(`${d}.enable`);
await send('Network.setCacheDisabled', { cacheDisabled: true });
await send('Page.bringToFront');
await send('Emulation.setFocusEmulationEnabled', { enabled: true });

const viewport = (width, height = 900) => send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile: width < 768 });
async function load(view, width, height = 900) {
  resetLog();
  await viewport(width, height);
  const loaded = new Promise((r) => { const l = (m) => { if (m.method === 'Page.loadEventFired') { listeners.splice(listeners.indexOf(l), 1); r(); } }; listeners.push(l); });
  await send('Page.navigate', { url: `${BASE}?view=${view}` });
  await bounded(loaded, 10000, 'load ' + view);
  for (let i = 0; i < 50; i++) {
    if (await evalJs(`document.readyState === 'complete' && new URLSearchParams(location.search).get('view') === ${JSON.stringify(view)} && !!document.querySelector('main')`)) break;
    await sleep(100);
  }
  await evalJs(`Promise.race([document.fonts.ready.then(() => true), new Promise(r => setTimeout(r, 3000))])`);
  await evalJs(`window.__w = ${width}; true`);
}
const FACTS = `(() => {
  const vis = (e) => e.getClientRects().length && !e.closest('dialog:not([open])') && getComputedStyle(e).visibility !== 'hidden';
  const outside = [...document.querySelectorAll('body *')].filter(e => { const r = e.getBoundingClientRect(); return vis(e) && r.width && (r.right > __w + 0.5 || r.left < -0.5) && !e.closest('.bs2-visually-hidden, .bs2-skip'); });
  const targets = [...document.querySelectorAll('a[href], button, summary, input, select, textarea')].filter(vis).filter(e => !e.closest('.bs2-skip'))
    .map(e => { const r = e.getBoundingClientRect(); return { e, w: r.width, h: r.height }; })
    .filter(t => (t.w < 44 || t.h < 44) && !(t.e.matches('input') && t.h >= 44))
    .map(t => (t.e.className || t.e.tagName) + ' ' + Math.round(t.w) + 'x' + Math.round(t.h) + ' ' + (t.e.textContent || t.e.getAttribute('aria-label') || '').trim().slice(0, 30));
  return {
    height: document.documentElement.scrollHeight,
    overflow: document.documentElement.scrollWidth > __w || outside.length > 0,
    outsideBoxes: outside.slice(0, 5).map(e => e.tagName + '.' + [...e.classList].join('.')),
    smallTargets: targets,
    h1: [...document.querySelectorAll('h1')].map(h => h.textContent.trim()),
    landmarks: { header: document.querySelectorAll('header').length, nav: [...document.querySelectorAll('nav')].filter(vis).map(n => n.getAttribute('aria-label')), main: document.querySelectorAll('main').length },
    fonts: [...new Set([...document.fonts].filter(f => f.status === 'loaded').map(f => f.family))],
    title: document.title,
  };
})()`;
const key = async (k, code, keyCode, shift = false) => {
  await send('Input.dispatchKeyEvent', { type: 'rawKeyDown', key: k, code, windowsVirtualKeyCode: keyCode, modifiers: shift ? 8 : 0 });
  if (k === 'Enter') await send('Input.dispatchKeyEvent', { type: 'char', text: '\r', key: k, code, windowsVirtualKeyCode: keyCode });
  await send('Input.dispatchKeyEvent', { type: 'keyUp', key: k, code, windowsVirtualKeyCode: keyCode, modifiers: shift ? 8 : 0 });
  await sleep(120);
};
const TAB = () => key('Tab', 'Tab', 9);
const ENTER = () => key('Enter', 'Enter', 13);
const ESC = () => key('Escape', 'Escape', 27);
const ACTIVE = `(() => { const a = document.activeElement; return a ? { tag: a.tagName, label: (a.getAttribute('aria-label') || a.textContent || '').trim().replace(/\\s+/g, ' ').slice(0, 40), inDialog: !!a.closest('dialog'), ring: getComputedStyle(a).boxShadow !== 'none' } : null; })()`;
const shot = async (file) => writeFileSync(join(outDir, file), Buffer.from((await send('Page.captureScreenshot', { format: 'jpeg', quality: 82 })).data, 'base64'));

const out = { captures: [], checks: {} };
try {
 if (MODE !== 'fetch') {
  const views = { account: [1440, 1024, 768, 390, 320], 'account-refused': [1440, 390], 'account-code': [1440, 390], app: [1440, 1280, 1024, 768, 390, 320], 'app-denied': [1440, 390], 'app-compact': [1440, 768] };
  for (const [view, widths] of Object.entries(views)) {
    for (const width of widths) {
      await load(view, width);
      const facts = await evalJs(FACTS);
      await viewport(width, Math.max(facts.height, view.startsWith('account') ? 960 : 900));
      await sleep(250);
      await shot(`${view}-${width}.jpg`);
      out.captures.push({ view, width, status: log.status, ...facts, console: log.console, errors: log.errors, outside: log.outside, bad: log.bad });
    }
  }

  // Skip link: first Tab stop, Enter moves focus to main.
  await load('app', 1440);
  await TAB();
  const skip = await evalJs(ACTIVE);
  await ENTER();
  out.checks.skip = { first: skip, after: await evalJs(`document.activeElement.id`) };

  // Drawer at 390: Menu opens it, focus on Close, Tab stays inside, Escape closes and returns focus to Menu.
  await load('app', 390);
  await evalJs(`document.querySelector('[data-bs2-drawer-open]').focus()`);
  await ENTER();
  const opened = await evalJs(`({ open: document.getElementById('bs2-drawer').open, expanded: document.querySelector('[data-bs2-drawer-open]').getAttribute('aria-expanded'), active: (${ACTIVE}) })`);
  const stops = [];
  for (let i = 0; i < 9; i++) { await TAB(); stops.push(await evalJs(ACTIVE)); }
  await shot('app-390-drawer.jpg');
  const drawerTargets = await evalJs(`[...document.querySelectorAll('#bs2-drawer a, #bs2-drawer button')].map(e => Math.round(e.getBoundingClientRect().height)).filter(h => h < 44)`);
  await ESC();
  const afterEsc = await evalJs(`({ open: document.getElementById('bs2-drawer').open, expanded: document.querySelector('[data-bs2-drawer-open]').getAttribute('aria-expanded'), active: (${ACTIVE}) })`);
  // Close button.
  await ENTER();
  await evalJs(`document.querySelector('[data-bs2-drawer-close]').click()`);
  await sleep(100);
  const afterClose = await evalJs(`({ open: document.getElementById('bs2-drawer').open, active: (${ACTIVE}) })`);
  // Tap outside the panel.
  await evalJs(`document.querySelector('[data-bs2-drawer-open]').click()`);
  await sleep(100);
  await send('Input.dispatchMouseEvent', { type: 'mousePressed', x: 380, y: 400, button: 'left', clickCount: 1 });
  await send('Input.dispatchMouseEvent', { type: 'mouseReleased', x: 380, y: 400, button: 'left', clickCount: 1 });
  await sleep(150);
  const afterOutside = await evalJs(`document.getElementById('bs2-drawer').open`);
  // Widening to 1280 closes it and focuses main.
  await evalJs(`document.querySelector('[data-bs2-drawer-open]').click()`);
  await sleep(100);
  await viewport(1300);
  await sleep(250);
  const afterWide = await evalJs(`({ open: document.getElementById('bs2-drawer').open, active: document.activeElement.id })`);
  out.checks.drawer = { opened, stops: stops.map((s) => s && `${s.inDialog ? 'in' : 'OUT'}:${s.label}`), drawerTargetsUnder44: drawerTargets, afterEsc, afterClose, afterOutside, afterWide };

  // Account chip: opens with Enter, closes with Escape and returns focus.
  await load('app', 1440);
  await evalJs(`document.querySelector('.bs2-account-chip summary').focus()`);
  await ENTER();
  const chipOpen = await evalJs(`document.querySelector('.bs2-account-chip').open`);
  await shot('app-1440-account.jpg');
  await ESC();
  out.checks.accountChip = { opened: chipOpen, afterEsc: await evalJs(`({ open: document.querySelector('.bs2-account-chip').open, active: (${ACTIVE}) })`) };

  // Focus ring on a field, a button and a nav link.
  await load('account', 1440);
  const rings = [];
  for (let i = 0; i < 6; i++) { await TAB(); rings.push(await evalJs(ACTIVE)); }
  out.checks.focusRings = rings.map((r) => `${r.tag}:${r.label}:${r.ring ? 'ring' : 'NO RING'}`);

  // Busy form: one submit, the button shows its busy state.
  await load('account', 390);
  await evalJs(`document.querySelector('form[data-bs2-busy]').addEventListener('submit', e => e.preventDefault(), { once: false }); true`);
  await evalJs(`(() => { const f = document.querySelector('form[data-bs2-busy]'); f.requestSubmit(); f.requestSubmit(); return true; })()`);
  out.checks.busy = await evalJs(`(() => { const b = document.querySelector('form[data-bs2-busy] .ui-btn'); return { busy: b.getAttribute('aria-busy'), spinners: b.querySelectorAll('.ui-btn__spinner').length, label: b.textContent.trim() }; })()`);

  // Field error: aria-invalid and aria-describedby point to the message.
  await load('account-refused', 1440);
  out.checks.alertRole = await evalJs(`document.querySelector('.ui-alert').getAttribute('role')`);
  out.checks.passwordValue = await evalJs(`document.querySelector('input[type=password]').value`);
  await load('app', 1440);
  out.checks.fieldError = await evalJs(`(() => { const i = document.getElementById('phone'); const d = document.getElementById(i.getAttribute('aria-describedby')); return { invalid: i.getAttribute('aria-invalid'), describedBy: d && d.textContent.trim() }; })()`);
 }

  // SHELL-01: an account form submitted by the page's own script with fetch() reaches the same origin;
  // the server still checks the form token; outside hosts stay blocked; public pages allow no fetch().
  const WATCH = `(() => { window.__csp = []; document.addEventListener('securitypolicyviolation', e => window.__csp.push(e.effectiveDirective + ' ' + e.blockedURI)); return true; })()`;
  const submitAndRead = async () => {
    await evalJs(`(() => { const f = document.querySelector('form[data-preview-fetch]'); f.querySelector('#rel').value = 'guardian'; f.querySelector('#agree').checked = true; f.querySelector('button[type=submit]').click(); return true; })()`);
    for (let i = 0; i < 30; i++) { if (await evalJs(`!!document.querySelector('[data-preview-status]').dataset.code`)) break; await sleep(100); }
    return evalJs(`(() => { const s = document.querySelector('[data-preview-status]'); return { code: s.dataset.code || null, text: s.textContent, csp: window.__csp.slice() }; })()`);
  };
  await load('account-form', 1440);
  await evalJs(WATCH);
  const csp = await evalJs(`fetch(location.href, { method: 'HEAD' }).then(r => r.headers.get('content-security-policy') || 'not exposed', () => 'n/a')`);
  const allowed = await submitAndRead();
  await load('account-form', 390);
  await evalJs(WATCH);
  await evalJs(`(() => { document.querySelector('input[name=csrf]').value = 'wrong-token'; return true; })()`);
  const wrongToken = await submitAndRead();
  const outside = await evalJs(`fetch('http://example.test/collect', { method: 'POST', body: 'x' }).then(() => 'sent', () => 'blocked')`);
  await sleep(200);
  const outsideCsp = await evalJs(`window.__csp.slice()`);
  const origin = new URL(BASE).origin;
  resetLog();
  const loadedPublic = new Promise((r) => { const l = (m) => { if (m.method === 'Page.loadEventFired') { listeners.splice(listeners.indexOf(l), 1); r(); } }; listeners.push(l); });
  await send('Page.navigate', { url: origin + '/help.php' });
  await bounded(loadedPublic, 10000, 'load help');
  await evalJs(WATCH);
  const publicFetch = await evalJs(`fetch('/help.php').then(() => 'sent', () => 'blocked')`);
  await sleep(200);
  out.checks.fetchSubmission = { csp, allowed, wrongToken, outside, outsideCsp, publicFetch, publicCsp: await evalJs(`window.__csp.slice()`), errors: log.errors };
} finally {
  clearTimeout(hardStop);
  try { ws.close(); } catch { /* closing */ }
  chrome.kill();
}
process.stdout.write(JSON.stringify(out, null, 1));
