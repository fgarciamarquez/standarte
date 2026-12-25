import { prerenderEntries, resolveRoute, cityData, SQ_REMOVED_SECTIONS } from '$lib/siteData.js';
import { redirect } from '@sveltejs/kit';
import { BRAND } from '$lib/brand.js';
import { richSeoData } from '$lib/server/richSeoData.js';
import { withSupermodelo } from '$lib/server/supermodelo.js';
import { builderSeoData } from '$lib/server/builderSeoData.js';
import { builderFacts } from '$lib/server/builderFacts.js';
import { fairSeoData, fairFaqExtra } from '$lib/server/fairSeoData.js';
import { activitySeoData } from '$lib/server/activitySeoData.js';
import { getProjectById } from '$lib/projectData.js';
import { timelineNodes } from '$lib/fairTimelineNodes.js';
import newsRaw from '$lib/newsData.json';
import { cityIntrosFor } from '$lib/server/cityContent.js';
import { texts as pricingTexts, extraData as pricingExtra } from '$lib/server/pricingCopy.js';

export const entries = () => prerenderEntries;

// Portadas de noticia para el listado del blog (el catch-all también sirve /blog en
// los 11 idiomas). Solo los campos que pinta la tarjeta: el cuerpo del artículo es el
// 78 % del peso de newsData.json y en el listado no se usa. Importar el JSON desde el
// componente lo metía en el bundle del cliente de TODO el sitio.
const newsCards = newsRaw.map((n) => ({
  slug: n.slug, title: n.title, excerpt: n.excerpt, date: n.date,
  location: n.location, lang: n.lang, image: n.image,
  sourceName: n.sourceName, sourceUrl: n.sourceUrl
}));

// Primera frase de la ficha de una feria: es el resumen que ya escribimos para el
// cuerpo de su página, así que sirve tal cual como tooltip del calendario sectorial
// sin redactar (ni traducir) nada nuevo.
function firstSentence(html) {
  if (!html) return '';
  const text = String(html).replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
  // Corta en el primer punto seguido de espacio; si no lo hay, deja el texto entero.
  const m = /^(.+?[.!?。！？])(\s|$)/.exec(text);
  return (m ? m[1] : text).trim();
}

// Resúmenes de las ferias que van a salir en el "Calendario de expansión" de esta
// ficha (7 como mucho). Se resuelven aquí porque fairSeoData es server-only y pesa
// 744 KB: mandar el diccionario entero al cliente no es una opción.
function timelineSummaries(fairSlug, lang) {
  const out = {};
  for (const n of timelineNodes({ slug: fairSlug, lang })) {
    const entry = fairSeoData[n.slug];
    const s = entry && firstSentence(entry[lang] || entry.es);
    if (s) out[n.slug] = s;
  }
  return out;
}

export function load({ params }) {
  const route = resolveRoute(params.path || '');
  // StandQuote: las secciones retiradas redirigen a la portada de su idioma
  // (cinturón por si alguna URL llega enlazada desde fuera; ni se prerenderizan).
  if (BRAND.leadGen && SQ_REMOVED_SECTIONS.has(route.section)) {
    throw redirect(308, route.lang && route.lang !== 'es' ? `/${route.lang}/` : '/');
  }
  // Las páginas paralelas de constructor tienen su propio origen de contenido.
  // Supermodelo (docs/supermodelo.md): suma bloques, FAQ y descripción a las plazas que lo tienen.
  const richSeo = (BRAND.leadGen ? richSeoData[route.section] : withSupermodelo(route.section, richSeoData[route.section])) || builderSeoData[route.section] || null;
  // Ficha de datos de las páginas paralelas: se compone en servidor (ver
  // server/builderFacts.js) y llega ya resuelta en el HTML, sin coste en el cliente.
  const facts = builderSeoData[route.section] ? builderFacts(route.section, route.lang || 'es') : null;
  if (!richSeo && (route.section in cityData || route.section === 'services')) {
    console.warn(`[seo] Falta richSeoData["${route.section}"]`);
  }
  // Contenido SEO único por feria (solo cuando la ruta es una feria concreta).
  const fairSeo = route.section === 'feria' ? (fairSeoData[route.fairSlug] || null) : null;
  // FAQs de objecion propias de la feria (capa Platino); null si esa ficha no las tiene.
  const fairFaq = route.section === 'feria' ? (fairFaqExtra[route.fairSlug] || null) : null;
  const fairTimelineSummaries = route.section === 'feria'
    ? timelineSummaries(route.fairSlug, route.lang || 'es')
    : null;
  // Intro única por actividad (solo en el hub /actividad/<tag>).
  const activitySeo = route.section === 'activity' ? (activitySeoData[route.tag] || null) : null;
  // Proyecto (solo en las URLs ja /ja/プロジェクト/{slug}). Se reutiliza el componente
  // de proyecto con lang=ja fijo en el catch-all.
  const project = route.section === 'project' ? (getProjectById(route.projectId) || null) : null;
  const news = route.section === 'noticias' ? newsCards : null;
  // Las tarjetas de ciudad solo las pinta Site.svelte; las fichas de feria, de proyecto
  // y de actividad no las llevan, así que ahí ni se adjuntan.
  const SITE_SECTIONS = new Set(['feria', 'project', 'activity', 'activityIndex', 'noticias']);
  const cityIntros = SITE_SECTIONS.has(route.section) ? null : cityIntrosFor(route.lang || 'es');
  // Textos de la página de precios, ya resueltos al idioma de la página. Antes vivían
  // dentro de Precios.svelte con los 11 idiomas, y como la ruta comodín importa de forma
  // estática los seis componentes de página, ese peso lo descargaba también quien entraba
  // a una ficha de feria o a la portada.
  const pl = route.lang || 'es';
  const pricingCopy = route.section === 'precios'
    ? { ...(pricingTexts[pl] || pricingTexts.es), ...(pricingExtra[pl] || pricingExtra.es) }
    : null;
  return { ...route, richSeo, facts, fairSeo, fairFaq, fairTimelineSummaries, activitySeo, project, news, cityIntros, pricingCopy };
}
