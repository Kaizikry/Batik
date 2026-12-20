// Stand-in cloth drawings, shared by the mockups (build.mjs) and the site pictures (cloth-studies.mjs).
export const DYE = {
  sogan: { name: 'Sogan', cloth: '#6B4A32', line: '#EFE3CF', tint: '#D9C8B4' },
  indigo: { name: 'Indigo', cloth: '#2F3F66', line: '#E9E4D6', tint: '#C9D0DE' },
  secang: { name: 'Secang', cloth: '#9E4B36', line: '#F2E4D2', tint: '#E3C6B8' },
  kunyit: { name: 'Kunyit', cloth: '#B98A2E', line: '#F6EBCB', tint: '#EBDDB6' },
};

// ---------- seeded randomness ----------
export function rng(seed) { let a = seed >>> 0; return () => { a |= 0; a = (a + 0x6d2b79f5) | 0; let t = Math.imul(a ^ (a >>> 15), 1 | a); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; }; }
export const jit = (r, a) => (r() - 0.5) * 2 * a;
export const f1 = (n) => Math.round(n * 10) / 10;


export const R = (x, y, w, h, fill, o = {}) => ({ type: 'rectangle', x, y, width: w, height: h, name: o.name, props: { fill: fill ?? 'none', cornerRadius: o.r ?? 0, ...(o.stroke ? { stroke: o.stroke, strokeWeight: o.sw ?? 1 } : {}), ...(o.opacity != null ? { opacity: o.opacity } : {}), ...(o.effects ? { effects: o.effects } : {}), ...(o.rot ? { rotation: o.rot } : {}) } });
export const E = (x, y, w, h, o = {}) => ({ type: 'ellipse', x, y, width: w, height: h, name: o.name, props: { fill: o.fill ?? 'none', ...(o.stroke ? { stroke: o.stroke, strokeWeight: o.sw ?? 1.5 } : {}), ...(o.opacity != null ? { opacity: o.opacity } : {}), ...(o.effects ? { effects: o.effects } : {}) } });
export const V = (d, o = {}) => ({ type: 'vector', x: 0, y: 0, path: d, closed: !!o.closed, name: o.name, props: { fill: o.fill ?? 'none', stroke: o.stroke ?? '#2B1F18', strokeWeight: o.sw ?? 2, strokeCap: 'round', strokeJoin: 'round', ...(o.profile ? { widthProfile: o.profile } : {}), ...(o.opacity != null ? { opacity: o.opacity } : {}) } });
export const F = (x, y, w, h, children, o = {}) => ({ type: 'frame', x, y, width: w, height: h, name: o.name, props: { fill: o.fill ?? 'none', ...(o.clip ? { clip: true } : {}), ...(o.r ? { cornerRadius: o.r } : {}), ...(o.rot ? { rotation: o.rot } : {}), ...(o.effects ? { effects: o.effects } : {}), ...(o.stroke ? { stroke: o.stroke, strokeWeight: o.sw ?? 1 } : {}) }, children });

// ---------- stand-in line drawing ----------
export function petalPath(r, cx, cy, ang, len, wd) {
  const d = [Math.sin(ang), -Math.cos(ang)], n = [Math.cos(ang), Math.sin(ang)];
  const pt = (a, b) => [cx + d[0] * a + n[0] * b, cy + d[1] * a + n[1] * b];
  const j = () => jit(r, len * 0.05);
  const p1 = pt(len * 0.3 + j(), wd * 1.1 + j()), p2 = pt(len * 0.88 + j(), wd * 1.05 + j()), tip = pt(len + j(), j());
  const p3 = pt(len * 0.86 + j(), -wd * 1.05 + j()), p4 = pt(len * 0.3 + j(), -wd * 1.1 + j());
  const s = (p) => `${f1(p[0])} ${f1(p[1])}`;
  return `M ${f1(cx)} ${f1(cy)} C ${s(p1)}, ${s(p2)}, ${s(tip)} C ${s(p3)}, ${s(p4)}, ${f1(cx)} ${f1(cy)} Z`;
}
export function hibiscus(r, cx, cy, R0, col, sw = 2.4, rot0 = 0) {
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
export function leafShape(r, x, y, len, ang, col, sw = 2) {
  const d = [Math.sin(ang), -Math.cos(ang)], n = [Math.cos(ang), Math.sin(ang)], w = len * 0.22;
  const pt = (a, b) => `${f1(x + d[0] * a + n[0] * b + jit(r, 1.5))} ${f1(y + d[1] * a + n[1] * b + jit(r, 1.5))}`;
  return [V(`M ${pt(0, 0)} C ${pt(len * 0.3, w)}, ${pt(len * 0.75, w * 0.9)}, ${pt(len, 0)} C ${pt(len * 0.75, -w * 0.9)}, ${pt(len * 0.3, -w)}, ${pt(0, 0)} Z`, { closed: true, stroke: col, sw }), V(`M ${pt(len * 0.04, 0)} L ${pt(len * 0.86, 0)}`, { stroke: col, sw: 1.2, profile: 'taper' })];
}
export function vine(r, x0, y0, x1, y1, col, sw = 2.6, leaves = 6, size = 70) {
  const out = []; const midx = (x0 + x1) / 2, bend = (y1 - y0) * 0.6 + 120;
  out.push(V(`M ${f1(x0)} ${f1(y0)} C ${f1(x0 + (x1 - x0) * 0.3)} ${f1(y0 - bend * 0.5)}, ${f1(midx)} ${f1(y1 + bend * 0.5)}, ${f1(x1)} ${f1(y1)}`, { stroke: col, sw, profile: 'taper' }));
  for (let i = 1; i <= leaves; i++) { const t = i / (leaves + 1); const px = x0 + (x1 - x0) * t, py = y0 + (y1 - y0) * t + Math.sin(t * 6.28) * (bend * 0.15) * (i % 2 ? -1 : 1); out.push(...leafShape(r, px, py, size * (0.8 + r() * 0.4), (i % 2 ? -0.9 : 0.9) + jit(r, 0.3), col, 2)); }
  return out;
}
// A cloth swatch: dyed ground, wax-resist line drawing (stand-in for the maker's work)
export function cloth(kind, seed, w, h, dye) {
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