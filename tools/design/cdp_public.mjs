// Batch V2-01 browser checks for the public website, without the Playwright MCP.
// Batch V2-03: also W-02 Help and the draft pages W-03 to W-05; optional base URL; hard time limit.
// Drives the locally installed Playwright Chromium over the DevTools protocol with
// Node's built-in WebSocket (Node 22+). No dependency is installed.
// Every host other than localhost is blocked by the resolver rule below.
//
//   node tools/design/cdp_public.mjs capture <outDir>   full-page JPEGs per width + per-page facts
//   node tools/design/cdp_public.mjs checks  <outDir>   keyboard, menu, overflow sweep, headings, targets, contrast
//   [base]  third argument, default http://localhost/pgcps. With another base (php -S), the not-found page
//           is requested as /not-found.php, because only Apache sends unknown addresses there.
//
// Output: JSON on stdout. Evidence files go to <outDir>.
import { spawn } from 'node:child_process';
import { mkdirSync, writeFileSync, mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';


const CHROME = join(process.env.LOCALAPPDATA || '', 'ms-playwright', 'chromium-1255', 'chrome-win64', 'chrome.exe');
const PORT = 9333;
const [mode = 'capture', outDir = 'docs/engineering/evidence/v2-01', baseArg] = process.argv.slice(2);
const BASE = (baseArg || 'http://localhost/pgcps').replace(/\/$/, '');
const NF = baseArg ? '/not-found.php' : '/no-such-page';
const PAGES = [['W-01', '/'], ['W-02', '/help.php'], ['W-03', '/privacy.php'], ['W-04', '/terms.php'], ['W-05', '/accessibility.php'], ['W-06', NF]];
// Hard limit: a stuck browser never keeps this script running.
setTimeout(() => { process.stderr.write('cdp_public: time limit reached\n'); try { chrome.kill(); } catch { /* gone */ } process.exit(2); }, 480000).unref();
mkdirSync(outDir, { recursive: true });

const dbg = (...a) => process.stderr.write(a.join(' ') + '\n');
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const profile = mkdtempSync(join(tmpdir(), 'bs2-cdp-'));
const chrome = spawn(CHROME, [
  '--headless=new', '--disable-gpu', '--hide-scrollbars', '--no-first-run', '--no-default-browser-check',
  '--disable-component-update', '--disable-background-networking', '--disable-sync', '--mute-audio',
  '--host-resolver-rules=MAP * ~NOTFOUND , EXCLUDE localhost',
  `--remote-debugging-port=${PORT}`, `--user-data-dir=${profile}`, 'about:blank',
], { stdio: 'ignore' });

async function connect() {
  for (let i = 0; i < 50; i++) {
    try {
      const list = await (await fetch(`http://127.0.0.1:${PORT}/json/list`)).json();
      const page = list.find((t) => t.type === 'page');
      if (page) return page.webSocketDebuggerUrl;
    } catch { /* not up yet */ }
    await sleep(200);
  }
  throw new Error('Chromium did not start');
}

const ws = new WebSocket(await connect());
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
  } else if (msg.method) {
    for (const l of listeners) l(msg);
  }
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

// Per-page log of console messages, failed or outside requests and the document status.
let log;
const resetLog = () => { log = { console: [], errors: [], outside: [], bad: [], status: null }; };
resetLog();
listeners.push((m) => {
  if (m.method === 'Runtime.consoleAPICalled' && ['error', 'warning'].includes(m.params.type)) {
    log.console.push(`${m.params.type}: ${m.params.args.map((a) => a.value ?? a.description).join(' ')}`);
  }
  if (m.method === 'Runtime.exceptionThrown') log.errors.push(m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text);
  if (m.method === 'Log.entryAdded' && m.params.entry.level === 'error') log.console.push(`log: ${m.params.entry.text} ${m.params.entry.url || ''}`);
  if (m.method === 'Network.requestWillBeSent') {
    const u = new URL(m.params.request.url);
    if (!['localhost', '127.0.0.1'].includes(u.hostname) && u.protocol.startsWith('http')) log.outside.push(m.params.request.url);
  }
  if (m.method === 'Network.responseReceived') {
    if (m.params.type === 'Document') log.status = m.params.response.status;
    else if (m.params.response.status >= 400) log.bad.push(`${m.params.response.status} ${m.params.response.url}`);
  }
  if (m.method === 'Network.loadingFailed' && !m.params.canceled) log.bad.push(`failed ${m.params.errorText}`);
});
await send('Page.enable');
await send('Runtime.enable');
await send('Log.enable');
await send('Network.enable');
await send('Network.setCacheDisabled', { cacheDisabled: true });
await send('Page.bringToFront');
await send('Emulation.setFocusEmulationEnabled', { enabled: true });

async function setViewport(width, height = 900) {
  await send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile: width < 768 });
}
async function load(url, width, height = 900) {
  resetLog();
  await setViewport(width, height);
  const loaded = new Promise((r) => { const l = (m) => { if (m.method === 'Page.loadEventFired') { listeners.splice(listeners.indexOf(l), 1); r(); } }; listeners.push(l); });
  await send('Page.navigate', { url });
  await loaded;
  await evalJs('document.fonts.ready.then(() => true)');
}
// Lazy photos: scroll through the page, then wait until every image is decoded.
const SETTLE = `(async () => {
  const h = document.documentElement.scrollHeight;
  for (let y = 0; y < h; y += 400) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 30)); }
  window.scrollTo(0, 0);
  const limit = (p) => Promise.race([p, new Promise(r => setTimeout(r, 3000))]);
  const pending = [...document.images].filter(i => !i.complete || i.naturalWidth === 0).length;
  await Promise.all([...document.images].map(i => limit(i.complete ? i.decode().catch(() => null) : new Promise(r => { i.onload = i.onerror = r; }).then(() => i.decode().catch(() => null)))));
  await new Promise(r => setTimeout(r, 200));
  return pending;
})()`;
const FACTS = `(() => ({
  height: document.documentElement.scrollHeight,
  overflowX: document.documentElement.scrollWidth > window.__bs2Width || document.documentElement.clientWidth > window.__bs2Width || [...document.querySelectorAll('body *')].some(e => { const r = e.getBoundingClientRect(); return r.width && (r.right > window.__bs2Width + 0.5 || r.left < -0.5) && !e.closest('dialog:not([open])'); }),
  outsideBoxes: [...document.querySelectorAll('body *')].filter(e => { const r = e.getBoundingClientRect(); return r.width && (r.right > window.__bs2Width + 0.5 || r.left < -0.5) && !e.closest('dialog:not([open])'); }).slice(0, 5).map(e => e.tagName + '.' + [...e.classList].join('.')),
  headerOverlap: (() => { const a = document.querySelector('.ps-header .ps-logo > .ps-display'); const b = [...document.querySelectorAll('.ps-header .ps-menu-button, .ps-header .ps-nav')].find(e => e.getClientRects().length); if (!a || !b) return null; const r1 = a.getBoundingClientRect(), r2 = b.getBoundingClientRect(); return r1.right > r2.left + 0.5 || r2.right > window.__bs2Width + 0.5; })(),
  scrollWidth: document.documentElement.scrollWidth,
  brokenImages: [...document.images].filter(i => !i.complete || i.naturalWidth === 0).map(i => i.getAttribute('src')),
  fonts: [...document.fonts].filter(f => f.status === 'loaded').map(f => f.family),
  title: document.title,
  h1: [...document.querySelectorAll('h1')].map(h => h.textContent.trim()),
}))()`;

async function capture(name, path, width) {
  dbg('capture', name, width);
  await load(BASE + path, width);
  await evalJs(SETTLE);
  await evalJs(`window.__bs2Width = ${width}; true`);
  const facts = await evalJs(FACTS);
  await setViewport(width, facts.height);
  await sleep(300);
  await evalJs(SETTLE);
  const shot = await send('Page.captureScreenshot', { format: 'jpeg', quality: 80 });
  const file = join(outDir, `${name}-${width}.jpg`);
  writeFileSync(file, Buffer.from(shot.data, 'base64'));
  // Measured after every photo is in view; images hidden by CSS at this width are not loaded on purpose.
  facts.brokenImages = await evalJs(`[...document.images].filter(i => i.getClientRects().length && (!i.complete || i.naturalWidth === 0)).map(i => i.getAttribute('src'))`);
  facts.hiddenImages = await evalJs(`[...document.images].filter(i => !i.getClientRects().length).map(i => i.getAttribute('src'))`);
  return { name, width, status: log.status, ...facts, console: log.console, errors: log.errors, outside: log.outside, bad: log.bad, file };
}

const key = async (k, code, keyCode, shift = false) => {
  const modifiers = shift ? 8 : 0;
  await send('Input.dispatchKeyEvent', { type: 'rawKeyDown', key: k, code, windowsVirtualKeyCode: keyCode, modifiers });
  await send('Input.dispatchKeyEvent', { type: 'keyUp', key: k, code, windowsVirtualKeyCode: keyCode, modifiers });
  await sleep(80);
};
const TAB = () => key('Tab', 'Tab', 9);
const SHIFT_TAB = () => key('Tab', 'Tab', 9, true);
const ENTER = async () => {
  await send('Input.dispatchKeyEvent', { type: 'rawKeyDown', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13 });
  await send('Input.dispatchKeyEvent', { type: 'char', text: '\r', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13 });
  await send('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13 });
  await sleep(150);
};
const ESC = () => key('Escape', 'Escape', 27);
const ACTIVE = `(() => { const a = document.activeElement; if (!a) return null;
  const r = a.getBoundingClientRect(); const cs = getComputedStyle(a);
  return { tag: a.tagName, text: (a.textContent || a.getAttribute('aria-label') || '').trim().replace(/\\s+/g, ' ').slice(0, 60),
    id: a.id || null, inDialog: !!a.closest('dialog'), visible: r.width > 0 && r.height > 0 && r.top < innerHeight && r.bottom > 0,
    outline: cs.outlineStyle + ' ' + cs.outlineWidth + ' ' + cs.outlineColor, boxShadow: cs.boxShadow }; })()`;

const CONTRAST = `(() => {
    const parse = c => { const m = c.match(/rgba?\\(([^)]+)\\)/); if (!m) return null; const v = m[1].split(/[ ,/]+/).filter(Boolean).map(Number); return { r: v[0], g: v[1], b: v[2], a: v.length > 3 ? v[3] : 1 }; };
    const lum = c => { const f = x => { x /= 255; return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4); }; return 0.2126 * f(c.r) + 0.7152 * f(c.g) + 0.0722 * f(c.b); };
    const bgOf = el => { for (let e = el; e; e = e.parentElement) { const cs = getComputedStyle(e); if (cs.backgroundImage !== 'none' && !cs.backgroundImage.startsWith('linear')) return 'image'; if (e.classList && (e.classList.contains('ps-hero'))) return 'photo-scrim'; const c = parse(cs.backgroundColor); if (c && c.a >= 1) return c; } return { r: 255, g: 255, b: 255, a: 1 }; };
    const rows = []; const seen = new Set();
    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    while (walker.nextNode()) {
      const t = walker.currentNode; if (!t.textContent.trim()) continue;
      const el = t.parentElement; const cs = getComputedStyle(el); const r = el.getBoundingClientRect();
      if (!r.width || cs.visibility === 'hidden' || el.closest('dialog:not([open])') || el.closest('.ps-visually-hidden, .ps-skip')) continue;
      const fg = parse(cs.color); const bg = bgOf(el);
      if (typeof bg === 'string') { rows.push({ text: t.textContent.trim().slice(0, 40), bg, ratio: null }); continue; }
      const L1 = lum(fg), L2 = lum(bg); const ratio = (Math.max(L1, L2) + 0.05) / (Math.min(L1, L2) + 0.05);
      const size = parseFloat(cs.fontSize), weight = parseInt(cs.fontWeight, 10);
      const large = size >= 24 || (size >= 18.66 && weight >= 700);
      const k = cs.color + '|' + JSON.stringify(bg) + '|' + large; if (seen.has(k)) continue; seen.add(k);
      rows.push({ text: t.textContent.trim().slice(0, 40), fg: cs.color, bg: 'rgb(' + bg.r + ',' + bg.g + ',' + bg.b + ')', size, ratio: Math.round(ratio * 100) / 100, need: large ? 3 : 4.5, pass: ratio >= (large ? 3 : 4.5) });
    }
    return rows;
  })()`;

async function checks() {
  const out = {};

  // 1. Skip link is the first stop and moves focus to main.
  await load(BASE + '/', 390);
  await TAB();
  const skip = await evalJs(ACTIVE);
  await ENTER();
  out.skipLink = { first: skip, afterEnter: await evalJs(ACTIVE), hash: await evalJs('location.hash') };

  // 2. Mobile menu: open by keyboard, focus on Close, Tab stays inside, Escape restores focus.
  await load(BASE + '/', 390);
  await evalJs(`document.querySelector('[data-ps-menu-open]').focus()`);
  await ENTER();
  const opened = await evalJs(`({ open: document.getElementById('ps-menu').open, expanded: document.querySelector('[data-ps-menu-open]').getAttribute('aria-expanded'), active: (${ACTIVE}) })`);
  const tabStops = [];
  for (let i = 0; i < 8; i++) { await TAB(); tabStops.push(await evalJs(ACTIVE)); }
  const backStops = [];
  for (let i = 0; i < 3; i++) { await SHIFT_TAB(); backStops.push(await evalJs(ACTIVE)); }
  const menuShot = await send('Page.captureScreenshot', { format: 'jpeg', quality: 80 });
  writeFileSync(join(outDir, 'W-01-390-menu.jpg'), Buffer.from(menuShot.data, 'base64'));
  await ESC();
  const afterEsc = await evalJs(`({ open: document.getElementById('ps-menu').open, expanded: document.querySelector('[data-ps-menu-open]').getAttribute('aria-expanded'), active: (${ACTIVE}) })`);
  // Close button restores focus too.
  await ENTER();
  await evalJs(`document.querySelector('[data-ps-menu-close]').focus()`);
  await ENTER();
  const afterClose = await evalJs(`({ open: document.getElementById('ps-menu').open, active: (${ACTIVE}) })`);
  // A section link closes the menu and goes to the section.
  await evalJs(`document.querySelector('[data-ps-menu-open]').focus()`);
  await ENTER();
  await evalJs(`document.querySelector('#ps-menu a[href$="#about"]').focus()`);
  await ENTER();
  await sleep(300);
  const afterLink = await evalJs(`({ open: document.getElementById('ps-menu').open, hash: location.hash })`);
  // Widening to desktop closes an open menu.
  await evalJs(`document.querySelector('[data-ps-menu-open]').focus()`);
  await ENTER();
  await setViewport(1100);
  await sleep(300);
  const afterWiden = await evalJs(`({ open: document.getElementById('ps-menu').open, menuButtonShown: getComputedStyle(document.querySelector('[data-ps-menu-open]')).display !== 'none', navShown: getComputedStyle(document.querySelector('nav[aria-label="Main"] ul, nav[aria-label="Main"]')).display !== 'none' })`);
  out.menu = { opened, tabStops, backStops, afterEsc, afterClose, afterLink, afterWiden, console: log.console, errors: log.errors };

  // 3. Desktop keyboard order: the visible focus on every stop of the homepage.
  await load(BASE + '/', 1440);
  const stops = [];
  for (let i = 0; i < 40; i++) {
    await TAB();
    const a = await evalJs(ACTIVE);
    if (!a || a.tag === 'BODY') break;
    stops.push(a);
    if (stops.length > 1 && a.text === stops[0].text && a.tag === stops[0].tag) break;
  }
  out.desktopTabOrder = stops;

  // 4. Overflow sweep, including widths that stand for 200% and 400% zoom (1280/2, 1440/2, 1280/4).
  const widths = [320, 360, 375, 390, 414, 480, 600, 640, 720, 767, 768, 820, 900, 1000, 1023, 1024, 1100, 1200, 1279, 1280, 1366, 1439, 1440, 1600, 1920];
  out.overflow = [];
  for (const w of widths) {
    for (const [, p] of PAGES) {
      await load(BASE + p, w);
      const f = await evalJs(`({ sw: document.documentElement.scrollWidth, cw: document.documentElement.clientWidth,
        wide: [...document.querySelectorAll('body *')].filter(e => { const r = e.getBoundingClientRect(); return r.width && (r.right > ${w} + 0.5 || r.left < -0.5) && !e.closest('dialog:not([open])') && getComputedStyle(e).position !== 'fixed'; }).slice(0, 5).map(e => e.tagName + '.' + [...e.classList].join('.')) })`);
      out.overflow.push({ width: w, page: p, status: log.status, overflowX: f.sw > w || f.cw > w, scrollWidth: f.sw, offenders: f.wide });
    }
  }

  // 5. Structure: landmarks, headings, images, link targets.
  for (const [label, p] of PAGES) {
    await load(BASE + p, 1440);
    out['structure_' + label] = await evalJs(`(() => ({
      lang: document.documentElement.lang,
      landmarks: { header: document.querySelectorAll('header').length, nav: [...document.querySelectorAll('nav')].map(n => n.getAttribute('aria-label')), main: document.querySelectorAll('main').length, footer: document.querySelectorAll('footer').length },
      headings: [...document.querySelectorAll('h1,h2,h3,h4')].map(h => h.tagName + ' ' + h.textContent.trim().replace(/\\s+/g, ' ')),
      imagesNoAlt: [...document.images].filter(i => !i.hasAttribute('alt')).length,
      imageAlts: [...document.images].filter(i => i.alt).map(i => i.alt),
      links: [...document.querySelectorAll('a[href]')].map(a => a.getAttribute('href')),
      ids: (() => { const s = {}; document.querySelectorAll('[id]').forEach(e => s[e.id] = (s[e.id] || 0) + 1); return Object.keys(s).filter(k => s[k] > 1); })(),
    }))()`);
    // Targets smaller than 24 px fail WCAG 2.2 AA (2.5.8); the product goal is 44 px.
    for (const w of [1440, 1024, 768, 390, 320]) {
      await setViewport(w);
      await sleep(200);
      out[`targets_${label}_${w}`] = await evalJs(`[...document.querySelectorAll('a[href],button,summary')].filter(e => { const r = e.getBoundingClientRect(); return r.width && r.height && !e.closest('dialog:not([open])'); }).map(e => { const r = e.getBoundingClientRect(); return { el: e.tagName + ' ' + (e.textContent || '').trim().replace(/\\s+/g, ' ').slice(0, 30), w: Math.round(r.width), h: Math.round(r.height) }; }).filter(t => t.h < 44 || t.w < 44)`);
    }
  }

  // 5b. "On this page" (W-03 to W-05): a link moves to its section and the heading is in view.
  out.toc = [];
  for (const w of [1440, 390]) {
    await load(BASE + '/privacy.php', w);
    const links = await evalJs(`[...document.querySelectorAll('.ps-document__toc a')].map(a => a.getAttribute('href'))`);
    for (const href of [links[0], links[links.length - 1]]) {
      await evalJs(`document.querySelector('.ps-document__toc a[href="${href}"]').focus()`);
      await ENTER();
      await sleep(400);
      out.toc.push({ width: w, href, ...(await evalJs(`(() => { const t = document.querySelector(location.hash); const r = t ? t.getBoundingClientRect() : null; return { hash: location.hash, inView: !!r && r.top >= -1 && r.top < innerHeight }; })()`)) });
    }
  }

  // 6. Contrast of text on solid backgrounds (text on photos needs review by eye).
  out.contrastPages = {};
  for (const [label, p] of [['W-02', '/help.php'], ['W-03', '/privacy.php']]) {
    await load(BASE + p, 1440);
    out.contrastPages[label] = await evalJs(CONTRAST);
  }
  await load(BASE + '/', 1440);
  await evalJs(SETTLE);
  out.contrast = await evalJs(CONTRAST);

  // 7. Reduced motion and forced colours.
  await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
  await load(BASE + '/', 390);
  out.reducedMotion = await evalJs(`[...document.querySelectorAll('*')].filter(e => { const cs = getComputedStyle(e); return parseFloat(cs.transitionDuration) > 0.01 || (cs.animationName !== 'none' && parseFloat(cs.animationDuration) > 0.01); }).map(e => e.tagName + '.' + [...e.classList].join('.')).slice(0, 10)`);
  out.scrollBehaviour = await evalJs(`getComputedStyle(document.documentElement).scrollBehavior`);
  await send('Emulation.setEmulatedMedia', { features: [{ name: 'forced-colors', value: 'active' }] });
  for (const [name, p, w] of [['W-01-forced-colors', '/', 1440], ['W-06-forced-colors', NF, 390], ['W-02-forced-colors', '/help.php', 1440], ['W-03-forced-colors', '/privacy.php', 390]]) {
    await load(BASE + p, w);
    await evalJs(SETTLE);
    const s = await send('Page.captureScreenshot', { format: 'jpeg', quality: 80 });
    writeFileSync(join(outDir, `${name}-${w}.jpg`), Buffer.from(s.data, 'base64'));
  }
  out.forcedColorsFocus = await (async () => { await TAB(); await TAB(); return evalJs(ACTIVE); })();
  await send('Emulation.setEmulatedMedia', { features: [] });
  return out;
}

// Text on photos: hide the text, capture the photo and scrim behind each text box as PNG.
// tools/design/scrim_contrast.ps1 then finds the lightest pixel behind the white text.
async function scrim() {
  const out = [];
  // The page CSP refuses inline styles (as it should); this measurement alone bypasses it.
  await send('Page.setBypassCSP', { enabled: true });
  const targets = `[['.ps-header .ps-logo > .ps-display', 'logo'], ['.ps-hero h1', 'h1'], ['.ps-hero p', 'lead'], ['.ps-header nav a', 'nav']]`;
  for (const w of [1440, 1280, 1180, 1100, 1024, 900, 768, 390, 320]) {
    await load(BASE + '/', w);
    await evalJs(SETTLE);
    const boxes = await evalJs(`${targets}.flatMap(([sel, name]) => [...document.querySelectorAll(sel)].filter(e => e.getClientRects().length && !e.closest('dialog')).map((e, i) => { const r = e.getBoundingClientRect(); return { name: name + i, x: r.x, y: r.y + scrollY, width: r.width, height: r.height, color: getComputedStyle(e).color }; }))`);
    await evalJs(`(() => { const s = document.createElement('style'); s.textContent = '.ps-hero *, .ps-header * { color: transparent !important; } .ps-header img, .ps-hero .ps-btn, .ps-header .ps-btn, .ps-menu-button { visibility: hidden !important; }'; document.head.append(s); return true; })()`);
    await sleep(200);
    for (const b of boxes) {
      const shot = await send('Page.captureScreenshot', { format: 'png', clip: { x: b.x, y: b.y, width: b.width, height: b.height, scale: 1 }, captureBeyondViewport: true });
      const file = join(outDir, `scrim-${w}-${b.name}.png`);
      writeFileSync(file, Buffer.from(shot.data, 'base64'));
      out.push({ width: w, ...b, file });
    }
  }
  return out;
}

let result;
try {
  if (mode === 'scrim') {
    result = await scrim();
  } else if (mode === 'capture') {
    result = [];
    for (const w of [1440, 1280, 1024, 768, 390, 320]) result.push(await capture('W-01', '/', w));
    for (const w of [1440, 1280, 1024, 768, 390, 320]) result.push(await capture('W-02', '/help.php', w));
    for (const [name, path] of PAGES.slice(2, 5)) for (const w of [1440, 768, 390]) result.push(await capture(name, path, w));
    for (const w of [1440, 390]) result.push(await capture('W-06', NF, w));
  } else {
    result = await checks();
  }
  process.stdout.write(JSON.stringify(result, null, 1) + '\n');
} finally {
  ws.close();
  chrome.kill();
  await sleep(500);
  try { rmSync(profile, { recursive: true, force: true }); } catch { /* Chromium may still hold the folder */ }
}
