// Stand-in pictures for the demo site: one cloth study per product and motif.
// Run: node design/cloth-studies.mjs   -> seed/images/<slug>.png (1200x1500)
import { writeFileSync, mkdirSync, mkdtempSync, rmSync } from 'node:fs';
import { spawnSync } from 'node:child_process';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { cloth, F } from './lib/cloth.mjs';

const HERE = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(HERE, '..');
const CLI = 'C:/Program Files/ArtCraft/FigCraft/figcraft-cli.exe';
const posix = (p) => p.replace(/\\/g, '/');

// slug, drawing kind, dye, seed
const STUDIES = [
  ['kemeja-bunga-raya', 'hibiscus', 'sogan', 11],
  ['kemeja-awan', 'vine', 'indigo', 12],
  ['kemeja-sirih', 'sprig', 'secang', 13],
  ['kemeja-tanjung', 'repeat', 'kunyit', 14],
  ['kemeja-rebung', 'bud', 'indigo', 15],
  ['kemeja-larat', 'vine', 'sogan', 16],
  ['gaun-sirih', 'sprig', 'secang', 17],
  ['blaus-tanjung', 'repeat', 'kunyit', 18],
  ['blaus-larat', 'vine', 'secang', 19],
  ['gaun-bunga-raya', 'hibiscus', 'indigo', 20],
  ['bunga-raya', 'hibiscus', 'sogan', 31],
  ['pucuk-rebung', 'bud', 'indigo', 32],
  ['awan-larat', 'vine', 'secang', 33],
  ['daun-sirih', 'sprig', 'kunyit', 34],
  ['bunga-tanjung', 'repeat', 'sogan', 35],
];

const outDir = path.join(ROOT, 'seed', 'images');
mkdirSync(outDir, { recursive: true });
// Drawn at 600x750 and exported at 2x, so line weights match the mockups.
const W = 600, H = 750;
const frames = STUDIES.map(([slug, kind, dye, seed]) => F(0, 0, W, H, [cloth(kind, seed, W, H, dye)], { name: slug, clip: true }));
frames.forEach((f, i) => { f.x = i * (W + 100); f.y = 0; });

const tmp = mkdtempSync(path.join(ROOT, 'seed', '.tmp-'));
const roots = ['--automation-read-root', posix(ROOT), '--automation-write-root', posix(ROOT)];
const run = (steps, extra) => {
  const file = path.join(tmp, 'script.json');
  writeFileSync(file, JSON.stringify(steps));
  const r = spawnSync(CLI, ['run', posix(file), ...extra, ...roots], { encoding: 'utf8', maxBuffer: 1 << 29 });
  if (r.status !== 0) { console.error((r.stderr || r.stdout).slice(0, 3000)); process.exit(1); }
  return r.stdout.trim().split('\n').filter((l) => l.startsWith('{')).map((l) => JSON.parse(l));
};
try {
  const figFile = posix(path.join(tmp, 'studies.figcraft'));
  const made = run(frames.map((f) => ({ command: 'node.create', params: { ...f, select: false } })), ['--out', figFile]);
  const bad = made.filter((s) => !s.ok);
  if (bad.length) { console.error(JSON.stringify(bad).slice(0, 3000)); process.exit(1); }
  const exported = run(made.map((s, i) => ({ command: 'file.export', params: { ids: [s.result.id], format: 'png', scale: 2, path: posix(path.join(outDir, `${STUDIES[i][0]}.png`)) } })), ['--in', figFile]);
  const failed = exported.filter((s) => !s.ok);
  if (failed.length) { console.error(JSON.stringify(failed).slice(0, 3000)); process.exit(1); }
} finally {
  rmSync(tmp, { recursive: true, force: true });
}
console.log(`ok\n${STUDIES.map(([slug]) => `${slug}.png`).join('\n')}`);
