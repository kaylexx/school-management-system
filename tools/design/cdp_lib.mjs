// Small DevTools-protocol helper for bounded local browser checks (Node 22+, no dependency).
// Drives the locally installed Playwright Chromium. Every host other than localhost is blocked.
//
//   import { openBrowser } from './cdp_lib.mjs';
//   const b = await openBrowser({ port: 9340, limitMs: 300000 });
//   await b.load('http://localhost/pgcps/portal/index.php', 1440);
//   await b.evalJs('document.title'); await b.shot('out.png'); await b.close();
//
// Secrets: pass values with b.setValue(selector, value). The value goes to the page only and is
// never logged or returned by this helper.
import { spawn } from 'node:child_process';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const CHROME = join(process.env.LOCALAPPDATA || '', 'ms-playwright', 'chromium-1255', 'chrome-win64', 'chrome.exe');
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

export async function openBrowser({ port = 9340, limitMs = 300000 } = {}) {
  const profile = mkdtempSync(join(tmpdir(), 'bs2-cdp-'));
  const chrome = spawn(CHROME, [
    '--headless=new', '--disable-gpu', '--hide-scrollbars', '--no-first-run', '--no-default-browser-check',
    '--disable-component-update', '--disable-background-networking', '--disable-sync', '--mute-audio',
    '--host-resolver-rules=MAP * ~NOTFOUND , EXCLUDE localhost',
    `--remote-debugging-port=${port}`, `--user-data-dir=${profile}`, 'about:blank',
  ], { stdio: 'ignore' });
  const cleanup = () => { try { chrome.kill(); } catch { /* gone */ } try { rmSync(profile, { recursive: true, force: true }); } catch { /* locked */ } };
  const timer = setTimeout(() => { process.stderr.write('cdp_lib: time limit reached\n'); cleanup(); process.exit(2); }, limitMs);
  timer.unref();

  let url;
  for (let i = 0; i < 50 && !url; i++) {
    try {
      const list = await (await fetch(`http://127.0.0.1:${port}/json/list`)).json();
      url = list.find((t) => t.type === 'page')?.webSocketDebuggerUrl;
    } catch { /* not up yet */ }
    if (!url) await sleep(200);
  }
  if (!url) { cleanup(); throw new Error('Chromium did not start'); }
  const ws = new WebSocket(url);
  await new Promise((r) => ws.addEventListener('open', r, { once: true }));
  let seq = 0;
  const pending = new Map();
  const listeners = [];
  ws.addEventListener('message', (ev) => {
    const msg = JSON.parse(ev.data);
    if (msg.id && pending.has(msg.id)) {
      const { resolve, reject } = pending.get(msg.id);
      pending.delete(msg.id);
      msg.error ? reject(new Error(msg.error.message)) : resolve(msg.result);
    } else if (msg.method) for (const l of [...listeners]) l(msg);
  });
  const send = (method, params = {}) => new Promise((resolve, reject) => {
    const id = ++seq;
    pending.set(id, { resolve, reject });
    ws.send(JSON.stringify({ id, method, params }));
  });
  const evalJs = async (expression) => {
    const r = await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
    if (r.exceptionDetails) throw new Error(r.exceptionDetails.exception?.description || r.exceptionDetails.text);
    return r.result.value;
  };

  const log = { console: [], errors: [], outside: [], bad: [], csp: [], status: null };
  const resetLog = () => { for (const k of ['console', 'errors', 'outside', 'bad', 'csp']) log[k] = []; log.status = null; };
  listeners.push((m) => {
    if (m.method === 'Runtime.consoleAPICalled' && m.params.type === 'error') log.console.push(m.params.args.map((a) => a.value ?? a.description).join(' '));
    if (m.method === 'Runtime.exceptionThrown') log.errors.push(m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text);
    if (m.method === 'Log.entryAdded' && m.params.entry.level === 'error') {
      (/Content Security Policy/i.test(m.params.entry.text) ? log.csp : log.console).push(m.params.entry.text.slice(0, 200));
    }
    if (m.method === 'Network.requestWillBeSent') {
      const u = new URL(m.params.request.url);
      if (u.protocol.startsWith('http') && !['localhost', '127.0.0.1'].includes(u.hostname)) log.outside.push(u.origin);
    }
    if (m.method === 'Network.responseReceived') {
      if (m.params.type === 'Document') log.status = m.params.response.status;
      else if (m.params.response.status >= 400) log.bad.push(`${m.params.response.status} ${new URL(m.params.response.url).pathname}`);
    }
  });
  for (const d of ['Page', 'Runtime', 'Log', 'Network']) await send(`${d}.enable`);
  await send('Network.setCacheDisabled', { cacheDisabled: true });
  await send('Emulation.setFocusEmulationEnabled', { enabled: true });

  const waitFor = (pred, ms = 8000) => new Promise((resolve, reject) => {
    const t = setTimeout(() => { listeners.splice(listeners.indexOf(l), 1); reject(new Error('wait timeout')); }, ms);
    const l = (m) => { if (pred(m)) { clearTimeout(t); listeners.splice(listeners.indexOf(l), 1); resolve(m); } };
    listeners.push(l);
  });
  async function viewport(width, height = 900) {
    await send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile: width < 768 });
  }
  async function load(target, width = 1440, height = 900) {
    resetLog();
    await viewport(width, height);
    const loaded = waitFor((m) => m.method === 'Page.loadEventFired', 15000);
    await send('Page.navigate', { url: target });
    await loaded;
    await evalJs('document.fonts.ready.then(() => true)');
  }
  /** Run an action that navigates (submit, link), then wait for the next load. */
  async function navigating(expression, ms = 15000) {
    resetLog();
    const loaded = waitFor((m) => m.method === 'Page.loadEventFired', ms);
    await evalJs(expression);
    await loaded;
    await evalJs('document.fonts.ready.then(() => true)');
  }
  async function setValue(selector, value) {
    await send('Runtime.callFunctionOn', {
      functionDeclaration: 'function (s, v) { const e = document.querySelector(s); if (!e) throw new Error("missing " + s); e.value = v; e.dispatchEvent(new Event("input", {bubbles: true})); e.dispatchEvent(new Event("change", {bubbles: true})); }',
      executionContextId: undefined,
      objectId: (await send('Runtime.evaluate', { expression: 'window' })).result.objectId,
      arguments: [{ value: selector }, { value }],
    });
  }
  async function shot(file, fullPage = true) {
    let clip;
    if (fullPage) {
      const h = await evalJs('Math.ceil(document.documentElement.scrollHeight)');
      const w = await evalJs('window.innerWidth');
      clip = { x: 0, y: 0, width: w, height: h, scale: 1 };
    }
    const r = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: fullPage, ...(clip ? { clip } : {}) });
    writeFileSync(file, Buffer.from(r.data, 'base64'));
  }
  async function cookies() { return (await send('Network.getAllCookies')).cookies; }
  async function close() { clearTimeout(timer); try { ws.close(); } catch { /* closed */ } cleanup(); }
  return { send, evalJs, load, navigating, setValue, shot, viewport, waitFor, cookies, close, log, sleep };
}
