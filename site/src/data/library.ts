// Documents section. To add a document, put a PDF in public/docs/library/<folder>/ and publish:
// it appears by itself, newest file name first. Name files like "2026-12-10 Transfer policy.pdf".
import fs from 'node:fs';
import path from 'node:path';
import type { Pair } from './people';

const folders: [string, Pair][] = [
  ['orders', ['Government Orders & Circulars', 'शासकीय आदेश एवं परिपत्र']],
  ['pay-scales', ['Pay Scales', 'वेतनमान']],
  ['leave-rules', ['Leave Rules', 'अवकाश नियम']],
  ['service-rules', ['Service Rules', 'सेवा नियम']],
  ['transfer-policy', ['Transfer Policy', 'स्थानांतरण नीति']],
  ['souvenir', ['Souvenir', 'स्मारिका']],
  ['other', ['Other Documents', 'अन्य दस्तावेज़']],
];
export interface Doc { name: string; date?: string; href: string }
const read = (id: string): Doc[] => {
  const dir = path.join(process.cwd(), 'public/docs/library', id);
  if (!fs.existsSync(dir)) return [];
  return fs.readdirSync(dir).filter((f) => /\.pdf$/i.test(f)).sort().reverse().map((f) => {
    const m = f.replace(/\.pdf$/i, '').match(/^(?:(\d{4})-(\d{2})-(\d{2})[ _-]+)?(.*)$/)!;
    return { name: m[4].replace(/[_-]+/g, ' ').trim(), date: m[1] && `${m[3]}.${m[2]}.${m[1]}`, href: `docs/library/${id}/${encodeURIComponent(f)}` };
  });
};
export const library = folders.map(([id, title]) => ({ id, title, docs: read(id) }));
