// Reescribe los textos de las páginas /proyectos/<id> (14/12/2026, decisión del usuario).
//
// Las 136 páginas NO son stands de clientes: son prototipos 3D que Standarte preparó para
// captar empresas (salían de una lista de prospección). Los textos anteriores decían que el
// stand se había fabricado para cada empresa, la nombraban y tenían datos incoherentes
// (traducciones que decían Madrid, «20 años de experiencia», «fabricado íntegramente»…).
// Decisión del usuario: presentarlas como PROPUESTA DE DISEÑO 3D para una empresa de un
// sector, SIN nombrar a la empresa y sin decir que se construyó.
//
// Lo único propio y verificable de cada página es lo que enseñan sus renders: se revisaron
// uno a uno y se anotaron en scripts/data/proyectos_prototipos.mjs (planta, elementos,
// colores, vista cenital, alzado con cotas, variantes). Este script compone el texto en los
// 11 idiomas a partir de esas anotaciones, del número real de vistas y del vídeo si lo hay.
//
// Uso: node scripts/rewrite_project_texts.mjs   (reescribe src/lib/projectData.js; idempotente)
import { writeFileSync } from 'node:fs';
import { fileURLToPath, pathToFileURL } from 'node:url';
import path from 'node:path';
import { OBS, S } from './data/proyectos_prototipos.mjs';

const root = path.dirname(path.dirname(fileURLToPath(import.meta.url)));
const dataPath = path.join(root, 'src', 'lib', 'projectData.js');
const { projects } = await import(pathToFileURL(dataPath).href);

const LANGS = ['es', 'en', 'pt', 'de', 'fr', 'it', 'nl', 'zh', 'hi', 'ko', 'ja'];

// Mismos renders con dos URL (comprobado con un hash perceptivo): la copia apunta su
// canónica al original y sale del sitemap. La URL sigue viva.
const DUPLICATES = {
  stand_para_produccion_vino_barcelona: 'stand_para_bodega_familia_bujanda_ciudad_real',
  stand_para_exportacion_vinos_madrid: 'stand_para_distribucion_vinos_ciudad_real'
};

// Ubicaciones mal escritas o sin sentido en los datos antiguos.
const LOCATION_FIX = { Malaga: 'Málaga', 'Dubai-Amsterdam': 'Madrid' };

const CITY = {
  Madrid: ['Madrid', 'Madrid', 'Madrid', 'Madrid', 'Madrid', 'Madrid', 'Madrid', '马德里', 'मैड्रिड', '마드리드', 'マドリード'],
  Barcelona: ['Barcelona', 'Barcelona', 'Barcelona', 'Barcelona', 'Barcelone', 'Barcellona', 'Barcelona', '巴塞罗那', 'बार्सिलोना', '바르셀로나', 'バルセロナ'],
  Bilbao: ['Bilbao', 'Bilbao', 'Bilbau', 'Bilbao', 'Bilbao', 'Bilbao', 'Bilbao', '毕尔巴鄂', 'बिलबाओ', '빌바오', 'ビルバオ'],
  'Málaga': ['Málaga', 'Malaga', 'Málaga', 'Málaga', 'Malaga', 'Malaga', 'Málaga', '马拉加', 'मलागा', '말라가', 'マラガ'],
  Lisboa: ['Lisboa', 'Lisbon', 'Lisboa', 'Lissabon', 'Lisbonne', 'Lisbona', 'Lissabon', '里斯本', 'लिस्बन', '리스본', 'リスボン'],
  Badajoz: ['Badajoz', 'Badajoz', 'Badajoz', 'Badajoz', 'Badajoz', 'Badajoz', 'Badajoz', '巴达霍斯', 'बदाहोस', '바다호스', 'バダホス'],
  Almendralejo: ['Almendralejo', 'Almendralejo', 'Almendralejo', 'Almendralejo', 'Almendralejo', 'Almendralejo', 'Almendralejo', '阿尔门德拉莱霍', 'अल्मेंद्रालेखो', '알멘드랄레호', 'アルメンドラレホ'],
  Zafra: ['Zafra', 'Zafra', 'Zafra', 'Zafra', 'Zafra', 'Zafra', 'Zafra', '萨夫拉', 'ज़ाफ़्रा', '사프라', 'サフラ'],
  'Don Benito': ['Don Benito', 'Don Benito', 'Don Benito', 'Don Benito', 'Don Benito', 'Don Benito', 'Don Benito', '唐贝尼托', 'डॉन बेनिटो', '돈베니토', 'ドン・ベニート'],
  'Ciudad Real': ['Ciudad Real', 'Ciudad Real', 'Ciudad Real', 'Ciudad Real', 'Ciudad Real', 'Ciudad Real', 'Ciudad Real', '雷阿尔城', 'सियूदाद रेआल', '시우다드레알', 'シウダー・レアル']
};

// ---------------------------------------------------------------------------------------
// Vocabulario: planta (L), elementos (E) y colores (C) por idioma.
// ---------------------------------------------------------------------------------------
const L = {
  es: { I: 'Es un stand en isla, abierto por sus cuatro lados.', P: 'Es un stand en península, abierto por tres lados.', E: 'Es un stand en esquina, abierto por dos lados.', F: 'Es un stand frontal, abierto al pasillo por un solo lado.', C: 'Es un volumen cerrado, con el acceso por uno de sus frentes.', D: 'Es un conjunto de peanas y piezas de marca repartidas por un espacio abierto.', M: 'Son varios módulos pequeños e independientes.', K: 'Es un módulo compacto que reúne barra y exposición en una sola pieza.' },
  en: { I: 'It is an island stand, open on all four sides.', P: 'It is a peninsula stand, open on three sides.', E: 'It is a corner stand, open on two sides.', F: 'It is an inline stand, open to the aisle on one side only.', C: 'It is a closed volume, entered from one of its fronts.', D: 'It is a set of plinths and brand pieces spread across an open floor.', M: 'It is made up of several small, independent modules.', K: 'It is a compact unit that combines a bar and a display in a single piece.' },
  pt: { I: 'É um stand em ilha, aberto pelos quatro lados.', P: 'É um stand em península, aberto por três lados.', E: 'É um stand de esquina, aberto por dois lados.', F: 'É um stand frontal, aberto ao corredor por um só lado.', C: 'É um volume fechado, com o acesso por uma das frentes.', D: 'É um conjunto de pódios e peças de marca distribuídos por um espaço aberto.', M: 'São vários módulos pequenos e independentes.', K: 'É um módulo compacto que junta balcão e exposição numa só peça.' },
  de: { I: 'Es ist ein Inselstand, an allen vier Seiten offen.', P: 'Es ist ein Kopfstand, an drei Seiten offen.', E: 'Es ist ein Eckstand, an zwei Seiten offen.', F: 'Es ist ein Reihenstand, nur an einer Seite zum Gang offen.', C: 'Es ist ein geschlossener Baukörper mit Zugang von einer Stirnseite.', D: 'Es ist eine Gruppe von Podesten und Markenelementen auf einer offenen Fläche.', M: 'Es sind mehrere kleine, unabhängige Module.', K: 'Es ist ein kompaktes Modul, das Theke und Präsentation in einem Element vereint.' },
  fr: { I: 'C’est un stand en îlot, ouvert sur ses quatre côtés.', P: 'C’est un stand en péninsule, ouvert sur trois côtés.', E: 'C’est un stand d’angle, ouvert sur deux côtés.', F: 'C’est un stand linéaire, ouvert sur l’allée d’un seul côté.', C: 'C’est un volume fermé, accessible par l’une de ses façades.', D: 'C’est un ensemble de socles et d’éléments de marque répartis sur un espace ouvert.', M: 'Ce sont plusieurs petits modules indépendants.', K: 'C’est un module compact qui réunit bar et présentation en une seule pièce.' },
  it: { I: 'È uno stand a isola, aperto su tutti e quattro i lati.', P: 'È uno stand a penisola, aperto su tre lati.', E: 'È uno stand d’angolo, aperto su due lati.', F: 'È uno stand in linea, aperto sul corridoio da un solo lato.', C: 'È un volume chiuso, con l’accesso da uno dei fronti.', D: 'È un insieme di pedane ed elementi di marca distribuiti in uno spazio aperto.', M: 'Sono diversi moduli piccoli e indipendenti.', K: 'È un modulo compatto che unisce banco ed esposizione in un unico pezzo.' },
  nl: { I: 'Het is een eilandstand, aan alle vier zijden open.', P: 'Het is een kopstand, aan drie zijden open.', E: 'Het is een hoekstand, aan twee zijden open.', F: 'Het is een rijstand, alleen aan één zijde open naar het gangpad.', C: 'Het is een gesloten volume met de toegang aan één van de gevels.', D: 'Het is een reeks sokkels en merkelementen verspreid over een open vloer.', M: 'Het zijn meerdere kleine, losse modules.', K: 'Het is een compact element dat bar en presentatie in één stuk combineert.' },
  zh: { I: '这是一个四面开放的岛型展台。', P: '这是一个三面开放的半岛型展台。', E: '这是一个两面开放的转角展台。', F: '这是一个仅一面朝向通道开放的单开口展台。', C: '这是一个封闭的体块，从其中一个立面进入。', D: '这是一组分散布置在开放区域中的展台座和品牌构件。', M: '由多个独立的小型模块组成。', K: '这是一个把吧台和展示合为一体的紧凑模块。' },
  hi: { I: 'यह चारों ओर से खुला आइलैंड स्टैंड है।', P: 'यह तीन ओर से खुला पेनिनसुला स्टैंड है।', E: 'यह दो ओर से खुला कॉर्नर स्टैंड है।', F: 'यह इनलाइन स्टैंड है, जो गलियारे की ओर केवल एक तरफ़ खुला है।', C: 'यह एक बंद संरचना है, जिसमें एक सामने की ओर से प्रवेश है।', D: 'यह खुली जगह में फैले पोडियम और ब्रांड तत्वों का समूह है।', M: 'यह कई छोटे, स्वतंत्र मॉड्यूल से बना है।', K: 'यह एक कॉम्पैक्ट मॉड्यूल है जिसमें बार और डिस्प्ले एक ही इकाई में हैं।' },
  ko: { I: '네 면이 모두 열린 아일랜드형 부스입니다.', P: '세 면이 열린 반도형 부스입니다.', E: '두 면이 열린 코너형 부스입니다.', F: '통로 쪽 한 면만 열린 인라인형 부스입니다.', C: '한쪽 전면으로 출입하는 닫힌 구조입니다.', D: '열린 공간에 받침대와 브랜드 요소를 흩어 배치한 구성입니다.', M: '작고 독립된 여러 모듈로 이루어져 있습니다.', K: '바와 진열대를 하나로 합친 컴팩트한 모듈입니다.' },
  ja: { I: '四方が開いた島型のブースです。', P: '三方が開いた半島型のブースです。', E: '二方が開いた角小間のブースです。', F: '通路側の一面だけが開いた並列型のブースです。', C: '閉じたボリュームで、正面の一つから出入りします。', D: '開けた床に台座とブランド要素を点在させた構成です。', M: '小さな独立したモジュールをいくつか組み合わせています。', K: 'バーと展示を一体にしたコンパクトなユニットです。' }
};

const E = {
  mos: ['un mostrador de recepción', 'a reception counter', 'um balcão de receção', 'eine Empfangstheke', 'un comptoir d’accueil', 'un banco reception', 'een ontvangstbalie', '接待台', 'रिसेप्शन काउंटर', '안내 데스크', '受付カウンター'],
  tot: ['un tótem con la marca', 'a branded totem', 'um totem com a marca', 'eine Markenstele', 'un totem à la marque', 'un totem con il marchio', 'een totem met het merk', '品牌标识柱', 'ब्रांड वाला टोटेम', '브랜드 토템', 'ブランドのトーテム'],
  car: ['un rótulo elevado con la marca', 'a raised brand sign', 'um letreiro elevado com a marca', 'ein erhöhtes Markenschild', 'une enseigne en hauteur', 'un’insegna sospesa con il marchio', 'een verhoogd merkbord', '高空品牌标识', 'ऊँचाई पर ब्रांड साइन', '높이 단 브랜드 사인', '高所のブランドサイン'],
  pan: ['pantallas', 'screens', 'ecrãs', 'Bildschirme', 'des écrans', 'schermi', 'schermen', '显示屏', 'स्क्रीन', '스크린', 'モニター'],
  exp: ['vitrinas o expositores para el producto', 'product showcases and displays', 'vitrinas ou expositores para o produto', 'Vitrinen und Produktpräsentationen', 'des vitrines et présentoirs pour le produit', 'vetrine o espositori per il prodotto', 'vitrines en displays voor het product', '产品展柜与展示架', 'उत्पाद के लिए शोकेस और डिस्प्ले', '제품 쇼케이스와 진열대', '製品用のショーケースや什器'],
  bot: ['botelleros', 'bottle displays', 'garrafeiras', 'Flaschenregale', 'des présentoirs à bouteilles', 'portabottiglie', 'flessenrekken', '酒瓶展示架', 'बोतल डिस्प्ले', '와인 보틀 진열대', 'ボトルディスプレイ'],
  est: ['estanterías de exposición', 'display shelving', 'estantes de exposição', 'Ausstellungsregale', 'des étagères d’exposition', 'scaffalature espositive', 'presentatieschappen', '展示货架', 'डिस्प्ले शेल्फ़', '진열 선반', '展示棚'],
  alt: ['mesas altas con taburetes', 'high tables with stools', 'mesas altas com bancos', 'Stehtische mit Hockern', 'des mange-debout avec tabourets', 'tavoli alti con sgabelli', 'statafels met krukken', '高桌与吧凳', 'स्टूल के साथ ऊँची मेज़ें', '하이 테이블과 스툴', 'ハイテーブルとスツール'],
  reu: ['mesas de reunión', 'meeting tables', 'mesas de reunião', 'Besprechungstische', 'des tables de réunion', 'tavoli riunione', 'vergadertafels', '洽谈桌', 'बैठक की मेज़ें', '미팅 테이블', '商談テーブル'],
  sof: ['una zona de sillones', 'a lounge area', 'uma zona de poltronas', 'eine Lounge mit Sesseln', 'un coin salon', 'una zona salotto', 'een loungehoek', '休息沙发区', 'लाउंज क्षेत्र', '라운지 공간', 'ラウンジスペース'],
  alm: ['un almacén con puerta', 'a lockable storeroom', 'um arrumo com porta', 'einen Lagerraum mit Tür', 'une réserve avec porte', 'un ripostiglio con porta', 'een opslagruimte met deur', '带门储藏间', 'दरवाज़े वाला स्टोररूम', '문이 있는 창고', '扉付きの倉庫'],
  sal: ['una sala de reuniones cerrada', 'an enclosed meeting room', 'uma sala de reuniões fechada', 'einen geschlossenen Besprechungsraum', 'une salle de réunion fermée', 'una sala riunioni chiusa', 'een afgesloten vergaderruimte', '封闭会议室', 'बंद मीटिंग रूम', '독립된 회의실', '個室の会議室'],
  gra: ['gráfica de gran formato', 'large-format graphics', 'gráfica de grande formato', 'großformatige Grafik', 'des visuels grand format', 'grafica di grande formato', 'grootformaat graphics', '大幅面画面', 'बड़े आकार के ग्राफ़िक्स', '대형 그래픽', '大判グラフィック'],
  lam: ['lamas verticales', 'vertical slats', 'lâminas verticais', 'vertikale Lamellen', 'des lames verticales', 'lamelle verticali', 'verticale lamellen', '竖向格栅', 'ऊर्ध्वाधर पट्टियाँ', '수직 루버', '縦ルーバー'],
  pla: ['plantas', 'plants', 'plantas', 'Pflanzen', 'des plantes', 'piante', 'planten', '绿植', 'पौधे', '식물', '植栽'],
  tar: ['tarima o pavimento propio', 'its own raised floor or flooring', 'estrado ou pavimento próprio', 'einen eigenen Boden oder ein Podest', 'un plancher ou un revêtement de sol propre', 'pedana o pavimento proprio', 'een eigen podium of vloer', '独立地台或地面铺装', 'अपना फ़र्श या प्लेटफ़ॉर्म', '자체 바닥재 또는 단', '専用の床またはステージ'],
  luz: ['iluminación integrada', 'built-in lighting', 'iluminação integrada', 'integrierte Beleuchtung', 'un éclairage intégré', 'illuminazione integrata', 'geïntegreerde verlichting', '内嵌照明', 'अंतर्निर्मित प्रकाश व्यवस्था', '일체형 조명', '造作照明'],
  cel: ['una pérgola o estructura superior', 'a pergola or overhead structure', 'uma pérgula ou estrutura superior', 'eine Pergola oder Überkopfkonstruktion', 'une pergola ou structure haute', 'una pergola o struttura superiore', 'een pergola of bovenstructuur', '顶部框架或棚架', 'पर्गोला या ऊपरी संरचना', '퍼걸러 또는 상부 구조', 'パーゴラや上部構造'],
  trs: ['una estructura de truss', 'a truss structure', 'uma estrutura de truss', 'eine Traversenkonstruktion', 'une structure en truss', 'una struttura in truss', 'een trussconstructie', '桁架结构', 'ट्रस संरचना', '트러스 구조', 'トラス構造'],
  mur: ['un jardín vertical', 'a green wall', 'um jardim vertical', 'eine begrünte Wand', 'un mur végétal', 'un giardino verticale', 'een groene wand', '垂直绿墙', 'वर्टिकल गार्डन', '수직 정원', '壁面緑化'],
  let: ['letras corpóreas', 'freestanding 3D letters', 'letras volumétricas', 'freistehende 3D-Buchstaben', 'des lettres en relief', 'lettere scatolate', 'vrijstaande 3D-letters', '立体字', '3D अक्षर', '입체 문자', '立体文字'],
  esc: ['una pieza de forma escultórica que define el conjunto', 'a sculptural piece that shapes the whole stand', 'uma peça de forma escultórica que define o conjunto', 'ein skulpturales Element, das den ganzen Stand prägt', 'une pièce sculpturale qui dessine l’ensemble', 'un elemento scultoreo che definisce l’insieme', 'een sculpturaal element dat het geheel vormgeeft', '决定整体造型的雕塑式构件', 'पूरे स्टैंड को आकार देने वाला मूर्तिकला जैसा तत्व', '전체 형태를 결정하는 조형 요소', '全体の形を決める彫刻的な要素'],
  glo: ['un globo con la marca suspendido sobre el stand', 'a branded balloon hanging above the stand', 'um balão com a marca suspenso sobre o stand', 'einen Markenballon über dem Stand', 'un ballon à la marque suspendu au-dessus du stand', 'un pallone con il marchio sospeso sopra lo stand', 'een merkballon boven de stand', '悬挂在展台上方的品牌气球', 'स्टैंड के ऊपर लटका ब्रांड गुब्बारा', '부스 위에 매단 브랜드 풍선', 'ブース上空に吊るしたブランドバルーン']
};

const C = {
  bla: ['blanco', 'white', 'branco', 'Weiß', 'blanc', 'bianco', 'wit', '白色', 'सफ़ेद', '흰색', '白'],
  neg: ['negro', 'black', 'preto', 'Schwarz', 'noir', 'nero', 'zwart', '黑色', 'काला', '검정', '黒'],
  gri: ['gris', 'grey', 'cinzento', 'Grau', 'gris', 'grigio', 'grijs', '灰色', 'धूसर', '회색', 'グレー'],
  mad: ['tono madera', 'wood tones', 'tom madeira', 'Holztöne', 'tons bois', 'toni legno', 'houttinten', '木色', 'लकड़ी का रंग', '우드 톤', '木目'],
  azu: ['azul', 'blue', 'azul', 'Blau', 'bleu', 'blu', 'blauw', '蓝色', 'नीला', '파랑', '青'],
  roj: ['rojo', 'red', 'vermelho', 'Rot', 'rouge', 'rosso', 'rood', '红色', 'लाल', '빨강', '赤'],
  ver: ['verde', 'green', 'verde', 'Grün', 'vert', 'verde', 'groen', '绿色', 'हरा', '초록', '緑'],
  ama: ['amarillo', 'yellow', 'amarelo', 'Gelb', 'jaune', 'giallo', 'geel', '黄色', 'पीला', '노랑', '黄'],
  nar: ['naranja', 'orange', 'laranja', 'Orange', 'orange', 'arancione', 'oranje', '橙色', 'नारंगी', '주황', 'オレンジ'],
  mor: ['morado', 'purple', 'roxo', 'Violett', 'violet', 'viola', 'paars', '紫色', 'बैंगनी', '보라', '紫'],
  dor: ['dorado', 'gold', 'dourado', 'Gold', 'doré', 'oro', 'goud', '金色', 'सुनहरा', '금색', '金'],
  bei: ['beige', 'beige', 'bege', 'Beige', 'beige', 'beige', 'beige', '米色', 'बेज', '베이지', 'ベージュ'],
  mag: ['magenta', 'magenta', 'magenta', 'Magenta', 'magenta', 'magenta', 'magenta', '品红色', 'मैजेंटा', '마젠타', 'マゼンタ'],
  tur: ['turquesa', 'teal', 'turquesa', 'Türkis', 'turquoise', 'turchese', 'turquoise', '青绿色', 'फ़िरोज़ी', '청록', 'ターコイズ']
};

const AND = { es: ' y ', en: ' and ', pt: ' e ', de: ' und ', fr: ' et ', it: ' e ', nl: ' en ', zh: '和', hi: ' और ', ko: ', ', ja: '、' };
function list(items, lang) {
  if (lang === 'zh') return items.length > 1 ? items.slice(0, -1).join('、') + '和' + items[items.length - 1] : items[0];
  if (lang === 'ja' || lang === 'ko') return items.join(lang === 'ja' ? '、' : ', ');
  if (items.length < 2) return items[0] || '';
  // «y» ante i-/hi- en español → «e» (no hace falta con este vocabulario, pero por si acaso)
  let and = AND[lang];
  const last = items[items.length - 1];
  if (lang === 'es' && /^(i|hi)[^aeiou]/i.test(last)) and = ' e ';
  return items.slice(0, -1).join(', ') + and + last;
}
const cap = (s) => s.charAt(0).toUpperCase() + s.slice(1);

// ---------------------------------------------------------------------------------------
// Plantillas por idioma. sec = sector con artículo; city = ciudad; n = vistas.
// ---------------------------------------------------------------------------------------
const T = {
  es: {
    title: (sec, city) => `Stand para ${sec} en ${city}`,
    intro: (sec, city) => `Propuesta de diseño en 3D que Standarte preparó para ${sec}, con ${city} como plaza de referencia. Es un prototipo: así ve el cliente su stand —distribución, materiales y gráfica con su marca— antes de encargarlo.`,
    seen: (els) => `En las vistas se distinguen ${els}.`,
    palette: (cs) => `Gama de color: ${cs}.`,
    views: (n, o) => `La propuesta reúne ${n === 1 ? 'una vista renderizada' : `${n} vistas renderizadas`}${o.video ? ' y un recorrido en vídeo' : ''}${o.cen && o.cot ? ', entre ellas una vista cenital con el reparto de la planta y un alzado técnico con cotas' : o.cen ? ', entre ellas una vista cenital con el reparto de la planta' : o.cot ? ', entre ellas un alzado técnico con cotas' : ''}${o.var ? '; el diseño se presentó en dos variantes de color' : ''}.`,
    method: 'Así empieza cualquier encargo en Standarte: el prototipo 3D, en 72 horas, sobre el que se ajustan medidas, materiales y presupuesto. Si el cliente lo aprueba, el stand se fabrica en el taller propio de San Fernando de Henares y se monta en el recinto.'
  },
  en: {
    title: (sec, city) => `Stand for ${sec} in ${city}`,
    intro: (sec, city) => `A 3D design proposal that Standarte prepared for ${sec}, with ${city} as the reference venue city. It is a prototype: this is how the client sees the stand —layout, materials and branded graphics— before ordering it.`,
    seen: (els) => `The views show ${els}.`,
    palette: (cs) => `Colour palette: ${cs}.`,
    views: (n, o) => `The proposal includes ${n === 1 ? 'one rendered view' : `${n} rendered views`}${o.video ? ' and a video walkthrough' : ''}${o.cen && o.cot ? ', among them a top view of the floor plan and a dimensioned technical elevation' : o.cen ? ', among them a top view of the floor plan' : o.cot ? ', among them a dimensioned technical elevation' : ''}${o.var ? '; the design was presented in two colour variants' : ''}.`,
    method: 'Every Standarte project starts this way: the 3D prototype, within 72 hours, on which sizes, materials and budget are adjusted. If the client approves it, the stand is built in our own workshop in San Fernando de Henares and assembled at the venue.'
  },
  pt: {
    title: (sec, city) => `Stand para ${sec} em ${city}`,
    intro: (sec, city) => `Proposta de design em 3D que a Standarte preparou para ${sec}, com ${city} como praça de referência. É um protótipo: é assim que o cliente vê o seu stand —distribuição, materiais e gráfica com a sua marca— antes de o encomendar.`,
    seen: (els) => `Nas vistas distinguem-se ${els}.`,
    palette: (cs) => `Gama de cores: ${cs}.`,
    views: (n, o) => `A proposta reúne ${n === 1 ? 'uma vista renderizada' : `${n} vistas renderizadas`}${o.video ? ' e um percurso em vídeo' : ''}${o.cen && o.cot ? ', entre elas uma vista de cima com a distribuição da planta e um alçado técnico com cotas' : o.cen ? ', entre elas uma vista de cima com a distribuição da planta' : o.cot ? ', entre elas um alçado técnico com cotas' : ''}${o.var ? '; o design foi apresentado em duas variantes de cor' : ''}.`,
    method: 'É assim que começa qualquer encomenda na Standarte: o protótipo 3D, em 72 horas, sobre o qual se ajustam medidas, materiais e orçamento. Se o cliente o aprovar, o stand é fabricado na oficina própria de San Fernando de Henares e montado no recinto.'
  },
  de: {
    title: (sec, city) => `Messestand für ${sec} in ${city}`,
    intro: (sec, city) => `Ein 3D-Entwurf, den Standarte für ${sec} erstellt hat, mit ${city} als Bezugsort. Es ist ein Prototyp: So sieht der Kunde seinen Stand – Aufteilung, Materialien und Grafik mit seiner Marke –, bevor er ihn beauftragt.`,
    seen: (els) => `Die Ansichten zeigen ${els}.`,
    palette: (cs) => `Farbpalette: ${cs}.`,
    views: (n, o) => `Der Entwurf umfasst ${n === 1 ? 'eine gerenderte Ansicht' : `${n} gerenderte Ansichten`}${o.video ? ' und einen Video-Rundgang' : ''}${o.cen && o.cot ? ', darunter eine Draufsicht mit der Grundrissaufteilung und eine bemaßte technische Ansicht' : o.cen ? ', darunter eine Draufsicht mit der Grundrissaufteilung' : o.cot ? ', darunter eine bemaßte technische Ansicht' : ''}${o.var ? '; der Entwurf wurde in zwei Farbvarianten vorgestellt' : ''}.`,
    method: 'So beginnt jeder Auftrag bei Standarte: mit dem 3D-Prototyp innerhalb von 72 Stunden, an dem Maße, Materialien und Budget abgestimmt werden. Gibt der Kunde ihn frei, wird der Stand in der eigenen Werkstatt in San Fernando de Henares gefertigt und auf dem Messegelände aufgebaut.'
  },
  fr: {
    title: (sec, city) => `Stand pour ${sec} à ${city}`,
    intro: (sec, city) => `Proposition de design 3D que Standarte a préparée pour ${sec}, avec ${city} comme ville de référence. C’est un prototype : c’est ainsi que le client voit son stand — implantation, matériaux et visuels à sa marque — avant de le commander.`,
    seen: (els) => `Les vues montrent ${els}.`,
    palette: (cs) => `Palette de couleurs : ${cs}.`,
    views: (n, o) => `La proposition comprend ${n === 1 ? 'une vue de rendu' : `${n} vues de rendu`}${o.video ? ' et une visite en vidéo' : ''}${o.cen && o.cot ? ', dont une vue de dessus avec l’implantation et une élévation technique cotée' : o.cen ? ', dont une vue de dessus avec l’implantation' : o.cot ? ', dont une élévation technique cotée' : ''}${o.var ? ' ; le design a été présenté en deux variantes de couleur' : ''}.`,
    method: 'Toute commande chez Standarte commence ainsi : le prototype 3D, en 72 heures, sur lequel on ajuste dimensions, matériaux et budget. Si le client le valide, le stand est fabriqué dans notre propre atelier de San Fernando de Henares et monté sur le site du salon.'
  },
  it: {
    title: (sec, city) => `Stand per ${sec} a ${city}`,
    intro: (sec, city) => `Proposta di design 3D che Standarte ha preparato per ${sec}, con ${city} come piazza di riferimento. È un prototipo: così il cliente vede il suo stand —distribuzione, materiali e grafica con il suo marchio— prima di ordinarlo.`,
    seen: (els) => `Nelle viste si distinguono ${els}.`,
    palette: (cs) => `Gamma di colori: ${cs}.`,
    views: (n, o) => `La proposta comprende ${n === 1 ? 'una vista renderizzata' : `${n} viste renderizzate`}${o.video ? ' e un percorso video' : ''}${o.cen && o.cot ? ', tra cui una vista dall’alto con la distribuzione della pianta e un prospetto tecnico quotato' : o.cen ? ', tra cui una vista dall’alto con la distribuzione della pianta' : o.cot ? ', tra cui un prospetto tecnico quotato' : ''}${o.var ? '; il design è stato presentato in due varianti di colore' : ''}.`,
    method: 'Ogni incarico in Standarte inizia così: il prototipo 3D, in 72 ore, su cui si regolano misure, materiali e budget. Se il cliente lo approva, lo stand viene costruito nel nostro laboratorio di San Fernando de Henares e montato in fiera.'
  },
  nl: {
    title: (sec, city) => `Stand voor ${sec} in ${city}`,
    intro: (sec, city) => `Een 3D-ontwerpvoorstel dat Standarte maakte voor ${sec}, met ${city} als referentiestad. Het is een prototype: zo ziet de klant zijn stand —indeling, materialen en graphics met zijn merk— voordat hij die bestelt.`,
    seen: (els) => `Op de beelden zijn ${els} te zien.`,
    palette: (cs) => `Kleurenpalet: ${cs}.`,
    views: (n, o) => `Het voorstel bevat ${n === 1 ? 'één gerenderd beeld' : `${n} gerenderde beelden`}${o.video ? ' en een videorondgang' : ''}${o.cen && o.cot ? ', waaronder een bovenaanzicht van de indeling en een technisch aanzicht met maten' : o.cen ? ', waaronder een bovenaanzicht van de indeling' : o.cot ? ', waaronder een technisch aanzicht met maten' : ''}${o.var ? '; het ontwerp werd in twee kleurvarianten gepresenteerd' : ''}.`,
    method: 'Zo begint elke opdracht bij Standarte: met het 3D-prototype binnen 72 uur, waarop maten, materialen en budget worden afgestemd. Keurt de klant het goed, dan wordt de stand in onze eigen werkplaats in San Fernando de Henares gebouwd en op de beursvloer opgebouwd.'
  },
  zh: {
    title: (sec, city) => `${city}${sec}展台`,
    intro: (sec, city) => `这是Standarte为某${sec}准备的3D设计方案，以${city}为参考城市。它是一个原型：客户在下单之前，就能看到自己展台的布局、材料和带有品牌的画面。`,
    seen: (els) => `效果图中可以看到${els}。`,
    palette: (cs) => `配色：${cs}。`,
    views: (n, o) => `方案共包含${n}张渲染效果图${o.video ? '和一段视频漫游' : ''}${o.cen && o.cot ? '，其中有一张展示平面布局的俯视图和一张标注尺寸的技术立面图' : o.cen ? '，其中有一张展示平面布局的俯视图' : o.cot ? '，其中有一张标注尺寸的技术立面图' : ''}${o.var ? '；设计提供了两种配色方案' : ''}。`,
    method: 'Standarte的每个项目都是这样开始的：72小时内提交3D原型，在此基础上调整尺寸、材料和预算。客户确认后，展台在我们位于San Fernando de Henares的自有工厂制作，并在展馆现场搭建。'
  },
  hi: {
    title: (sec, city) => `${city} में ${sec} के लिए स्टैंड`,
    intro: (sec, city) => `यह 3D डिज़ाइन प्रस्ताव Standarte ने ${sec} के लिए तैयार किया, जिसमें ${city} संदर्भ शहर है। यह एक प्रोटोटाइप है: ऑर्डर देने से पहले ग्राहक अपना स्टैंड —लेआउट, सामग्री और ब्रांड वाले ग्राफ़िक्स— इसी तरह देखता है।`,
    seen: (els) => `दृश्यों में ${els} दिखाई देते हैं।`,
    palette: (cs) => `रंग: ${cs}।`,
    views: (n, o) => `प्रस्ताव में ${n} रेंडर किए गए दृश्य${o.video ? ' और एक वीडियो वॉकथ्रू' : ''} शामिल ${n === 1 && !o.video ? 'है' : 'हैं'}${o.cen && o.cot ? ', जिनमें फ़्लोर प्लान का ऊपरी दृश्य और माप सहित तकनीकी एलिवेशन भी है' : o.cen ? ', जिनमें फ़्लोर प्लान का ऊपरी दृश्य भी है' : o.cot ? ', जिनमें माप सहित तकनीकी एलिवेशन भी है' : ''}${o.var ? '; डिज़ाइन दो रंग विकल्पों में प्रस्तुत किया गया' : ''}।`,
    method: 'Standarte में हर काम ऐसे ही शुरू होता है: 72 घंटों में 3D प्रोटोटाइप, जिस पर माप, सामग्री और बजट तय किए जाते हैं। ग्राहक की मंज़ूरी के बाद स्टैंड San Fernando de Henares की हमारी अपनी वर्कशॉप में बनता है और प्रदर्शनी स्थल पर लगाया जाता है।'
  },
  ko: {
    title: (sec, city) => `${city} ${sec} 대상 부스`,
    intro: (sec, city) => `Standarte가 ${sec} 고객을 위해 준비한 3D 디자인 제안이며, 기준 도시는 ${city}입니다. 프로토타입입니다. 고객은 발주하기 전에 레이아웃, 자재, 브랜드 그래픽을 담은 자신의 부스를 이렇게 미리 봅니다.`,
    seen: (els) => `렌더링에서는 ${els} 등을 볼 수 있습니다.`,
    palette: (cs) => `색상: ${cs}.`,
    views: (n, o) => `제안에는 렌더링 이미지 ${n}장${o.video ? '과 영상 워크스루' : ''}이 포함되어 있습니다${o.cen && o.cot ? '. 그중에는 평면 배치를 보여 주는 상부 뷰와 치수가 표시된 기술 입면도가 있습니다' : o.cen ? '. 그중에는 평면 배치를 보여 주는 상부 뷰가 있습니다' : o.cot ? '. 그중에는 치수가 표시된 기술 입면도가 있습니다' : ''}${o.var ? '. 디자인은 두 가지 색상안으로 제시되었습니다' : ''}.`,
    method: 'Standarte의 모든 프로젝트는 이렇게 시작합니다. 72시간 안에 3D 프로토타입을 만들고, 이를 바탕으로 치수와 자재, 예산을 조정합니다. 고객이 승인하면 San Fernando de Henares의 자체 공방에서 부스를 제작해 전시장에서 설치합니다.'
  },
  ja: {
    title: (sec, city) => `${city}の${sec}向けスタンド`,
    intro: (sec, city) => `Standarteが${sec}向けに作成した3Dデザインの提案で、${city}を想定都市としています。これはプロトタイプです。お客様は発注前に、レイアウト、素材、ブランドを入れたグラフィックを含むご自身のスタンドをこの形で確認できます。`,
    seen: (els) => `レンダリングには${els}が見られます。`,
    palette: (cs) => `配色：${cs}。`,
    views: (n, o) => `提案には${n}枚のレンダリング画像${o.video ? 'とウォークスルー動画' : ''}が含まれています${o.cen && o.cot ? '。その中には平面配置を示す俯瞰図と寸法入りの技術立面図があります' : o.cen ? '。その中には平面配置を示す俯瞰図があります' : o.cot ? '。その中には寸法入りの技術立面図があります' : ''}${o.var ? '。デザインは2つのカラーバリエーションで提示されました' : ''}。`,
    method: 'Standarteのご依頼はすべてこう始まります。72時間以内に3Dプロトタイプを作成し、それをもとに寸法・素材・予算を調整します。ご承認いただければ、San Fernando de Henaresの自社工房でスタンドを製作し、会場で施工します。'
  }
};

// ---------------------------------------------------------------------------------------
const obsLines = OBS.trim().split('\n').map((l) => l.split('|'));
if (obsLines.length !== projects.length || S.length !== projects.length) {
  throw new Error(`Recuento distinto: ${projects.length} proyectos, ${obsLines.length} anotaciones, ${S.length} sectores`);
}

const out = projects.map((p, i) => {
  const [oid, layout, els, cols, extras] = obsLines[i];
  if (oid !== p.id) throw new Error(`Anotación ${i} es de ${oid} y el proyecto es ${p.id}`);
  const location = LOCATION_FIX[p.location] || p.location;
  const cityNames = CITY[location];
  if (!cityNames) throw new Error(`Ciudad sin traducir: ${location}`);
  const elCodes = els.split(',').filter(Boolean);
  const colCodes = cols.split(',').filter(Boolean);
  const ex = new Set((extras || '').split(',').filter(Boolean));
  for (const c of elCodes) if (!E[c]) throw new Error(`Elemento desconocido ${c} en ${p.id}`);
  for (const c of colCodes) if (!C[c]) throw new Error(`Color desconocido ${c} en ${p.id}`);
  if (layout !== '-' && !L.es[layout]) throw new Error(`Planta desconocida ${layout} en ${p.id}`);
  const opts = { video: !!p.video, cen: ex.has('cen'), cot: ex.has('cot'), var: ex.has('var') };
  const n = p.images.length;

  const sector = {}, city = {}, title = {}, valuesText = {};
  LANGS.forEach((lang, li) => {
    const t = T[lang];
    const sec = S[i][li];
    city[lang] = cityNames[li];
    sector[lang] = sec;
    title[lang] = cap(t.title(sec, city[lang]));
    const elsTxt = list(elCodes.slice(0, 7).map((c) => E[c][li]), lang);
    const colTxt = list(colCodes.map((c) => C[c][li]), lang);
    const p2 = [layout !== '-' ? L[lang][layout] : '', t.seen(elsTxt), t.palette(colTxt)].filter(Boolean).join(lang === 'zh' || lang === 'ja' ? '' : ' ');
    valuesText[lang] = [t.intro(sec, city[lang]), p2, t.views(n, opts), t.method].map((x) => `<p>${x}</p>`).join('');
  });

  const entry = {
    id: p.id,
    // Sin nombre de empresa (decisión del usuario): `name` es el título en español.
    name: title.es,
    location,
    image: p.image,
    images: p.images,
    ...(p.video ? { video: p.video } : {}),
    ...(DUPLICATES[p.id] ? { canonicalOf: DUPLICATES[p.id] } : {}),
    sector,
    city,
    title,
    valuesText
  };
  return entry;
});

// Una copia con canónica al original lleva su mismo título y texto: son los mismos renders y
// así no compite con otra página por un título propio (pasó con «…bodega de vinos en
// Almendralejo», que coincidía con otro proyecto indexable).
const byId = new Map(out.map((e) => [e.id, e]));
for (const e of out) {
  if (!e.canonicalOf) continue;
  const o = byId.get(e.canonicalOf);
  if (!o) throw new Error(`Canónica inexistente: ${e.canonicalOf}`);
  for (const k of ['name', 'location', 'sector', 'city', 'title', 'valuesText']) e[k] = o[k];
}
const seenTitles = new Map();
for (const e of out) {
  if (e.canonicalOf) continue;
  if (seenTitles.has(e.title.es)) throw new Error(`Título repetido: ${e.title.es} (${seenTitles.get(e.title.es)} y ${e.id})`);
  seenTitles.set(e.title.es, e.id);
}

const banner =`// Proyectos 3D de /proyectos/<id>: PROTOTIPOS de diseño (propuestas), no stands construidos.
// Textos generados por scripts/rewrite_project_texts.mjs a partir de lo que muestran los renders
// (scripts/data/proyectos_prototipos.mjs). Sin nombres de empresa (decisión del usuario, 14/12/2026).
`;
writeFileSync(dataPath, `${banner}export const projects = ${JSON.stringify(out, null, 2)};

export function getProjectById(id) {
  return projects.find((p) => p.id === id);
}

export function getAllProjectIds() {
  return projects.map((p) => p.id);
}

// Para el sitemap: sin las copias que apuntan su canónica a otro proyecto.
export function getIndexableProjectIds() {
  return projects.filter((p) => !p.canonicalOf).map((p) => p.id);
}
`);
console.log(`projectData.js reescrito: ${out.length} proyectos (${out.filter((p) => p.canonicalOf).length} con canónica a otro).`);
