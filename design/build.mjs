// FigCraft mockups, v2: "Sogan Atelier" (Hallmark Atelier material, earth palette, indigo as the one cool signal).
// Run: node design/build.mjs   -> design/batik-mockups.figcraft and design/png/*.png
import { writeFileSync, mkdirSync } from 'node:fs';
import { spawnSync } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const HERE = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(HERE, '..');
const CLI = 'C:/Program Files/ArtCraft/FigCraft/figcraft-cli.exe';
const posix = (p) => p.replace(/\\/g, '/');

// ---------- tokens ----------
const P = {
  paper: '#F2ECE3', paper2: '#EAE2D6', paper3: '#DFD5C5', ink: '#2B1F18', ink2: '#4A3B31', muted: '#76675A',
  rule: '#D2C7B8', card: '#FAF7F1', cardEdge: '#E3DACB', pencil: '#8A7F74', signal: '#2C3A5A', lit: '#FFFFFF',
};
const DYE = {
  sogan: { name: 'Sogan', cloth: '#6B4A32', line: '#EFE3CF', tint: '#D9C8B4' },
  indigo: { name: 'Indigo', cloth: '#2F3F66', line: '#E9E4D6', tint: '#C9D0DE' },
  secang: { name: 'Secang', cloth: '#9E4B36', line: '#F2E4D2', tint: '#E3C6B8' },
  kunyit: { name: 'Kunyit', cloth: '#B98A2E', line: '#F6EBCB', tint: '#EBDDB6' },
};
const DISP = 'Garamond', BODY = 'Lato', HAND = 'Ink Free';
const CW = { [DISP]: 0.40, [BODY]: 0.5, [HAND]: 0.46 };
const X0 = 64, CONT = 1312; // 12 columns of 80 with 32 gaps
const colX = (n) => X0 + (n - 1) * 112; const span = (n) => n * 80 + (n - 1) * 32;

// ---------- seeded randomness ----------
function rng(seed) { let a = seed >>> 0; return () => { a |= 0; a = (a + 0x6d2b79f5) | 0; let t = Math.imul(a ^ (a >>> 15), 1 | a); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; }; }
const jit = (r, a) => (r() - 0.5) * 2 * a;
const f1 = (n) => Math.round(n * 10) / 10;

// ---------- primitives ----------
const R = (x, y, w, h, fill, o = {}) => ({ type: 'rectangle', x, y, width: w, height: h, name: o.name, props: { fill: fill ?? 'none', cornerRadius: o.r ?? 0, ...(o.stroke ? { stroke: o.stroke, strokeWeight: o.sw ?? 1 } : {}), ...(o.opacity != null ? { opacity: o.opacity } : {}), ...(o.effects ? { effects: o.effects } : {}), ...(o.rot ? { rotation: o.rot } : {}) } });
const E = (x, y, w, h, o = {}) => ({ type: 'ellipse', x, y, width: w, height: h, name: o.name, props: { fill: o.fill ?? 'none', ...(o.stroke ? { stroke: o.stroke, strokeWeight: o.sw ?? 1.5 } : {}), ...(o.opacity != null ? { opacity: o.opacity } : {}), ...(o.effects ? { effects: o.effects } : {}) } });
const L = (x, y, len, o = {}) => ({ type: 'line', x, y, width: len, name: o.name, props: { stroke: o.stroke ?? P.rule, strokeWeight: o.sw ?? 1, ...(o.rot ? { rotation: o.rot } : {}), ...(o.opacity != null ? { opacity: o.opacity } : {}) } });
const V = (d, o = {}) => ({ type: 'vector', x: 0, y: 0, path: d, closed: !!o.closed, name: o.name, props: { fill: o.fill ?? 'none', stroke: o.stroke ?? P.ink, strokeWeight: o.sw ?? 2, strokeCap: 'round', strokeJoin: 'round', ...(o.profile ? { widthProfile: o.profile } : {}), ...(o.opacity != null ? { opacity: o.opacity } : {}) } });
function textH(str, size, lh, w, font) { const cw = (CW[font] ?? 0.5) * size; return String(str).split('\n').reduce((n, p) => n + Math.max(1, Math.ceil((p.length * cw) / w)), 0) * lh; }
const T = (x, y, w, str, o = {}) => { const size = o.size ?? 17, font = o.font ?? BODY, lh = o.lh ?? Math.round(size * (font === DISP ? 1.12 : 1.5)); return { type: 'text', x, y, width: w, text: str, name: o.name ?? String(str).split('\n')[0].slice(0, 40), props: { fontSize: size, fontFamily: font, fontWeight: o.weight ?? 400, fill: o.color ?? P.ink, lineHeight: lh, ...(o.align ? { textAlign: o.align } : {}), ...(o.ls != null ? { letterSpacing: o.ls } : {}), ...(o.rot ? { rotation: o.rot } : {}), ...(o.opacity != null ? { opacity: o.opacity } : {}) }, _h: textH(str, size, lh, w, font) }; };
const F = (x, y, w, h, children, o = {}) => ({ type: 'frame', x, y, width: w, height: h, name: o.name, props: { fill: o.fill ?? 'none', ...(o.clip ? { clip: true } : {}), ...(o.r ? { cornerRadius: o.r } : {}), ...(o.rot ? { rotation: o.rot } : {}), ...(o.effects ? { effects: o.effects } : {}), ...(o.stroke ? { stroke: o.stroke, strokeWeight: o.sw ?? 1 } : {}) }, children });
const SHADOW = [{ type: 'dropShadow', offset: [0, 1], radius: 1, color: '#2B1F1814' }, { type: 'dropShadow', offset: [3, 8], radius: 14, spread: -6, color: '#2B1F1824' }, { type: 'dropShadow', offset: [14, 34], radius: 54, spread: -26, color: '#2B1F184D' }];
const SHADOW_S = [{ type: 'dropShadow', offset: [0, 1], radius: 1, color: '#2B1F1814' }, { type: 'dropShadow', offset: [2, 6], radius: 10, spread: -4, color: '#2B1F1830' }];
const PRESS = [{ type: 'innerShadow', offset: [1, 2], radius: 3, color: '#2B1F1826' }];

// ---------- hand drawing (the maker's line, stand-in) ----------
function petalPath(r, cx, cy, ang, len, wd) {
  const d = [Math.sin(ang), -Math.cos(ang)], n = [Math.cos(ang), Math.sin(ang)];
  const pt = (a, b) => [cx + d[0] * a + n[0] * b, cy + d[1] * a + n[1] * b];
  const j = () => jit(r, len * 0.05);
  const p1 = pt(len * 0.3 + j(), wd * 1.1 + j()), p2 = pt(len * 0.88 + j(), wd * 1.05 + j()), tip = pt(len + j(), j());
  const p3 = pt(len * 0.86 + j(), -wd * 1.05 + j()), p4 = pt(len * 0.3 + j(), -wd * 1.1 + j());
  const s = (p) => `${f1(p[0])} ${f1(p[1])}`;
  return `M ${f1(cx)} ${f1(cy)} C ${s(p1)}, ${s(p2)}, ${s(tip)} C ${s(p3)}, ${s(p4)}, ${f1(cx)} ${f1(cy)} Z`;
}
function hibiscus(r, cx, cy, R0, col, sw = 2.4, rot0 = 0) {
  const out = [];
  for (let i = 0; i < 5; i++) {
    const ang = ((i * 72 + rot0) * Math.PI) / 180 + jit(r, 0.12), len = R0 * (0.92 + r() * 0.18), wd = R0 * (0.34 + r() * 0.1);
    out.push(V(petalPath(r, cx, cy, ang, len, wd), { closed: true, stroke: col, sw: sw + r() * 0.8 }));
    const vx = cx + Math.sin(ang) * len * 0.62, vy = cy - Math.cos(ang) * len * 0.62;
    out.push(V(`M ${f1(cx + Math.sin(ang) * len * 0.12)} ${f1(cy - Math.cos(ang) * len * 0.12)} Q ${f1(cx + Math.sin(ang) * len * 0.4 + jit(r, 4))} ${f1(cy - Math.cos(ang) * len * 0.4 + jit(r, 4))}, ${f1(vx)} ${f1(vy)}`, { stroke: col, sw: 1.3, profile: 'taper' }));
  }
  const sa = ((rot0 + 20) * Math.PI) / 180;
  const ex = cx + Math.sin(sa) * R0 * 1.15, ey = cy - Math.cos(sa) * R0 * 1.15;
  out.push(V(`M ${f1(cx)} ${f1(cy)} Q ${f1(cx + Math.sin(sa + 0.5) * R0 * 0.6)} ${f1(cy - Math.cos(sa + 0.5) * R0 * 0.6)}, ${f1(ex)} ${f1(ey)}`, { stroke: col, sw: 2, profile: 'taper' }));
  out.push(E(ex - 4, ey - 4, 8, 8, { fill: col }));
  for (let i = 0; i < 5; i++) { const a = sa + (i - 2) * 0.3; out.push(E(ex + Math.sin(a) * 14 - 2.5, ey - Math.cos(a) * 14 - 2.5, 5, 5, { fill: col })); }
  out.push(E(cx - R0 * 0.1, cy - R0 * 0.1, R0 * 0.2, R0 * 0.2, { stroke: col, sw: 1.6 }));
  return out;
}
function leafShape(r, x, y, len, ang, col, sw = 2) {
  const d = [Math.sin(ang), -Math.cos(ang)], n = [Math.cos(ang), Math.sin(ang)], w = len * 0.22;
  const pt = (a, b) => `${f1(x + d[0] * a + n[0] * b + jit(r, 1.5))} ${f1(y + d[1] * a + n[1] * b + jit(r, 1.5))}`;
  return [V(`M ${pt(0, 0)} C ${pt(len * 0.3, w)}, ${pt(len * 0.75, w * 0.9)}, ${pt(len, 0)} C ${pt(len * 0.75, -w * 0.9)}, ${pt(len * 0.3, -w)}, ${pt(0, 0)} Z`, { closed: true, stroke: col, sw }), V(`M ${pt(len * 0.04, 0)} L ${pt(len * 0.86, 0)}`, { stroke: col, sw: 1.2, profile: 'taper' })];
}
function vine(r, x0, y0, x1, y1, col, sw = 2.6, leaves = 6, size = 70) {
  const out = []; const midx = (x0 + x1) / 2, bend = (y1 - y0) * 0.6 + 120;
  out.push(V(`M ${f1(x0)} ${f1(y0)} C ${f1(x0 + (x1 - x0) * 0.3)} ${f1(y0 - bend * 0.5)}, ${f1(midx)} ${f1(y1 + bend * 0.5)}, ${f1(x1)} ${f1(y1)}`, { stroke: col, sw, profile: 'taper' }));
  for (let i = 1; i <= leaves; i++) { const t = i / (leaves + 1); const px = x0 + (x1 - x0) * t, py = y0 + (y1 - y0) * t + Math.sin(t * 6.28) * (bend * 0.15) * (i % 2 ? -1 : 1); out.push(...leafShape(r, px, py, size * (0.8 + r() * 0.4), (i % 2 ? -0.9 : 0.9) + jit(r, 0.3), col, 2)); }
  return out;
}
// A cloth swatch: dyed ground, wax-resist line drawing (stand-in for the maker's work)
function cloth(kind, seed, w, h, dye) {
  const r = rng(seed), d = DYE[dye], col = d.line;
  const k = [R(0, 0, w, h, d.cloth, { name: 'Dyed ground' })];
  const m = Math.min(w, h);
  if (kind === 'hibiscus') { k.push(...hibiscus(r, w * 0.5, h * 0.46, m * 0.34, col)); k.push(...leafShape(r, w * 0.5, h * 0.46, m * 0.5, 2.4, col), ...leafShape(r, w * 0.5, h * 0.46, m * 0.46, -2.5, col)); }
  else if (kind === 'repeat') { const n = Math.max(2, Math.round(w / 150)), rows = Math.max(2, Math.round(h / 170)); for (let i = 0; i < n; i++) for (let j = 0; j < rows; j++) { k.push(...hibiscus(r, (i + 0.5 + (j % 2) * 0.5) * (w / n), (j + 0.5) * (h / rows), Math.min(w / n, h / rows) * 0.34, col, 1.8, r() * 72)); } }
  else if (kind === 'vine') { k.push(...vine(r, -10, h * 0.7, w + 10, h * 0.3, col, 3, 7, m * 0.22)); k.push(...hibiscus(r, w * 0.66, h * 0.36, m * 0.16, col, 2)); }
  else if (kind === 'sprig') { k.push(...vine(r, w * 0.15, h * 0.95, w * 0.75, h * 0.1, col, 3, 5, m * 0.3)); k.push(...hibiscus(r, w * 0.78, h * 0.14, m * 0.2, col, 2.2)); }
  else if (kind === 'bud') { for (let i = 0; i < 4; i++) k.push(...leafShape(r, w * (0.3 + i * 0.13), h * 0.88, m * 0.7 - i * 30, -0.4 + i * 0.27, col, 2.4)); k.push(...hibiscus(r, w * 0.5, h * 0.3, m * 0.14, col, 2)); }
  else { k.push(...hibiscus(r, w * 0.5, h * 0.5, m * 0.3, col)); }
  return F(0, 0, w, h, k, { clip: true, name: 'Cloth study (stand-in)' });
}
// matted print on cotton: the way every picture slot is shown
function print(x, y, w, h, kind, seed, dye, o = {}) {
  const mat = o.mat ?? Math.round(Math.min(w, h) * 0.07) + 8;
  const k = [R(0, 0, w, h, P.card, { name: 'Cotton mat' }), R(7, 7, w - 14, h - 14, 'none', { stroke: P.cardEdge, name: 'Mat edge' })];
  k.push(F(mat, mat, w - mat * 2, h - mat * 2 - (o.pencil ? 34 : 0), [cloth(kind, seed, w - mat * 2, h - mat * 2 - (o.pencil ? 34 : 0), dye)], { name: 'Picture slot', effects: [{ type: 'innerShadow', offset: [0, 1], radius: 2, color: '#2B1F1840' }] }));
  if (o.pencil) k.push(T(mat + 2, h - mat - 26, w - mat * 2, o.pencil, { size: 15, font: HAND, color: P.pencil, lh: 20 }));
  return F(x, y, w, h, k, { name: o.name ?? 'Matted print', effects: o.flat ? SHADOW_S : SHADOW, rot: o.rot, r: 2 });
}
function wallLabel(x, y, w, name, detail, price, edition) {
  const k = [T(0, 0, w, name, { size: 24, font: DISP, lh: 28 })];
  k.push(T(0, 30, w, detail, { size: 14, color: P.muted, lh: 20 }));
  let yy = 56;
  if (price) k.push(T(0, yy, w * 0.5, price, { size: 20, font: DISP, lh: 26 }));
  if (edition) k.push(T(w * 0.38, yy - 2, w * 0.62, edition, { size: 16, font: HAND, color: P.pencil, lh: 22, align: 'right' }));
  return F(x, y, w, 90, k, { name: `Wall label: ${name}` });
}
// dye strip: slim cotton blotter with a pointed tip and the stain wicking up
function strip(x, y, w, h, dye, o = {}) {
  const d = DYE[dye], tip = w * 0.55;
  const body = `M 0 0 L ${w} 0 L ${w} ${h - tip} L ${w / 2} ${h} L 0 ${h - tip} Z`;
  const k = [{ ...V(body, { closed: true, fill: P.card, stroke: P.cardEdge, sw: 1 }), name: 'Blotter' }];
  k[0].props.effects = SHADOW_S;
  k.push({ ...V(`M ${f1(w * 0.12)} ${f1(h - tip * 0.95)} L ${f1(w * 0.12)} ${f1(h * 0.62)} Q ${f1(w * 0.5)} ${f1(h * 0.55)}, ${f1(w * 0.88)} ${f1(h * 0.62)} L ${f1(w * 0.88)} ${f1(h - tip * 0.95)} L ${f1(w / 2)} ${f1(h - 6)} Z`, { closed: true, fill: d.cloth, stroke: 'none' }), props: { fill: d.cloth, stroke: 'none', opacity: 0.88 } });
  k.push(E(w / 2 - 3, 8, 6, 6, { fill: P.cardEdge, stroke: P.pencil, sw: 0.8 }));
  k.push(T(w / 2 - 6, h * 0.22, h * 0.34, d.name, { size: 14, font: DISP, lh: 16, rot: 0 }));
  return F(x, y, w, h, k, { name: `Dye strip: ${d.name}` });
}

// ---------- components ----------
const ruleHead = (x, y, w) => L(x, y, w, { stroke: P.ink, sw: 1.5 });
function inkLink(x, y, w, label, size = 17) { return F(x, y, w, size + 12, [T(0, 0, w, label, { size, weight: 700, lh: size + 6 }), L(0, size + 8, Math.min(w, label.length * (size * 0.52)), { stroke: P.signal, sw: 2 })], { name: `Link: ${label}` }); }
function btn(x, y, w, label, kind = 'line', h = 52) {
  const filled = kind === 'ink';
  return F(x, y, w, h, [R(0, 0, w, h, filled ? P.ink : 'none', { r: 3, stroke: P.ink, sw: 1.2 }), T(0, (h - 24) / 2, w, label, { size: 16, weight: 700, color: filled ? P.paper : P.ink, align: 'center', lh: 24 })], { name: `Button: ${label}` });
}
function waxLine(d, col = P.ink, sw = 6) { return V(d, { stroke: col, sw, profile: 'taper', name: 'Wax line' }); }
function header(W, active = '') {
  const k = [R(0, 0, W, 32, P.paper2, { name: 'Notice strip' }), T(0, 5, W, 'Delivery across Malaysia. Free shipping over RM200 (placeholder amount).', { size: 13, color: P.ink2, align: 'center', lh: 22 })];
  k.push(R(0, 32, W, 88, P.paper, { name: 'Header' }), L(0, 120, W, { stroke: P.rule }));
  [['Men', 64], ['Women', 130], ['Motifs', 218]].forEach(([n, x]) => { k.push(T(x, 64, 90, n, { size: 16, weight: n === active ? 700 : 400, lh: 24 })); if (n === active) k.push(L(x, 90, n.length * 9, { stroke: P.signal, sw: 2 })); });
  k.push(T(W / 2 - 140, 50, 280, 'Brand Name', { size: 40, font: DISP, lh: 46, align: 'center', name: 'Wordmark' }));
  k.push(waxLine(`M ${W / 2 - 60} 100 C ${W / 2 - 20} 92, ${W / 2 + 20} 106, ${W / 2 + 60} 97`, P.ink, 3));
  k.push(T(W - 340, 64, 100, 'Find us', { size: 16, weight: active === 'Find Us' ? 700 : 400, lh: 24 }));
  k.push(T(W - 250, 64, 80, 'EN / BM', { size: 16, lh: 24 }));
  k.push(T(W - 150, 64, 86, 'Cart (0)', { size: 16, weight: 700, lh: 24, align: 'right' }));
  return k;
}
function whatsapp(W, y) { return F(W - 230, y, 180, 46, [R(0, 0, 180, 46, P.paper, { r: 3, stroke: P.ink, sw: 1.2, effects: SHADOW_S }), T(0, 11, 180, 'Chat on WhatsApp', { size: 15, weight: 700, align: 'center', lh: 24 })], { name: 'WhatsApp button' }); }
function footer(y, W) {
  const H = 560; const k = [R(0, 0, W, H, P.paper3, { name: 'Footer' })];
  k.push(T(X0, 56, 1000, 'Brand Name', { size: 150, font: DISP, lh: 160, name: 'Footer wordmark' }));
  k.push(waxLine(`M ${X0} 232 C 300 214, 460 250, 700 228 S 1000 214, 1180 236`, P.ink, 5));
  [['Shop', ['Men', 'Women', 'Size and care guide']], ['Learn', ['Our story', 'What is batik', 'Motif dictionary']], ['Help', ['Shipping and returns', 'Contact on WhatsApp', 'Bulk orders']]].forEach(([h, items], i) => {
    const cx = colX(1 + i * 2); k.push(T(cx, 290, 220, h, { size: 22, font: DISP, lh: 28 }));
    items.forEach((it, j) => k.push(T(cx, 332 + j * 30, 230, it, { size: 15, color: P.ink2, lh: 22 })));
  });
  k.push(T(colX(8), 290, 300, 'New pieces and pop-up dates', { size: 22, font: DISP, lh: 28 }));
  k.push(T(colX(8), 336, 300, 'Email address', { size: 14, color: P.muted, lh: 20 })); k.push(L(colX(8), 380, 300, { stroke: P.ink })); k.push(inkLink(colX(8) + 200, 394, 100, 'Join'));
  k.push(L(X0, 480, CONT, { stroke: P.rule }));
  k.push(T(X0, 500, 700, 'Pay with FPX online banking, Touch n Go eWallet or GrabPay.', { size: 14, color: P.ink2, lh: 20 }));
  k.push(T(colX(8), 500, 440, 'Pictures are stand-in drawings until the maker sends photographs.', { size: 14, color: P.muted, lh: 20, align: 'right' }));
  return F(0, y, W, H, k, { name: 'Footer' });
}
function card(x, y, w, h, kids, o = {}) {
  return F(x, y, w, h, [R(0, 0, w, h, P.card, { name: 'Card stock' }), R(12, 12, w - 24, h - 24, 'none', { stroke: P.cardEdge, name: 'Inner frame' }), ...kids], { name: o.name ?? 'Card', effects: o.flat ? SHADOW_S : SHADOW, rot: o.rot, r: 2 });
}
function tape(x, y, rot = -8, w = 96) { return R(x, y, w, 28, '#E8DDB8', { name: 'Masking tape', opacity: 0.82, rot, effects: [{ type: 'dropShadow', offset: [0, 1], radius: 2, color: '#2B1F1822' }] }); }
function field(x, y, w, label, value) { return [T(x, y, w, label, { size: 14, color: P.muted, lh: 20 }), L(x, y + 54, w, { stroke: P.ink }), T(x, y + 26, w, value ?? '', { size: 17, lh: 24, color: value ? P.ink : P.pencil })]; }
function pressed(x, y, w, h, label, sel, sold) {
  return F(x, y, w, h, [R(0, 0, w, h, sel ? P.paper2 : P.card, { r: 3, stroke: sel ? P.ink : P.cardEdge, sw: sel ? 1.2 : 1, effects: sel || sold ? PRESS : [] }), T(0, (h - 24) / 2, w, label, { size: 16, weight: 700, align: 'center', lh: 24, color: sold ? P.pencil : P.ink }), ...(sold ? [L(6, h - 6, w - 12, { stroke: P.pencil, rot: -(Math.atan((h - 12) / (w - 12)) * 180 / Math.PI) })] : [])], { name: `Choice: ${label}` });
}
const dyes = ['sogan', 'indigo', 'secang', 'kunyit'];
const KINDS = ['hibiscus', 'repeat', 'vine', 'sprig', 'bud'];

const frames = []; const add = (f) => frames.push(f);
const page = (name, W, H, kids) => add(F(0, 0, W, H, [R(0, 0, W, H, P.paper, { name: 'Paper' }), ...kids], { name, clip: true }));

// ===== 00 design system =====
{
  const W = 1440, k = [];
  k.push(T(X0, 56, 1000, 'Sogan Atelier', { size: 84, font: DISP, lh: 92 }));
  k.push(T(X0, 160, 620, 'A maker\u2019s catalogue held in still air: limewash paper, umber ink, hairlines, cotton card with a lit edge, and one hand-drawn line. Every picture here is a stand-in for the maker\u2019s own work, and no craft claim is final until he confirms it.', { size: 17, color: P.ink2, lh: 26 }));
  const sw = [['Paper', P.paper], ['Paper, second', P.paper2], ['Paper, third', P.paper3], ['Umber ink', P.ink], ['Indigo, the one signal', P.signal], ['Cotton card', P.card]];
  sw.forEach(([n, c], i) => { const dark = ['#2B1F18', '#2C3A5A'].includes(c); k.push(F(X0 + i * 218, 300, 200, 120, [R(0, 0, 200, 120, c, { r: 2, stroke: P.rule }), T(14, 78, 176, n, { size: 14, color: dark ? P.paper : P.ink, lh: 18, weight: 700 }), T(14, 98, 170, c, { size: 13, color: dark ? P.paper : P.muted, lh: 16 })], { name: `Swatch: ${n}` })); });
  k.push(T(X0, 450, 600, 'The dyes (colourways)', { size: 30, font: DISP, lh: 36 }));
  dyes.forEach((d, i) => k.push(strip(X0 + i * 96, 500, 74, 240, d)));
  k.push(T(X0 + 420, 500, 230, 'Used for colourway choosers and cloth swatches. Terracotta and ochre appear only as dye, never as a button colour.', { size: 16, color: P.ink2, lh: 24 }));
  k.push(T(colX(7), 450, 600, 'Type', { size: 30, font: DISP, lh: 36 }));
  k.push(T(colX(7), 500, 640, 'Batik with a story in every line.', { size: 74, font: DISP, lh: 78 }));
  k.push(T(colX(7), 660, 600, 'Display: Fraunces Light (stand-in Garamond). Body: a clean humanist sans (Lato here). Pencilled notes: Caveat (stand-in Ink Free).', { size: 16, color: P.ink2, lh: 24 }));
  k.push(T(colX(7), 740, 400, 'One of three, in pencil.', { size: 24, font: HAND, color: P.pencil, lh: 30 }));
  k.push(T(X0, 800, 700, 'Cotton card, buttons and the wax line', { size: 30, font: DISP, lh: 36 }));
  k.push(card(X0, 860, 360, 190, [T(32, 34, 296, 'Kemeja Bunga Raya', { size: 28, font: DISP, lh: 32 }), T(32, 76, 296, 'Cotton batik, size M', { size: 14, color: P.muted, lh: 20 }), T(32, 112, 150, 'RM 309', { size: 22, font: DISP, lh: 28 }), T(190, 112, 140, '1 of 3', { size: 17, font: HAND, color: P.pencil, lh: 22, align: 'right' })], { name: 'Hang tag sample' }));
  k.push(btn(X0 + 420, 860, 220, 'Add to cart', 'ink'), btn(X0 + 420, 930, 220, 'Shop women', 'line'));
  k.push(inkLink(X0 + 420, 1000, 260, 'Read the motif dictionary'));
  k.push(waxLine(`M ${X0 + 700} 960 C ${X0 + 800} 900, ${X0 + 900} 1020, ${X0 + 1020} 950 S ${X0 + 1200} 900, ${X0 + 1260} 960`, P.ink, 7));
  k.push(T(X0 + 700, 1000, 560, 'The wax line is the page\u2019s signature: one tapered stroke that joins sections, the way a canting draws.', { size: 15, color: P.muted, lh: 22 }));
  k.push(L(X0, 1100, CONT));
  k.push(T(X0, 1120, 1200, 'Rules: no filled colour buttons, ink fill only for the main action; radius 3 px; indigo under 4% of a screen (underlines, small marks); labels in sentence case; contrast of ink on paper is above 13:1 and indigo on paper above 9:1.', { size: 15, color: P.muted, lh: 22 }));
  page('00 Design system', W, 1220, k);
}

// ===== 01 home desktop =====
{
  const W = 1440, k = [...header(W)];
  let y = 120;
  k.push(R(0, 121, W, 800, P.paper2, { name: 'Hero field', opacity: 0.55 }));
  k.push(T(X0, 190, 640, 'Batik with\na story in\nevery line.', { size: 112, font: DISP, lh: 104, name: 'Hero headline', ls: -1.5 }));
  k.push(T(X0, 560, 520, 'Men\u2019s and women\u2019s batik, delivered to your door.', { size: 21, color: P.ink2, lh: 32 }));
  k.push(btn(X0, 620, 190, 'Shop men', 'ink'), btn(X0 + 210, 620, 190, 'Shop women', 'line'));
  k.push(T(X0, 700, 560, 'Draft line. Craft claims to be confirmed by the maker.', { size: 20, font: HAND, color: P.pencil, lh: 28 }));
  dyes.forEach((d, i) => k.push(strip(752 + i * 50, 180 + i * 8, 62, 330 - i * 14, d)));
  k.push(print(840, 168, 520, 680, 'hibiscus', 11, 'indigo', { rot: -1.6, pencil: 'Stand-in cloth study. 1 of 3.', name: 'Hero print' }));
  k.push(tape(1070, 150, 3), tape(820, 640, -58, 80));
  k.push(waxLine(`M ${X0} 860 C 260 800, 470 910, 720 850 S 1120 880, 1300 900 S 1420 960, 1440 930`, P.ink, 7));
  y = 1000;
  k.push(T(X0, y, span(10), 'Shirts for men, tops and dresses for women. Sized S to XXL and delivered across Malaysia.', { size: 60, font: DISP, lh: 66, name: 'Statement' }));
  y += 230;
  k.push(print(X0, y, 640, 700, 'sprig', 23, 'sogan', { name: 'Men print' }));
  k.push(print(colX(8), y + 120, 480, 620, 'vine', 31, 'secang', { name: 'Women print' }));
  k.push(T(X0 + 40, y + 700 - 170, 560, 'Men', { size: 96, font: DISP, lh: 100, color: P.paper, name: 'Men word' }));
  k.push(T(colX(8) + 40, y + 120 + 620 - 170, 400, 'Women', { size: 96, font: DISP, lh: 100, color: P.paper, name: 'Women word' }));
  k.push(wallLabel(X0, y + 730, 400, 'Men', 'Shirts, short and long sleeve', null, null)); k.push(inkLink(X0, y + 810, 160, 'Shop men'));
  k.push(wallLabel(colX(8), y + 770, 400, 'Women', 'Tops and dresses', null, null)); k.push(inkLink(colX(8), y + 850, 160, 'Shop women'));
  y += 960;
  k.push(ruleHead(X0, y, CONT));
  k.push(T(X0, y + 28, 700, 'New this month', { size: 54, font: DISP, lh: 60 }));
  k.push(inkLink(colX(10), y + 48, 240, 'See all pieces'));
  y += 130;
  const items = [['Kemeja Bunga Raya', 'Men, cotton batik', 'RM 289', 'hibiscus', 'sogan', '1 of 3'], ['Kemeja Awan', 'Men, cotton batik', 'RM 289', 'vine', 'indigo', ''], ['Gaun Sirih', 'Women, dress', 'RM 359', 'sprig', 'secang', '1 of 1'], ['Blaus Tanjung', 'Women, top', 'RM 229', 'repeat', 'kunyit', ''], ['Kemeja Rebung', 'Men, cotton batik', 'RM 269', 'bud', 'indigo', '']];
  items.forEach((it, i) => { const x = X0 + i * 304; k.push(print(x, y + (i % 2) * 28, 264, 340, it[3], 40 + i, it[4], { flat: true, name: `Print: ${it[0]}` })); k.push(wallLabel(x, y + (i % 2) * 28 + 360, 264, it[0], it[1], it[2], it[5])); });
  y += 560;
  k.push(R(0, y, W, 760, P.paper3, { name: 'Dye band', opacity: 0.6 }));
  k.push(T(X0, y + 70, span(5), 'Choose by dye', { size: 60, font: DISP, lh: 66 }));
  k.push(T(X0, y + 160, 440, 'Each colourway is a different bath. Pick one and see the pieces made in it.', { size: 18, color: P.ink2, lh: 28 }));
  k.push(L(X0, y + 280, 620, { stroke: P.ink, sw: 2 }));
  dyes.forEach((d, i) => { const dropped = i === 1; k.push(strip(X0 + 60 + i * 140, y + 284 + (dropped ? 70 : 0), 62, 320, d)); });
  k.push(print(colX(8), y + 90, 420, 520, 'repeat', 61, 'indigo', { name: 'Indigo print' }));
  k.push(wallLabel(colX(8), y + 636, 420, 'Indigo', 'Shirts and tops made in this dye', null, null));
  y += 760;
  y += 120;
  k.push(print(X0, y, span(7), 700, 'hibiscus', 77, 'secang', { pencil: 'The maker\u2019s drawing goes here.', name: 'Motif plate' }));
  k.push(T(colX(9), y + 30, span(4), 'The hibiscus, line by line', { size: 54, font: DISP, lh: 60 }));
  const para = ['Bunga raya is Malaysia\u2019s national flower.', 'Each motif has its own page with what', 'it means and how it is drawn. Draft', 'text, to confirm with the maker.'];
  k.push(T(colX(9), y + 216, 60, 'B', { size: 84, font: DISP, lh: 70, color: P.signal }));
  para.forEach((l, i) => k.push(T(colX(9) + (i < 2 ? 56 : 0), y + 226 + i * 28, span(4) - (i < 2 ? 56 : 0), l, { size: 18, lh: 28, color: P.ink2 })));
  k.push(inkLink(colX(9), y + 370, 300, 'Read the motif dictionary'));
  y += 700 + 140;
  k.push(ruleHead(X0, y, CONT));
  k.push(T(X0, y + 36, span(4), 'Find us at a mall near you', { size: 54, font: DISP, lh: 58 }));
  k.push(T(X0, y + 210, span(4), 'Pop-up dates are set by the maker. Sample data below.', { size: 17, color: P.muted, lh: 26 }));
  const pops = [['12 to 18 Jan', 'Mid Valley Megamall', 'Kuala Lumpur', 'Next'], ['2 to 8 Feb', 'Gurney Plaza', 'Penang', ''], ['20 to 26 Feb', 'Aeon Tebrau City', 'Johor Bahru', ''], ['Dates to come', 'Kota Kinabalu', 'Sabah', '']];
  pops.forEach((p, i) => { const py = y + 36 + i * 98; if (i) k.push(L(colX(5), py, span(8), { stroke: P.rule })); const muted = i === 3; k.push(T(colX(5), py + 28, 220, p[0], { size: 28, font: DISP, lh: 34, color: muted ? P.muted : P.ink })); k.push(T(colX(7) + 40, py + 28, 360, p[1], { size: 28, font: DISP, lh: 34, color: muted ? P.muted : P.ink })); k.push(T(colX(11), py + 36, 240, p[2], { size: 16, color: P.muted, lh: 24 })); if (p[3]) k.push(F(colX(5), py + 66, 60, 24, [T(0, 0, 60, 'Next', { size: 14, weight: 700, color: P.signal, lh: 20 }), L(0, 22, 36, { stroke: P.signal, sw: 2 })], { name: 'Next marker' })); });
  k.push(L(colX(5), y + 36 + 4 * 98, span(8), { stroke: P.rule }));
  k.push(inkLink(colX(5), y + 36 + 4 * 98 + 28, 300, 'See all pop-up dates'));
  y += 36 + 4 * 98 + 140;
  k.push(footer(y, W)); y += 560;
  k.push(whatsapp(W, 820));
  page('01 Home desktop', W, y, k);
}

// ===== 02 shop =====
{
  const W = 1440, k = [...header(W, 'Men')]; let y = 160;
  k.push(T(X0, y, 400, 'Home  /  Men', { size: 14, color: P.muted, lh: 20 }));
  k.push(T(X0, y + 40, 800, 'Men\u2019s batik', { size: 112, font: DISP, lh: 112 }));
  k.push(T(colX(8), y + 100, span(5), 'Shirts in short and long sleeves. Choose your size and see what is in stock.', { size: 19, color: P.ink2, lh: 30 }));
  y += 230; k.push(ruleHead(X0, y, CONT));
  ['Size', 'Dye', 'Motif', 'Sleeve'].forEach((f, i) => k.push(F(X0 + i * 150, y + 22, 130, 36, [T(0, 0, 100, f, { size: 17, lh: 24 }), T(88, 0, 20, '+', { size: 17, color: P.muted, lh: 24 }), L(0, 30, 110, { stroke: P.rule })], { name: `Filter: ${f}` })));
  k.push(T(colX(8), y + 24, span(5), '6 pieces. Sorted by newest.', { size: 15, color: P.muted, lh: 22, align: 'right' }));
  y += 100;
  const g = [[X0, 0, 528, 660, 'hibiscus', 'sogan', 'Kemeja Bunga Raya', 'RM 289', '1 of 3'], [colX(6), 90, 304, 400, 'vine', 'indigo', 'Kemeja Awan', 'RM 289', ''], [colX(9), 20, 416, 540, 'sprig', 'secang', 'Kemeja Sirih', 'RM 309', '1 of 1']];
  g.forEach((c, i) => { k.push(print(c[0], y + c[1], c[2], c[3], c[4], 90 + i, c[5], { name: `Print: ${c[6]}` })); k.push(wallLabel(c[0], y + c[1] + c[3] + 24, c[2], c[6], 'Cotton batik, short sleeve', c[7], c[8])); });
  y += 860;
  const g2 = [[X0, 40, 304, 400, 'repeat', 'kunyit', 'Kemeja Tanjung', 'RM 269', ''], [colX(4), 0, 416, 540, 'bud', 'indigo', 'Kemeja Rebung', 'RM 329', ''], [colX(8), 70, 528, 620, 'vine', 'sogan', 'Kemeja Larat', 'RM 309', 'Sold out']];
  g2.forEach((c, i) => { k.push(print(c[0], y + c[1], c[2], c[3], c[4], 120 + i, c[5], { name: `Print: ${c[6]}` })); k.push(wallLabel(c[0], y + c[1] + c[3] + 24, c[2], c[6], 'Cotton batik, long sleeve', c[7], c[8])); });
  y += 880;
  k.push(footer(y, W)); y += 560;
  page('02 Shop men desktop', W, y, k);
}

// ===== 03 product =====
{
  const W = 1440, k = [...header(W, 'Men')]; let y = 160;
  k.push(T(X0, y, 600, 'Home  /  Men  /  Kemeja Bunga Raya', { size: 14, color: P.muted, lh: 20 }));
  y += 50;
  k.push(print(X0, y, 620, 780, 'hibiscus', 11, 'sogan', { pencil: 'Stand-in cloth study.', name: 'Main print' }));
  k.push(print(colX(7) - 10, y + 20, 170, 220, 'sprig', 12, 'sogan', { flat: true, name: 'Detail print' }));
  k.push(print(colX(7) - 10, y + 290, 170, 220, 'repeat', 13, 'sogan', { flat: true, name: 'Fabric print' }));
  k.push(print(colX(7) - 10, y + 560, 170, 200, 'vine', 14, 'sogan', { flat: true, name: 'Back print' }));
  const tx = 940, tw = 436;
  k.push(card(tx, y, tw, 800, [
    E(tw / 2 - 7, 18, 14, 14, { stroke: P.pencil, sw: 1.2 }),
    T(36, 56, tw - 72, 'Kemeja Bunga Raya', { size: 42, font: DISP, lh: 48 }),
    T(36, 122, 200, 'RM 309', { size: 34, font: DISP, lh: 40 }),
    T(240, 130, 160, '1 of 3 in M', { size: 20, font: HAND, color: P.pencil, lh: 28, align: 'right' }),
    T(36, 176, tw - 72, 'Short-sleeve cotton batik shirt. Draft description of the real garment goes here.', { size: 16, color: P.ink2, lh: 24 }),
    T(36, 248, 160, 'Dye', { size: 14, color: P.muted, lh: 20 }), T(36 + 150, 248, tw - 72 - 150, 'Sogan', { size: 16, lh: 20, align: 'right' }),
    ...dyes.map((d, i) => F(36 + i * 52, 276, 40, 40, [R(0, 0, 40, 40, DYE[d].cloth, { r: 2, effects: i === 0 ? PRESS : [], stroke: i === 0 ? P.ink : P.cardEdge, sw: i === 0 ? 1.5 : 1 })], { name: `Dye: ${DYE[d].name}` })),
    T(36, 346, 160, 'Size', { size: 14, color: P.muted, lh: 20 }), inkLink(tw - 36 - 90, 342, 90, 'Size chart', 15),
    ...['S', 'M', 'L', 'XL', 'XXL'].map((s, i) => pressed(36 + i * 76, 376, 66, 48, s, s === 'M', s === 'XXL')),
    T(36, 436, tw - 72, 'XXL is sold out. One left in M.', { size: 14, color: P.muted, lh: 20 }),
    btn(36, 476, tw - 72, 'Add to cart', 'ink', 56),
    F(36, 548, 330, 30, [T(0, 0, 330, 'Ask about this on WhatsApp', { size: 16, weight: 700, lh: 24 }), L(0, 26, 214, { stroke: P.signal, sw: 2 })], { name: 'Link: Ask on WhatsApp' }),
    L(36, 600, tw - 72, { stroke: P.ink, sw: 1.5 }),
    ...[['Fabric and care', 0], ['Shipping and returns', 1], ['About this motif', 2]].flatMap(([a, i]) => [T(36, 618 + i * 52, 300, a, { size: 17, weight: 700, lh: 24 }), T(tw - 36 - 20, 614 + i * 52, 20, '+', { size: 22, color: P.muted, lh: 28, align: 'right' }), L(36, 652 + i * 52, tw - 72, { stroke: P.rule })]),
  ], { name: 'Hang tag card' }));
  y += 860;
  k.push(ruleHead(X0, y, CONT)); k.push(T(X0, y + 28, 700, 'From the same hand', { size: 46, font: DISP, lh: 52 }));
  [['Kemeja Awan', 'RM 289', 'vine', 'indigo'], ['Kemeja Sirih', 'RM 309', 'sprig', 'secang'], ['Kemeja Tanjung', 'RM 269', 'repeat', 'kunyit'], ['Kemeja Rebung', 'RM 329', 'bud', 'indigo']].forEach((it, i) => { const x = X0 + i * 336; k.push(print(x, y + 120 + (i % 2) * 30, 296, 360, it[2], 70 + i, it[3], { flat: true })); k.push(wallLabel(x, y + 120 + (i % 2) * 30 + 380, 296, it[0], 'Men, cotton batik', it[1], '')); });
  y += 740;
  k.push(footer(y, W)); y += 560;
  page('03 Product desktop', W, y, k);
}

// ===== 04 checkout =====
{
  const W = 1440, k = [...header(W)]; let y = 160;
  k.push(T(X0, y, 600, 'Checkout', { size: 96, font: DISP, lh: 100 }));
  k.push(F(colX(7) + 20, y + 30, span(6) - 20, 56, [R(0, 0, span(6) - 20, 56, 'none', { r: 2, stroke: P.signal, sw: 1.2 }), T(18, 14, span(6) - 56, 'Demo mode. No real payment is taken on this site yet.', { size: 20, font: HAND, color: P.signal, lh: 28 })], { name: 'Demo mode note', rot: -0.6 }));
  y += 140;
  const cw = 760;
  const kids = [];
  let cy = 40;
  kids.push(T(40, cy, 400, 'Contact', { size: 36, font: DISP, lh: 42 }), inkLink(cw - 40 - 180, cy + 10, 180, 'Have an account?', 15)); cy += 64;
  kids.push(...field(40, cy, cw - 80, 'Email address', null), T(40, cy + 66, 560, 'No account needed. You can create one after your order.', { size: 14, color: P.muted, lh: 20 })); cy += 120;
  kids.push(T(40, cy, 400, 'Delivery address', { size: 36, font: DISP, lh: 42 })); cy += 64;
  kids.push(...field(40, cy, 320, 'Full name', null), ...field(400, cy, 320, 'Phone number', '+60')); cy += 90;
  kids.push(...field(40, cy, 680, 'Address', null)); cy += 90;
  kids.push(...field(40, cy, 200, 'Postcode', null), ...field(280, cy, 440, 'State', null)); cy += 100;
  kids.push(T(40, cy, 400, 'Delivery', { size: 36, font: DISP, lh: 42 })); cy += 64;
  kids.push(F(40, cy, 680, 64, [R(0, 0, 680, 64, P.paper2, { r: 3, stroke: P.ink, sw: 1.2, effects: PRESS }), T(20, 18, 460, 'Peninsular Malaysia, free over RM200', { size: 17, lh: 26 }), T(520, 18, 140, 'Free', { size: 17, weight: 700, lh: 26, align: 'right' })], { name: 'Delivery choice' })); cy += 104;
  kids.push(T(40, cy, 400, 'Payment', { size: 36, font: DISP, lh: 42 })); cy += 64;
  [['FPX online banking', 'You choose your bank on the next step.', true], ['Touch n Go eWallet', 'Approve in your app.', false], ['GrabPay', 'Approve in your app.', false]].forEach((p, i) => kids.push(F(40, cy + i * 84, 680, 72, [R(0, 0, 680, 72, p[2] ? P.paper2 : P.card, { r: 3, stroke: p[2] ? P.ink : P.cardEdge, sw: p[2] ? 1.2 : 1, effects: p[2] ? PRESS : [] }), T(20, 12, 500, p[0], { size: 18, weight: 700, lh: 26 }), T(20, 40, 600, p[1], { size: 14, color: P.muted, lh: 20 })], { name: `Payment: ${p[0]}` })));
  cy += 3 * 84 + 40;
  k.push(card(X0, y, cw, cy, kids, { name: 'Order card' }));
  const sx = colX(9) - 10, sw = 432;
  k.push(card(sx, y + 30, sw, 700, [
    E(sw / 2 - 7, 20, 14, 14, { stroke: P.pencil, sw: 1.2 }),
    T(36, 60, 300, 'Your order', { size: 36, font: DISP, lh: 42 }),
    print(36, 124, 96, 124, 'hibiscus', 11, 'sogan', { flat: true, mat: 8 }),
    T(152, 128, 250, 'Kemeja Bunga Raya', { size: 24, font: DISP, lh: 28 }), T(152, 160, 250, 'Sogan, size M, quantity 1', { size: 14, color: P.muted, lh: 20 }), T(152, 200, 244, 'RM 309', { size: 18, font: DISP, lh: 24, align: 'right' }),
    L(36, 280, sw - 72, { stroke: P.ink, sw: 1.5 }),
    T(36, 300, 200, 'Subtotal', { size: 16, lh: 24 }), T(236, 300, sw - 72 - 200, 'RM 309', { size: 16, lh: 24, align: 'right' }),
    T(36, 336, 200, 'Shipping', { size: 16, lh: 24 }), T(236, 336, sw - 72 - 200, 'Free', { size: 16, lh: 24, align: 'right' }),
    L(36, 384, sw - 72, { stroke: P.rule }),
    T(36, 404, 200, 'Total', { size: 30, font: DISP, lh: 36 }), T(196, 404, sw - 72 - 160, 'RM 309', { size: 30, font: DISP, lh: 36, align: 'right' }),
    btn(36, 480, sw - 72, 'Pay RM 309', 'ink', 58),
    T(36, 560, sw - 72, 'You will be sent to your bank or wallet to approve the payment. Orders ship in 2 to 3 working days (placeholder).', { size: 14, color: P.muted, lh: 21 }),
  ], { name: 'Order slip', rot: 0.4 }));
  y += cy + 100;
  k.push(footer(y, W)); y += 560;
  page('04 Checkout desktop', W, y, k);
}

// ===== 05 find us =====
{
  const W = 1440, k = [...header(W, 'Find Us')]; let y = 160;
  k.push(T(X0, y, span(8), 'Find us at a mall near you', { size: 104, font: DISP, lh: 104 }));
  k.push(T(X0, y + 232, span(5), 'Come and try the batik on, then order the same piece online later.', { size: 19, color: P.ink2, lh: 30 }));
  y += 340; k.push(ruleHead(X0, y, CONT));
  const pops = [['12 to 18 Jan', 'Mid Valley Megamall', 'Kuala Lumpur', 'Level 1, Centre Court', 'Next'], ['2 to 8 Feb', 'Gurney Plaza', 'Penang', 'Ground floor atrium', ''], ['20 to 26 Feb', 'Aeon Tebrau City', 'Johor Bahru', 'Level G, main concourse', ''], ['10 to 16 Mar', 'Imago Shopping Mall', 'Kota Kinabalu', 'Level 1, event hall', '']];
  pops.forEach((p, i) => { const py = y + i * 124; if (i) k.push(L(X0, py, span(7), { stroke: P.rule })); k.push(T(X0, py + 30, 250, p[0], { size: 34, font: DISP, lh: 40 })); k.push(T(X0 + 270, py + 24, 420, p[1], { size: 34, font: DISP, lh: 40 })); k.push(T(X0 + 270, py + 72, 420, `${p[2]}, ${p[3]}`, { size: 15, color: P.muted, lh: 22 })); if (p[4]) k.push(F(X0, py + 78, 60, 24, [T(0, 0, 60, 'Next', { size: 14, weight: 700, color: P.signal, lh: 20 }), L(0, 22, 36, { stroke: P.signal, sw: 2 })], { name: 'Next marker' })); });
  k.push(L(X0, y + 4 * 124, span(7), { stroke: P.rule }));
  const mk = [R(20, 20, 420, 400, P.paper2, { name: 'Plan' })];
  for (let i = 1; i < 6; i++) mk.push(L(20, 20 + i * 66, 420, { stroke: P.rule, opacity: 0.8 }));
  for (let i = 1; i < 6; i++) mk.push(L(20 + i * 70, 20, 400, { stroke: P.rule, rot: 90, opacity: 0.8 }));
  mk.push(V('M 20 330 C 120 300, 180 200, 260 220 S 380 120, 440 90', { stroke: P.ink2, sw: 2, profile: 'taper' }));
  [[130, 270], [250, 215], [330, 150], [390, 100]].forEach((p, i) => { mk.push(E(p[0] - 9, p[1] - 9, 18, 18, { fill: P.signal })); mk.push(T(p[0] + 14, p[1] - 12, 30, String(i + 1), { size: 18, font: DISP, lh: 22 })); });
  mk.push(T(30, 438, 380, 'Map goes here. Numbered pins match the list.', { size: 14, color: P.muted, lh: 20 }));
  k.push(card(colX(9) - 20, y + 30, 460, 480, mk, { name: 'Map card', rot: -0.8 }));
  y += 4 * 124 + 120;
  k.push(T(X0, y, span(7), 'Cannot make it to a mall? Everything on the pop-up table is also in the online shop.', { size: 44, font: DISP, lh: 50 }));
  k.push(btn(X0, y + 170, 190, 'Shop men', 'ink'), btn(X0 + 210, y + 170, 190, 'Shop women', 'line'));
  y += 300;
  k.push(footer(y, W)); y += 560;
  page('05 Find Us desktop', W, y, k);
}

// ===== 06 batik and motifs =====
{
  const W = 1440, k = [...header(W, 'Motifs')]; let y = 160;
  k.push(T(X0, y, span(10), 'What is batik, and why does it cost what it costs?', { size: 96, font: DISP, lh: 98 }));
  k.push(T(X0, y + 214, span(6), 'Three ways of making batik, from slowest to fastest. Draft text, to be confirmed with the maker.', { size: 19, color: P.ink2, lh: 30 }));
  y += 330;
  const methods = [['Batik tulis', 'Wax is drawn by hand with a canting, line by line. The slowest method, so the highest price and no two pieces alike.', 'Most time, highest price'], ['Batik cap', 'Wax is stamped with a copper block. Faster than drawing, and the same pattern can repeat.', 'Medium time and price'], ['Printed batik', 'The pattern is printed by machine on fabric. The fastest method and the lowest price.', 'Least time, lowest price']];
  methods.forEach((m, i) => {
    const x = X0 + i * 440, kids = [];
    const sw = [R(24, 24, 352, 150, DYE.sogan.tint, { name: 'Specimen' })];
    const r = rng(500 + i);
    if (i === 0) for (let j = 0; j < 4; j++) { let d = `M 40 ${50 + j * 34}`; for (let s = 0; s < 5; s++) d += ` Q ${60 + s * 66 + jit(r, 10)} ${34 + j * 34 + jit(r, 14)}, ${100 + s * 66 + jit(r, 5)} ${50 + j * 34 + jit(r, 5)}`; sw.push(V(d, { stroke: DYE.sogan.cloth, sw: 2.2 + r(), profile: 'taper' })); }
    if (i === 1) for (let a = 0; a < 5; a++) for (let b = 0; b < 3; b++) sw.push(...[E(52 + a * 66, 54 + b * 40, 22, 22, { stroke: DYE.sogan.cloth, sw: 1.6 }), E(58 + a * 66, 60 + b * 40, 10, 10, { stroke: DYE.sogan.cloth, sw: 1.2 })]);
    if (i === 2) for (let a = 0; a < 6; a++) for (let b = 0; b < 5; b++) sw.push(E(48 + a * 56, 46 + b * 26, 5, 5, { fill: DYE.sogan.cloth }));
    kids.push(F(0, 0, 400, 200, sw, { clip: true, name: 'Line character' }));
    kids.push(T(32, 220, 336, m[0], { size: 38, font: DISP, lh: 44 }), T(32, 276, 336, m[1], { size: 16, color: P.ink2, lh: 24 }), L(32, 396, 336, { stroke: P.rule }), T(32, 410, 336, m[2], { size: 16, font: HAND, color: P.pencil, lh: 22 }));
    k.push(card(x, y + (i === 1 ? 24 : 0), 400, 480, kids, { name: `Method: ${m[0]}`, rot: [-0.5, 0.4, -0.3][i] }));
  });
  y += 620;
  k.push(waxLine(`M ${X0} ${y} C 300 ${y - 50}, 500 ${y + 50}, 760 ${y} S 1200 ${y - 30}, 1376 ${y + 20}`, P.ink, 6));
  y += 110;
  k.push(ruleHead(X0, y, CONT));
  k.push(T(X0, y + 28, span(6), 'Motif dictionary', { size: 64, font: DISP, lh: 70 }));
  k.push(T(colX(8), y + 52, span(5), 'Starter motifs. The maker will replace these with the motifs he draws.', { size: 17, color: P.muted, lh: 26 }));
  y += 150;
  ['Bunga raya', 'Pucuk rebung', 'Awan larat', 'Daun sirih', 'Bunga tanjung'].forEach((m, i) => { const ry = y + i * 150; k.push(L(X0, ry, CONT, { stroke: P.rule })); k.push(print(X0 + 6, ry + 14, 150, 122, KINDS[i], 700 + i, dyes[i % 4], { flat: true, mat: 7 })); k.push(T(colX(3), ry + 46, span(4), m, { size: 44, font: DISP, lh: 50 })); k.push(T(colX(8), ry + 56, span(4), 'Meaning: draft, to confirm with the maker.', { size: 16, color: P.muted, lh: 24 })); k.push(inkLink(colX(12) - 40, ry + 56, 130, 'Read', 16)); });
  k.push(L(X0, y + 5 * 150, CONT, { stroke: P.rule }));
  y += 5 * 150 + 120;
  k.push(footer(y, W)); y += 560;
  page('06 Batik and motifs desktop', W, y, k);
}

// ===== 07 admin orders =====
function adminShell(active) {
  const k = [R(0, 0, 250, 1180, P.ink)];
  k.push(T(28, 30, 200, 'Brand Name', { size: 30, font: DISP, color: P.paper, lh: 34 }));
  k.push(waxLine('M 28 72 C 70 64, 120 80, 190 70', P.paper, 3));
  ['Orders', 'Products', 'Pop-up dates', 'Story pages', 'Settings'].forEach((s, i) => { const sy = 120 + i * 52; if (s === active) k.push(R(12, sy - 8, 226, 44, '#43342A', { r: 3 })); k.push(T(28, sy, 190, s, { size: 17, weight: s === active ? 700 : 400, color: P.paper, lh: 26 })); });
  k.push(T(28, 940, 190, 'Sample admin screen', { size: 13, color: P.pencil, lh: 18 }));
  return k;
}
{
  const W = 1440, H = 1000, k = [...adminShell('Orders')];
  k.push(T(290, 40, 800, 'Orders to ship', { size: 60, font: DISP, lh: 66 }));
  k.push(T(290, 112, 800, 'Three orders are waiting. Add the tracking number, then press Mark shipped.', { size: 17, color: P.ink2, lh: 26 }));
  k.push(ruleHead(290, 170, 1100));
  ['To ship (3)', 'Shipped', 'All orders'].forEach((t, i) => { k.push(T(290 + i * 160, 188, 150, t, { size: 16, weight: i === 0 ? 700 : 400, color: i === 0 ? P.ink : P.muted, lh: 24 })); });
  k.push(L(290, 224, 140, { stroke: P.signal, sw: 3 }));
  [['Sample order 1001', 'Kemeja Bunga Raya, size M', 'Kuala Lumpur. Paid with FPX.', 'RM 309'], ['Sample order 1002', 'Gaun Sirih, size S', 'Penang. Paid with Touch n Go eWallet.', 'RM 359'], ['Sample order 1003', 'Blaus Tanjung, size L', 'Kota Kinabalu. Paid with FPX.', 'RM 245']].forEach((o, i) => {
    const oy = 250 + i * 160;
    k.push(card(290, oy, 1100, 136, [T(36, 26, 400, o[0], { size: 26, font: DISP, lh: 30 }), T(36, 64, 440, o[1], { size: 16, lh: 24 }), T(36, 92, 440, o[2], { size: 14, color: P.muted, lh: 20 }), T(470, 30, 120, o[3], { size: 24, font: DISP, lh: 28 }), ...field(620, 28, 280, 'Tracking number', null), btn(930, 40, 140, 'Mark shipped', 'ink', 48)], { flat: true, name: o[0] }));
  });
  k.push(T(290, 750, 800, 'Customers get an email with the tracking number as soon as you press Mark shipped.', { size: 15, color: P.muted, lh: 22 }));
  page('07 Admin orders', W, H, k);
}
// ===== 08 admin add product =====
{
  const W = 1440, H = 1180, k = [...adminShell('Products')];
  k.push(T(290, 40, 800, 'Add a product', { size: 60, font: DISP, lh: 66 }));
  k.push(T(290, 112, 800, 'Fill in the English name first. The Malay name is optional and can be added later.', { size: 17, color: P.ink2, lh: 26 }));
  const kids = [];
  kids.push(...field(36, 36, 480, 'Name in English', 'Kemeja Bunga Raya'), ...field(556, 36, 480, 'Name in Malay', null));
  kids.push(...field(36, 130, 220, 'Price (RM)', '309'), ...field(296, 130, 220, 'Dye', 'Sogan'), ...field(556, 130, 220, 'Motif', 'Bunga raya'));
  kids.push(T(816, 130, 220, 'Last piece', { size: 14, color: P.muted, lh: 20 }), F(816, 160, 64, 32, [R(0, 0, 64, 32, P.ink, { r: 16, effects: PRESS }), E(34, 3, 26, 26, { fill: P.paper })], { name: 'Toggle on' }), T(892, 164, 140, 'Shows "1 of 3"', { size: 14, color: P.muted, lh: 22 }));
  kids.push(T(36, 240, 300, 'Photos', { size: 14, color: P.muted, lh: 20 }));
  ['hibiscus', 'sprig', 'repeat', 'vine'].forEach((kd, i) => kids.push(print(36 + i * 150, 270, 134, 170, kd, 11 + i, 'sogan', { flat: true, mat: 8 })));
  kids.push(F(636, 270, 134, 170, [R(0, 0, 134, 170, 'none', { r: 2, stroke: P.rule }), T(0, 72, 134, 'Add photo', { size: 15, weight: 700, align: 'center', lh: 22 })], { name: 'Add photo' }));
  kids.push(T(36, 480, 400, 'Sizes and stock', { size: 36, font: DISP, lh: 42 }));
  kids.push(L(36, 540, 560, { stroke: P.ink, sw: 1.5 }), T(40, 552, 120, 'Size', { size: 14, color: P.muted, lh: 20 }), T(260, 552, 140, 'In stock', { size: 14, color: P.muted, lh: 20 }));
  [['S', '0'], ['M', '1'], ['L', '2'], ['XL', '3'], ['XXL', '0']].forEach((s, i) => { const ry = 580 + i * 56; kids.push(L(36, ry + 52, 560, { stroke: P.rule }), T(40, ry + 10, 100, s[0], { size: 20, font: DISP, lh: 28 }), F(260, ry + 4, 100, 40, [R(0, 0, 100, 40, P.paper2, { r: 3, effects: PRESS }), T(14, 8, 70, s[1], { size: 16, lh: 24 })], { name: `Stock ${s[0]}` })); if (s[1] === '0') kids.push(T(390, ry + 12, 200, 'Shows as sold out', { size: 14, color: P.muted, lh: 22 })); });
  kids.push(btn(36, 900, 200, 'Publish product', 'ink'), btn(256, 900, 170, 'Save draft', 'line'));
  k.push(card(290, 170, 1100, 980, kids, { flat: true, name: 'Product form' }));
  page('08 Admin add product', W, H, k);
}

// ===== 09 home mobile =====
{
  const W = 390, k = [];
  k.push(R(0, 0, W, 28, P.paper2), T(0, 4, W, 'Free shipping over RM200', { size: 12, color: P.ink2, align: 'center', lh: 20 }));
  k.push(T(0, 36, W, 'Brand Name', { size: 34, font: DISP, lh: 40, align: 'center' }), waxLine('M 140 82 C 170 76, 210 88, 250 80', P.ink, 2.5), T(20, 46, 60, 'Menu', { size: 15, weight: 700, lh: 22 }), T(W - 80, 46, 60, 'Cart', { size: 15, weight: 700, lh: 22, align: 'right' }), L(0, 96, W));
  let y = 116;
  k.push(T(20, y, 350, 'Batik with\na story in\nevery line.', { size: 64, font: DISP, lh: 60, ls: -0.8 })); y += 210;
  k.push(T(20, y, 330, 'Men\u2019s and women\u2019s batik, delivered to your door.', { size: 17, color: P.ink2, lh: 26 })); y += 70;
  k.push(btn(20, y, 168, 'Shop men', 'ink', 50), btn(202, y, 168, 'Shop women', 'line', 50)); y += 76;
  dyes.forEach((d, i) => k.push(strip(284 + i * 24, y + 30 + i * 10, 46, 270 - i * 10, d)));
  k.push(print(36, y + 16, 270, 360, 'hibiscus', 11, 'indigo', { rot: -2, pencil: 'Stand-in.', name: 'Hero print' })); k.push(tape(110, y, 3, 70));
  y += 430;
  k.push(waxLine(`M 20 ${y} C 100 ${y - 30}, 200 ${y + 30}, 370 ${y - 6}`, P.ink, 5)); y += 50;
  k.push(T(20, y, 350, 'Shirts for men, tops and dresses for women.', { size: 34, font: DISP, lh: 38 })); y += 130;
  k.push(print(20, y, 350, 400, 'sprig', 23, 'sogan', { name: 'Men print' })); k.push(T(48, y + 270, 250, 'Men', { size: 64, font: DISP, lh: 66, color: P.paper })); k.push(wallLabel(20, y + 420, 350, 'Men', 'Shirts, short and long sleeve', null, null)); k.push(inkLink(20, y + 496, 120, 'Shop men')); y += 560;
  k.push(print(20, y, 350, 400, 'vine', 31, 'secang', { name: 'Women print' })); k.push(T(48, y + 270, 250, 'Women', { size: 64, font: DISP, lh: 66, color: P.paper })); k.push(wallLabel(20, y + 420, 350, 'Women', 'Tops and dresses', null, null)); k.push(inkLink(20, y + 496, 140, 'Shop women')); y += 580;
  k.push(ruleHead(20, y, 350)); k.push(T(20, y + 20, 350, 'New this month', { size: 38, font: DISP, lh: 44 })); y += 90;
  [['Kemeja Bunga Raya', 'RM 289', 'hibiscus', 'sogan', '1 of 3'], ['Kemeja Awan', 'RM 289', 'vine', 'indigo', ''], ['Gaun Sirih', 'RM 359', 'sprig', 'secang', '1 of 1'], ['Blaus Tanjung', 'RM 229', 'repeat', 'kunyit', '']].forEach((it, i) => { const x = 20 + (i % 2) * 186, yy = y + Math.floor(i / 2) * 330 + (i % 2) * 20; k.push(print(x, yy, 164, 210, it[2], 40 + i, it[3], { flat: true, mat: 9 })); k.push(T(x, yy + 222, 164, it[0], { size: 19, font: DISP, lh: 22 })); k.push(T(x, yy + 248, 164, it[1], { size: 17, font: DISP, lh: 22 })); if (it[4]) k.push(T(x + 70, yy + 250, 94, it[4], { size: 14, font: HAND, color: P.pencil, lh: 20, align: 'right' })); });
  y += 700;
  k.push(R(0, y, W, 520, P.paper3, { opacity: 0.6 })); k.push(T(20, y + 40, 350, 'Choose by dye', { size: 40, font: DISP, lh: 44 })); k.push(L(20, y + 130, 350, { stroke: P.ink, sw: 2 }));
  dyes.forEach((d, i) => k.push(strip(40 + i * 84, y + 136 + (i === 1 ? 50 : 0), 60, 250, d)));
  y += 520 + 50;
  k.push(T(20, y, 350, 'Find us at a mall near you', { size: 38, font: DISP, lh: 42 })); y += 100;
  [['12 to 18 Jan', 'Mid Valley Megamall', 'Kuala Lumpur'], ['2 to 8 Feb', 'Gurney Plaza', 'Penang']].forEach((p, i) => { const ry = y + i * 96; k.push(L(20, ry, 350, { stroke: P.rule })); k.push(T(20, ry + 14, 350, p[0], { size: 22, font: DISP, lh: 28 })); k.push(T(20, ry + 44, 350, `${p[1]}, ${p[2]}`, { size: 15, color: P.muted, lh: 22 })); });
  k.push(L(20, y + 192, 350, { stroke: P.rule })); y += 270;
  k.push(R(0, y, W, 400, P.paper3)); k.push(T(20, y + 30, 350, 'Brand Name', { size: 62, font: DISP, lh: 70 })); k.push(waxLine(`M 20 ${y + 118} C 120 ${y + 104}, 240 ${y + 130}, 370 ${y + 112}`, P.ink, 4));
  k.push(T(20, y + 150, 350, 'Shop    Learn    Help', { size: 15, color: P.ink2, lh: 22 })); k.push(T(20, y + 200, 350, 'Email address', { size: 14, color: P.muted, lh: 20 })); k.push(L(20, y + 246, 350, { stroke: P.ink })); k.push(inkLink(280, y + 258, 90, 'Join'));
  k.push(T(20, y + 330, 350, 'FPX, Touch n Go eWallet, GrabPay', { size: 13, color: P.ink2, lh: 20 }));
  y += 400;
  page('09 Home mobile', W, y, k);
}

// ===== 10 product mobile =====
{
  const W = 390, k = [];
  k.push(R(0, 0, W, 28, P.paper2), T(0, 4, W, 'Free shipping over RM200', { size: 12, color: P.ink2, align: 'center', lh: 20 }));
  k.push(T(0, 36, W, 'Brand Name', { size: 34, font: DISP, lh: 40, align: 'center' }), T(20, 46, 60, 'Menu', { size: 15, weight: 700, lh: 22 }), T(W - 80, 46, 60, 'Cart', { size: 15, weight: 700, lh: 22, align: 'right' }), L(0, 96, W));
  let y = 116;
  k.push(print(20, y, 350, 470, 'hibiscus', 11, 'sogan', { pencil: 'Stand-in cloth study.', name: 'Main print' })); y += 490;
  [0, 1, 2, 3].forEach((i) => k.push(R(142 + i * 24, y, 10, 10, i === 0 ? P.ink : P.rule, { r: 5 }))); y += 40;
  k.push(T(20, y, 350, 'Kemeja Bunga Raya', { size: 40, font: DISP, lh: 44 })); y += 54;
  k.push(T(20, y, 170, 'RM 309', { size: 30, font: DISP, lh: 36 }), T(200, y + 6, 170, '1 of 3 in M', { size: 20, font: HAND, color: P.pencil, lh: 28, align: 'right' })); y += 54;
  k.push(T(20, y, 350, 'Dye: Sogan', { size: 14, color: P.muted, lh: 20 })); dyes.forEach((d, i) => k.push(R(20 + i * 52, y + 28, 40, 40, DYE[d].cloth, { r: 2, stroke: i === 0 ? P.ink : P.cardEdge, sw: i === 0 ? 1.5 : 1, effects: i === 0 ? PRESS : [] }))); y += 92;
  k.push(T(20, y, 200, 'Size', { size: 14, color: P.muted, lh: 20 }), inkLink(280, y - 4, 90, 'Size chart', 15)); y += 30;
  ['S', 'M', 'L', 'XL', 'XXL'].forEach((s, i) => k.push(pressed(20 + i * 70, y, 62, 48, s, s === 'M', s === 'XXL'))); y += 60;
  k.push(T(20, y, 350, 'XXL is sold out. One left in M.', { size: 14, color: P.muted, lh: 20 })); y += 40;
  k.push(btn(20, y, 350, 'Add to cart', 'ink', 56)); y += 76;
  k.push(F(20, y, 350, 30, [T(0, 0, 350, 'Ask about this on WhatsApp', { size: 16, weight: 700, lh: 24 }), L(0, 26, 214, { stroke: P.signal, sw: 2 })], { name: 'Link: Ask on WhatsApp' })); y += 56;
  k.push(L(20, y, 350, { stroke: P.ink, sw: 1.5 }));
  ['Fabric and care', 'Shipping and returns', 'About this motif'].forEach((a, i) => { const ay = y + i * 56; k.push(T(20, ay + 16, 300, a, { size: 17, weight: 700, lh: 24 }), T(340, ay + 12, 30, '+', { size: 22, color: P.muted, lh: 28, align: 'right' }), L(20, ay + 56, 350, { stroke: P.rule })); });
  y += 3 * 56 + 80;
  k.push(F(0, y - 20, W, 84, [R(0, 0, W, 84, P.card, { effects: SHADOW_S }), btn(20, 14, 350, 'Add to cart', 'ink', 56)], { name: 'Sticky add to cart bar' }));
  y += 84;
  page('10 Product mobile', W, y, k);
}

// ---------- place frames, build, run, export ----------
const desktop = frames.filter((f) => f.width === 1440), mobile = frames.filter((f) => f.width === 390);
{ let y = 0; for (let i = 0; i < desktop.length; i += 3) { const row = desktop.slice(i, i + 3); row.forEach((f, j) => { f.x = j * 1560; f.y = y; }); y += Math.max(...row.map((f) => f.height)) + 160; } mobile.forEach((f, j) => { f.x = j * 520; f.y = y; }); }
const outDir = path.join(HERE, 'png'); mkdirSync(outDir, { recursive: true });
const clean = (n) => { const { _h, ...rest } = n; if (rest.children) rest.children = rest.children.map(clean); return rest; };
const steps = frames.map((f) => ({ command: 'node.create', params: { ...clean(f), select: false } }));
const scriptPath = path.join(HERE, 'build-script.json'); writeFileSync(scriptPath, JSON.stringify(steps));
const roots = ['--automation-read-root', posix(ROOT), '--automation-write-root', posix(ROOT)];
const figFile = posix(path.join(HERE, 'batik-mockups.figcraft'));
let r = spawnSync(CLI, ['run', posix(scriptPath), '--out', figFile, ...roots], { encoding: 'utf8', maxBuffer: 1 << 29 });
if (r.status !== 0) { console.error((r.stderr || r.stdout).slice(0, 3000)); process.exit(1); }
const res = r.stdout.trim().split('\n').filter((l) => l.startsWith('{')).map((l) => JSON.parse(l));
const bad = res.filter((s) => !s.ok); if (bad.length) { console.error(JSON.stringify(bad).slice(0, 3000)); process.exit(1); }
const exp = frames.map((f, i) => ({ command: 'file.export', params: { ids: [res[i].result.id], format: 'png', scale: 1, path: posix(path.join(outDir, f.name.replace(/[^A-Za-z0-9]+/g, '-').toLowerCase() + '.png')) } }));
const expPath = path.join(HERE, 'export-script.json'); writeFileSync(expPath, JSON.stringify(exp));
r = spawnSync(CLI, ['run', posix(expPath), '--in', figFile, ...roots], { encoding: 'utf8', maxBuffer: 1 << 29 });
if (r.status !== 0) { console.error((r.stderr || r.stdout).slice(0, 3000)); process.exit(1); }
console.log('ok\n' + frames.map((f) => `${f.name} ${f.width}x${f.height}`).join('\n'));
