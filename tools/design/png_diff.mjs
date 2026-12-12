#!/usr/bin/env node
// Pixel comparison for design baselines. No dependencies (Node >= 18, built-in zlib).
// Supports 8-bit, non-interlaced PNG (greyscale, RGB, palette, grey+alpha, RGBA) — what Figma exports.
//
// Usage:
//   node tools/design/png_diff.mjs <baselineDir> <candidateDir> [--delta=8] [--max-pct=0.1] [--map=new.png:old.png,...]
//
//   --delta    per-channel difference (0–255) above which a pixel counts as changed. Default 8,
//              which absorbs anti-aliasing/rasteriser noise but catches any real colour change
//              (the smallest step between adjacent approved tokens is larger than 8).
//   --max-pct  maximum share of changed pixels (percent) for a PASS. Default 0.1.
//   --map      candidate-to-baseline filename pairs when names differ.
//
// Exit code 0 = all compared files pass; 1 = any failure, size mismatch or missing baseline.
// Policy: docs/design-system/PHASE_1_PLAN.md §9 (Validation and visual regression).
import fs from 'node:fs';
import path from 'node:path';
import zlib from 'node:zlib';
import crypto from 'node:crypto';

function decode(file) {
  const buf = fs.readFileSync(file);
  let pos = 8, w, h, depth, ctype, interlace, plte = null; const idat = [];
  while (pos < buf.length) {
    const len = buf.readUInt32BE(pos), type = buf.toString('ascii', pos + 4, pos + 8);
    const data = buf.subarray(pos + 8, pos + 8 + len);
    if (type === 'IHDR') { w = data.readUInt32BE(0); h = data.readUInt32BE(4); depth = data[8]; ctype = data[9]; interlace = data[12]; }
    else if (type === 'PLTE') plte = data;
    else if (type === 'IDAT') idat.push(data);
    else if (type === 'IEND') break;
    pos += 12 + len;
  }
  if (depth !== 8 || interlace !== 0) throw new Error(`${file}: unsupported PNG (depth ${depth}, interlace ${interlace})`);
  const ch = { 0: 1, 2: 3, 3: 1, 4: 2, 6: 4 }[ctype];
  const raw = zlib.inflateSync(Buffer.concat(idat));
  const stride = w * ch, out = Buffer.alloc(w * h * 4);
  let prev = Buffer.alloc(stride);
  for (let y = 0; y < h; y++) {
    const f = raw[y * (stride + 1)];
    const line = Buffer.from(raw.subarray(y * (stride + 1) + 1, (y + 1) * (stride + 1)));
    for (let i = 0; i < stride; i++) {
      const a = i >= ch ? line[i - ch] : 0, b = prev[i], c = i >= ch ? prev[i - ch] : 0;
      let v = line[i];
      if (f === 1) v += a;
      else if (f === 2) v += b;
      else if (f === 3) v += (a + b) >> 1;
      else if (f === 4) { const p = a + b - c, pa = Math.abs(p - a), pb = Math.abs(p - b), pc = Math.abs(p - c); v += (pa <= pb && pa <= pc) ? a : (pb <= pc ? b : c); }
      line[i] = v & 255;
    }
    for (let x = 0; x < w; x++) {
      const o = (y * w + x) * 4, s = x * ch;
      if (ctype === 6) line.copy(out, o, s, s + 4);
      else if (ctype === 2) { out[o] = line[s]; out[o + 1] = line[s + 1]; out[o + 2] = line[s + 2]; out[o + 3] = 255; }
      else if (ctype === 0) { out[o] = out[o + 1] = out[o + 2] = line[s]; out[o + 3] = 255; }
      else if (ctype === 4) { out[o] = out[o + 1] = out[o + 2] = line[s]; out[o + 3] = line[s + 1]; }
      else if (ctype === 3) { const k = line[s] * 3; out[o] = plte[k]; out[o + 1] = plte[k + 1]; out[o + 2] = plte[k + 2]; out[o + 3] = 255; }
    }
    prev = line;
  }
  return { w, h, px: out };
}

const args = process.argv.slice(2);
const opt = Object.fromEntries(args.filter(a => a.startsWith('--')).map(a => a.slice(2).split('=')));
const [baseDir, candDir] = args.filter(a => !a.startsWith('--'));
if (!baseDir || !candDir) { console.error('Usage: node tools/design/png_diff.mjs <baselineDir> <candidateDir> [--delta=8] [--max-pct=0.1] [--map=a.png:b.png]'); process.exit(2); }
const delta = Number(opt.delta ?? 8), maxPct = Number(opt['max-pct'] ?? 0.1);
const map = Object.fromEntries((opt.map || '').split(',').filter(Boolean).map(p => p.split(':')));
const sha = f => crypto.createHash('sha256').update(fs.readFileSync(f)).digest('hex');

let failed = false;
for (const f of fs.readdirSync(candDir).filter(n => n.toLowerCase().endsWith('.png')).sort()) {
  const cf = path.join(candDir, f), bf = path.join(baseDir, map[f] || f);
  if (!fs.existsSync(bf)) { console.log(`MISSING  ${f} (no baseline)`); failed = true; continue; }
  if (sha(cf) === sha(bf)) { console.log(`IDENTICAL ${f}`); continue; }
  const a = decode(cf), b = decode(bf);
  if (a.w !== b.w || a.h !== b.h) { console.log(`SIZE     ${f}: ${a.w}x${a.h} vs baseline ${b.w}x${b.h}`); failed = true; continue; }
  let changed = 0, max = 0;
  for (let i = 0; i < a.px.length; i += 4) {
    const d = Math.max(Math.abs(a.px[i] - b.px[i]), Math.abs(a.px[i + 1] - b.px[i + 1]), Math.abs(a.px[i + 2] - b.px[i + 2]), Math.abs(a.px[i + 3] - b.px[i + 3]));
    if (d > max) max = d;
    if (d > delta) changed++;
  }
  const pct = 100 * changed / (a.w * a.h);
  const ok = pct <= maxPct;
  if (!ok) failed = true;
  console.log(`${ok ? 'PASS    ' : 'FAIL    '} ${f}: ${changed} px over delta ${delta} (${pct.toFixed(4)}%, limit ${maxPct}%), max channel delta ${max}`);
}
process.exit(failed ? 1 : 0);
