// sitemap_segments.mjs — parte dist/sitemap.xml en sitemaps por tipo de página e idioma y
// escribe un índice (dist/sitemap-index.xml) que los enumera.
//
// POR QUÉ (14/12/2026). Search Console daba 884 páginas «rastreadas: sin indexar» y 1.034
// «descubiertas: sin indexar» de 7.854, sin decir de qué tipo eran: con un único sitemap
// solo se ve el total. Enviando el ÍNDICE, Search Console muestra cuántas se indexan de
// cada trozo (fichas en hindi, hubs de actividad, proyectos…) y se ve dónde está el fallo.
//
// sitemap.xml NO se toca: lo siguen leyendo los guardianes (check_noindex,
// check_htaccess_redirects) y el envío a IndexNow. Que una URL figure en dos sitemaps está
// permitido. Cada <url> se copia íntegra (alternates hreflang, lastmod, vídeo).
import { readFileSync, writeFileSync, readdirSync, unlinkSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.dirname(path.dirname(fileURLToPath(import.meta.url)));
const dist = path.join(root, 'dist');
const SITE = 'https://standarte.es';
const xml = readFileSync(path.join(dist, 'sitemap.xml'), 'utf8');
const head = xml.slice(0, xml.indexOf('<url>'));               // <?xml…?> + <urlset …>
const blocks = xml.match(/<url>[\s\S]*?<\/url>/g) || [];
const LANGS = ['en', 'de', 'pt', 'fr', 'it', 'nl', 'zh', 'hi', 'ko', 'ja'];

function segment(loc) {
  let p = decodeURI(loc.replace(SITE, '')).replace(/^\/+|\/+$/g, '');
  let lang = 'es';
  const first = p.split('/')[0];
  if (LANGS.includes(first)) { lang = first; p = p.slice(first.length).replace(/^\/+/, ''); }
  let type;
  if (p === '') type = 'inicio';
  else if (/^(ferias|展示会情報)\//.test(p)) type = 'ferias';
  else if (/^actividad/.test(p) || /^活動/.test(p)) type = 'actividad';
  else if (/^(noticias|news|blog)\//.test(p)) type = 'noticias';
  else if (/^(proyectos|プロジェクト)\//.test(p)) type = 'proyectos';
  else if (/^videos\//.test(p)) type = 'videos';
  else if (/constructor|stand_builder|construtor/.test(p)) type = 'constructor';
  else type = 'ciudades-y-paginas';
  return `${type}-${lang}`;
}

const groups = new Map();
for (const b of blocks) {
  const loc = (b.match(/<loc>([^<]+)<\/loc>/) || [])[1];
  if (!loc) continue;
  const key = segment(loc);
  if (!groups.has(key)) groups.set(key, []);
  groups.get(key).push(b);
}

// Limpia los trozos de un build anterior (por si desaparece un segmento).
for (const f of readdirSync(dist)) if (/^sitemap-seg-.+\.xml$/.test(f)) unlinkSync(path.join(dist, f));

const entries = [];
for (const [key, list] of [...groups].sort()) {
  const file = `sitemap-seg-${key}.xml`;
  writeFileSync(path.join(dist, file), `${head}${list.join('\n')}\n</urlset>\n`);
  const mods = list.map((b) => (b.match(/<lastmod>([^<]+)<\/lastmod>/) || [])[1]).filter(Boolean).sort();
  entries.push({ file, n: list.length, lastmod: mods[mods.length - 1] });
}
const index = `<?xml version="1.0" encoding="UTF-8"?>\n<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n${
  entries.map((e) => `  <sitemap>\n    <loc>${SITE}/${e.file}</loc>\n${e.lastmod ? `    <lastmod>${e.lastmod}</lastmod>\n` : ''}  </sitemap>`).join('\n')
}\n</sitemapindex>\n`;
writeFileSync(path.join(dist, 'sitemap-index.xml'), index);
const total = entries.reduce((a, e) => a + e.n, 0);
if (total !== blocks.length) { console.error(`✖ sitemap_segments: ${total} URLs repartidas de ${blocks.length}`); process.exit(1); }
console.log(`[sitemap-segments] ✔ ${entries.length} sitemaps por tipo e idioma (${total} URLs) en sitemap-index.xml`);
