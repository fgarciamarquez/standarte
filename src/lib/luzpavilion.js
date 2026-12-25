// LuzPavilion, la unidad de Standarte para eventos de verano (25/12/2026, decisión del
// usuario: que cada posición de standarte.es ayude a luzpavilion.es).
//  - Pie de todas las páginas: UN enlace con la marca. Nunca «alquiler de carpas en X»
//    repetido en miles de páginas: Google trata eso como enlaces manipulados.
//  - Páginas de ciudad de España y Portugal: un bloque que enlaza a la página de SU provincia.
//  - Fichas de vino y gastronomía de España y Portugal: un bloque a la página de ferias.
//  - Portada: un bloque con los tres usos.
// Las paralelas de constructor NO llevan bloque, solo el pie. El bloque no usa H2: los de
// ciudad y feria siguen el patrón de h2Seo.js. No existe en StandQuote.
export const LUZ_URL = 'https://luzpavilion.es';

// luzpavilion.es está en español, portugués e inglés; el resto de idiomas va al inglés.
const L = (lang) => (lang === 'es' || lang === 'pt' ? lang : 'en');
export const luzHome = (lang) => `${LUZ_URL}${{ es: '/', pt: '/pt/', en: '/en/' }[L(lang)]}`;

const PATHS = {
  bodas: { es: '/carpas-para-bodas/', pt: '/pt/tendas-para-casamentos/', en: '/en/tents-for-weddings/' },
  ferias: { es: '/carpas-para-ferias-gastronomicas/', pt: '/pt/tendas-para-feiras-gastronomicas/', en: '/en/tents-for-food-fairs/' },
  publicos: { es: '/carpas-para-ayuntamientos/', pt: '/pt/tendas-para-municipios/', en: '/en/tents-for-town-halls/' }
};
const path = (k, lang) => `${LUZ_URL}${PATHS[k][L(lang)]}`;
const prov = (c) => `${LUZ_URL}/carpas-para-eventos-y-bodas-en-${c}/`;

const PIE = {
  es: 'LuzPavilion, carpas para eventos de verano', pt: 'LuzPavilion, tendas para eventos de verão',
  en: 'LuzPavilion, tents for summer events', de: 'LuzPavilion, Zelte für Sommerevents',
  fr: 'LuzPavilion, tentes pour événements d’été', it: 'LuzPavilion, tende per eventi estivi',
  nl: 'LuzPavilion, tenten voor zomerevenementen', zh: 'LuzPavilion 夏季活动篷房',
  hi: 'LuzPavilion, ग्रीष्मकालीन आयोजनों के टेंट', ko: 'LuzPavilion 여름 행사용 텐트', ja: 'LuzPavilion 夏のイベント用テント'
};
export const luzFooter = (lang) => ({ href: luzHome(lang), label: PIE[lang] || PIE.en });

const T = {
  es: { titulo: 'LuzPavilion, nuestra unidad especial para eventos de verano', texto: 'Además de stands, diseñamos carpas de madera y lona translúcida para bodas, ferias al aire libre y fiestas. Se sostienen con contrapesos, sin perforar el suelo.', feria: '¿Preparas también una cata, un mercado o una feria al aire libre? LuzPavilion, nuestra unidad especial para eventos de verano, diseña carpas de madera y lona translúcida que se montan sin perforar el suelo.', bodas: 'Carpas para bodas', ferias: 'Carpas para ferias gastronómicas', publicos: 'Carpas para plazas y ayuntamientos', web: 'Conoce LuzPavilion' },
  pt: { titulo: 'LuzPavilion, a nossa unidade especial para eventos de verão', texto: 'Além de stands, desenhamos tendas de madeira e lona translúcida para casamentos, feiras ao ar livre e festas. Apoiam-se em contrapesos, sem perfurar o chão.', feria: 'Prepara também uma prova, um mercado ou uma feira ao ar livre? A LuzPavilion, a nossa unidade especial para eventos de verão, desenha tendas de madeira e lona translúcida que se montam sem perfurar o chão.', bodas: 'Tendas para casamentos', ferias: 'Tendas para feiras gastronómicas', publicos: 'Tendas para praças e municípios', web: 'Conheça a LuzPavilion' },
  en: { titulo: 'LuzPavilion, our special unit for summer events', texto: 'As well as exhibition stands, we design timber and translucent canvas tents for weddings, open-air fairs and parties. They stand on counterweights, with no drilling into the ground.', feria: 'Also planning a tasting, a market or an open-air fair? LuzPavilion, our special unit for summer events, designs timber and translucent canvas tents that go up without drilling into the ground.', bodas: 'Wedding tents', ferias: 'Tents for food fairs', publicos: 'Tents for squares and town halls', web: 'Discover LuzPavilion' },
  de: { titulo: 'LuzPavilion, unsere Spezialeinheit für Sommerevents', texto: 'Neben Messeständen entwerfen wir Zelte aus Holz und lichtdurchlässigem Gewebe für Hochzeiten, Märkte im Freien und Feste. Sie stehen auf Gegengewichten, ohne den Boden anzubohren.', feria: 'Planen Sie auch eine Verkostung oder einen Markt im Freien? LuzPavilion, unsere Spezialeinheit für Sommerevents, entwirft Zelte aus Holz und lichtdurchlässigem Gewebe, die ohne Bohren aufgebaut werden.', bodas: 'Hochzeitszelte', ferias: 'Zelte für Genussmessen', publicos: 'Zelte für Plätze und Gemeinden', web: 'LuzPavilion entdecken' },
  fr: { titulo: 'LuzPavilion, notre unité spéciale pour les événements d’été', texto: 'En plus des stands, nous concevons des tentes en bois et toile translucide pour mariages, foires en plein air et fêtes. Elles tiennent par des contrepoids, sans percer le sol.', feria: 'Vous préparez aussi une dégustation, un marché ou une foire en plein air ? LuzPavilion, notre unité spéciale pour les événements d’été, conçoit des tentes en bois et toile translucide qui se montent sans percer le sol.', bodas: 'Tentes pour mariages', ferias: 'Tentes pour foires gastronomiques', publicos: 'Tentes pour places et mairies', web: 'Découvrir LuzPavilion' },
  it: { titulo: 'LuzPavilion, la nostra unità speciale per eventi estivi', texto: 'Oltre agli stand, progettiamo tende in legno e telo traslucido per matrimoni, fiere all’aperto e feste. Poggiano su contrappesi, senza forare il suolo.', feria: 'Prepari anche una degustazione, un mercato o una fiera all’aperto? LuzPavilion, la nostra unità speciale per eventi estivi, progetta tende in legno e telo traslucido che si montano senza forare il suolo.', bodas: 'Tende per matrimoni', ferias: 'Tende per fiere gastronomiche', publicos: 'Tende per piazze e comuni', web: 'Scopri LuzPavilion' },
  nl: { titulo: 'LuzPavilion, onze speciale afdeling voor zomerevenementen', texto: 'Naast stands ontwerpen we tenten van hout en lichtdoorlatend doek voor bruiloften, beurzen in de open lucht en feesten. Ze staan op contragewichten, zonder in de grond te boren.', feria: 'Plant u ook een proeverij, markt of beurs in de open lucht? LuzPavilion, onze speciale afdeling voor zomerevenementen, ontwerpt tenten van hout en lichtdoorlatend doek die zonder boren worden opgebouwd.', bodas: 'Trouwtenten', ferias: 'Tenten voor foodbeurzen', publicos: 'Tenten voor pleinen en gemeenten', web: 'Ontdek LuzPavilion' },
  zh: { titulo: 'LuzPavilion，我们的夏季活动专属部门', texto: '除展台外，我们还为婚礼、户外展会和庆典设计木结构透光篷房，依靠配重固定，无需在地面打孔。', feria: '您也在筹备品鉴会、市集或户外展会吗？LuzPavilion 是我们的夏季活动专属部门，设计无需在地面打孔即可搭建的木结构透光篷房。', bodas: '婚礼篷房', ferias: '美食展会篷房', publicos: '广场与市政篷房', web: '了解 LuzPavilion' },
  hi: { titulo: 'LuzPavilion, ग्रीष्मकालीन आयोजनों के लिए हमारी विशेष इकाई', texto: 'स्टैंड के अलावा हम शादियों, खुले मेलों और उत्सवों के लिए लकड़ी और पारभासी कैनवास के टेंट डिज़ाइन करते हैं। ये प्रतिभार पर टिकते हैं, ज़मीन में छेद किए बिना।', feria: 'क्या आप चखने का कार्यक्रम, बाज़ार या खुला मेला भी आयोजित कर रहे हैं? LuzPavilion, ग्रीष्मकालीन आयोजनों की हमारी विशेष इकाई, लकड़ी और पारभासी कैनवास के टेंट डिज़ाइन करती है जो ज़मीन में छेद किए बिना लगते हैं।', bodas: 'शादी के टेंट', ferias: 'खाद्य मेलों के टेंट', publicos: 'चौकों और नगरपालिकाओं के टेंट', web: 'LuzPavilion के बारे में जानें' },
  ko: { titulo: 'LuzPavilion, 여름 행사를 위한 특별 부문', texto: '부스 외에도 결혼식, 야외 박람회, 축제를 위한 목재와 반투명 천막 텐트를 디자인합니다. 바닥에 구멍을 뚫지 않고 균형추로 고정합니다.', feria: '시음회, 마켓 또는 야외 박람회도 준비 중이신가요? 여름 행사를 위한 특별 부문 LuzPavilion은 바닥에 구멍을 뚫지 않고 설치하는 목재와 반투명 천막 텐트를 디자인합니다.', bodas: '웨딩 텐트', ferias: '미식 박람회용 텐트', publicos: '광장 및 시청용 텐트', web: 'LuzPavilion 알아보기' },
  ja: { titulo: 'LuzPavilion、夏のイベントのための特別部門', texto: '展示ブースに加え、結婚式、屋外フェア、お祭りのための木と透光膜のテントを設計しています。地面に穴を開けず、カウンターウェイトで自立します。', feria: '試飲会やマーケット、屋外フェアもご計画ですか？夏のイベントのための特別部門 LuzPavilion は、地面に穴を開けずに設営できる木と透光膜のテントを設計しています。', bodas: '結婚式用テント', ferias: 'フードフェア用テント', publicos: '広場・自治体向けテント', web: 'LuzPavilion を見る' }
};

// Página de ciudad → provincia de luzpavilion.es (solo en español) y su nombre.
const PROVINCIA = {
  madrid: ['madrid', 'Madrid'], barcelona: ['barcelona', 'Barcelona'], bilbao: ['bizkaia', 'Bizkaia'], valencia: ['valencia', 'Valencia'],
  sevilla: ['sevilla', 'Sevilla'], malaga: ['malaga', 'Málaga'], zaragoza: ['zaragoza', 'Zaragoza'], alicante: ['alicante', 'Alicante'], elche: ['alicante', 'la provincia de Alicante'],
  murcia: ['murcia', 'Murcia'], valladolid: ['valladolid', 'Valladolid'], salamanca: ['salamanca', 'Salamanca'], coruna: ['a-coruna', 'A Coruña'], santiago: ['a-coruna', 'la provincia de A Coruña'],
  lleida: ['lleida', 'Lleida'], girona: ['girona', 'Girona'], santander: ['cantabria', 'Cantabria'], irun: ['gipuzkoa', 'Gipuzkoa'], san_sebastian: ['gipuzkoa', 'Gipuzkoa'],
  logrono: ['la-rioja', 'La Rioja'], pamplona: ['navarra', 'Navarra'], vitoria: ['alava', 'Álava'], aranda: ['burgos', 'Burgos'], teruel: ['teruel', 'Teruel'],
  gijon: ['asturias', 'Asturias'], silleda: ['pontevedra', 'Pontevedra'], vigo: ['pontevedra', 'Pontevedra'], ourense: ['ourense', 'Ourense'],
  ibiza: ['baleares', 'Baleares'], menorca: ['baleares', 'Baleares'], mallorca: ['baleares', 'Baleares'], islas_canarias: ['las-palmas', 'Las Palmas'],
  ciudad_real: ['ciudad-real', 'Ciudad Real'], almeria: ['almeria', 'Almería'], jaen: ['jaen', 'Jaén'], huelva: ['huelva', 'Huelva'], cordoba: ['cordoba', 'Córdoba'],
  granada: ['granada', 'Granada'], cadiz: ['cadiz', 'Cádiz']
};
// Ciudades con página propia en los tres idiomas de luzpavilion.es.
const CIUDAD = { badajoz: ['badajoz', 'Badajoz'], montaje_badajoz: ['badajoz', 'Badajoz'], montaje_zafra: ['zafra', 'Zafra'], montaje_don_benito: ['don-benito', 'Don Benito'], trujillo: ['trujillo', 'Trujillo'], portugal_sur: ['evora', 'Évora'] };
// Plazas de España y Portugal sin página propia: bloque con enlace general.
const GENERAL = new Set(['ceuta', 'melilla', 'lisboa', 'oporto', 'batalha', 'regua', 'santarem', 'islas_de_madeira']);

const ciudadLink = (key, lang) => {
  const l = L(lang);
  if (CIUDAD[key]) {
    const [slug, nombre] = CIUDAD[key];
    return {
      es: { href: `${LUZ_URL}/instalacion-carpa-${slug}/`, label: `Alquiler de carpas en ${nombre}` },
      pt: { href: `${LUZ_URL}/pt/tendas-para-eventos-${slug}/`, label: `Tendas para eventos em ${nombre}` },
      en: { href: `${LUZ_URL}/en/tent-hire-${slug}/`, label: lang === 'en' ? `Tent hire in ${nombre}` : `LuzPavilion ${nombre}` }
    }[l];
  }
  if (l === 'es' && PROVINCIA[key]) return { href: prov(PROVINCIA[key][0]), label: `Alquiler de carpas en ${PROVINCIA[key][1]}` };
  return null;
};

const tx = (lang) => T[lang] || T.en;
const web = (lang) => ({ href: luzHome(lang), label: tx(lang).web });

// Devuelve { titulo, texto, links } o null si la página no lleva bloque.
export function luzCiudad(key, lang) {
  if (!PROVINCIA[key] && !CIUDAD[key] && !GENERAL.has(key)) return null;
  return { titulo: tx(lang).titulo, texto: tx(lang).texto, links: [ciudadLink(key, lang) || web(lang)] };
}
const USOS_FERIA = ['vino', 'gastronomia-hosteleria'];
export function luzFeria(fair, tags, cityKey, lang) {
  if (!fair || !['es', 'pt'].includes(fair.country) || !(tags || []).some((t) => USOS_FERIA.includes(t))) return null;
  const c = cityKey && ciudadLink(cityKey, lang);
  return { titulo: '', texto: tx(lang).feria, links: [{ href: path('ferias', lang), label: tx(lang).ferias }, ...(c ? [c] : [])] };
}
export const luzPortada = (lang) => ({
  titulo: tx(lang).titulo, texto: tx(lang).texto,
  links: [...['bodas', 'ferias', 'publicos'].map((k) => ({ href: path(k, lang), label: tx(lang)[k] })), web(lang)]
});
