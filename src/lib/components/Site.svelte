<script>
  import { BRAND, sqClaim, sqClaimLead, sqCitiesIntro, sqProposalsTitle, sqHow, sqLoginLabel } from '$lib/brand.js';
  import { builderPages, isBuilderPage, builderPageForCity } from '$lib/builderPages.js';
  import RenderFader from './RenderFader.svelte';
  import { fairsData as fairItems } from '$lib/fairsData.js';
  import { onMount, tick } from 'svelte';
  import { pushState, replaceState, afterNavigate } from '$app/navigation';
  import { languages, languageLabels, pathFor, routes, cityData, portfolios, fairUrl, projectUrl, activityUrl, activityIndexUrl, ctaBudget, preciosNav, CITIES_WITHOUT_COVER, NO_GALLERY_SECTIONS } from '$lib/siteData.js';
  import { HIDE_IMAGE_SECTIONS } from '$lib/imagePolicy.js';
  import { uspHome, uspNavLabel } from '$lib/uspSnippets.js';
  import { cityH2, cityH2Custom, ptLocative, CITY_H1, CITY_MAIN_H2, CITY_KW_LEAD, cityH1For } from '$lib/h2Seo.js';
  import { toolsCopy } from '$lib/toolsSection.js';
  import { pricingTiers } from '$lib/pricingTiers.js';
  import { freshnessFor } from '$lib/seoFreshness.js';
  import { activitiesForFair, colorForTag, labelForTag } from '$lib/fairTags.js';
  import { fairDatesFor, formatFairDatesShort, sameEventAs } from '$lib/fairDates.js';
  import { synergyOfferCatalog, cityFairsItemList } from '$lib/meshSeo.js';
  import { projectIndex as projects } from '$lib/projectIndex.js';
  import { galleryVideos } from '$lib/videosData.js';
  import ProjectAdvisor from './ProjectAdvisor.svelte';
  import { LOCALES, localBusinessSchema } from '$lib/seo.js';
  import MicroStand from './MicroStand.svelte';
  import ContactForm from './ContactForm.svelte';
  import AiSourceButtons from './AiSourceButtons.svelte';
  import { advisorDismissed } from '$lib/stores/advisor.js';
  import { coverageProof, coveragePatCta, coverageMapAlt } from '$lib/coverageStrings.js';
  import { navFlagCountry, CITY_FLAG_FALLBACK } from '$lib/cityFlags.js';
  import FlagIcon from './FlagIcon.svelte';
  import LangFlagIntro from './LangFlagIntro.svelte';
  import SiteFooter from './SiteFooter.svelte';
  import LuzPavilion from './LuzPavilion.svelte';
  import { luzCiudad, luzPortada, LUZ_URL } from '$lib/luzpavilion.js';
  import FairSearch from './FairSearch.svelte';
  // WelcomeAdvisor NO se importa de forma estática: se carga con import dinámico
  // (chunk aparte) tras cargar la página, para no colgar del bundle principal.

  export let lang;
  export let section;
  export let copy;
  // Textos intro/detail de las tarjetas de ciudad, ya resueltos al idioma de la página
  // por el load del servidor (ver $lib/server/cityContent.js). Antes vivían dentro de
  // cityData, en siteData.js, y sus 11 idiomas viajaban al cliente en TODAS las páginas.
  export let cityIntros = {};
  export let canonical;
  export let initialLightboxSlug = null;
  // Las páginas de galería reutilizan Site con section="custom"; ahí el hreflang
  // por sección apuntaría al listado de galería (incorrecto), así que lo desactivan.
  export let emitHreflang = true;
  // Datos SEO enriquecidos de la sección actual (todas las lenguas), inyectados
  // por el load del servidor; richSeoData.js completo ya no viaja al cliente.
  export let richSeo = null;
  export let facts = null;   // ficha de datos de las páginas paralelas (server/builderFacts.js)

  let initialFair = '';
  let showWelcomeAdvisor = false;
  let patInitialFamily = ''; // sector inicial de Pat cuando llega desde una feria (#pat=)
  let advisorTimeout;
  let AdvisorComponent = null; // se rellena con el import dinámico
  let advisorLoadHandler;      // ref del listener 'load' para poder limpiarlo
  // Misma condición con la que se renderiza el panel de Pat más abajo. La píldora
  // "Expansión" de los botones GEO se muestra justo cuando esto es false.
  $: patVisible = showWelcomeAdvisor && !!AdvisorComponent;

  function handleSelectFair(event) {
    const { fairName, cityName } = event.detail;
    initialFair = `${fairName} (${cityName})`;
  }


  const teamMemberName = {
    es: 'Equipo de Victoria',
    en: "Victoria's Team",
    de: "Victorias Team",
    zh: '维多利亚团队',
    hi: 'विक्टोरिया की टीम',
    pt: 'Equipa de Victoria',
    fr: 'Équipe de Victoria',
    it: 'Team di Victoria',
    ko: '빅토리아 팀',
    ja: 'ビクトリアのチーム',
    nl: 'Team van Victoria'
  };

  // Galería: nº de fotos visibles antes del botón "Ver más" (el resto queda en el
  // DOM pero oculto con display:none, sin descargarse hasta desplegar).
  const GALLERY_VISIBLE = 12;
  // Botón "Ver más" de la galería: oculto por decisión editorial. Las fotos que
  // exceden GALLERY_VISIBLE siguen en el DOM (y por tanto disponibles para los
  // rastreadores), pero ya no hay control para desplegarlas. Poner a true para
  // recuperar el botón.
  const GALLERY_MORE_BTN = false;
  // Ciudades de id="local-stands": nº visible antes del botón "Ver más"; el resto
  // queda en el DOM (con sus textos y enlaces, para SEO) pero oculto con display:none.
  const CITIES_VISIBLE = 3;
  const galleryMoreLabels = {
    es: 'Ver más', en: 'See more', de: 'Mehr anzeigen', zh: '查看更多',
    hi: 'और देखें', pt: 'Ver mais', fr: 'Voir plus', it: 'Vedi altro',
    ko: '더 보기', ja: 'もっと見る', nl: 'Meer zien'
  };
  // Etiqueta propia del botón que despliega la lista de ciudades (la galería de fotos
  // usa galleryMoreLabels genérico; aquí queremos nombrar explícitamente "ciudades").
  const citiesMoreLabels = {
    es: 'Ver más ciudades', en: 'See more cities', de: 'Mehr Städte anzeigen', zh: '查看更多城市',
    hi: 'और शहर देखें', pt: 'Ver mais cidades', fr: 'Voir plus de villes', it: 'Vedi altre città',
    ko: '더 많은 도시 보기', ja: 'さらに都市を見る', nl: 'Meer steden bekijken'
  };

  let menuOpen = false;
  let lightboxProject = null;
  // Vídeos 3D del portfolio (definidos en $lib/videosData.js, compartidos con el sitemap y
  // las páginas de visualización). El tile es la miniatura JPG (lazy) y enlaza a la watch page;
  // el .mp4 NO se descarga hasta abrir la ventana flotante (lightbox).
  let videoLightboxSrc = null;
  // Miniatura del vídeo abierto, usada como `poster` del visor: es la misma imagen que
  // el visitante acaba de pulsar en la galería, así que la tiene ya en caché y el salto
  // de la miniatura al visor es instantáneo, sin pantalla negra mientras carga el vídeo.
  $: videoLightboxPoster = videoLightboxSrc
    ? (galleryVideos.find((g) => g.src === videoLightboxSrc)?.thumb || null)
    : null;
  // Proyecto de referencia del vídeo abierto (para el formulario de Pat del lightbox).
  $: lightboxVideoProject = videoLightboxSrc
    ? (() => {
        const v = galleryVideos.find((g) => g.src === videoLightboxSrc);
        return v ? { name: v.title } : null;
      })()
    : null;
  let galleryExpanded = false;
  let citiesExpanded = false;
  let isScrolled = false;
  let ignoreNextScroll = false;

  // Prototipos 3D Carousel State
  let carouselIndex = 0;
  // 23/09/2026 (decisión del usuario): el carrusel muestra TODOS los proyectos, también los
  // de Extremadura, que antes se excluían por ser casos locales.
  const CAROUSEL_EXCLUDE_LOCS = [];
  let shuffledProjects = projects.filter((p) => !CAROUSEL_EXCLUDE_LOCS.includes(p.location));

  // Carga por tramos: solo se renderizan/descargan las primeras 12 fichas; el resto
  // se descarga en grupos de 12 al pulsar el descargador circular del carrusel.
  // 23/09/2026: se cargan todas las fichas desde el principio (las imágenes siguen siendo
  // lazy: solo se descargan al acercarse a la vista). Se conserva el mecanismo por tramos
  // por si hubiera que volver a él.
  const CAROUSEL_CHUNK = 12;
  let carouselRevealed = Infinity;
  $: carouselItems = shuffledProjects.slice(0, carouselRevealed);
  $: hasMoreCarousel = carouselRevealed < shuffledProjects.length;
  $: carouselSlots = carouselItems.length; // solo fichas (sin botón descargador)
  function revealMoreCarousel() {
    carouselRevealed = Math.min(carouselRevealed + CAROUSEL_CHUNK, shuffledProjects.length);
  }
  // Blindaje anti-imagen-rota: si el thumb falla, cae a la imagen completa; si esa también, oculta la tarjeta.
  function handleThumbError(e, project) {
    const img = e.currentTarget;
    if (!img.dataset.fallback) {
      img.dataset.fallback = '1';
      img.src = project.image; // intentar la imagen completa (sin -thumb)
    } else {
      const card = img.closest('.carousel-card');
      if (card) card.style.display = 'none';
    }
  }

  // Muestra "cargando…" hasta que la miniatura del carrusel termina de cargar: evita el
  // "salto"/pop-in al pasar rápido. Marca .img-loaded en el contenedor cuando la imagen carga
  // (también si ya estaba en caché). Funciona con los duplicados de la pista.
  function imgLoaded(node) {
    const wrap = node.closest('.carousel-img-wrap');
    const mark = () => { if (wrap) wrap.classList.add('img-loaded'); };
    if (node.complete && node.naturalWidth > 0) mark();
    else node.addEventListener('load', mark, { once: true });
    return { destroy() { node.removeEventListener('load', mark); } };
  }

  let visibleCount = 3;

  function updateVisibleCount() {
    if (typeof window === 'undefined') return;
    if (window.matchMedia('(max-width: 768px)').matches) {
      visibleCount = 1;
    } else if (window.matchMedia('(max-width: 1024px)').matches) {
      visibleCount = 2;
    } else {
      visibleCount = 3;
    }
  }

  // Auto-revela el siguiente tramo al acercarse al final (sin botón manual): solo se
  // renderizan/descargan fichas a medida que el visitante navega, manteniendo ligera la carga.
  $: if (hasMoreCarousel && carouselIndex >= carouselRevealed - visibleCount - 1) {
    revealMoreCarousel();
  }

  function nextSlide() {
    const maxIndex = Math.max(0, carouselSlots - visibleCount);
    if (carouselIndex < maxIndex) {
      carouselIndex++;
    } else if (!hasMoreCarousel) {
      carouselIndex = 0; // vuelve al inicio solo cuando ya está todo cargado
    }
  }

  function prevSlide() {
    const maxIndex = Math.max(0, carouselSlots - visibleCount);
    if (carouselIndex > 0) {
      carouselIndex--;
    } else {
      carouselIndex = maxIndex;
    }
  }

  // --- Carrusel 3D dirigido por la posición del ratón ---
  // Centro del carrusel = parado. Hacia la derecha acelera (derecha→izquierda); hacia la
  // izquierda invierte el sentido (izquierda→derecha). Cuanto más al borde, más rápido.
  // Sin el ratón encima, deriva suave derecha→izquierda. La pista lleva 2 copias: se hace
  // bucle envolviendo el offset sobre el ancho de UNA copia.
  let carouselViewportEl;
  let carouselTrackEl;
  let carOffset = 0;
  let carVelocity = 0; // px/s; negativo = derecha→izquierda
  let carSetWidth = 0; // ancho de una copia (la pista contiene dos)
  let carRaf = null;
  let carLast = null;
  const CAR_BASE = 28; // velocidad por defecto (ratón fuera)
  const CAR_MAX = 680; // velocidad máxima en el borde

  function carMeasure() {
    if (carouselTrackEl) carSetWidth = carouselTrackEl.scrollWidth / 2;
  }

  function carTick(t) {
    if (carLast == null) carLast = t;
    const dt = Math.min(0.05, (t - carLast) / 1000);
    carLast = t;
    if (!carDragging) {
      // Inercia tras un lanzamiento con el dedo: la velocidad decae suavemente hasta
      // recuperar la deriva por defecto (no se integra mientras se arrastra: ahí manda el dedo).
      if (carFling) {
        const target = -CAR_BASE;
        carVelocity = target + (carVelocity - target) * Math.pow(0.93, dt * 60);
        if (Math.abs(carVelocity - target) < 2) { carVelocity = target; carFling = false; }
      }
      carOffset += carVelocity * dt;
    }
    if (carSetWidth > 0) {
      while (carOffset <= -carSetWidth) carOffset += carSetWidth;
      while (carOffset > 0) carOffset -= carSetWidth;
    }
    if (carouselTrackEl) carouselTrackEl.style.transform = `translateX(${carOffset.toFixed(2)}px)`;
    carRaf = requestAnimationFrame(carTick);
  }

  // getBoundingClientRect() obliga al navegador a recalcular la geometría de la página, y
  // llamarlo en CADA movimiento del puntero es lo que Lighthouse señala como "redistribución
  // forzada". El rectángulo del carrusel solo cambia al entrar, al redimensionar o al hacer
  // scroll, así que se guarda y se refresca en esos tres momentos.
  let carRect = null;
  function carRefreshRect() { carRect = carouselViewportEl ? carouselViewportEl.getBoundingClientRect() : null; }
  function carOnMove(e) {
    if (!carouselViewportEl) return;
    if (!carRect) carRefreshRect();
    const r = carRect;
    let rel = (e.clientX - (r.left + r.width / 2)) / (r.width / 2);
    rel = Math.max(-1, Math.min(1, rel));
    if (Math.abs(rel) < 0.06) rel = 0; // zona muerta central: parar es fácil
    const eased = Math.sign(rel) * rel * rel; // respuesta cuadrática: más control cerca del centro
    carVelocity = -eased * CAR_MAX;
  }

  function carOnLeave() {
    carVelocity = -CAR_BASE; // deriva por defecto derecha→izquierda
    carRect = null;          // al volver a entrar se vuelve a medir
  }

  // --- Arrastre táctil con inercia (móvil) para el carrusel 3D ---
  let carDragging = false;
  let carFling = false;
  let carAxis = null; // 'h' (arrastra) | 'v' (deja scroll vertical) | null (sin decidir)
  let carDragStartX = 0, carDragStartY = 0, carDragStartOffset = 0;
  let carPrevX = 0, carPrevT = 0, carVx = 0;
  function carTouchStart(e) {
    if (!carouselViewportEl || e.touches.length !== 1) return;
    carDragging = true; carFling = false; carAxis = null;
    carVelocity = 0; // congelar la deriva mientras el dedo está en contacto
    const tch = e.touches[0];
    carDragStartX = tch.clientX; carDragStartY = tch.clientY;
    carDragStartOffset = carOffset;
    carPrevX = tch.clientX; carPrevT = e.timeStamp; carVx = 0;
  }
  function carTouchMove(e) {
    if (!carDragging || e.touches.length !== 1) return;
    const tch = e.touches[0];
    const dx = tch.clientX - carDragStartX;
    const dy = tch.clientY - carDragStartY;
    if (carAxis === null) {
      if (Math.abs(dx) < 8 && Math.abs(dy) < 8) return; // esperar a conocer la intención
      carAxis = Math.abs(dx) >= Math.abs(dy) ? 'h' : 'v';
      if (carAxis === 'v') { carDragging = false; carVelocity = -CAR_BASE; return; } // scroll de página
    }
    carOffset = carDragStartOffset + dx; // el tick lo envuelve y lo pinta
    const dtms = e.timeStamp - carPrevT;
    if (dtms > 0) carVx = (tch.clientX - carPrevX) / dtms * 1000; // px/s para la inercia
    carPrevX = tch.clientX; carPrevT = e.timeStamp;
  }
  function carTouchEnd() {
    if (!carDragging) return;
    carDragging = false;
    if (carAxis === 'h') {
      carVelocity = Math.max(-3200, Math.min(3200, carVx)); // lanzar con la velocidad de salida
      carFling = true;
    }
    carAxis = null;
  }

  onMount(() => {
    if (typeof window === 'undefined') return;
    carVelocity = -CAR_BASE;
    carMeasure();
    // Re-medir cuando las imágenes ya han maquetado.
    const m1 = setTimeout(carMeasure, 400);
    const m2 = setTimeout(carMeasure, 1500);
    // Igual que la tira de ferias: el carrusel 3D vive muy abajo en la página y no tiene
    // sentido animarlo mientras no se ve.
    let carObs = null;
    if ('IntersectionObserver' in window) {
      carObs = new IntersectionObserver((entries) => {
        const visible = entries[0].isIntersecting;
        if (visible && !carRaf) { carLast = null; carRaf = requestAnimationFrame(carTick); }
        else if (!visible && carRaf) { cancelAnimationFrame(carRaf); carRaf = 0; }
      }, { threshold: 0 });
      if (carouselViewportEl) carObs.observe(carouselViewportEl);
    } else {
      carRaf = requestAnimationFrame(carTick);
    }
    // El rectángulo cacheado de los dos carruseles queda obsoleto si la página se mueve
    // bajo ellos o cambia de tamaño; se invalida y se vuelve a medir en el primer
    // movimiento del puntero, no aquí (medir en el propio scroll sería el mismo problema).
    const invalidateRects = () => { carRect = null; fairRect = null; };
    const onResize = () => { carMeasure(); invalidateRects(); };
    window.addEventListener('resize', onResize);
    window.addEventListener('scroll', invalidateRects, { passive: true });
    return () => {
      if (carRaf) cancelAnimationFrame(carRaf);
      if (carObs) carObs.disconnect();
      clearTimeout(m1);
      clearTimeout(m2);
      window.removeEventListener('resize', onResize);
      window.removeEventListener('scroll', invalidateRects);
    };
  });

  // Re-medir el ancho cuando cambie el nº de fichas reveladas.
  $: if (carouselItems && carouselTrackEl) {
    requestAnimationFrame(carMeasure);
  }

  // --- Carrusel de ferias (mismo control por ratón que el de proyectos 3D) ---
  // La pista lleva 2 copias (grupos); se hace bucle envolviendo el offset sobre el ancho de una.
  let fairsViewportEl;
  let fairsTrackEl;
  let fairOffset = 0;
  let fairVelocity = 0;
  let fairSetWidth = 0;
  let fairRaf = null;
  let fairLast = null;
  const FAIR_BASE = 32; // deriva por defecto (ratón fuera)
  const FAIR_MAX = 680; // velocidad máxima en el borde

  function fairMeasure() {
    if (fairsTrackEl) fairSetWidth = fairsTrackEl.scrollWidth / 2;
  }
  function fairTick(t) {
    if (fairLast == null) fairLast = t;
    const dt = Math.min(0.05, (t - fairLast) / 1000);
    fairLast = t;
    if (!fairDragging) {
      if (fairFling) {
        const target = -FAIR_BASE;
        fairVelocity = target + (fairVelocity - target) * Math.pow(0.93, dt * 60);
        if (Math.abs(fairVelocity - target) < 2) { fairVelocity = target; fairFling = false; }
      }
      fairOffset += fairVelocity * dt;
    }
    if (fairSetWidth > 0) {
      while (fairOffset <= -fairSetWidth) fairOffset += fairSetWidth;
      while (fairOffset > 0) fairOffset -= fairSetWidth;
    }
    if (fairsTrackEl) fairsTrackEl.style.transform = `translateX(${fairOffset.toFixed(2)}px)`;
    fairRaf = requestAnimationFrame(fairTick);
  }
  // Mismo criterio que en carOnMove: el rectángulo se cachea para no forzar un recálculo
  // de geometría por cada movimiento del puntero.
  let fairRect = null;
  function fairRefreshRect() { fairRect = fairsViewportEl ? fairsViewportEl.getBoundingClientRect() : null; }
  function fairOnMove(e) {
    if (!fairsViewportEl) return;
    if (!fairRect) fairRefreshRect();
    const r = fairRect;
    let rel = (e.clientX - (r.left + r.width / 2)) / (r.width / 2);
    rel = Math.max(-1, Math.min(1, rel));
    if (Math.abs(rel) < 0.06) rel = 0; // zona muerta central
    const eased = Math.sign(rel) * rel * rel; // respuesta cuadrática
    fairVelocity = -eased * FAIR_MAX;
  }
  function fairOnLeave() {
    fairVelocity = -FAIR_BASE; // deriva por defecto derecha→izquierda
    fairRect = null;           // al volver a entrar se vuelve a medir
  }

  // --- Arrastre táctil con inercia (móvil) para el carrusel de ferias ---
  let fairDragging = false;
  let fairFling = false;
  let fairAxis = null;
  let fairDragStartX = 0, fairDragStartY = 0, fairDragStartOffset = 0;
  let fairPrevX = 0, fairPrevT = 0, fairVx = 0;
  function fairTouchStart(e) {
    if (!fairsViewportEl || e.touches.length !== 1) return;
    fairDragging = true; fairFling = false; fairAxis = null;
    fairVelocity = 0;
    const tch = e.touches[0];
    fairDragStartX = tch.clientX; fairDragStartY = tch.clientY;
    fairDragStartOffset = fairOffset;
    fairPrevX = tch.clientX; fairPrevT = e.timeStamp; fairVx = 0;
  }
  function fairTouchMove(e) {
    if (!fairDragging || e.touches.length !== 1) return;
    const tch = e.touches[0];
    const dx = tch.clientX - fairDragStartX;
    const dy = tch.clientY - fairDragStartY;
    if (fairAxis === null) {
      if (Math.abs(dx) < 8 && Math.abs(dy) < 8) return;
      fairAxis = Math.abs(dx) >= Math.abs(dy) ? 'h' : 'v';
      if (fairAxis === 'v') { fairDragging = false; fairVelocity = -FAIR_BASE; return; }
    }
    fairOffset = fairDragStartOffset + dx;
    const dtms = e.timeStamp - fairPrevT;
    if (dtms > 0) fairVx = (tch.clientX - fairPrevX) / dtms * 1000;
    fairPrevX = tch.clientX; fairPrevT = e.timeStamp;
  }
  function fairTouchEnd() {
    if (!fairDragging) return;
    fairDragging = false;
    if (fairAxis === 'h') {
      fairVelocity = Math.max(-3200, Math.min(3200, fairVx));
      fairFling = true;
    }
    fairAxis = null;
  }

  onMount(() => {
    if (typeof window === 'undefined') return;
    fairVelocity = -FAIR_BASE;
    fairMeasure();
    const fm1 = setTimeout(fairMeasure, 400);
    const fm2 = setTimeout(fairMeasure, 1500);
    // La tira de ferias es el 65 % de los nodos de la portada (≈4.700) y arranca a más de
    // 4.000 px de scroll: animarla desde el montaje obligaba al navegador a recomponerla
    // 60 veces por segundo sin que nadie la viera, que es de lo que más se queja Lighthouse
    // en móvil (Style & Layout). Solo se anima mientras está en pantalla.
    let fairObs = null;
    if ('IntersectionObserver' in window) {
      fairObs = new IntersectionObserver((entries) => {
        const visible = entries[0].isIntersecting;
        if (visible && !fairRaf) { fairLast = null; fairRaf = requestAnimationFrame(fairTick); }
        else if (!visible && fairRaf) { cancelAnimationFrame(fairRaf); fairRaf = 0; }
      }, { threshold: 0 });
      if (fairsViewportEl) fairObs.observe(fairsViewportEl);
    } else {
      fairRaf = requestAnimationFrame(fairTick);
    }
    const onResize = () => fairMeasure();
    window.addEventListener('resize', onResize);
    return () => {
      if (fairRaf) cancelAnimationFrame(fairRaf);
      if (fairObs) fairObs.disconnect();
      clearTimeout(fm1);
      clearTimeout(fm2);
      window.removeEventListener('resize', onResize);
    };
  });

  const modularEnabled = false;
  // Título de la sección de proyectos 3D en la home (antes "Proyectos de Bajo Coste").
  const projects3DTitle = {
    es: 'Proyectos de stands diseñados por Standarte', en: 'Stand projects designed by Standarte',
    de: 'Von Standarte entworfene Messestand-Projekte', pt: 'Projetos de stands desenhados pela Standarte',
    fr: 'Projets de stands conçus par Standarte', it: 'Progetti di stand progettati da Standarte',
    nl: 'Standprojecten ontworpen door Standarte', zh: 'Standarte 设计的展台项目',
    hi: 'Standarte द्वारा डिज़ाइन की गई स्टैंड परियोजनाएँ', ko: 'Standarte가 디자인한 부스 프로젝트', ja: 'Standarteがデザインしたブースプロジェクト'
  };
  // Etiqueta del enlace "Precios" en el menú (la página /precios es un componente propio).
  const preciosNavLabel = {
    es: 'Precios', en: 'Prices', de: 'Preise', pt: 'Preços', fr: 'Tarifs', it: 'Prezzi',
    nl: 'Prijzen', zh: '价格', hi: 'मूल्य', ko: '가격', ja: '料金'
  };
  // Enlace cruzado (anchor con keyword) hacia la página de precios desde el sidebar de ciudad.
  const preciosLink = {
    es: 'Precios de stands', en: 'Stand prices', de: 'Messestand-Preise',
    fr: 'Tarifs de stands', it: 'Prezzi degli stand', pt: 'Preços de stands',
    zh: '展台价格', hi: 'स्टैंड के मूल्य', ko: '부스 가격', ja: 'ブースの料金', nl: 'Standprijzen'
  };
  const languageLocales = {
    es: 'es_ES',
    en: 'en_GB',
    de: 'de_DE',
    zh: 'zh_CN',
    hi: 'hi_IN',
    pt: 'pt_PT',
    fr: 'fr_FR',
    it: 'it_IT',
    ko: 'ko_KR',
    ja: 'ja_JP',
    nl: 'nl_NL'
  };
  const contentLanguages = {
    es: 'es-ES',
    en: 'en-GB',
    de: 'de-DE',
    zh: 'zh-CN',
    hi: 'hi-IN',
    pt: 'pt-PT',
    fr: 'fr-FR',
    it: 'it-IT',
    ko: 'ko-KR',
    ja: 'ja-JP',
    nl: 'nl-NL'
  };
  const cityKeys = ['madrid', 'lisboa', 'oporto', 'portugal_sur', 'santarem', 'valencia', 'mallorca', 'vigo', 'coruna', 'santiago', 'valladolid', 'salamanca', 'batalha', 'bilbao', 'barcelona', 'malaga', 'badajoz', 'trujillo', 'sevilla', 'almeria', 'jaen', 'huelva', 'cordoba', 'granada', 'cadiz', 'ciudad_real', 'zaragoza', 'alicante', 'elche', 'murcia', 'silleda', 'ourense', 'lleida', 'girona', 'irun', 'logrono', 'pamplona', 'vitoria', 'aranda', 'regua', 'ibiza', 'menorca', 'ceuta', 'melilla', 'tanger', 'casablanca', 'rabat', 'andorra', 'santander', 'gijon', 'islas_canarias', 'islas_de_madeira', 'marsella', 'toulouse', 'burdeos', 'perpignan', 'avignon', 'cannes', 'lyon', 'montpellier', 'niza'];
  const fairListTitles = {
    es: 'Ferias destacadas en España, Portugal, Alemania y Francia para diseño y montaje de stands',
    en: 'Featured fairs in Spain, Portugal, Germany and France for exhibition stand design and assembly',
    de: 'Wichtige Messen in Spanien, Portugal, Deutschland und Frankreich für Messestand Design und Montage',
    zh: '西班牙、葡萄牙、德国和法国展台设计与搭建重点展会',
    hi: 'स्पेन, पुर्तगाल, जर्मनी और फ्रांस में स्टैंड डिज़ाइन और असेंबली के लिए प्रमुख मेले',
    pt: 'Feiras em destaque em Espanha, Portugal, Alemanha e França para design e montagem de stands',
    ko: '전시 부스 디자인 및 시공을 위한 스페인, 포르투갈, 독일, 프랑스의 주요 박람회',
    fr: 'Salons phares en Espagne, Portugal, Allemagne et France pour la conception et le montage de stands',
    it: 'Fiere di rilievo in Spagna, Portogallo, Germania e Francia per la progettazione e il montaggio di stand',
    ja: 'スペイン・ポルトガル・ドイツ・フランスの主要見本市（展示会ブース設計・施工）',
    nl: 'Belangrijke beurzen in Spanje, Portugal, Duitsland en Frankrijk voor standontwerp en montage'
  };
  const counterItems = [
    { key: 'projects', value: 169, icon: 'counter-book' },
    { key: 'clients', value: 145, icon: 'counter-briefcase' },
    { key: 'countries', value: 22, icon: 'counter-flag' },
    { key: 'fairs', value: 158, icon: 'counter-calendar' }
  ];

  let displayedCounters = counterItems.map(item => item.value);
  let countersStarted = false;

  // TEMPORAL: Ocultar imágenes desde la 13ª hasta la última (no borrar, reactivar en una semana)
  // Para reactivar todas las fotos la próxima semana, cambia "portfolios.slice(0, 12)" por "portfolios"
  const activePortfolios = portfolios;

  $: filteredPortfolios = activePortfolios;

  // Al navegar a una sección-página de la home (Servicios, Galería, Equipo, Pabellón de luz),
  // desplazamos a su posición concreta. afterNavigate corre DESPUÉS de la restauración de
  // scroll del navegador, por eso es fiable también al cargar la URL directamente o llegar
  // desde otra página (antes el reactivo con setTimeout fallaba en la carga inicial).
  const SECTION_ANCHOR = { services: 'services', custom: 'custom', team: 'team', luzpavilion: 'micro-stand' };
  afterNavigate(() => {
    if (typeof window === 'undefined') return;
    const id = SECTION_ANCHOR[section];
    if (!id) return; // home/ciudades/contacto: van arriba o gestionan su propio scroll
    const go = () => {
      const el = document.getElementById(id);
      if (el) el.scrollIntoView({ behavior: 'auto', block: 'start' });
    };
    requestAnimationFrame(go);
    setTimeout(go, 250); // reintento tras asentarse el layout (imágenes/lazy)
  });

  // Para japonés (sin rich-ja todavía) usamos null en vez de caer al español:
  // así la página muestra su título/intro japonés en lugar de un cuerpo en otro idioma.
  $: seoContent = richSeo ? (richSeo[lang] || (lang === 'ja' ? null : (richSeo.en || richSeo.es)) || null) : null;
  // Cuerpo reestructurado para ciudades Oro (reordena "Ferias y sectores" + colapsables).
  // StandQuote: los enlaces del cuerpo SEO hacia conceptos que esa marca no ofrece
  // (Pat `#pat`, la garantía /proyecto-auditado y la página de /precios, en todos los
  // idiomas) se convierten en texto plano para no publicitar apartados retirados.
  const SQ_STRIPPED_ROUTES = '(?:proyecto-auditado|audited-project|auditiertes-projekt|projet-audite|projeto-auditado|progetto-verificato|gecontroleerd-project|shenji-xiangmu|audit-pariyojana|gamsa-peurojekteu|監査プロジェクト|precios|prices|preise|tarifs|prezzi|precos|prijzen|jiage|kimat|gagyeok|料金)';
  const SQ_STRIP_RE = new RegExp('<a href="(?:#pat|\\/(?:[a-z]{2}\\/)?' + SQ_STRIPPED_ROUTES + ')"[^>]*>([\\s\\S]*?)<\\/a>', 'g');
  function stripPatLinks(html) {
    return BRAND.leadGen && html ? html.replace(SQ_STRIP_RE, '$1') : html;
  }
  $: bodyHtml = seoContent ? stripPatLinks((section in cityData) ? transformOroBody(seoContent.body, lang, caseSeq, cityDisplayName, section, seoContent.supermodelo) : seoContent.body) : '';
  // Paralelas de constructor (23/09/2026) y páginas de ciudad (24/09/2026): carrusel de renders
  // de la Galería entre el primer y el segundo párrafo del cuerpo. Se parte el HTML tras el
  // primer </p> (en las de ciudad, antes de la frase de apertura CITY_KW_LEAD).
  $: faderSplit = ((isBuilderPage(section) || section in cityData) && !BRAND.leadGen && bodyHtml.includes('</p>')) ? bodyHtml.indexOf('</p>') + 4 : -1;
  // Título h1 reescrito con el nuevo keyword ("…construcción y montaje…") en ciudades Oro.
  $: h1Text = seoContent ? ((section in cityData) ? (BRAND.leadGen ? sqRewriteTitulo(seoContent.h1, lang) : (seoKwCity(section) && cityDisplayName ? cityH1For(section, lang, cityDisplayName) : rewriteTitulo(seoContent.h1, lang))) : seoContent.h1) : '';
  // Banda de enlaces de idioma (SEO, páginas de ciudad): el H1 traducido a cada uno de
  // los OTROS idiomas, enlazando a la versión de la página en ese idioma. Son enlaces
  // internos rastreables (prerenderizados) que refuerzan los hreflang con autoridad
  // interna real, para acelerar la indexación de las versiones no-ES.
  $: langBandLinks = (section in cityData && richSeo)
    ? languages
        .filter((l) => l !== lang && richSeo[l] && richSeo[l].h1)
        .map((l) => ({ lang: l, href: pathFor(l, section), text: rewriteTitulo(richSeo[l].h1, l) }))
    : [];
  // Hero con fondo animado (fotos en movimiento) en la home Y en las páginas matriz de ciudad.
  $: animatedHero = section === 'home' || (section in cityData);
  // ¿Es una página matriz de ciudad? (controla dónde va la miga de pan).
  $: isCityPage = section in cityData;
  // Jerarquía REAL de las paralelas de constructor (decisión del usuario, 19/09/2026):
  // las migas y el BreadcrumbList siguen la jerarquía de la web principal —Inicio ›
  // Ciudad › [Feria] › Paralela— para que cada paralela empuje a su página principal.
  // (El 17/09 se habían dejado independientes; se revierte a petición del usuario.)
  $: builderParents = (() => {
    if (!isBuilderPage(section)) return [];
    const cfg = builderPages[section];
    const out = [];
    let cityKey = cfg.city || cfg.parent || null;
    let fair = null;
    if (cfg.fair) { fair = fairItems.find((x) => x.slug === cfg.fair) || null; if (!cityKey && fair) cityKey = FAIR_CITY_PILLAR[fair.city] || null; }
    if (cityKey && routes[lang]?.[cityKey] !== undefined) {
      out.push({ name: cityData[cityKey]?.city?.[lang] || cityData[cityKey]?.city?.es || cfg.cityName, url: pathFor(lang, cityKey) });
    }
    if (fair) out.push({ name: fair.name, url: fairUrl(cfg.fair, lang) });
    return out;
  })();
  // Título de las FAQ en las paralelas (piloto 24/09/2026): con su propia expresión objetivo.
  function builderFaqH2(sec, l) {
    const cfg = builderPages[sec]; if (!cfg) return copy.faqsTitle;
    if (cfg.fair) { const f = cfg.fairName; return l === 'en' ? `Stand builder for ${f}: frequently asked questions` : l === 'pt' ? `Construtor de stands para ${f}: perguntas frequentes` : `Constructor de stands para ${f}: preguntas frecuentes`; }
    const c = (cfg.cityNames && cfg.cityNames[l]) || cfg.cityName;
    return l === 'en' ? `Stand builder in ${c}: frequently asked questions` : l === 'pt' ? `Construtor de stands ${ptLocative(c)}: perguntas frequentes` : `Constructor de stands en ${c}: preguntas frecuentes`;
  }
  $: builderParent = builderParents.length ? builderParents[builderParents.length - 1] : null;
  // Enlace a la página principal con la expresión objetivo de la propia paralela
  // («constructor de stands en X» / «… para FERIA»), justo bajo la intro del hero.
  $: builderParentLink = (() => {
    if (!isBuilderPage(section) || !builderParent) return null;
    const cfg = builderPages[section];
    if (cfg.fair) {
      const f = cfg.fairName || builderParent.name;
      const anchor = lang === 'en' ? `stand builder for ${f}` : lang === 'pt' ? `construtor de stands para ${f}` : `constructor de stands para ${f}`;
      const lead = lang === 'en' ? 'Event page and full design-and-build service:' : lang === 'pt' ? 'Ficha da feira e serviço completo de design e montagem:' : 'Ficha de la feria y servicio completo de diseño y montaje:';
      return { lead, anchor, url: builderParent.url };
    }
    const c = (cfg.cityNames && cfg.cityNames[lang]) || cfg.cityName;
    const anchor = lang === 'en' ? `stand builder in ${c}` : lang === 'pt' ? `construtor de stands ${ptLocative(c)}` : `constructor de stands en ${c}`;
    const lead = lang === 'en' ? 'Full design, build and installation service:' : lang === 'pt' ? 'Serviço completo de design, construção e montagem:' : 'Servicio completo de diseño, construcción y montaje:';
    return { lead, anchor, url: builderParent.url };
  })();
  // Segunda línea del H1 en las páginas de ciudad: el claim de marca ("Stand de
  // calidad + red de expansión", el valor diferencial que la competencia no puede
  // emular), con el "+" en rojo. Mismo módulo que en las fichas de feria. Sustituye
  // al párrafo hero-lead, que repetía contenido ya presente en el cuerpo.
  const heroClaim = {
    es: 'Stand de calidad + red de expansión',
    pt: 'Stand de qualidade + rede de expansão',
    en: 'Quality stand + expansion network',
    de: 'Qualitätsstand + Expansionsnetz',
    fr: "Stand de qualité + réseau d'expansion",
    it: 'Stand di qualità + rete di espansione',
    nl: 'Kwaliteitsstand + expansienetwerk',
    zh: '高品质展台 + 扩张网络',
    hi: 'गुणवत्तापूर्ण स्टैंड + विस्तार नेटवर्क',
    ko: '품질 높은 부스 + 확장 네트워크',
    ja: '高品質なブース + 拡大ネットワーク'
  };
  $: heroClaimParts = (heroClaim[lang] || heroClaim.es).split('+');
  // País de la ciudad-matriz (bandera circular en la miga de pan "Inicio / Ciudad"):
  // se deriva de cualquier feria alojada en esa ciudad, mismo dato que usa Feria.svelte.
  // CITY_FLAG_FALLBACK (en $lib/cityFlags.js) cubre pilares cuyas ferias están en un
  // municipio satélite sin coincidencia exacta (p. ej. Murcia solo tiene ferias en Torre Pacheco).
  $: cityFlagCountry = isCityPage
    ? (fairItems.find((f) => f.city === (cityData[section]?.city?.es || null))?.country || CITY_FLAG_FALLBACK[section] || null)
    : null;
  // Proyectos del pilar: para regiones con perfil sectorial marcado mostramos obra real afín
  // (no se afirma que sean de esa ciudad; el intro es genérico "muestra de nuestro trabajo").
  // Casos de éxito: SIEMPRE de las 12 primeras imágenes de la galería de la home.
  // Para que la foto del cuerpo NO sea siempre la misma en todas las ciudades, se elige
  // de forma determinista según la sección (misma ciudad → misma foto estable, sin depender
  // de Math.random para no romper el prerender). El sidebar ("Otros casos de éxito") toma
  // otras 3 de las 12, excluyendo la del cuerpo.
  function hashStr(s) {
    let h = 0;
    for (let i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) | 0;
    return Math.abs(h);
  }
  $: casePool = portfolios.slice(0, 12);
  $: caseIndex = casePool.length ? hashStr(section) % casePool.length : 0;
  $: bodyCase = casePool[caseIndex] || null;
  // Secuencia del bucle de la foto del cuerpo: las mismas 12 del pozo, rotadas para
  // EMPEZAR por la que ya le toca a esta ciudad (bodyCase). Así lo prerenderizado no
  // cambia y cada ciudad sigue abriendo con su foto estable.
  $: caseSeq = casePool.length
    ? casePool.map((_, k) => casePool[(caseIndex + k) % casePool.length])
    : [];

  // Bucle de la foto del cuerpo: 6 s por imagen, el fundido lo hace el CSS. La figura la
  // inyecta transformOroBody con {@html}, así que aquí no hay reactividad de Svelte y el
  // ciclo se lleva a mano sobre el DOM. Se respeta prefers-reduced-motion (queda fija la
  // primera). Se rearranca cuando cambia bodyHtml (cambio de ciudad o de idioma).
  let caseLoopId = null;
  function startCaseLoop() {
    if (caseLoopId) { clearInterval(caseLoopId); caseLoopId = null; }
    if (!window.matchMedia || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const stack = document.querySelector('.oro-case-stack');
    if (!stack) return;
    const imgs = [...stack.querySelectorAll('.oro-case-img')];
    if (imgs.length < 2) return;
    let i = 0;
    caseLoopId = setInterval(() => {
      imgs[i].classList.remove('is-active');
      i = (i + 1) % imgs.length;
      imgs[i].classList.add('is-active');
      // el enlace acompaña a la foto visible: cada una es de un proyecto distinto
      if (imgs[i].dataset.href) stack.setAttribute('href', imgs[i].dataset.href);
    }, 6000);
  }
  $: if (typeof document !== 'undefined' && bodyHtml) tick().then(startCaseLoop);
  onMount(() => () => { if (caseLoopId) clearInterval(caseLoopId); });

  // --- Clúster pilar→ferias: en cada página de ciudad, enlazar a las ferias de su región ---
  const SECTION_REGION = {
    badajoz: 'extremadura', montaje_zafra: 'extremadura', montaje_don_benito: 'extremadura', montaje_badajoz: 'extremadura',
    madrid: 'madrid', barcelona: 'cataluna', bilbao: 'paisvasco',
    malaga: 'andalucia', sevilla: 'andalucia', ciudad_real: 'castillalamancha', lisboa: 'portugal', oporto: 'portugal', valencia: 'comunidadvalenciana', mallorca: 'baleares', vigo: 'galicia', santiago: 'galicia', coruna: 'galicia', valladolid: 'castillayleon', salamanca: 'castillayleon', batalha: 'portugal', zaragoza: 'aragon', portugal_sur: 'portugal-sur', alicante: 'comunidadvalenciana', murcia: 'murcia', islas_canarias: 'canarias', islas_de_madeira: 'madeira',
    almeria: 'andalucia', jaen: 'andalucia', huelva: 'andalucia', cordoba: 'andalucia', granada: 'andalucia', cadiz: 'andalucia',
    santarem: 'portugal', trujillo: 'extremadura', elche: 'comunidadvalenciana',
    silleda: 'galicia', ourense: 'galicia',
    lleida: 'cataluna', girona: 'cataluna',
    santander: 'cantabria', gijon: 'asturias', irun: 'paisvasco', san_sebastian: 'paisvasco', logrono: 'larioja',
    pamplona: 'navarra',
    vitoria: 'paisvasco',
    aranda: 'castillayleon', regua: 'portugal',
    ibiza: 'ibiza', menorca: 'menorca', ceuta: 'ceuta', melilla: 'melilla', tanger: 'tanger', casablanca: 'casablanca', rabat: 'rabat',
    andorra: 'andorra', teruel: 'aragon',
    marsella: 'francia-sur', cannes: 'francia-sur', avignon: 'francia-sur', toulouse: 'francia-sur', perpignan: 'francia-sur', burdeos: 'francia-sur', lyon: 'francia-sur', montpellier: 'francia-sur', niza: 'francia-sur'
  };
  const FAIR_CITY_REGION = {
    'Badajoz': 'extremadura', 'Don Benito': 'extremadura', 'Almendralejo': 'extremadura', 'Plasencia': 'extremadura', 'Mérida': 'extremadura', 'Zafra': 'extremadura', 'Cáceres': 'extremadura',
    'Madrid': 'madrid', 'Barcelona': 'cataluna', 'Bilbao': 'paisvasco', 'Málaga': 'andalucia', 'Sevilla': 'andalucia', 'Ciudad Real': 'castillalamancha', 'Lisboa': 'portugal', 'Oporto': 'portugal', 'Batalha': 'portugal', 'Valencia': 'comunidadvalenciana', 'Mallorca': 'baleares', 'Zaragoza': 'aragon', 'Vigo': 'galicia', 'Santiago de Compostela': 'galicia', 'A Coruña': 'galicia', 'Valladolid': 'castillayleon', 'Salamanca': 'castillayleon', 'Portugal Sur': 'portugal-sur', 'Elche': 'comunidadvalenciana', 'Alicante': 'comunidadvalenciana', 'Torre Pacheco': 'murcia',
    'Almería': 'andalucia', 'Aguadulce': 'andalucia', 'El Ejido': 'andalucia', 'Jaén': 'andalucia', 'Huelva': 'andalucia', 'Aracena': 'andalucia', 'Punta Umbría': 'andalucia', 'Córdoba': 'andalucia', 'Pozoblanco': 'andalucia', 'Villanueva de Córdoba': 'andalucia', 'Granada': 'andalucia', 'Armilla': 'andalucia', 'Cádiz': 'andalucia', 'Jerez de la Frontera': 'andalucia',
    'Manzanares': 'castillalamancha', 'Porzuna': 'castillalamancha', 'Albacete': 'castillalamancha', 'Toledo': 'castillalamancha',
    'Zamora': 'castillayleon', 'Palencia': 'castillayleon', 'Cacabelos': 'castillayleon',
    'Santarém': 'portugal', 'Trujillo': 'extremadura', 'Elche': 'comunidadvalenciana',
    'Silleda': 'galicia', 'Ourense': 'galicia', 'Boqueixón': 'galicia', 'Vilagarcía de Arousa': 'galicia', 'Sobral de Monte Agraço': 'portugal',
    'Lleida': 'cataluna', 'Girona': 'cataluna',
    'Irún': 'paisvasco',
    'Logroño': 'larioja', 'Alfaro': 'larioja', 'Calahorra': 'larioja',
    'Pamplona': 'navarra',
    'Vitoria': 'paisvasco',
    'Aranda de Duero': 'castillayleon',
    'Peso da Régua': 'portugal',
    'San Vicente de Alcántara': 'extremadura',
    'Ibiza': 'ibiza', 'Menorca': 'menorca', 'Ceuta': 'ceuta', 'Melilla': 'melilla', 'Tánger': 'tanger', 'Casablanca': 'casablanca', 'Rabat': 'rabat',
    'Andorra la Vella': 'andorra', 'Escaldes-Engordany': 'andorra', 'Encamp': 'andorra', 'Ordino': 'andorra', 'Soldeu': 'andorra',
    'Teruel': 'aragon', 'Calamocha': 'aragon', 'Alcañiz': 'aragon',
    'Sariñena': 'aragon', 'Barbastro': 'aragon',
    'Marsella': 'francia-sur', 'Cannes': 'francia-sur', 'Aviñón': 'francia-sur', 'Toulouse': 'francia-sur', 'Perpiñán': 'francia-sur', 'Burdeos': 'francia-sur', 'Lyon': 'francia-sur', 'Montpellier': 'francia-sur', 'Niza': 'francia-sur',
    'Santander': 'cantabria', 'Torrelavega': 'cantabria', 'Gijón': 'asturias', 'Tineo': 'asturias', 'Vegadeo': 'asturias',
    'Islas Canarias': 'canarias', 'Fuerteventura': 'canarias', 'Tenerife': 'canarias', 'Gran Canaria': 'canarias', 'Las Palmas': 'canarias',
    'Islas de Madeira': 'madeira', 'Funchal': 'madeira', 'Madeira': 'madeira'
  };
  // Proyectos reales afines al perfil sectorial de cada región (obra propia; sin afirmar ubicación).
  const FEATURED_BY_REGION = {
    extremadura: ['Bellota', 'Intermaher', 'Elumatec'], // herramientas agrícolas, maquinaria pesada, industrial
    portugal: ['Philips', 'Tecnalia', 'Pharmatechnik'], // tech+salud, innovación, farma — perfil de los congresos de Lisboa
    paisvasco: ['Intermaher', 'Bellota', 'Elumatec'], // maquinaria pesada (BIEMH), herramientas (Ferroforma), industrial — perfil de las ferias del BEC Bilbao
    madrid: ['Pescanova', 'Philips', 'Fanuc'], // alimentación (Fruit Attraction), tecnología/salud (Madrid Tech Show), robótica — perfil multisectorial de IFEMA
    aragon: ['Intermaher', 'Zayer', 'Bellota'] // maquinaria pesada/agrícola e industrial — perfil de FIMA y SMOPYC en la Feria de Zaragoza
  };
  const cityFairsLabel = {
    es: 'Ferias relacionadas con lo que se expone aquí',
    en: 'Fairs related to what is exhibited here',
    de: 'Messen zu den hier gezeigten Themen',
    fr: 'Salons liés à ce qui s\'expose ici',
    pt: 'Feiras relacionadas com o que se expõe aqui',
    it: 'Fiere legate a ciò che si espone qui',
    ko: '이곳에서 전시되는 것과 관련된 박람회',
    zh: '与本地展出内容相关的展会',
    hi: 'यहाँ प्रदर्शित सामग्री से संबंधित मेले',
    ja: 'ここで展示される内容に関連する展示会',
    nl: 'Beurzen gerelateerd aan wat hier wordt getoond'
  };
  // Reclamo de ahorro por sinergias, sobre la nube de ferias del sidebar (en rojo).
  const fairsSavingsNote = {
    es: 'Ahorre al contratar con nosotros en varios eventos',
    en: 'Save by booking with us for several events',
    de: 'Sparen Sie, wenn Sie uns für mehrere Veranstaltungen buchen',
    fr: 'Économisez en nous confiant plusieurs événements',
    pt: 'Poupe ao contratar connosco em vários eventos',
    it: 'Risparmia affidandoci più eventi',
    ko: '여러 행사를 함께 맡기시면 비용을 절감할 수 있습니다',
    zh: '将多个展会交给我们，即可节省成本',
    hi: 'कई आयोजनों के लिए हमें चुनें और लागत बचाएँ',
    ja: '複数のイベントをまとめてご依頼いただくとコストを削減できます',
    nl: 'Bespaar door meerdere evenementen aan ons toe te vertrouwen'
  };
  // Móvil: cuando hay muchas ferias, la nube de píldoras se condensa en un <details>
  // (pila de botones) que se despliega al tocar, para no saturar antes de las FAQs.
  // La ofuscación es SOLO para móvil: en escritorio el <details> debe estar abierto de
  // verdad (Chrome moderno oculta el contenido de un <details> cerrado con
  // content-visibility, algo que no se puede contrarrestar solo con CSS en la lista hija).
  // Reestructura el cuerpo (HTML) de las páginas de ciudad Oro. Corre en prerender
  // (string puro), así los <details> quedan en el HTML estático: colapsados pero
  // rastreables por Google (el <h2> se conserva dentro del <summary>). Las secciones
  // se identifican por FIRMA (no por texto → i18n-safe): <ol>="Cómo trabajamos";
  // <ul>="Tipos de stand"; enlace a /ferias/ (o 展示会情報) + /actividad/="Ferias y
  // sectores"; #pat="Pat"; #prototipos-3d="Por qué elegir" (última). Documentación,
  // Garantía y Logística se derivan por posición (maquetación uniforme) con guardas.
  // Operaciones: subir "Ferias y sectores" al 2.º puesto; colapsar "Cómo trabajamos",
  // "Tipos de stand" y "Documentación técnica"; integrar "Logística" como párrafo
  // final de "Documentación"; eliminar "Pat" (reiterativo); mover "Garantía" como
  // primer párrafo de "Por qué elegir".
  // CTA amarillo (píldora) que se inyecta tras el primer párrafo del cuerpo Oro y
  // lleva al formulario de presupuesto del pie (#contact).
  const ctaEspacio = {
    es: 'Solicitar presupuesto',
    en: 'Request a quote',
    de: 'Angebot anfordern',
    pt: 'Solicitar orçamento',
    fr: 'Demander un devis',
    it: 'Richiedi un preventivo',
    nl: 'Offerte aanvragen',
    zh: '索取报价',
    hi: 'कोटेशन का अनुरोध करें',
    ko: '견적 요청하기',
    ja: '見積もりを依頼する'
  };
  // Pie de la imagen del primer caso de éxito insertada en el cuerpo.
  const casoEjemploCaption = {
    es: 'Ejemplo de trabajo realizado por nuestro equipo',
    en: 'Example of work carried out by our team',
    de: 'Beispiel für die Arbeit unseres Teams',
    pt: 'Exemplo de trabalho realizado pela nossa equipa',
    fr: 'Exemple de travail réalisé par notre équipe',
    it: 'Esempio di lavoro realizzato dal nostro team',
    nl: 'Voorbeeld van werk uitgevoerd door ons team',
    zh: '我们团队完成的作品示例',
    hi: 'हमारी टीम द्वारा किए गए कार्य का उदाहरण',
    ko: '저희 팀이 진행한 작업 예시',
    ja: '当社チームが手がけた施工例'
  };
  // Reescritura SEO del título de "Cómo trabajamos…" → "Cómo lograr tener un stand
  // de éxito en {ciudad} paso a paso". Cada idioma captura la ciudad del título
  // original (estructura fija por plantilla) y la reinserta en el nuevo título.
  const comoTitulo = {
    es: { from: /^Cómo trabajamos tu stand en (.+?),?\s*paso a paso$/, to: (c) => `Claves para lograr tener un stand de éxito en ${c} paso a paso` },
    en: { from: /^How we build your stand in (.+?),?\s*step by step$/, to: (c) => `Keys to achieving a successful stand in ${c} step by step` },
    de: { from: /^So arbeiten wir Schritt für Schritt an deinem Messestand in (.+)$/, to: (c) => `Schlüssel für einen erfolgreichen Messestand in ${c} Schritt für Schritt` },
    pt: { from: /^Como trabalhamos o teu stand em (.+?),?\s*passo a passo$/, to: (c) => `Chaves para conseguir um stand de sucesso em ${c} passo a passo` },
    fr: { from: /^Comment nous concevons votre stand à (.+?),?\s*étape par étape$/, to: (c) => `Les clés pour réussir votre stand à ${c} étape par étape` },
    it: { from: /^Come lavoriamo il tuo stand a (.+?),?\s*passo dopo passo$/, to: (c) => `Le chiavi per ottenere uno stand di successo a ${c} passo dopo passo` },
    nl: { from: /^Hoe wij jouw stand in (.+?) aanpakken,?\s*stap voor stap$/, to: (c) => `Sleutels tot een succesvolle stand in ${c}, stap voor stap` },
    zh: { from: /^我们如何一步步打造您在(.+?)的展台$/, to: (c) => `在${c}打造成功展台的关键，一步步来` },
    hi: { from: /^हम (.+?) में आपके स्टैंड पर कैसे काम करते हैं,?\s*चरण दर चरण$/, to: (c) => `${c} में सफल स्टैंड बनाने की कुंजी, चरण दर चरण` },
    ko: { from: /^(.+?)의 부스 작업 방식,?\s*단계별로$/, to: (c) => `${c}에서 성공적인 부스를 만드는 핵심 비결, 단계별 가이드` },
    ja: { from: /^(.+?)のスタンド制作の進め方、ステップごとに$/, to: (c) => `${c}で成功する展示会ブースを実現する鍵（ステップバイステップ）` }
  };
  function rewriteComoHeading(section, lang) {
    const map = comoTitulo[lang] || comoTitulo.es;
    const { lead, heading, rest } = heading2Parts(section);
    if (!heading) return section;
    const m = heading.match(map.from);
    return m ? `${lead}<h2>${map.to(m[1])}</h2>${rest}` : section;
  }
  // Reescritura SEO del título principal (h1 de la página y h2 del primer apartado):
  // "Diseño y construcción de stands en {c}[: …]" → "Diseño, construcción y montaje de
  // stands en {c}." Cada idioma captura la ciudad e ignora la coletilla tras ":".
  const tituloPrincipal = {
    es: { from: /^Diseño y construcción de stands en (.+?)\s*(?::.*)?$/, to: (c) => CITY_MAIN_H2.es(c) },
    en: { from: /^(?:(?:Exhibition|Trade show) )?[Ss]tand [Dd]esign and (?:[Cc]onstruction|[Bb]uild|[Aa]ssembly) in (.+?)\s*(?::.*)?$/, to: (c) => CITY_MAIN_H2.en(c) },
    de: { from: /^(?:Messestand-? ?Design und (?:-?Bau|-?Montage|Konstruktion)|Design und (?:Bau|Montage) von Messeständen|Standentwurf und -bau|Standdesign und (?:Standbau|-bau)|Messestandbau und -design) (?:in|auf|bei) (.+?)\s*(?::.*)?$/, to: (c) => CITY_MAIN_H2.de(c) },
    pt: { from: /^(?:Design|Conceção) e (?:construção|montagem) de stands (?:em|no|na|nas) (.+?)\s*(?::.*)?$/, to: (c) => CITY_MAIN_H2.pt(c) },
    fr: { from: /^Conception et (?:construction|montage) de stands (?:à|en|aux|dans) (.+?)\s*(?::.*)?$/, to: (c) => CITY_MAIN_H2.fr(c) },
    it: { from: /^Progettazione e (?:costruzione|allestimento|montaggio)(?: di)? stand(?: fieristici)? (?:a|ad|in|alle) (.+?)\s*(?::.*)?$/, to: (c) => CITY_MAIN_H2.it(c) },
    nl: { from: /^(?:Ontwerp en (?:bouw|montage|opbouw) van (?:beursstands|stands)|Standontwerp en (?:-bouw|montage)) (?:in|op) (.+?)\s*(?::.*)?$/, to: (c) => CITY_MAIN_H2.nl(c) },
    zh: { from: /^(.+?)展[台位]设计与搭建(?:：.*)?$/, to: (c) => CITY_MAIN_H2.zh(c) },
    hi: { from: /^(.+?) में (?:प्रदर्शनी )?स्टैंड (?:का )?डिज़ाइन और निर्माण(?::.*)?$/, to: (c) => CITY_MAIN_H2.hi(c) },
    ko: { from: /^(.+?)(?:의 부스| 스탠드| 전시 부스| 부스) 디자인 및 시공(?::.*)?$/, to: (c) => CITY_MAIN_H2.ko(c) },
    ja: { from: /^(.+?)(?:の|での)(?:展示会|展示)?ブース(?:の)?設計・施工(?:：.*)?$/, to: (c) => CITY_MAIN_H2.ja(c) }
  };
  // H1 de la página de ciudad (22/09/2026): «Diseño y montaje de stands en X», las dos
  // búsquedas cortas literales. Reconoce la ciudad con el «from» de tituloPrincipal.
  function rewriteTitulo(text, lang) {
    const map = tituloPrincipal[lang] || tituloPrincipal.es;
    const m = text ? text.match(map.from) : null;
    return m ? (CITY_H1[lang] || CITY_H1.es)(m[1]) : text;
  }
  // Páginas de ciudad que llevan H1, título y primer H2 compuestos con las expresiones
  // «diseño de stands» / «montaje de stands» (22/09/2026). Se excluye montaje_badajoz: es
  // una landing propia de IFEBA y repetiría el título de la principal de Badajoz.
  function seoKwCity(key) { return !BRAND.leadGen && (key in cityData) && key !== 'montaje_badajoz'; }
  // <title> de la página de ciudad con la misma expresión y el recinto entre paréntesis
  // (tomado del título original de richSeoData).
  function cityPageTitle(sc, lang, sec, cityName) {
    if (!sc || !seoKwCity(sec) || !cityName) return sc?.title;
    const v = (sc.title || '').match(/[（(]([^()（）]+)[)）]/);
    const head = cityH1For(sec, lang, cityName);
    const venue = v ? ((lang === 'zh' || lang === 'ja') ? `（${v[1]}）` : ` (${v[1]})`) : '';
    return `${head}${venue} | ${BRAND.name}`;
  }
  // StandQuote: el hero de las páginas de ciudad se enfoca al oficio de constructor
  // ("Constructores de stands para ferias en {c}") en lugar del titular de servicio
  // de Standarte. Reutiliza la captura de ciudad de tituloPrincipal.
  const SQ_CITY_HERO = {
    es: (c) => `Constructores de stands para ferias en ${c}`,
    en: (c) => `Exhibition stand builders for trade fairs in ${c}`,
    pt: (c) => `Construtores de stands para feiras em ${c}`,
    de: (c) => `Messestandbauer für Messen in ${c}`,
    fr: (c) => `Constructeurs de stands pour salons à ${c}`,
    it: (c) => `Costruttori di stand fieristici a ${c}`,
    nl: (c) => `Standbouwers voor beurzen in ${c}`,
    zh: (c) => `${c}展会展台搭建商`,
    hi: (c) => `${c} में मेला स्टैंड निर्माता`,
    ko: (c) => `${c} 박람회 부스 제작 업체`,
    ja: (c) => `${c}の展示会ブース施工会社`
  };
  function sqRewriteTitulo(text, lang) {
    const map = tituloPrincipal[lang] || tituloPrincipal.es;
    const m = text ? text.match(map.from) : null;
    const t = SQ_CITY_HERO[lang] || SQ_CITY_HERO.es;
    return m ? t(m[1]) : rewriteTitulo(text, lang);
  }
  function heading2Parts(section) {
    const m = section.match(/^(\s*)<h2>([\s\S]*?)<\/h2>([\s\S]*)$/);
    return m ? { lead: m[1], heading: m[2], rest: m[3] } : { lead: '', heading: '', rest: section };
  }
  // Quita el último <p>…</p> de un fragmento (el CTA "Pide tu presupuesto…" que
  // cierra "Por qué elegir").
  function dropLastParagraph(html) {
    const i = html.lastIndexOf('<p>');
    return i >= 0 ? html.slice(0, i) : html;
  }
  function collapseSection(section) {
    const { lead, heading, rest } = heading2Parts(section);
    if (!heading) return section;
    return `${lead}<details class="oro-collapse"><summary class="oro-collapse-sum"><h2 class="oro-collapse-h">${heading}</h2><span class="oro-collapse-chevron" aria-hidden="true"></span></summary><div class="oro-collapse-body">${rest}</div></details>`;
  }
  function transformOroBody(html, lang, bodyCase, cityName, sectionKey, superModelo = null) {
    if (!html || !html.includes('<h2>')) return html;
    // Primer apartado (h2): en las páginas de ciudad con expresión propia (seoKwCity) se
    // compone SIEMPRE con CITY_MAIN_H2 y el nombre de la ciudad del catálogo, aunque el
    // H2 de richSeoData tenga una redacción que el patrón no reconoce (22/09/2026).
    const tmap = tituloPrincipal[lang] || tituloPrincipal.es;
    const forceMain = !!cityName && seoKwCity(sectionKey);
    html = html.replace(/<h2>([\s\S]*?)<\/h2>/, (full, h) => {
      if (forceMain) return `<h2>${(CITY_MAIN_H2[lang] || CITY_MAIN_H2.es)(cityName)}</h2>`;
      const m = h.match(tmap.from);
      return m ? `<h2>${tmap.to(m[1])}</h2>` : full;
    });
    // Inyectar el CTA amarillo justo tras el primer párrafo del cuerpo.
    const cta = `<a class="oro-cta-espacio" href="#contact">${ctaEspacio[lang] || ctaEspacio.es}</a>`;
    // Frase de apertura con «diseño de stands en X» y «montaje de stands en X» literales
    // (22/09/2026), justo tras el primer párrafo y antes del CTA.
    const kwLead = cityName && !BRAND.leadGen ? `<p class="oro-kw-lead">${(CITY_KW_LEAD[lang] || CITY_KW_LEAD.es)(cityName)}</p>` : '';
    const pEnd = html.indexOf('</p>');
    html = pEnd >= 0 ? html.slice(0, pEnd + 4) + kwLead + cta + html.slice(pEnd + 4) : html;
    const parts = html.split(/(?=<h2>)/);
    let prefix = '';
    let sections = parts;
    if (!/^\s*<h2>/.test(parts[0])) { prefix = parts[0]; sections = parts.slice(1); }
    const n = sections.length;
    // Composición genérica también en cuerpos breves (sin reestructura): todos los
    // H2 salvo el principal reinciden igualmente en la expresión objetivo.
    const genericTail = (s) => {
      const { lead, heading, rest } = heading2Parts(s);
      const h2 = heading && cityName ? cityH2Custom(lang, cityName, heading) : null;
      return h2 ? `${lead}<h2>${h2}</h2>${rest}` : s;
    };
    // El primer H2 solo se respeta si ES la expresión principal (tituloPrincipal la
    // reescribió); en cuerpos no estándar (p. ej. arranque por el recinto) también
    // se compone, para que ningún H2 quede fuera del patrón.
    const MAIN_OK = { es: 'Diseño de stands en', en: 'Stand design in', de: 'Messestand-Design in', pt: 'Design de stands', fr: 'Conception de stands à', it: 'Progettazione di stand a', nl: 'Standontwerp in', zh: '展台设计', hi: 'में स्टैंड डिज़ाइन', ko: '부스 디자인', ja: 'のブースデザイン' };
    const firstIsMain = (s) => (heading2Parts(s).heading || '').includes(MAIN_OK[lang] || MAIN_OK.es);
    if (n < 5) return cityName ? prefix + sections.map((s, i) => (i === 0 && firstIsMain(s) ? s : genericTail(s))).join('') : html;
    let iComo = -1, iTipos = -1, iPat = -1, iPorQue = -1;
    const feriasCand = [];
    sections.forEach((s, i) => {
      if (iComo < 0 && /<ol[ >]/.test(s)) iComo = i;
      if (iTipos < 0 && /<ul[ >]/.test(s)) iTipos = i;
      if (/\/(ferias|展示会情報)\//.test(s) && /\/actividad\//.test(s)) feriasCand.push(i);
      // Pat: por su enlace #pat o por su título («Pat, tu asistente…»; Canarias y Madeira no llevan el enlace).
      if (iPat < 0 && (/#pat/.test(s) || /^\s*<h2>\s*Pat\b/.test(s))) iPat = i;
      if (/#prototipos-3d/.test(s)) iPorQue = i; // el último con el enlace a los prototipos
    });
    // 24/09/2026: «Ferias y sectores» y «Documentación técnica» se reconocen también por su
    // TÍTULO, no solo por la posición. Antes, en cuerpos con otra estructura (Lyon, Perpiñán,
    // Badajoz, Zaragoza, Ciudad Real y muchas versiones traducidas) el apartado anterior a
    // «Ferias» —«Cómo trabajamos», «Tipos» o «Diseño y construcción»— se rotulaba como
    // documentación técnica, y el de sectores como «Ferias y sectores» (H2 duplicado).
    const headOf = (s) => (s.match(/<h2>([\s\S]*?)<\/h2>/) || [])[1] || '';
    const FAIRS_HINT = /(ferias|fairs|trade shows|messen|feiras|salons|fiere|beurzen|展会|मेल|전시회|박람회|展示会|見本市)/i;
    const DOC_HINT = /(documenta|dokument|unterlagen|especifica|spezifika|specifica|技術|技术|दस्तावेज़|문서|서류|자료)/i;
    const fc = feriasCand.filter((i) => i > 0 && i !== iPorQue);
    const iFerias = fc.find((i) => FAIRS_HINT.test(headOf(sections[i]))) ?? (fc.length ? fc[0] : -1);
    const iDoc = sections.findIndex((s, i) => i > 0 && i !== iComo && i !== iTipos && i !== iFerias && DOC_HINT.test(headOf(s)));
    const iGar = iPorQue > 1 ? iPorQue - 2 : -1;
    const iLog = iPorQue > 0 ? iPorQue - 1 : -1;
    // Merge de Garantía/Logística y borrado de Pat solo si la maquetación estándar
    // encaja (Garantía justo tras Pat, Logística tras Garantía). Si no, se degrada:
    // solo reordena "Ferias" y colapsa "Cómo trabajamos"/"Tipos"/"Documentación".
    // Plazas que SUMAN el apartado técnico del recinto sin la fusión (10/11/2026, decisión
    // del usuario: «solo sumar»). En Zaragoza se añadió la documentación técnica de la
    // Feria de Zaragoza imitando a Don Benito, pero sin que eso arrastre la fusión de
    // Garantía, Cobertura y Logística: la fusión quitaría tres H2 de la página y la regla
    // del usuario es sumar términos, nunca quitarlos. Con la fusión apagada, el apartado
    // técnico se pinta en su sitio y todo lo demás queda exactamente como estaba.
    const NO_MERGE_SECTIONS = new Set(['zaragoza']);
    const canMerge = !(sectionKey && NO_MERGE_SECTIONS.has(sectionKey)) && iPat >= 0 && iGar === iPat + 1 && iLog === iPat + 2 && iDoc >= 0 && iDoc !== iComo && iDoc !== iTipos;
    // "La mayor cobertura" va justo tras "Ferias y sectores"; se integra como 2.º
    // párrafo de "Por qué elegir" (tras el de Garantía).
    const iCob = iFerias > 0 ? iFerias + 1 : -1;
    const canCob = canMerge && iCob > 0 && iCob < n &&
      ![iComo, iTipos, iDoc, iPat, iGar, iLog, iPorQue].includes(iCob);
    const P = sections.map(heading2Parts);

    // Patrón de reincidencia (2026-08-27): los H2 de apartado se componen como
    // "{expresión objetivo}: {parte particular}" (h2Seo.js) para que todos los
    // encabezados empujen el objetivo central de la página. Con ciudad conocida,
    // cada arquetipo clasificado recibe su H2 compuesto; sin ciudad (o secciones
    // no clasificadas que no sean el bloque de urgencia), se deja el original.
    const compose = (key) => (cityName ? cityH2(lang, cityName, key) : null);
    // PENDIENTE (23/10/2026), con el diagnóstico hecho y el arreglo NO aplicado.
    //
    // La composición por arquetipo de la línea anterior sustituye el encabezado escrito a
    // mano por la etiqueta genérica del apartado, y con ella se van los términos del
    // recinto. En Lisboa eso deja «FIL (Feira Internacional de Lisboa)», «Parque das
    // Nações», «Península» y «sin subcontratar» con CERO apariciones en los H2 de la
    // página publicada, cuando el cuerpo de richSeoData tiene 11 H2 escritos con esos
    // términos. Entró el 23-24/09; la caída de Lisboa se detectó el 26/09. Quitar términos
    // va además contra la política del usuario, el mismo error del 22/09 con «construcción».
    //
    // Se intentó una lista blanca (`KEEP_OWN_H2 = new Set(['lisboa'])`) que compusiera con
    // cityH2Custom para conservar la cola propia. NO FUNCIONA, y se revirtió tras probarla:
    //   1. cityH2Custom retira el nombre de la ciudad del texto y deja colgando la
    //      preposición: «¿Cuándo es tu próxima feria en ?».
    //   2. «FIL» sigue sin volver, porque los apartados de documentación y de logística no
    //      reciben su titular por este `withH2`: se clasifican y se fusionan más abajo.
    //   3. De paso movía los apartados «cómo trabajamos» y «tipos» de la familia «diseño»
    //      a «stands para ferias», empeorando el reparto de expresiones.
    // El arreglo correcto pasa por el camino de los apartados clasificados y por el merge,
    // no por aquí, y merece hacerse con calma y no en plena emergencia de esta plaza.
    const withH2 = (section, h2) => {
      if (!h2) return section;
      const { lead, heading, rest } = heading2Parts(section);
      return heading ? `${lead}<h2>${h2}</h2>${rest}` : section;
    };
    // Imagen de refuerzo del apartado (obra propia elegida por actividad en el
    // generador scripts/build_seo_images.mjs): el NOMBRE del fichero y el alt
    // replican el H2 compuesto, para que título, texto e imagen empujen lo mismo.
    // Páginas sin imágenes de galería (NO_GALLERY_SECTIONS): ni figuras keyword, ni
    // vídeo, ni figura de caso de éxito; el texto se mantiene íntegro.
    const noGallery = HIDE_IMAGE_SECTIONS || (!!sectionKey && NO_GALLERY_SECTIONS.has(sectionKey));
    const seoImg = (key, fileSec) => {
      if (!cityName || !sectionKey || noGallery) return '';
      const src = `/img/seo/stands-para-ferias-en-${sectionKey.replace(/_/g, '-')}-${fileSec}.avif`;
      return `<figure class="oro-seo-figure"><img src="${src}" alt="${compose(key)}" loading="lazy" decoding="async" width="800" height="450" /></figure>`;
    };
    const withImg = (section, img) => {
      if (!img) return section;
      const pEnd2 = section.indexOf('</p>');
      return pEnd2 >= 0 ? section.slice(0, pEnd2 + 4) + img + section.slice(pEnd2 + 4) : section + img;
    };
    // Vídeo keyword del apartado de documentación técnica (mismo patrón que las
    // imágenes; preload="none": dentro del plegable no descarga nada hasta el play).
    const seoVideo = () => {
      if (!cityName || !sectionKey || noGallery) return '';
      const src = `/img/seo/stands-para-ferias-en-${sectionKey.replace(/_/g, '-')}-documentacion-tecnica-del-recinto.mp4`;
      const t = compose('doc');
      // preload="metadata" (patrón del vídeo del vino, probado en producción): el
      // navegador trae el primer fotograma y la duración, y el play arranca al gesto.
      return `<figure class="oro-seo-figure oro-seo-video"><video src="${src}" controls playsinline preload="metadata" title="${t}" aria-label="${t}"></video></figure>`;
    };
    // El H2 de urgencia (Platino) es una pregunta con la ciudad dentro; se
    // reconoce por su arranque interrogativo y pasa a la forma compuesta.
    const URGENCY_HINTS = { es: '¿Cuándo', en: 'When', de: 'Wann', pt: 'Quando', fr: 'Quand', it: 'Quando', nl: 'Wanneer', zh: '什么时候', hi: 'कब', ko: '언제', ja: 'いつ' };
    const isUrgency = (h) => {
      const hint = URGENCY_HINTS[lang] || URGENCY_HINTS.es;
      return /[?？]\s*$/.test(h) && h.includes(hint);
    };

    let docSection;
    if (iDoc >= 0) {
      const docH2 = compose('doc') || P[iDoc].heading;
      const merged = canMerge ? `${P[iDoc].lead}<h2>${docH2}</h2>${P[iDoc].rest}${P[iLog].rest}` : withH2(sections[iDoc], compose('doc'));
      docSection = collapseSection(withImg(merged, seoVideo()));
    }
    let porqueSection = iPorQue >= 0 ? sections[iPorQue] : null;
    if (iPorQue >= 0) {
      const base = dropLastParagraph(P[iPorQue].rest); // fuera el CTA "Pide tu presupuesto…"
      const prepend = canMerge ? `${P[iGar].rest}${canCob ? P[iCob].rest : ''}` : '';
      porqueSection = withImg(`${P[iPorQue].lead}<h2>${compose('porque') || P[iPorQue].heading}</h2>${prepend}${base}`, seoImg('porque', 'por-que-elegirnos'));
    }

    const skip = new Set();
    if (iPat >= 0) skip.add(iPat);
    if (canMerge) { skip.add(iGar); skip.add(iLog); }
    if (canCob) skip.add(iCob);
    // Imagen de caso de éxito que se inserta tras el apartado "Claves para lograr…", a
    // todo el ancho de la columna. Es un bucle con fundido por las 12 de la galería
    // (mismo patrón que las páginas de feria): la primera va en flujo y fija el alto y
    // el resto se apilan encima. El pie de foto es único y no cambia. El enlace lo
    // reapunta el bucle (startCaseLoop) a la foto visible en cada momento.
    const seq = noGallery ? [] : ((caseSeq && caseSeq.length) ? caseSeq : (portfolios[0] ? [portfolios[0]] : []));
    const caseFigure = seq.length ? `<figure class="oro-case-figure"><a href="/galeria/${seq[0].slugs.es}" class="oro-case-stack">${seq.map((c, k) => `<img class="oro-case-img${k === 0 ? ' is-base is-active' : ''}" data-href="/galeria/${c.slugs.es}" src="/${c.thumb.replace(/\.avif$/, '-md.avif')}" srcset="/${c.thumb.replace(/\.avif$/, '-sb.avif')} 300w, /${c.thumb.replace(/\.avif$/, '-md.avif')} 800w" sizes="(max-width: 900px) 92vw, 640px" width="800" height="450" alt="${getProjectTitle(c)}" loading="lazy" decoding="async" />`).join('')}</a><figcaption>${casoEjemploCaption[lang] || casoEjemploCaption.es}</figcaption></figure>` : '';
    const render = (i) => {
      if (i === iDoc && docSection !== undefined) return docSection;
      if (i === iPorQue && porqueSection !== null) return collapseSection(porqueSection);
      if (i === iComo) return collapseSection(cityName ? withH2(sections[i], compose('como')) : rewriteComoHeading(sections[i], lang));
      if (i === iTipos) return collapseSection(withImg(withH2(sections[i], compose('tipos')), seoImg('tipos', 'tipos-de-stand')));
      if (i === iFerias) return withImg(withH2(sections[i], compose('ferias')), seoImg('ferias', 'ferias-y-sectores'));
      if (i > 0 && cityName && isUrgency(P[i].heading || '')) return withH2(sections[i], compose('cuandoFeria'));
      // Cualquier otro apartado superviviente (garantía, logística, cobertura, diseño 3D,
      // recinto, introducción de región…): composición genérica sobre su propio texto,
      // para que TODOS los H2 reincidan en la expresión objetivo (2026-08-27).
      if (i > 0 && cityName && P[i].heading) return withH2(sections[i], cityH2Custom(lang, cityName, P[i].heading));
      return sections[i];
    };
    const out = [firstIsMain(sections[0]) ? render(0) : genericTail(sections[0])];
    // Supermodelo (docs/supermodelo.md): sus bloques entran YA compuestos, después de clasificar
    // los apartados, para que sus listas no se tomen por «tipos» ni por «cómo trabajamos».
    if (superModelo?.servicios) out.push(superModelo.servicios);
    if (iFerias > 0 && !skip.has(iFerias)) out.push(render(iFerias)); // "Ferias y sectores" → 2.º
    if (superModelo?.equipo) out.push(superModelo.equipo);
    for (let i = 1; i < n; i++) {
      if (i === iFerias || skip.has(i)) continue;
      out.push(render(i));
      if (i === iComo && caseFigure) out.push(caseFigure); // imagen tras "Claves para lograr…"
    }
    // Camino hacia la página paralela de constructor de esa plaza (defensa ante
    // denuncias): un único enlace contextual, en español, al final del cuerpo.
    // Solo se enlaza si la paralela EXISTE en ese idioma (routes[lang]): en portugués
    // solo la hay para Oporto y Lisboa, y un enlace a una ruta inexistente acabaría
    // en la portada. El locativo portugués sale de ptLocative («no Porto», «em Lisboa»).
    const bpCandidate = sectionKey && !BRAND.leadGen ? builderPageForCity(sectionKey) : null;
    const bp = bpCandidate && routes[lang]?.[bpCandidate] !== undefined ? bpCandidate : null;
    const bpLink = bp
      ? (lang === 'pt'
        ? `<p class="oro-builder-link">Procura quem <a href="${pathFor('pt', bp)}">constrói stands ${ptLocative(cityName)}</a>? Fabricamos em oficina própria, sem subcontratar.</p>`
        : (lang === 'es'
          ? `<p class="oro-builder-link">¿Buscas quién <a href="${pathFor('es', bp)}">construye stands en ${cityName}</a>? Fabricamos en taller propio, sin subcontratar.</p>`
          : ''))
      : '';
    return prefix + out.join('') + bpLink;
  }
  const FAIRS_COLLAPSE_THRESHOLD = 0;
  const fairsCloudOpenCta = {
    es: (n) => `Ver las ${n} ferias`,
    en: (n) => `See all ${n} fairs`,
    de: (n) => `Alle ${n} Messen ansehen`,
    fr: (n) => `Voir les ${n} salons`,
    pt: (n) => `Ver as ${n} feiras`,
    it: (n) => `Vedi le ${n} fiere`,
    ko: (n) => `${n}개 전시회 모두 보기`,
    zh: (n) => `查看全部 ${n} 场展会`,
    hi: (n) => `सभी ${n} मेले देखें`,
    ja: (n) => `${n}件の展示会をすべて見る`,
    nl: (n) => `Bekijk alle ${n} beurzen`
  };
  const fairsCloudCloseCta = {
    es: 'Ocultar', en: 'Hide', de: 'Ausblenden', fr: 'Masquer', pt: 'Ocultar',
    it: 'Nascondi', ko: '접기', zh: '收起', hi: 'छिपाएँ', ja: '閉じる', nl: 'Verbergen'
  };
  // Mismo patrón para el navegador de actividades (chips de color) del sidebar.
  const ACTIVITIES_COLLAPSE_THRESHOLD = 0;
  const activitiesCloudOpenCta = {
    es: (n) => `Ver ${n} actividades`,
    en: (n) => `See ${n} activities`,
    de: (n) => `${n} Aktivitäten ansehen`,
    fr: (n) => `Voir ${n} activités`,
    pt: (n) => `Ver ${n} atividades`,
    it: (n) => `Vedi ${n} attività`,
    ko: (n) => `${n}개 분야 보기`,
    zh: (n) => `查看 ${n} 个领域`,
    hi: (n) => `${n} गतिविधियाँ देखें`,
    ja: (n) => `${n}件の分野を見る`,
    nl: (n) => `Bekijk ${n} activiteiten`
  };
  // B1: prueba de cobertura por ciudad (mapa de Pat + reclamo + CTA). Los textos se
  // comparten con las páginas de feria desde $lib/coverageStrings.js.
  $: cityDisplayName = (section && cityData[section]) ? (cityData[section].city?.[lang] || cityData[section].city?.es || '') : '';
  // Nombre canónico (ES) de la ciudad de la página: coincide con el campo `city`
  // de fairsData, que es como PatMesh identifica sus nodos. Con esto el mapa de Pat
  // arranca mostrando el :hover de esta ciudad en las páginas de ciudad.
  $: patInitialCity = (section && cityData[section]) ? (cityData[section].city?.es || '') : '';
  // Navegación entre ciudades matrices (módulo del sidebar, igual que en Feria).
  // Solo matrices (construccion_stands_*); excluye las landings de montaje secundarias.
  const CITY_NAV_KEYS = Object.keys(cityData).filter((k) => !k.startsWith('montaje_'));
  function cityNavLabel(ck, l) {
    return cityData[ck]?.city?.[l] || cityData[ck]?.city?.es;
  }
  $: sortedCityNavKeys = [...CITY_NAV_KEYS].sort((a, b) => cityNavLabel(a, lang).localeCompare(cityNavLabel(b, lang), lang));
  // Anti-dilución de autoridad: en páginas de ciudad, el módulo de ciudades deja de
  // enlazar a las 64 (malla plana sin contexto, y cada página se enlazaba a sí misma)
  // y muestra solo las vecinas de su región más las plazas estratégicas, con un enlace
  // único "Ver todas" a la portada, que ya lista el mapa completo (el descubrimiento
  // por rastreo queda intacto vía portada y sitemap).
  // Oporto entra en la lista (2026-09-10): sin él, su página recibía ocho veces menos
  // enlaces internos que la de Lisboa en cada idioma, y es la otra plaza portuguesa
  // disputada del plan Oro.
  const CITY_NAV_STRATEGIC = ['madrid', 'barcelona', 'bilbao', 'lisboa', 'oporto'];
  $: cityNavShownKeys = isCityPage
    ? (() => {
        const region = SECTION_REGION[section];
        const picks = CITY_NAV_KEYS.filter((k) => k !== section && region && SECTION_REGION[k] === region);
        for (const k of CITY_NAV_STRATEGIC) if (k !== section && !picks.includes(k)) picks.push(k);
        return picks.slice(0, 10).sort((a, b) => cityNavLabel(a, lang).localeCompare(cityNavLabel(b, lang), lang));
      })()
    : sortedCityNavKeys;
  const ALL_CITIES_LABELS = {
    es: 'Ver todas las ciudades', en: 'See all cities', de: 'Alle Städte ansehen',
    fr: 'Voir toutes les villes', it: 'Vedi tutte le città', pt: 'Ver todas as cidades',
    nl: 'Alle steden bekijken', zh: '查看所有城市', hi: 'सभी शहर देखें',
    ko: '모든 도시 보기', ja: 'すべての都市を見る'
  };
  const ACTIVITY_NAV_LABELS = {
    es: 'Actividades asociadas a esta ciudad', en: 'Activities linked to this city', de: 'Branchen in dieser Stadt', fr: 'Activités liées à cette ville', it: 'Attività legate a questa città',
    pt: 'Atividades associadas a esta cidade', nl: 'Activiteiten in deze stad', zh: '与本市相关的行业', hi: 'इस शहर से जुड़ी गतिविधियाँ', ko: '이 도시 관련 분야', ja: 'この都市に関連する分野'
  };
  const ALL_ACTIVITIES_LABELS = {
    es: 'Ver todas las actividades', en: 'See all activities', de: 'Alle Branchen ansehen',
    fr: 'Voir toutes les activités', it: 'Vedi tutte le attività', pt: 'Ver todas as atividades',
    nl: 'Alle activiteiten bekijken', zh: '查看所有行业', hi: 'सभी गतिविधियाँ देखें',
    ko: '모든 분야 보기', ja: 'すべての分野を見る'
  };
  const CITY_NAV_LABELS = {
    es: 'Ciudades a las que vamos', en: 'Cities we travel to', de: 'Städte, in die wir kommen',
    fr: 'Villes où nous allons', it: 'Città in cui andiamo', pt: 'Cidades onde vamos',
    zh: '我们前往的城市', hi: 'जिन शहरों में हम जाते हैं', ko: '저희가 가는 도시', ja: '当社が伺う都市', nl: 'Steden waar we naartoe gaan'
  };
  // Las FAQs se muestran en una rejilla de dos columnas: deben ser siempre pares.
  // Si la página trae un número impar, añadimos esta pregunta genérica (válida para
  // cualquier ciudad) para cuadrar la rejilla.
  const FILLER_FAQ = {
    es: { q: '¿Trabajáis solo en esta ciudad o en toda España y Portugal?', a: 'Diseñamos y montamos stands en toda España y Portugal. Al contar con taller propio y equipo de montaje, nos desplazamos a cualquier recinto ferial con la misma garantía de calidad y plazos.' },
    en: { q: 'Do you work only in this city or across Spain and Portugal?', a: 'We design, build and install stands throughout Spain and Portugal. With our own workshop and assembly team, we travel to any exhibition venue with the same guarantee of quality and deadlines.' },
    de: { q: 'Arbeiten Sie nur in dieser Stadt oder in ganz Spanien und Portugal?', a: 'Wir entwerfen, fertigen und montieren Messestände in ganz Spanien und Portugal. Mit eigener Werkstatt und Montageteam reisen wir zu jedem Messegelände – mit derselben Qualitäts- und Termingarantie.' },
    fr: { q: 'Travaillez-vous uniquement dans cette ville ou dans toute l\'Espagne et le Portugal ?', a: 'Nous concevons, fabriquons et montons des stands dans toute l\'Espagne et le Portugal. Avec notre propre atelier et notre équipe de montage, nous nous déplaçons dans n\'importe quel parc des expositions avec la même garantie de qualité et de délais.' },
    it: { q: 'Lavorate solo in questa città o in tutta la Spagna e il Portogallo?', a: 'Progettiamo, costruiamo e allestiamo stand in tutta la Spagna e il Portogallo. Avendo officina propria e squadra di montaggio, ci spostiamo in qualsiasi quartiere fieristico con la stessa garanzia di qualità e tempi.' },
    pt: { q: 'Trabalham apenas nesta cidade ou em toda a Espanha e Portugal?', a: 'Concebemos, fabricamos e montamos stands em toda a Espanha e Portugal. Com oficina própria e equipa de montagem, deslocamo-nos a qualquer recinto de feiras com a mesma garantia de qualidade e prazos.' },
    zh: { q: '你们只在这座城市还是在整个西班牙和葡萄牙开展业务？', a: '我们在整个西班牙和葡萄牙设计、制造和搭建展台。我们拥有自己的工厂和搭建团队，能够前往任何展览场馆，并提供同样的质量和工期保证。' },
    hi: { q: 'क्या आप केवल इसी शहर में काम करते हैं या पूरे स्पेन और पुर्तगाल में?', a: 'हम पूरे स्पेन और पुर्तगाल में स्टैंड डिज़ाइन, निर्माण और स्थापित करते हैं। अपनी कार्यशाला और असेंबली टीम के साथ, हम उसी गुणवत्ता और समयसीमा की गारंटी के साथ किसी भी प्रदर्शनी स्थल तक पहुँचते हैं।' },
    ko: { q: '이 도시에서만 작업하시나요, 아니면 스페인과 포르투갈 전역에서 작업하시나요?', a: '저희는 스페인과 포르투갈 전역에서 부스를 디자인·제작·설치합니다. 자체 작업장과 설치 팀을 보유하고 있어 동일한 품질과 납기 보장으로 어떤 전시장이든 방문합니다.' },
    ja: { q: 'この都市だけで対応していますか、それともスペインとポルトガル全土ですか？', a: '当社はスペインとポルトガル全土でブースの設計・製造・施工を行っています。自社工房と施工チームを擁し、同じ品質と納期の保証のもと、どの展示会場へも出向きます。' },
    nl: { q: 'Werken jullie alleen in deze stad of in heel Spanje en Portugal?', a: 'Wij ontwerpen, produceren en bouwen stands in heel Spanje en Portugal. Met een eigen werkplaats en montageteam reizen we naar elk beurscomplex met dezelfde garantie op kwaliteit en deadlines.' }
  };
  $: faqsEven = (() => {
    const list = seoContent?.faqs ? [...seoContent.faqs] : [];
    if (list.length % 2 === 1) list.push(FILLER_FAQ[lang] || FILLER_FAQ.es);
    return list;
  })();
  $: regionFairs = SECTION_REGION[section]
    ? fairItems.filter((f) => FAIR_CITY_REGION[f.city] === SECTION_REGION[section])
    : [];
  $: fairHrefSite = (slug) => fairUrl(slug, lang);
  // Actividades presentes entre las ferias de esta región (chips de color del aside,
  // en orden de aparición y sin repetir): conecta el pilar de ciudad con los hubs.
  $: regionActivities = (() => {
    const seen = [];
    for (const f of regionFairs) {
      for (const tag of activitiesForFair(f.slug)) if (!seen.includes(tag)) seen.push(tag);
    }
    return seen;
  })();

  // Capa 2 del plan SEO frente a clústeres-plantilla: próximas ferias de la región
  // con FECHA VERIFICADA y futura (fairDates nunca inventa fechas), en orden
  // cronológico. La frescura real es lo que una página clonada no puede imitar;
  // si ninguna feria de la región tiene fecha futura, el módulo no se muestra.
  $: upcomingRegionFairs = regionFairs
    .filter((f) => !sameEventAs[f.slug])
    .map((f) => {
      const date = formatFairDatesShort(f.slug, lang);
      if (!date) return null;
      const e = fairDatesFor(f.slug);
      return { slug: f.slug, name: f.name, date, iso: e.start };
    })
    .filter(Boolean)
    .sort((a, b) => a.iso.localeCompare(b.iso))
    .slice(0, 10);
  const upcomingFairsLabel = {
    es: 'Próximas ferias con fechas confirmadas',
    en: 'Upcoming fairs with confirmed dates',
    de: 'Kommende Messen mit bestätigten Terminen',
    fr: 'Prochains salons aux dates confirmées',
    it: 'Prossime fiere con date confermate',
    pt: 'Próximas feiras com datas confirmadas',
    nl: 'Komende beurzen met bevestigde data',
    zh: '日期已确认的近期展会',
    hi: 'पुष्ट तिथियों वाले आगामी मेले',
    ko: '일정이 확정된 다가오는 박람회',
    ja: '開催日確定の今後の見本市'
  };

  // Titular de la portada en modo captación (StandQuote): el claim central del
  // marketplace (brand.js) en lugar del mensaje de constructor de Standarte.
  $: sqHeroTitle = sqClaim(lang);

  // Pestañas del formulario de la portada StandQuote: cada servicio del marketplace
  // con su etiqueta (lóbulo) y el título que fija dentro del formulario.
  const SQ_TABS = [
    { key: 'stand',
      label: { es: 'Stand', en: 'Stand', pt: 'Stand', de: 'Stand', fr: 'Stand', it: 'Stand', nl: 'Stand', zh: '展台', hi: 'स्टैंड', ko: '부스', ja: 'ブース' },
      title: { es: 'Stands', en: 'Stands', pt: 'Stands', de: 'Stands', fr: 'Stands', it: 'Stand', nl: 'Stands', zh: '展台', hi: 'स्टैंड', ko: '부스', ja: 'ブース' } },
    { key: 'azafatas',
      label: { es: 'Azafatas', en: 'Hostesses', pt: 'Hospedeiras', de: 'Hostessen', fr: 'Hôtesses', it: 'Hostess', nl: 'Hostessen', zh: '礼仪接待', hi: 'होस्टेस', ko: '행사 도우미', ja: 'コンパニオン' },
      title: { es: 'Azafatas', en: 'Hostesses', pt: 'Hospedeiras', de: 'Hostessen', fr: 'Hôtesses', it: 'Hostess', nl: 'Hostessen', zh: '礼仪接待', hi: 'होस्टेस', ko: '행사 도우미', ja: 'コンパニオン' } },
    { key: 'ferias',
      label: { es: 'Ferias', en: 'Fairs', pt: 'Feiras', de: 'Messen', fr: 'Salons', it: 'Fiere', nl: 'Beurzen', zh: '展会', hi: 'मेले', ko: '박람회', ja: '展示会' },
      title: { es: 'Ferias', en: 'Fairs', pt: 'Feiras', de: 'Messen', fr: 'Salons', it: 'Fiere', nl: 'Beurzen', zh: '展会', hi: 'मेले', ko: '박람회', ja: '展示会' } }
  ];
  let sqTab = 'stand';

  $: title = ((section in cityData) && seoContent && !BRAND.leadGen ? cityPageTitle(seoContent, lang, section, cityDisplayName) : seoContent?.title) || (section in cityData
    ? `${cityTitle(section)} | ${BRAND.name}`
    : section === 'home'
      ? (BRAND.leadGen ? `StandQuote | ${sqClaim(lang)}` : copy.seoTitle)
      : `${sectionLabel(section)} | ${BRAND.name}`);

  // El <meta description> exige ≤160 caracteres, pero seoContent.introText es el párrafo
  // de cabecera pensado para lectura completa (visible en el hero y para motores de IA/GEO
  // que resumen la página) — no se acorta ahí. Por eso el meta usa una versión truncada
  // en frase/palabra completa, independiente del texto visible.
  function metaDescriptionFrom(text, max = 157) {
    if (!text || text.length <= max) return text;
    const sentenceEnd = text.slice(0, max + 1).lastIndexOf('. ');
    if (sentenceEnd > max * 0.5) return text.slice(0, sentenceEnd + 1);
    const wordBoundary = text.slice(0, max).lastIndexOf(' ');
    return text.slice(0, wordBoundary > 0 ? wordBoundary : max).trimEnd() + '…';
  }

  $: baseDescription = seoContent
    ? (seoContent.supermodelo?.metaDescription || seoContent.metaDescription || metaDescriptionFrom(seoContent.introText))
    : (section in cityData
      ? `${cityTitle(section)}. ${BRAND.leadGen ? sqCitiesIntro(lang) : copy.citiesIntro}`
      : copy.seoDescription);
  // StandQuote: el claim central abre TODAS las meta descriptions — es el texto que
  // Google muestra bajo el resultado, así que la promesa va siempre por delante.
  $: description = BRAND.leadGen ? metaDescriptionFrom(`${sqClaimLead(lang)}${baseDescription}`) : baseDescription;

  $: structuredData = JSON.stringify(buildStructuredData());
  $: structuredDataScript = `<script type="application/ld+json">${structuredData.replace(/</g, '\\u003c')}<` + '/script>';

  function sectionLabel(id) {
    if (id === 'services') return copy.nav.services;
    if (id === 'custom') return copy.nav.custom;
    if (id === 'contact') return copy.nav.contact;
    if (id === 'team') return copy.teamTitle;
    return 'Standarte';
  }

  const COVER_OVERRIDE = { murcia: 'murcia-v2', alicante: 'alicante-v2', islas_canarias: 'islas_canarias-v2', islas_de_madeira: 'islas_de_madeira-v2', burdeos: 'burdeos-v2' };
  function coverBase(id) {
    return COVER_OVERRIDE[id] || id;
  }
  // Homenaje cultural en el sidebar de ciertas ciudades (imagen + pie discreto), sobre la tarjeta del mapa de Pat.
  const CITY_TRIBUTE = {
    bilbao: { img: 'homenaje-oteiza-bilbao', w: 481, h: 415, lines: [{ lang: 'es', t: 'Homenaje a Jorge Oteiza' }, { lang: 'eu', t: 'Jorge Oteizari omenaldia' }] },
    zaragoza: { img: 'homenaje-pradilla-zaragoza', w: 680, h: 904, lines: [{ lang: 'es', t: 'Francisco Pradilla. Pintor zaragozano' }] }
  };
  // Créditos de portada obligatorios: portadas bajo licencia con atribución (CC BY-SA).
  // Tánger usa una foto aérea de Tanger Med (Wikimedia Commons, CC BY-SA 4.0): la licencia
  // exige acreditar autor, enlazar a la licencia e indicar que se ha modificado (recortada).
  const COVER_CREDIT = {
    tanger: {
      author: 'Tanger Med',
      authorUrl: 'https://commons.wikimedia.org/wiki/File:Vue_g%C3%A9n%C3%A9raleH13A0659.JPG',
      licenseName: 'CC BY-SA 4.0',
      licenseUrl: 'https://creativecommons.org/licenses/by-sa/4.0/deed.es'
    }
  };
  $: coverCredit = COVER_CREDIT[section] || null;

  function cityTitle(id) {
    const city = cityData[id]?.city?.[lang] || cityData[id]?.city?.es || '';
    if (lang === 'de') return `Messestand Design und Montage in ${city}`;
    if (lang === 'en') return `Stand design and assembly in ${city}`;
    if (lang === 'pt') return `Design e montagem de stands em ${city}`;
    if (lang === 'fr') return `Conception et montage de stands à ${city}`;
    if (lang === 'it') return `Progettazione e montaggio stand a ${city}`;
    if (lang === 'zh') return `${city} 展台设计与搭建`;
    if (lang === 'hi') return `${city} में स्टैंड डिज़ाइन और असेंबली`;
    if (lang === 'ko') return `${city} 전시 부스 디자인 및 시공`;
    if (lang === 'ja') return `${city}での展示会ブース設計・施工`;
    return `Diseño y montaje de stands en ${city}`;
  }

  function cityContent(id) {
    return cityIntros[id] || {};
  }

  // Municipio de la feria -> cityKey del pilar (incluye satélites: Torre Pacheco->murcia,
  // Aguadulce/El Ejido->almeria, etc.). Copia de CITY_TO_PILLAR en Feria.svelte, para poder
  // listar "Standarte construye en: <ferias>" en la tarjeta de cada ciudad de la home.
  const FAIR_CITY_PILLAR = {
    'Madrid': 'madrid', 'Barcelona': 'barcelona', 'Bilbao': 'bilbao', 'Lisboa': 'lisboa', 'Oporto': 'oporto', 'Valencia': 'valencia', 'Mallorca': 'mallorca', 'Vigo': 'vigo', 'Santiago de Compostela': 'santiago', 'A Coruña': 'coruna', 'Valladolid': 'valladolid', 'Salamanca': 'salamanca', 'Batalha': 'batalha',
    'Málaga': 'malaga', 'Badajoz': 'badajoz', 'Sevilla': 'sevilla', 'Ciudad Real': 'ciudad_real', 'Zaragoza': 'zaragoza',
    'Don Benito': 'montaje_don_benito', 'Zafra': 'montaje_zafra',
    'Almendralejo': 'badajoz', 'Plasencia': 'badajoz', 'Cáceres': 'badajoz', 'Mérida': 'badajoz', 'Portugal Sur': 'portugal_sur',
    'Aguadulce': 'almeria', 'El Ejido': 'almeria', 'Almería': 'almeria', 'Jaén': 'jaen',
    'Huelva': 'huelva', 'Aracena': 'huelva', 'Punta Umbría': 'huelva',
    'Vilagarcía de Arousa': 'santiago', 'Sobral de Monte Agraço': 'lisboa', 'Murcia': 'murcia', 'Torre Pacheco': 'murcia',
    'Islas Canarias': 'islas_canarias', 'Fuerteventura': 'islas_canarias', 'Tenerife': 'islas_canarias', 'Gran Canaria': 'islas_canarias', 'Las Palmas': 'islas_canarias',
    'Islas de Madeira': 'islas_de_madeira', 'Funchal': 'islas_de_madeira', 'Madeira': 'islas_de_madeira',
    'Córdoba': 'cordoba', 'Pozoblanco': 'cordoba', 'Villanueva de Córdoba': 'cordoba',
    'Granada': 'granada', 'Armilla': 'granada',
    'Cádiz': 'cadiz', 'Jerez de la Frontera': 'cadiz',
    'Manzanares': 'ciudad_real', 'Porzuna': 'ciudad_real',
    'Santarém': 'santarem', 'Trujillo': 'trujillo', 'Elche': 'elche',
    'Silleda': 'silleda', 'Ourense': 'ourense',
    'Lleida': 'lleida', 'Girona': 'girona', 'Irún': 'irun',
    'Logroño': 'logrono', 'Alfaro': 'logrono', 'Calahorra': 'logrono',
    'Pamplona': 'pamplona',
    'Vitoria': 'vitoria',
    'Aranda de Duero': 'aranda',
    'Peso da Régua': 'regua',
    'Ibiza': 'ibiza',
    'Menorca': 'menorca',
    'Ceuta': 'ceuta',
    'Melilla': 'melilla',
    'Tánger': 'tanger',
    'Casablanca': 'casablanca',
    'Rabat': 'rabat',
    'Andorra la Vella': 'andorra', 'Escaldes-Engordany': 'andorra', 'Encamp': 'andorra',
    'Ordino': 'andorra', 'Soldeu': 'andorra',
    'Teruel': 'teruel', 'Calamocha': 'teruel', 'Alcañiz': 'teruel',
    'Sariñena': 'zaragoza', 'Barbastro': 'zaragoza',
    'Marsella': 'marsella', 'Cannes': 'cannes', 'Aviñón': 'avignon', 'Toulouse': 'toulouse', 'Perpiñán': 'perpignan', 'Burdeos': 'burdeos', 'Lyon': 'lyon', 'Montpellier': 'montpellier', 'Niza': 'niza',
    'Santander': 'santander', 'Torrelavega': 'santander', 'Gijón': 'gijon', 'Tineo': 'gijon', 'Vegadeo': 'gijon'
  };
  // Plazas que, además de sus propias ferias, muestran las de un municipio vecino sin
  // restárselas a su pilar (decisión del usuario, 17/09/2026): San Sebastián lista las
  // ferias de Ficoba (Irún, a 20 minutos); Irún las conserva.
  const EXTRA_FAIR_CITIES = { san_sebastian: ['Irún'] };
  function fairsForCity(cityKey) {
    const esName = cityData[cityKey]?.city?.es;
    const extra = EXTRA_FAIR_CITIES[cityKey] || [];
    return fairItems.filter((f) => f.city === esName || FAIR_CITY_PILLAR[f.city] === cityKey || extra.includes(f.city));
  }
  const CITY_CARD_FAIRS_MAX = 4;
  const buildsAtLabel = {
    es: 'Standarte construye en:', en: 'Standarte builds at:', de: 'Standarte baut auf:',
    pt: 'A Standarte constrói em:', fr: 'Standarte construit à :', it: 'Standarte costruisce a:',
    nl: 'Standarte bouwt bij:', zh: 'Standarte 承建于：', hi: 'Standarte यहाँ निर्माण करता है:',
    ko: 'Standarte 시공 현장:', ja: 'Standarteが施工:'
  };
  const buildsAtMore = {
    es: (n) => `+${n} más`, en: (n) => `+${n} more`, de: (n) => `+${n} weitere`,
    pt: (n) => `+${n} mais`, fr: (n) => `+${n} de plus`, it: (n) => `+${n} altre`,
    nl: (n) => `+${n} meer`, zh: (n) => `+${n} 更多`, hi: (n) => `+${n} और`,
    ko: (n) => `+${n}개 더`, ja: (n) => `他+${n}件`
  };


  function getProjectTitle(project) {
    if (project?.title) {
      return project.title[lang] || project.title.es || project.name;
    }
    return project?.alt || project?.name || '';
  }

  // Título SIN la localización final, solo para las miniaturas del carrusel 3D. Recorta el
  // conector + topónimo del final ("… en Madrid", "… in Bilbao", "… à Paris", "… a Milano",
  // "… em Lisboa"). Otros usos (galería, lightbox, SEO) conservan la localización.
  function carouselTitle(project) {
    return getProjectTitle(project)
      .replace(/\s+(en|in|à|a|em)\s+\p{Lu}[\p{L}.\-]*(\s+\p{Lu}[\p{L}.\-]*)*$/u, '')
      .trim();
  }

  // Leyendas del carrusel (23/09/2026): título completo CON la ciudad («Stand … en Madrid»),
  // que empuja la expresión «stand … en {ciudad}», y alt descriptivo con la autoría.
  const carouselAltSuffix = {
    // 14/12/2026: el alt anterior («stand diseñado y montado por Standarte») afirmaba que se había
    // montado. Se conservan sus palabras (diseñado, montado; designed, built; conçu, monté…) sin
    // esa afirmación: la regla del sitio es sumar términos, nunca quitarlos.
    es: 'propuesta de diseño 3D de Standarte: stand diseñado a medida para ser fabricado y montado por Standarte',
    en: '3D design proposal by Standarte: custom stand designed to be built by Standarte',
    de: '3D-Entwurf von Standarte: Messestand individuell entworfen, um von Standarte gebaut zu werden',
    pt: 'proposta de design 3D da Standarte: stand desenhado à medida para ser fabricado e montado pela Standarte',
    fr: 'proposition de design 3D de Standarte : stand conçu sur mesure pour être fabriqué et monté par Standarte',
    it: 'proposta di design 3D di Standarte: stand progettato su misura per essere costruito e allestito da Standarte',
    nl: '3D-ontwerpvoorstel van Standarte: stand op maat ontworpen om door Standarte gebouwd te worden',
    zh: 'Standarte 的3D设计方案：可由 Standarte 设计搭建的展台',
    hi: 'Standarte का 3D डिज़ाइन प्रस्ताव: Standarte द्वारा डिज़ाइन और निर्मित किए जाने के लिए स्टैंड',
    ko: 'Standarte의 3D 디자인 제안: Standarte가 디자인하고 시공할 맞춤 부스',
    ja: 'Standarteによる3Dデザイン提案：Standarteが設計し、施工まで対応するブース'
  };
  function carouselAlt(project) {
    return `${getProjectTitle(project)} — ${carouselAltSuffix[lang] || carouselAltSuffix.es}`;
  }

  function projectDescription(project) {
    return project?.description?.[lang] || project?.description?.es || '';
  }

  function buildStructuredData() {
    const baseUrl = 'https://standarte.es';
    const navigationItems = [
      ['Servicios', pathFor('es', 'services')],
      ...(BRAND.leadGen ? [] : [['Galería', pathFor('es', 'galeria')]]),
      ...(BRAND.leadGen || HIDE_IMAGE_SECTIONS ? [] : [['Equipo', pathFor('es', 'team')]]),
      ['Contacto', pathFor('es', 'contact')],
      ['Diseño y montaje de stands en Madrid', pathFor('es', 'madrid')],
      ['Diseño y montaje de stands en Barcelona', pathFor('es', 'barcelona')],
      ['Diseño y montaje de stands en Bilbao', pathFor('es', 'bilbao')],
      ['Diseño y montaje de stands en Lisboa', pathFor('es', 'lisboa')],
      ['Diseño y montaje de stands en Málaga', pathFor('es', 'malaga')],
      ['Diseño y montaje de stands en Badajoz', pathFor('es', 'badajoz')],
      ['Montaje de stands en Zafra', pathFor('es', 'montaje_zafra')],
      ['Montaje de stands en Don Benito', pathFor('es', 'montaje_don_benito')],
      ['Montaje de stands en Badajoz', pathFor('es', 'montaje_badajoz')]
    ];

    const isCityPage = section in cityData;
    const cityDisplayName = isCityPage ? (cityData[section]?.city?.[lang] || cityData[section]?.city?.es || section) : '';

    const organization = {
      ...localBusinessSchema,
      '@id': `${baseUrl}/#organization`,
      url: `${baseUrl}/`,
      logo: `${baseUrl}/img/logo_standarte_rectanular.png`,
      image: `${baseUrl}/img/trabajos/TCANTICO/1.avif`,
      priceRange: '$$$',
      ...(BRAND.leadGen ? {} : { subOrganization: { '@type': 'Organization', '@id': `${LUZ_URL}/#organization`, name: 'LuzPavilion', url: `${LUZ_URL}/` } }),
      /* Sin aggregateRating (23/10/2026). Iba escrito a mano —4,9 con 158 reseñas— y no
         hay ni una reseña guardada en ninguna parte: el 158 era, literalmente, el contador
         de ferias cubiertas de este mismo fichero. Publicar reseñas que no existen en datos
         estructurados incumple la política de Google, y Google no da estrellas a una
         valoración que la propia empresa se asigna, así que quitarlo no cuesta nada de
         visibilidad. En un dominio con historial de denuncias de la competencia, además,
         era munición servida. Si algún día el 4,9 tiene una fuente real y verificable
         (perfil público de Google), se vuelve a declarar citando esa fuente. */
      openingHoursSpecification: {
        '@type': 'OpeningHoursSpecification',
        dayOfWeek: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
        opens: '08:00',
        closes: '18:00'
      },
      // Cobertura para las máquinas: nivel país (España y Portugal) + las ciudades
      // servidas, para dejar claro el alcance ibérico —capitales y nichos regionales—.
      areaServed: [
        { '@type': 'Country', name: 'España' },
        { '@type': 'Country', name: 'Portugal' },
        ...localBusinessSchema.areaServed.map(c => ({ '@type': 'City', name: c.name }))
      ],
      slogan: lang === 'es'
        ? 'La mayor cobertura para exponer en España y Portugal: de las capitales y grandes plazas a los nichos regionales estratégicos con menos competencia.'
        : 'The widest coverage for exhibiting in Spain and Portugal: from capitals and major venues to strategic regional niches with less competition.',
      makesOffer: [
        ...(BRAND.leadGen ? [] : [
          { '@type': 'Offer', itemOffered: { '@id': `${baseUrl}/#advisory` } },
          { '@type': 'Offer', itemOffered: { '@id': `${baseUrl}/#guarantee` } },
          { '@type': 'Offer', itemOffered: { '@id': `${baseUrl}/#instant-quote` } }
        ])
      ]
    };

    // Rango real del tramo premium (de pricingTiers): desde su cifra hasta la del
    // siguiente tramo. Se usa en el AggregateOffer del cálculo instantáneo.
    const premiumIdx = pricingTiers.findIndex((t) => t.key === 'premium');
    const premiumFrom = pricingTiers[premiumIdx]?.priceFrom;
    const premiumTo = pricingTiers[premiumIdx + 1]?.priceFrom;

    // En las paralelas de constructor el servicio declarado es OTRO (construcción en taller
    // propio para la plaza), no el de diseño y montaje de la página principal.
    const builderCfg = isBuilderPage(section) ? builderPages[section] : null;
    const service = {
      '@type': 'Service',
      '@id': `${baseUrl}/#service`,
      name: builderCfg
        ? (lang === 'es' ? 'Construcción de stands en taller propio' : lang === 'pt' ? 'Construção de stands em oficina própria' : 'Exhibition stand construction in our own workshop')
        : (lang === 'es' ? 'Diseño y montaje de stands para ferias' : 'Exhibition stand design and build'),
      serviceType: builderCfg
        ? (lang === 'es' ? 'Constructor de stands' : lang === 'pt' ? 'Construtor de stands' : 'Stand builder')
        : (isCityPage ? 'Diseño y montaje de stands' : 'Exhibition Stand Builder'),
      provider: { '@id': `${baseUrl}/#organization` },
      description: builderCfg && seoContent?.introText ? seoContent.introText : copy.seoDescription,
      areaServed: builderCfg
        ? ((builderCfg.cityNames && builderCfg.cityNames[lang]) || builderCfg.cityName)
        : (isCityPage ? cityDisplayName : ['ES', 'PT', 'DE', 'FR']),
      // Campaña multi-feria (sinergia): las ferias de la malla se contratan como
      // paquete con descuento único — la potencia relacional, machine-readable.
      ...(isCityPage && !BRAND.leadGen ? { hasOfferCatalog: synergyOfferCatalog(lang) } : {})
    };

    // Herramientas propias de Standarte, nombradas para buscadores y motores de IA:
    // el asesor Pat (servicio de asesoramiento) y el Proyecto Auditado (garantía 100%).
    // El panel de Pat se carga por JS (no lo ve un rastreador), así que aquí queda su
    // identificador estructurado y su descripción.
    const advisoryService = {
      '@type': 'Service',
      '@id': `${baseUrl}/#advisory`,
      name: lang === 'es' ? 'Pat — asesoramiento ferial gratuito' : 'Pat — free trade fair advisory',
      serviceType: lang === 'es' ? 'Asesoramiento ferial' : 'Trade fair consulting',
      provider: { '@id': `${baseUrl}/#organization` },
      description: lang === 'es'
        ? 'Pat, el asesor interactivo de Standarte, recomienda las ferias y congresos clave para tu sector en España y Portugal y prepara tu solicitud de stand. Servicio de asesoramiento gratuito y exclusivo.'
        : 'Pat, Standarte’s interactive advisor, recommends the key trade fairs and congresses for your sector in Spain and Portugal and prepares your stand request. Free, exclusive advisory service.',
      areaServed: ['ES', 'PT'],
      url: `${baseUrl}/`
    };
    const guaranteeService = {
      '@type': 'Service',
      '@id': `${baseUrl}/#guarantee`,
      name: lang === 'es' ? 'Proyecto Auditado — garantía 100%' : 'Audited Project — 100% guarantee',
      serviceType: lang === 'es' ? 'Garantía de proyecto auditado' : 'Audited project guarantee',
      provider: { '@id': `${baseUrl}/#organization` },
      description: lang === 'es'
        ? 'Sistema propio de Standarte que registra cada proyecto en un expediente verificable y archivable (prototipo 3D, presupuesto y aprobaciones) y garantiza que se construye exactamente lo que el cliente aprueba.'
        : 'Standarte’s proprietary system that records every project in a verifiable, archivable file (3D prototype, quote and approvals), guaranteeing that what is built is exactly what the client approved.',
      areaServed: ['ES', 'PT'],
      url: `${baseUrl}${pathFor(lang, 'proyecto_auditado')}`
    };
    // Servicio de cálculo instantáneo: previsión de precio de un stand PREMIUM a partir
    // de los metros cuadrados del espacio. Deja claro a buscadores y motores de IA que
    // existe la herramienta, sobre qué categoría opera y con qué dato de entrada (m²).
    const instantQuoteService = {
      '@type': 'Service',
      '@id': `${baseUrl}/#instant-quote`,
      name: lang === 'es' ? 'Cálculo instantáneo de stand premium' : 'Instant premium stand estimate',
      serviceType: lang === 'es' ? 'Presupuesto instantáneo de stand' : 'Instant stand quote',
      provider: { '@id': `${baseUrl}/#organization` },
      description: lang === 'es'
        ? 'Herramienta propia de Standarte que calcula al instante una previsión de precio para un stand de categoría premium a partir de los metros cuadrados del espacio. Resultado en segundos, orientativo y sin compromiso.'
        : 'Standarte’s own tool that instantly estimates the price of a premium-category exhibition stand from the size of the space in square metres. Result in seconds, indicative and with no obligation.',
      areaServed: ['ES', 'PT'],
      url: `${baseUrl}${pathFor(lang, 'precios')}`,
      // El input del cálculo es la superficie del stand en metros cuadrados (MTK).
      serviceOutput: {
        '@type': 'PriceSpecification',
        priceCurrency: 'EUR',
        valueAddedTaxIncluded: false
      },
      offers: {
        '@type': 'AggregateOffer',
        priceCurrency: 'EUR',
        ...(premiumFrom != null ? { lowPrice: premiumFrom } : {}),
        ...(premiumTo != null ? { highPrice: premiumTo } : {}),
        offerCount: 1,
        itemOffered: {
          '@type': 'Service',
          name: lang === 'es' ? 'Stand premium' : 'Premium stand',
          description: lang === 'es'
            ? 'Stand de categoría premium presupuestado según los metros cuadrados del espacio.'
            : 'Premium-category stand quoted according to the size of the space in square metres.'
        }
      }
    };

    const website = {
      '@type': 'WebSite',
      '@id': `${baseUrl}/#website`,
      url: `${baseUrl}/`,
      name: 'Standarte',
      description: 'Standarte diseña, fabrica y monta stands para ferias en Madrid, Barcelona, Bilbao, Málaga, Badajoz, Zafra, Don Benito, Cáceres, Lisboa y otros destinos nacionales e internacionales.',
      inLanguage: contentLanguages[lang] || 'es-ES',
      publisher: { '@id': `${baseUrl}/#organization` }
    };

    // Frescura honesta: fecha de última actualización REAL del contenido (páginas Oro).
    // Solo se emite si la sección tiene una fecha registrada en seoFreshness.
    const freshness = freshnessFor(section);
    const webpage = {
      '@type': 'WebPage',
      '@id': `${canonical}#webpage`,
      url: canonical,
      name: title,
      description,
      inLanguage: contentLanguages[lang] || 'es-ES',
      isPartOf: { '@id': `${baseUrl}/#website` },
      ...(freshness ? { dateModified: freshness } : {})
    };

    const siteNavigation = {
      '@type': 'ItemList',
      '@id': `${baseUrl}/#site-navigation`,
      name: lang === 'es' ? 'Estructura principal de Standarte' : 'Standarte Main Structure',
      itemListElement: navigationItems.map(([name, path], index) => ({
        '@type': 'SiteNavigationElement',
        position: index + 1,
        name,
        url: `${baseUrl}${path}`
      }))
    };

    const graph = [organization, service, ...(BRAND.leadGen ? [] : [advisoryService, guaranteeService, instantQuoteService]), website, webpage, siteNavigation];

    if (section !== 'home') {
      const breadcrumbLabel = seoContent?.breadcrumb || sectionLabel(section);
      const crumbs = [[lang === 'es' ? 'Inicio' : lang === 'pt' ? 'Início' : 'Home', `${baseUrl}/`]];
      for (const p of builderParents) crumbs.push([p.name, `${baseUrl}${p.url}`]);
      crumbs.push([breadcrumbLabel, canonical]);
      graph.push({
        '@type': 'BreadcrumbList',
        '@id': `${canonical}#breadcrumb`,
        itemListElement: crumbs.map(([name, item], i) => ({ '@type': 'ListItem', position: i + 1, name, item }))
      });
    }

    // La malla en la página de ciudad: ItemList con las MISMAS ferias del módulo
    // visible del pilar (regionFairs) y las actividades de sus chips como `about`
    // apuntando a los hubs /actividad. Cierra el triángulo ciudad→ferias→actividades
    // que el mapa de Pat dibuja visualmente pero los rastreadores no ven.
    // StandQuote no lleva la malla de expansión (era la contraparte machine-readable
    // del mapa de Pat y de la campaña multi-feria, servicios que esa marca no ofrece).
    if (isCityPage && regionFairs.length && !BRAND.leadGen) {
      graph.push(cityFairsItemList({
        canonical, lang, cityName: cityDisplayName,
        items: regionFairs, activities: regionActivities,
        urlFor: (slug) => fairUrl(slug, lang),
        activityUrlFor: (tag) => activityUrl(tag, lang),
        activityLabelFor: (tag) => labelForTag(tag, lang)
      }));
    }

    if (seoContent?.faqs && seoContent.faqs.length > 0) {
      graph.push({
        '@type': 'FAQPage',
        '@id': `${canonical}#faqpage`,
        mainEntity: seoContent.faqs.map(faq => ({
          '@type': 'Question',
          name: faq.q,
          acceptedAnswer: {
            '@type': 'Answer',
            text: faq.a
          }
        }))
      });
    }

    return {
      '@context': 'https://schema.org',
      '@graph': graph
    };
  }

  function fairSeoText(fairName) {
    if (lang === 'en') return `Stand design and assembly at ${fairName}`;
    if (lang === 'de') return `Messestand Design und Montage auf der ${fairName}`;
    if (lang === 'zh') return `${fairName} 展台设计与搭建服务`;
    if (lang === 'hi') return `${fairName} में स्टैंड डिज़ाइन और असेंबली`;
    if (lang === 'pt') return `Design e montagem de stands na ${fairName}`;
    if (lang === 'fr') return `Conception et montage de stands à ${fairName}`;
    if (lang === 'it') return `Progettazione e montaggio stand a ${fairName}`;
    return `Diseño y montaje de stand en ${fairName}`;
  }

  // Sufijo de ciudad para el nombre en negrita de la marquesina de ferias
  // ("Intercaza (Córdoba)"). Se omite en ferias sin ciudad concreta (itinerantes o
  // regionales) y cuando el nombre de la feria ya contiene la ciudad, para no duplicar.
  const NON_SPECIFIC_FAIR_CITIES = new Set(['Itinerante', 'Europa', 'España', 'Portugal', 'Portugal Sur', 'Islas Canarias', 'Islas de Madeira']);
  function localizedFairCity(esCity) {
    const key = Object.keys(cityData).find((k) => cityData[k]?.city?.es === esCity);
    return (key && (cityData[key].city[lang] || cityData[key].city.es)) || esCity;
  }
  function fairCitySuffix(fair) {
    const city = fair && fair.city;
    if (!city || NON_SPECIFIC_FAIR_CITIES.has(city)) return '';
    const loc = localizedFairCity(city);
    const norm = (s) => String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    const nn = norm(fair.name);
    // Omite el sufijo si el nombre ya contiene la ciudad (completa o su primera
    // palabra significativa, p. ej. "Feria del Caballo de Jerez" → no "(Jerez de la Frontera)").
    const cityFirstWord = norm(loc).split(/[\s,]+/)[0];
    if (nn.includes(norm(city)) || nn.includes(norm(loc)) || (cityFirstWord.length >= 4 && nn.includes(cityFirstWord))) return '';
    return ` (${loc})`;
  }

  function openLightbox(project) {
    lightboxProject = project;
  }

  function closeLightbox() {
    lightboxProject = null;
  }

  // Navegación entre proyectos dentro del lightbox (flechas/teclado), sin cerrar la ventana.
  function navLightbox(dir) {
    if (!lightboxProject) return;
    const list = filteredPortfolios;
    const i = list.indexOf(lightboxProject);
    if (i === -1) return;
    lightboxProject = list[(i + dir + list.length) % list.length];
  }

  function openVideoLightbox(src) {
    videoLightboxSrc = src;
  }

  function closeVideoLightbox() {
    videoLightboxSrc = null;
  }

  // Navegación entre vídeos de la galería dentro del lightbox, sin cerrar la ventana.
  function navVideo(dir) {
    if (!videoLightboxSrc) return;
    const list = galleryVideos;
    const i = list.findIndex((v) => v.src === videoLightboxSrc);
    if (i === -1) return;
    videoLightboxSrc = list[(i + dir + list.length) % list.length].src;
  }

  function handleKeydown(event) {
    if (event.key === 'Escape') {
      if (videoLightboxSrc) {
        closeVideoLightbox();
        return;
      }

      if (lightboxProject) {
        closeLightbox();
        return;
      }

      return;
    }

    // Flechas izquierda/derecha: navegar entre vídeos o proyectos según el lightbox abierto.
    if (videoLightboxSrc) {
      if (event.key === 'ArrowLeft') navVideo(-1);
      else if (event.key === 'ArrowRight') navVideo(1);
    } else if (lightboxProject) {
      if (event.key === 'ArrowLeft') navLightbox(-1);
      else if (event.key === 'ArrowRight') navLightbox(1);
    }
  }

  function updateScrollState() {
    isScrolled = window.scrollY > 8;
  }

  function startCounters() {
    if (countersStarted) return;
    countersStarted = true;

    const duration = 1200;
    const start = performance.now();

    function tick(now) {
      const progress = Math.min((now - start) / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3);
      displayedCounters = counterItems.map((item) => Math.round(item.value * eased));

      if (progress < 1) {
        requestAnimationFrame(tick);
      }
    }

    requestAnimationFrame(tick);
  }

  function scrollTo(id) {
    menuOpen = false;
    const el = document.getElementById(id);
    if (el) {
      let routeSection = id === 'local-stands' ? 'madrid' : id;
      if (routeSection === 'micro-stand') routeSection = 'luzpavilion';
      ignoreNextScroll = true; // Avoid double scrolling from the reactive statement
      pushState(pathFor(lang, routeSection), {});
      el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }

  // Scroll al formulario #contact de la propia página. En páginas muy largas la carga
  // diferida de imágenes desplaza el layout durante el scroll, así que reajustamos cada
  // 250 ms hasta que la posición se estabiliza — parando si el usuario hace scroll manual
  // (para no "pelear" con él) o a los 3 s como tope.
  function scrollToContact() {
    const get = () => document.getElementById('contact');
    if (!get()) return;
    // 'instant' (no 'auto'): 'auto' heredaría el scroll-behavior:smooth global del CSS y
    // animaría, y sobre páginas largas esa animación se queda corta por el reflow.
    const align = () => get()?.scrollIntoView({ behavior: 'instant', block: 'start' });
    align();
    // En páginas largas, la carga diferida de imágenes alarga la página y desplaza el
    // formulario hacia abajo: re-alineamos cada vez que una imagen termina de cargar
    // (la causa real del desplazamiento). Los 'load' de <img> no burbujean -> captura.
    // Paramos en cuanto el usuario toma el control (wheel/táctil/teclado) o a los 4 s.
    const events = ['wheel', 'touchstart', 'keydown'];
    let done = false;
    const onLoad = (e) => { if (!done && e.target && e.target.tagName === 'IMG') align(); };
    const finish = () => {
      if (done) return;
      done = true;
      document.removeEventListener('load', onLoad, true);
      events.forEach((ev) => window.removeEventListener(ev, finish));
    };
    document.addEventListener('load', onLoad, true);
    events.forEach((ev) => window.addEventListener(ev, finish, { passive: true }));
    setTimeout(finish, 4000);
  }

  function handleNavClick(event, id) {
    if (section === 'home') {
      event.preventDefault();
      scrollTo(id);
    } else if (id === 'contact' && typeof document !== 'undefined' && document.getElementById('contact')) {
      // El formulario está en la propia página (ciudades y sus hermanas, etc.): hacemos
      // scroll al #contact local en vez de navegar a /contacto, y sin alterar la URL.
      // Reintentamos tras un instante por si la carga diferida de imágenes (páginas
      // muy largas) desplaza el layout y el primer scroll se queda corto.
      event.preventDefault();
      menuOpen = false;
      scrollToContact();
    }
  }

  // Buscador de ferias en páginas de ciudad: el mismo FairSearch de la portada,
  // oculto tras el botón "Busca tu feria" del hero (en la portada va siempre visible).
  let citySearchOpen = false;
  function toggleCitySearch() {
    citySearchOpen = !citySearchOpen;
    if (citySearchOpen && typeof document !== 'undefined') {
      setTimeout(() => document.getElementById('city-fair-search')?.scrollIntoView({ behavior: 'smooth', block: 'center' }), 80);
    }
  }

  // Reactivar Pat desde el botón "Expansión" (junto a los botones GEO): limpia el
  // descarte de la sesión y vuelve a mostrar el panel (cargándolo si aún no estaba).
  function reopenAdvisor() {
    if (BRAND.leadGen) return; // StandQuote no lleva a Pat
    advisorDismissed.reactivate();
    if (AdvisorComponent) {
      showWelcomeAdvisor = true;
    } else {
      import('./WelcomeAdvisor.svelte')
        .then((m) => { AdvisorComponent = m.default; showWelcomeAdvisor = true; })
        .catch(() => {});
    }
  }

  // Clic delegado dentro del cuerpo SEO (`{@html}`): los enlaces del contenido son HTML
  // estático y no pueden invocar funciones Svelte, así que interceptamos aquí los enlaces
  // internos a Pat (`href="#pat"`). Pat vive en la propia página (parte superior), de modo
  // que en vez de navegar, lo abrimos y desplazamos hasta él.
  function handleSeoBodyClick(e) {
    const link = e.target.closest && e.target.closest('a[href="#pat"]');
    if (!link) return;
    e.preventDefault();
    openPatAndScroll();
  }

  // "Hablar con Pat" (sección de herramientas): el panel de Pat se renderiza arriba
  // del <main>, así que además de cargarlo/mostrarlo, desplazamos la página hasta él
  // para que el visitante lo vea desplegarse.
  async function openPatAndScroll() {
    if (BRAND.leadGen) return; // StandQuote no lleva a Pat
    advisorDismissed.reactivate();
    if (!AdvisorComponent) {
      try { const m = await import('./WelcomeAdvisor.svelte'); AdvisorComponent = m.default; } catch (e) {}
    }
    showWelcomeAdvisor = true;
    await tick();
    requestAnimationFrame(() => {
      const el = document.querySelector('.welcome-advisor-container') || document.querySelector('.welcome-advisor-card');
      if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
      else window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  onMount(() => {
    displayedCounters = counterItems.map(() => 0);

    // CTA contextual de Pat desde las páginas de feria: llegan con "#pat=<familia>".
    // Abrimos a Pat de inmediato, ya sembrado con ese sector (sin esperar los 8 s).
    if (typeof window !== 'undefined' && !BRAND.leadGen && new URLSearchParams(window.location.search).has('pat')) {
      patInitialFamily = new URLSearchParams(window.location.search).get('pat') || '';
      advisorDismissed.reactivate();
      import('./WelcomeAdvisor.svelte')
        .then((m) => { AdvisorComponent = m.default; showWelcomeAdvisor = true; })
        .catch(() => {});
    }

    // El asesor se abre de forma AUTÓNOMA (tras un retardo) SOLO en la portada.
    // En el resto de páginas (ciudades y hermanas) Pat se activa con un disparador
    // (botón "Expansión" del hero, "Hablar con Pat", enlaces #pat…). Su código se
    // trae con import dinámico (chunk aparte) para no comprometer la carga principal.
    // Retardo de aparición de Pat. En escritorio, 8 s como siempre. En móvil, 25 s: el
    // asesor monta el mapa (≈1.200 nodos más) y arrancarlo a los 8 s cae de lleno en el
    // tramo que miden las herramientas de rendimiento y en el momento en que el visitante
    // todavía está cargando la página con una CPU modesta. Retrasarlo no renuncia a captar
    // —quien se queda leyendo lo sigue viendo— pero deja respirar al arranque.
    const advisorDelay = () =>
      (window.matchMedia && window.matchMedia('(max-width: 768px)').matches) ? 25000 : 8000;

    const launchAdvisor = () => {
      if (BRAND.leadGen) return; // StandQuote no monta el panel de Pat
      advisorTimeout = setTimeout(() => {
        // Si el visitante ya completó el formulario del asesor en esta sesión,
        // no lo volvemos a mostrar para no molestar.
        if (typeof sessionStorage !== 'undefined' && sessionStorage.getItem('standarte_advisor_dismissed') === '1') return;
        import('./WelcomeAdvisor.svelte')
          .then((m) => { AdvisorComponent = m.default; showWelcomeAdvisor = true; })
          .catch(() => {});
      }, advisorDelay()); // escritorio 8 s; móvil 25 s (ver advisorDelay)
    };
    if (section === 'home') {
      if (document.readyState === 'complete') {
        launchAdvisor();
      } else {
        advisorLoadHandler = launchAdvisor;
        window.addEventListener('load', advisorLoadHandler, { once: true });
      }
    }

    if (initialLightboxSlug) {
      const p = portfolios.find(x => x.slugs && Object.values(x.slugs).includes(initialLightboxSlug));
      if (p) openLightbox(p);
    }

    if (section === 'contact') {
      setTimeout(() => {
        const el = document.getElementById('contact');
        if (el) el.scrollIntoView({ behavior: 'smooth' });
      }, 100);
    }

    // Automatic browser language detection and redirect
    if (typeof window !== 'undefined' && typeof localStorage !== 'undefined') {
      const savedPref = localStorage.getItem('preferredLanguage') || localStorage.getItem('standarte_lang');
      const hasAutoRedirected = sessionStorage.getItem('hasAutoRedirected');
      
      // Save current language preference when visited
      localStorage.setItem('preferredLanguage', lang);
      localStorage.setItem('standarte_lang', lang);

      if (lang === 'es' && !hasAutoRedirected) {
        sessionStorage.setItem('hasAutoRedirected', 'true');
        // Solo redirigimos si el usuario ELIGIÓ antes un idioma (preferencia guardada).
        // ANTES había además una auto-detección del idioma del navegador que redirigía
        // (window.location) a esa versión. ELIMINADA: Googlebot ejecuta ese JS, de modo
        // que la versión ES (canónica / x-default) de cada página quedaba marcada como
        // "Página con redirección" en Search Console e impedía su indexación. El idioma
        // correcto ya se comunica por hreflang; el cambio es siempre por acción del usuario.
        if (savedPref && savedPref !== 'es' && languages.includes(savedPref)) {
          window.location.href = pathFor(savedPref, section);
          return;
        }
      }
    }

    // Desordenar proyectos aleatoriamente en cliente para alternar visualización
    const shuffleArray = (arr) => {
      for (let i = arr.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [arr[i], arr[j]] = [arr[j], arr[i]];
      }
      return arr;
    };
    shuffledProjects = shuffleArray(projects.filter((p) => !CAROUSEL_EXCLUDE_LOCS.includes(p.location)));

    updateScrollState();
    updateVisibleCount();
    window.addEventListener('resize', updateVisibleCount, { passive: true });


    if (section && section !== 'home') {
      let targetId = section;
      if (section in cityData) {
        targetId = 'local-stands';
      } else if (section === 'luzpavilion') {
        targetId = 'micro-stand';
      }
      setTimeout(() => scrollTo(targetId), 120);
    }

    const observed = ['services', 'micro-stand', 'custom', 'team', 'contact']
      .map((id) => document.getElementById(id))
      .filter(Boolean);

    const routeById = {
      services: 'services',
      'micro-stand': 'luzpavilion',
      custom: 'custom',
      team: 'team',
      contact: 'contact'
    };

    const observer = new IntersectionObserver((entries) => {
      const visible = entries
        .filter((entry) => entry.isIntersecting && routeById[entry.target.id])
        .sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];

      if (visible) {
        if (section in cityData) return; // Do not overwrite city URL on scroll
        const nextPath = pathFor(lang, routeById[visible.target.id]);
        if (window.location.pathname !== nextPath) {
          ignoreNextScroll = true;
          replaceState(nextPath, {});
        }
      }
    }, { threshold: [0.35, 0.6] });

    observed.forEach((el) => observer.observe(el));

    const countersEl = document.querySelector('.counters');
    const countersObserver = new IntersectionObserver((entries) => {
      if (entries.some((entry) => entry.isIntersecting)) {
        startCounters();
        countersObserver.disconnect();
      }
    }, { threshold: 0.35 });

    if (countersEl) countersObserver.observe(countersEl);

    // El carrusel 3D se mueve con una marquesina CSS (no por JS); no hay autoplay.

    return () => {
      observer.disconnect();
      countersObserver.disconnect();
      clearTimeout(advisorTimeout);
      if (advisorLoadHandler) window.removeEventListener('load', advisorLoadHandler);
      window.removeEventListener('resize', updateVisibleCount);
    };
  });
</script>

<svelte:head>
  <title>{title}</title>
  {#if BRAND.draft}<meta name="robots" content="noindex, nofollow" />{/if}
  <meta name="description" content={description} />
  <!-- Una sola meta para todos los rastreadores. NO añadir una <meta name="googlebot">:
       las directivas por rastreador tienen prioridad sobre esta, así que una que dijera
       solo "index, follow" dejaría fuera max-image-preview:large para Google. Y no aporta
       nada: index/follow ya es el comportamiento por defecto. -->
  {#if isBuilderPage(section) && !builderPages[section].indexable}
    <!-- Página paralela aparcada a propósito (ver src/lib/builderPages.js): sigue viva
         y enlazada, pero fuera del índice mientras el interruptor esté a false. -->
    <meta name="robots" content="noindex, follow" />
  {:else}
  <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1" />
  {/if}
  <meta http-equiv="content-language" content={contentLanguages[lang] || 'es-ES'} />
  <link rel="canonical" href={canonical} />
  {#if (animatedHero && !isCityPage) || section === 'contact' || section === 'services'}
    <!-- Preload del fondo del hero (LCP) en home/servicios. Las ciudades usan su <img>
         de portada con fetchpriority=high (auto-descubrible), no necesitan este preload. -->
    <link
      rel="preload"
      as="image"
      href="/img/bg2-mobile.webp"
      media="(max-width: 768px)"
      fetchpriority="high"
    />
    <link
      rel="preload"
      as="image"
      href="/img/bg2.webp"
      media="(min-width: 769px)"
      fetchpriority="high"
    />
  {/if}
  {#if emitHreflang}
    <!-- Solo se declara alternativa el idioma que TIENE esta sección. Sin el filtro,
         una página que solo existe en español (las paralelas de constructor) declaraba
         como versión inglesa la portada /en/: un hreflang que no se corresponde ni
         devuelve el enlace, y que Google descarta o interpreta mal. -->
    {#each LOCALES.filter((loc) => routes[loc.lang]?.[section] !== undefined) as loc}
      <link rel="alternate" hreflang={loc.lang} href={`https://standarte.es${pathFor(loc.lang, section)}`} />
    {/each}
    {#if routes.es?.[section] !== undefined}
      <link rel="alternate" hreflang="x-default" href={`https://standarte.es${pathFor('es', section)}`} />
    {/if}
  {/if}
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="Standarte" />
  <meta property="og:title" content={title} />
  <meta property="og:description" content={description} />
  <meta property="og:url" content={canonical} />
  <meta property="og:locale" content={(LOCALES.find(loc => loc.lang === lang)?.ogLocale) || 'es_ES'} />
  {#each LOCALES.filter((loc) => loc.lang !== lang) as loc}
    <meta property="og:locale:alternate" content={loc.ogLocale} />
  {/each}
  {@html structuredDataScript}
</svelte:head>

<svelte:window on:keydown={handleKeydown} on:scroll|passive={updateScrollState} />

<header class="site-header" class:static-header={section !== 'home' && section !== 'contact' && section !== 'services' && !animatedHero} class:hero-anim={animatedHero} class:light-hero={isBuilderPage(section)}>
  {#if isCityPage && !section.startsWith('montaje_') && !CITIES_WITHOUT_COVER.includes(section) && !HIDE_IMAGE_SECTIONS}
    <!-- Páginas de ciudad: la portada de la ciudad como fondo del header (responsive).
         Las ciudades sin portada (CITIES_WITHOUT_COVER) usan el fondo oscuro del header. -->
    <img
      class="hero-bg-city"
      src="/img/cover_{coverBase(section)}.avif"
      srcset="/img/cover_{coverBase(section)}-mobile.avif 480w, /img/cover_{coverBase(section)}-md.avif 640w, /img/cover_{coverBase(section)}.avif 800w"
      sizes="100vw"
      alt=""
      aria-hidden="true"
      fetchpriority="high"
    />
    {#if coverCredit}
      <!-- Atribución obligatoria de la portada (CC BY-SA): autor + licencia enlazados;
           title indica que la imagen se ha modificado (recortada/reescalada). -->
      <span class="cover-credit" title="Imagen recortada y reescalada">© <a href={coverCredit.authorUrl} target="_blank" rel="noopener nofollow">{coverCredit.author}</a> · <a href={coverCredit.licenseUrl} target="_blank" rel="license noopener nofollow">{coverCredit.licenseName}</a></span>
    {/if}
  {:else if animatedHero}
    <div class="hero-bg-layer hero-bg-a" aria-hidden="true"></div>
    <div class="hero-bg-layer hero-bg-b" aria-hidden="true"></div>
  {/if}
  <nav class="nav" class:scrolled={isScrolled} class:nav-on-light={isBuilderPage(section)}>
    <a class="brand" href={pathFor(lang, 'home')} aria-label={BRAND.leadGen ? 'StandQuote' : 'Standarte'}></a>
    <div class="nav-right">
      <div class="lang-menu lang-menu-mobile">
        <span role="button" tabindex="0" aria-haspopup="true" aria-label="Language selector"><LangFlagIntro {lang} size={20} /></span>
        <div>
          {#each languages as option}
            <a
              href={pathFor(option, section)}
              class:active={lang === option}
              on:click={() => {
                if (typeof localStorage !== 'undefined') {
                  localStorage.setItem('preferredLanguage', option);
                }
              }}
              style="display: flex; align-items: center; gap: 8px;"
            >
              <FlagIcon langCode={option} size={16} />
              <span>{languageLabels[option]}</span>
            </a>
          {/each}
        </div>
      </div>
      <button class="menu-toggle" type="button" aria-label="Menu" on:click={() => (menuOpen = !menuOpen)}>☰</button>
    </div>

    <div class:open={menuOpen} class="nav-links">
      <a href={pathFor(lang, 'home')} on:click={(e) => handleNavClick(e, 'home')}>{copy.nav.home}</a>
      <a href={pathFor(lang, 'services')} on:click={(e) => handleNavClick(e, 'services')}>{copy.nav.services}</a>
      {#if modularEnabled}
        <a href={pathFor(lang, 'stand-modular')} on:click={(e) => handleNavClick(e, 'stand-modular')}>Stand Modular</a>
      {/if}
      {#if !BRAND.leadGen}<a href={pathFor(lang, 'galeria')} data-sveltekit-reload>{copy.nav.custom}</a>{/if}
      {#if !BRAND.leadGen}
        <a href={pathFor(lang, 'precios')}>{preciosNavLabel[lang] || preciosNavLabel.es}</a>
        <a href={pathFor(lang, 'proyecto_auditado')}>{uspNavLabel(lang)}</a>
        <a href={pathFor(lang, 'noticias')}>{copy.nav.noticias}</a>
      {/if}
      <div class="lang-menu lang-menu-desktop">
        <span role="button" tabindex="0" aria-haspopup="true" aria-label="Language selector"><LangFlagIntro {lang} size={20} /></span>
        <div>
          {#each languages as option}
            <a
              href={pathFor(option, section)}
              class:active={lang === option}
              on:click={() => {
                if (typeof localStorage !== 'undefined') {
                  localStorage.setItem('preferredLanguage', option);
                }
              }}
              style="display: flex; align-items: center; gap: 8px;"
            >
              <FlagIcon langCode={option} size={16} />
              <span>{languageLabels[option]}</span>
            </a>
          {/each}
        </div>
      </div>
      {#if BRAND.leadGen}<a class="sq-login" href="/login">{sqLoginLabel(lang)}</a>{/if}
      {#if !BRAND.leadGen}<a href={pathFor(lang, 'contact')} class="nav-cta-btn" on:click={(e) => handleNavClick(e, 'contact')}>{ctaBudget(lang)}</a>{/if}
    </div>
  </nav>
  
  {#if ['home', 'contact', 'services', 'custom', 'luzpavilion', 'team'].includes(section)}
    <section id="home" class="hero">
      <div class="contents">
        <h1>{BRAND.leadGen && section === 'home' ? sqHeroTitle : copy.heroTitle}</h1>
        {#if section === 'home' && copy.heroSubtitle}<p class="hero-claim">{copy.heroSubtitle}</p>{/if}
      </div>
      <AiSourceButtons {lang} variant="hero" canReactivate {patVisible} on:reactivate={reopenAdvisor} />
    </section>
  {:else if seoContent}
    <div class="hero-subpage" class:transparent-hero={section === 'services'} class:on-hero-photo={animatedHero} class:builder-hero={isBuilderPage(section)}>
      {#if isBuilderPage(section)}
        <!-- Páginas paralelas de constructor (12/09/2026 → rediseño 13/09/2026): primera
             pantalla clara y cálida en vez del fondo negro. Título, intro y botón de
             presupuesto juntos a la izquierda; la ficha de datos, en tarjeta a la derecha.
             El botón lleva al formulario del pie (#contact). Sin enlace al buscador: ya
             está justo debajo del hero y el enlace era redundante (14/09/2026). -->
        <div class="hero-contents bh-grid">
          <div class="bh-text">
            <nav class="breadcrumbs bh-crumbs" aria-label="Breadcrumb">
              <ol>
                <li><a href={pathFor(lang, 'home')}>{lang === 'es' ? 'Inicio' : lang === 'pt' ? 'Início' : 'Home'}</a></li>
                <li><span class="divider">/</span></li>
                {#each builderParents as p}
                  <li><a href={p.url}>{p.name}</a></li>
                  <li><span class="divider">/</span></li>
                {/each}
                <li><span class="current" aria-current="page">{seoContent.breadcrumb}</span></li>
              </ol>
            </nav>
            <h1>{h1Text}</h1>
            <p class="hero-lead">{seoContent.introText}</p>
            {#if builderParentLink}
              <p class="bh-parent">{builderParentLink.lead} <a href={builderParentLink.url}>{builderParentLink.anchor}</a>.</p>
            {/if}
            <div class="bh-actions">
              <a class="bh-cta" href="#contact" on:click={(e) => { e.preventDefault(); document.getElementById('contact')?.scrollIntoView({ behavior: 'smooth', block: 'start' }); }}>{ctaBudget(lang)}</a>
            </div>
          </div>
          {#if facts && facts.rows.length}
            <div class="bh-card">
              <table class="bf-table">
                <caption>{facts.title}</caption>
                <tbody>
                  {#each facts.rows as r}
                    <tr><th scope="row">{r.k}</th><td>{#if r.href}<a href={r.href}>{r.v}</a>{:else}{r.v}{/if}</td></tr>
                  {/each}
                </tbody>
              </table>
            </div>
          {/if}
        </div>
      {:else}
      <div class="hero-contents">
        {#if !isCityPage && section !== 'proyecto_auditado'}
          <nav class="breadcrumbs" aria-label="Breadcrumb">
            <ol>
              <li><a href={pathFor(lang, 'home')}>{lang === 'es' ? 'Inicio' : 'Home'}</a></li>
              <li><span class="divider">/</span></li>
              <li><span class="current" aria-current="page">{seoContent.breadcrumb}</span></li>
            </ol>
          </nav>
        {/if}
        <h1>{h1Text}{#if isCityPage && !BRAND.leadGen}<span class="h1-claim">{heroClaimParts[0]}<span class="h1-plus">+</span>{heroClaimParts[1]}</span>{/if}</h1>
        {#if !isCityPage}<p class="hero-lead">{seoContent.introText}</p>{/if}
        {#if facts && facts.rows.length}
          <!-- Ficha de datos: la consulta rápida (qué, cuándo, dónde, de qué sector)
               que gana un calendario de ferias, resuelta con datos nuestros. -->
          <table class="bf-table">
            <caption>{facts.title}</caption>
            <tbody>
              {#each facts.rows as r}
                <tr><th scope="row">{r.k}</th><td>{#if r.href}<a href={r.href}>{r.v}</a>{:else}{r.v}{/if}</td></tr>
              {/each}
            </tbody>
          </table>
        {/if}
      </div>
      {#if animatedHero}<AiSourceButtons {lang} variant="hero" canReactivate {patVisible} cityTools={isCityPage} on:reactivate={reopenAdvisor} on:togglesearch={toggleCitySearch} />{/if}
      {#if section === 'proyecto_auditado'}<AiSourceButtons {lang} variant="hero" canReactivate {patVisible} on:reactivate={reopenAdvisor} />{/if}
      {/if}
    </div>
  {/if}
</header>

{#if langBandLinks.length}
  <!-- Carrusel de idiomas (SEO): H1 traducido, cada texto enlaza a su versión de idioma. -->
  <nav class="lang-h1-band" aria-label="This page in other languages">
    <div class="lang-h1-track">
      {#each langBandLinks as l, i}
        {#if i > 0}<span class="lang-h1-sep" aria-hidden="true">/</span>{/if}
        <a href={l.href} hreflang={l.lang} lang={l.lang}>{l.text}</a>
      {/each}
    </div>
  </nav>
{/if}

<main class:home-warm={['home', 'contact', 'services', 'custom', 'luzpavilion', 'team'].includes(section)}>
  <!-- Buscador de ferias: primer elemento de la portada, nada más pasar el hero. Es la
       vía directa para quien ya sabe a qué feria va; el resto de la página sigue siendo
       la vía de descubrimiento (ciudades, actividades, Pat). -->
  <!-- El formulario de leads del principio se retiró (2026-08-27): StandQuote usará
       el formulario del final de la página, adaptado (pendiente de especificación). -->
  {#if section === 'home'}
    {#if BRAND.leadGen}
      <!-- StandQuote (2026-08-28): el formulario vive bajo el hero dentro de un
           sistema de pestañas (Stand / Azafatas / Ferias). Por ahora las tres
           pestañas comparten el mismo formulario y solo cambia el título; la
           adaptación de campos por servicio queda pendiente de especificación. -->
      <div class="sq-tabs-wrap">
        <div class="sq-tabs" role="tablist" aria-label="Servicios">
          {#each SQ_TABS as t (t.key)}
            <button type="button" role="tab" class="sq-tab" class:active={sqTab === t.key} aria-selected={sqTab === t.key} on:click={() => (sqTab = t.key)}>
              {t.label[lang] || t.label.es}
            </button>
          {/each}
        </div>
        <ContactForm {lang} labels={copy} variant="light" bind:initialFair={initialFair} sqTitle={(SQ_TABS.find((t) => t.key === sqTab) || SQ_TABS[0]).title[lang] || (SQ_TABS.find((t) => t.key === sqTab) || SQ_TABS[0]).title.es} sqService={(SQ_TABS.find((t) => t.key === sqTab) || SQ_TABS[0]).label.es} />
      </div>
      <!-- Cómo funciona (fase 1 del marketplace): 3 pasos + distintivos de confianza.
           Maquetado con el patrón de la casa: section-header con subrayado y las
           tarjetas tool-card/tools-grid de la sección de herramientas. -->
      <section class="section sq-how" aria-label={sqHow(lang).title}>
        <div class="section-header">
          <h2>{sqHow(lang).title}</h2>
          <span></span>
        </div>
        <div class="tools-grid">
          {#each sqHow(lang).steps as [t, d], i}
            <article class="tool-card">
              <span class="sq-how-num" aria-hidden="true">{i + 1}</span>
              <h3>{t}</h3>
              <p>{d}</p>
            </article>
          {/each}
        </div>
        <ul class="sq-badges">
          {#each sqHow(lang).badges as b}
            <li>{b}</li>
          {/each}
        </ul>
      </section>
    {:else}
      <FairSearch {lang} />
    {/if}
  {:else if isCityPage && citySearchOpen}
    <div id="city-fair-search">
      <FairSearch {lang} />
    </div>
  {:else if isBuilderPage(section)}
    <!-- Páginas paralelas de constructor: el buscador va SIEMPRE visible, justo bajo
         la ficha de datos. Son páginas de consulta rápida —a qué feria voy, cuándo,
         dónde— y el buscador es la salida natural hacia la ficha de esa feria. En las
         de ciudad, en cambio, sigue plegado tras el botón del hero. -->
    <div id="builder-fair-search">
      <FairSearch {lang} />
    </div>
  {/if}
  <!-- Ancla estática de Pat: destino del enlace "#pat" del cuerpo SEO. Debe existir
       siempre en el HTML prerenderizado (el panel de Pat se carga diferido, así que su
       propio contenedor no sirve de destino fiable). El clic al enlace lo intercepta
       handleSeoBodyClick, que abre y despliega a Pat. -->
  <span id="pat" aria-hidden="true"></span>
  <!-- Panel de Pat (asesor de Expansión): flotante, se carga diferido en onMount.
       Se renderiza en home-family Y en páginas de ciudad (su layout no importa). -->
  {#if showWelcomeAdvisor && AdvisorComponent}
    <svelte:component this={AdvisorComponent} {lang} initialFamily={patInitialFamily} initialCity={patInitialCity} on:selectFair={handleSelectFair} on:openPrivacy={() => openLegalModal('privacy')} on:dismiss={() => showWelcomeAdvisor = false} />
  {/if}
  {#if ['home', 'contact', 'services', 'custom', 'luzpavilion', 'team'].includes(section)}
    <section id="local-stands" class="section local-stands">
      <h2 class="section-intro">{BRAND.leadGen ? sqCitiesIntro(lang) : copy.citiesIntro}</h2>
      <!-- El gemelo visible de la malla ("[ Ver todas las ciudades ]", componente
           MeshCoverageLinks) se retiró de la home el 2026-08-07: cientos de enlaces
           colgando de la portada diluían su autoridad. La malla como señal para
           motores se mantiene por la vía del JSON-LD (meshSeo.js), sin coste de
           enlazado visible. El componente sigue en el historial de git si se quiere
           recuperar en una página interna. -->
      <div class="city-grid">
        {#each cityKeys as cityKey, i}
          {@const cityFairs = fairsForCity(cityKey)}
          <article id={cityKey} class:cities-hidden={!citiesExpanded && i >= CITIES_VISIBLE && cityKey !== section}>
            <a href={pathFor(lang, cityKey)} class="city-cover-link" aria-label={cityTitle(cityKey)}>
              {#if !HIDE_IMAGE_SECTIONS}
              <div class="city-cover-container">
                <img
                  src="/img/cover_{coverBase(cityKey)}.avif"
                  srcset="/img/cover_{coverBase(cityKey)}-mobile.avif 480w, /img/cover_{coverBase(cityKey)}-md.avif 640w, /img/cover_{coverBase(cityKey)}.avif 800w"
                  sizes="(max-width: 768px) 90vw, 380px"
                  width="640"
                  height="360"
                  alt={cityTitle(cityKey)}
                  class="city-cover-image"
                  loading="lazy"
                />
              </div>
              {/if}
              <h3>{cityTitle(cityKey)}</h3>
              <p>{cityContent(cityKey).intro}</p>
              {#if cityFairs.length}
                <p class="city-builds-at">
                  {buildsAtLabel[lang] || buildsAtLabel.es}
                  <em>{cityFairs.slice(0, CITY_CARD_FAIRS_MAX).map((f) => f.name).join(', ')}{#if cityFairs.length > CITY_CARD_FAIRS_MAX}{' '}{(buildsAtMore[lang] || buildsAtMore.es)(cityFairs.length - CITY_CARD_FAIRS_MAX)}{/if}</em>
                </p>
              {:else}
                <p>{cityContent(cityKey).detail}</p>
              {/if}
              <span class="city-link-circle" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <line x1="12" y1="5" x2="12" y2="19"></line>
                  <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
              </span>
            </a>
          </article>
        {/each}
      </div>

      {#if !citiesExpanded && cityKeys.length > CITIES_VISIBLE}
        <div class="gallery-more-wrap">
          <button type="button" class="gallery-more-btn" on:click={() => (citiesExpanded = true)}>
            {citiesMoreLabels[lang] || citiesMoreLabels.es}
          </button>
        </div>
      {/if}

      <section class="lisbon-fairs-strip" aria-label={fairListTitles[lang] || fairListTitles.es} itemscope itemtype="https://schema.org/ItemList" bind:this={fairsViewportEl} on:mousemove={fairOnMove} on:mouseleave={fairOnLeave} on:touchstart|passive={fairTouchStart} on:touchmove|passive={fairTouchMove} on:touchend|passive={fairTouchEnd} on:touchcancel|passive={fairTouchEnd}>
        <meta itemprop="name" content={fairListTitles[lang] || fairListTitles.es} />
        <meta itemprop="itemListOrder" content="https://schema.org/ItemListOrderAscending" />
        <div class="lisbon-fairs-track" bind:this={fairsTrackEl}>
          {#each [0, 1] as group}
            <div class="lisbon-fairs-group" aria-hidden={group === 1}>
              {#each fairItems as fair, index}
                {#if group === 0}
                  <a href={fairUrl(fair.slug, lang)} class="lisbon-fair-item" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem" style="text-decoration:none; color:inherit;">
                    <meta itemprop="position" content={index + 1} />
                    <span class={`fair-flag-icon flag-${fair.country}`} aria-hidden="true"></span>
                    <span class="lisbon-fair-copy">
                      <strong itemprop="name">{fair.name}{fairCitySuffix(fair)}</strong>
                      <small itemprop="description">{fairSeoText(fair.name)}</small>
                    </span>
                  </a>
                {:else}
                  <a href={fairUrl(fair.slug, lang)} class="lisbon-fair-item" tabindex="-1" aria-hidden="true" style="text-decoration:none; color:inherit;">
                    <span class={`fair-flag-icon flag-${fair.country}`} aria-hidden="true"></span>
                    <span class="lisbon-fair-copy">
                      <strong>{fair.name}{fairCitySuffix(fair)}</strong>
                      <small>{fairSeoText(fair.name)}</small>
                    </span>
                  </a>
                {/if}
              {/each}
            </div>
          {/each}
        </div>
      </section>
    </section>

    <!-- La sección de Servicios no forma parte de StandQuote (2026-08-28). -->
    {#if !BRAND.leadGen}
    <section id="services" class="section services">
      {#if !BRAND.leadGen}
        {#if !HIDE_IMAGE_SECTIONS}
        <a class="guarantee-stamp" href="https://standarte.es/proyecto-auditado" aria-label="Sistema de Proyecto Auditado">
          <img src="/img/100x100-guaranted.png" alt="" loading="lazy" width="400" height="400" />
        </a>
        {/if}
      {/if}
      <div class="section-header">
        <h2>{copy.servicesTitle}</h2>
        <span></span>
      </div>
      <div class="service-grid">
        {#each copy.services as item, index}
          <article>
            <div class="service-icon">
              {#if index === 0}
                <!-- Diseño e Ingeniería -->
                <svg class="service-symbol" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="4" r="2"></circle>
                  <path d="M12 6L7 21M12 6l5 15M9.5 14h5"></path>
                  <path d="M12 17a3.5 3.5 0 0 1 0-7" stroke-dasharray="2.5 2.5"></path>
                </svg>
              {:else if index === 1}
                <!-- Construcción -->
                <svg class="service-symbol" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M2 22h20M5 22V7h14v15M12 22V7M5 12h14M5 17h14M5 7l7 5 7-5M5 12l7 5 7-5"></path>
                </svg>
              {:else if index === 2}
                <!-- Montaje y validaciones -->
                <svg class="service-symbol" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
                  <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2M9 14l2 2 4-4"></path>
                </svg>
              {/if}
            </div>
            <h3>{item[0]}</h3>
            <p>{item[1]}</p>
          </article>
        {/each}
      </div>
    </section>
    {/if}

    <!-- La Galería no forma parte de StandQuote (2026-08-27): sección y menú solo en Standarte.
         Tampoco se muestra en las páginas principales sin imágenes de galería (NO_GALLERY_SECTIONS). -->
    {#if !BRAND.leadGen && !NO_GALLERY_SECTIONS.has(section) && !HIDE_IMAGE_SECTIONS}
    <section id="custom" class="section portfolio">
      <div class="section-header">
        <h2>{copy.customTitle}</h2>
        <span></span>
      </div>
      <div id="portfolio" class="portfolio-grid">
        {#each filteredPortfolios as project, i}
          <div class={`mix ${project.categories.join(' ')}`} class:gallery-hidden={!galleryExpanded && i >= GALLERY_VISIBLE}>
            <div class="portfolio-item">
              <a class="shot-item" href="/galeria/{project.slugs.es}" on:click|preventDefault={() => openLightbox(project)} aria-label={getProjectTitle(project)}>
                <img
                  src={`/${project.thumb.replace(/\.avif$/, '-md.avif')}`}
                  srcset={`/${project.thumb.replace(/\.avif$/, '-sb.avif')} 300w, /${project.thumb.replace(/\.avif$/, '-md.avif')} 800w`}
                  sizes="(max-width: 768px) 92vw, 31vw"
                  width="800" height="450"
                  alt={getProjectTitle(project)} loading="lazy" decoding="async"
                />
                <span class="overlay lightbox" aria-hidden="true">
                  <span class="item-icon eye-icon"></span>
                </span>
              </a>
            </div>
          </div>

          <!-- Vídeos 3D: fila a todo el ancho situada bajo la primera fila de fotos
               (4 columnas en escritorio). Miniaturas 16:9 que abren la ventana flotante. -->
          {#if i === 3}
            <div class="portfolio-videos">
              {#each galleryVideos as v, vi}
                <div class="video-cell">
                  <a class="video-thumb" href={`/videos/${v.slug}`} on:click|preventDefault={() => openVideoLightbox(v.src)} aria-label={v.title}>
                    <img src={v.thumb} alt={`Vídeo 3D de stand Standarte ${vi + 1}`} width="320" height="180" loading="lazy" decoding="async" />
                    <span class="video-thumb-overlay"><span class="play-badge"></span></span>
                  </a>
                </div>
              {/each}
            </div>
          {/if}
        {/each}
      </div>

      {#if GALLERY_MORE_BTN && !galleryExpanded && filteredPortfolios.length > GALLERY_VISIBLE}
        <div class="gallery-more-wrap">
          <button type="button" class="gallery-more-btn" on:click={() => (galleryExpanded = true)}>
            {galleryMoreLabels[lang] || galleryMoreLabels.es}
          </button>
        </div>
      {/if}

      {#if videoLightboxSrc}
        <!-- svelte-ignore a11y_click_events_have_key_events -->
        <div class="lightbox-backdrop" role="dialog" aria-modal="true" aria-label="Vídeo de proyecto 3D" tabindex="-1" on:click={(e) => { if (e.target === e.currentTarget) closeVideoLightbox(); }}>
          {#if galleryVideos.length > 1}
            <button class="lightbox-nav prev" type="button" aria-label={lang === 'es' ? 'Vídeo anterior' : 'Previous video'} on:click={() => navVideo(-1)}>‹</button>
            <button class="lightbox-nav next" type="button" aria-label={lang === 'es' ? 'Vídeo siguiente' : 'Next video'} on:click={() => navVideo(1)}>›</button>
          {/if}
          <div class="lightbox-window lightbox-window-video" role="document">
            <button class="lightbox-close" type="button" aria-label="Cerrar" on:click={closeVideoLightbox}>×</button>
            <div class="lightbox-body">
              <!-- svelte-ignore a11y_media_has_caption -->
              <!-- poster + controls + preload: sin ellos, cuando el navegador bloquea la
                   reproducción automática (ahorro de datos, batería, ajustes de privacidad)
                   o mientras descarga los ~2 MB del vídeo, el visitante se quedaba ante un
                   rectángulo negro y SIN forma de darle a reproducir. Con el póster ve el
                   fotograma desde el primer instante y, si el autoplay no arranca, los
                   controles le dejan hacerlo a mano. -->
              <video
                src={videoLightboxSrc}
                poster={videoLightboxPoster}
                class="lightbox-video"
                preload="auto"
                controls
                autoplay
                loop
                muted
                playsinline
              ></video>
              <ProjectAdvisor {lang} project={lightboxVideoProject} source={videoLightboxSrc} dark />
            </div>
          </div>
        </div>
      {/if}
    </section>
    {/if}

    <!-- Nueva Sección: Prototipos 3D Premium -->
    <section id="prototipos-3d" class="section prototypes-carousel">
      <div class="section-header">
        <h2>{BRAND.leadGen ? sqProposalsTitle(lang) : (projects3DTitle[lang] || projects3DTitle.es)}</h2>
        <span></span>
        <p>{#if !BRAND.leadGen}<strong>{uspHome(lang).homeHeading}</strong><br />{uspHome(lang).homeText}{/if}</p>
      </div>

      <div class="carousel-container">
        <button class="carousel-nav prev" type="button" on:click={prevSlide} aria-label={lang === 'es' ? 'Anterior' : (lang === 'de' ? 'Zurück' : (lang === 'pt' ? 'Anterior' : (lang === 'fr' ? 'Précédent' : (lang === 'it' ? 'Precedente' : (lang === 'zh' ? '上一页' : (lang === 'hi' ? 'पिछला' : 'Previous'))))))}>‹</button>
        
        <!-- svelte-ignore a11y_no_static_element_interactions -->
        <div class="carousel-viewport" bind:this={carouselViewportEl} on:mousemove={carOnMove} on:mouseleave={carOnLeave} on:touchstart|passive={carTouchStart} on:touchmove|passive={carTouchMove} on:touchend|passive={carTouchEnd} on:touchcancel|passive={carTouchEnd} role="presentation">
          <div class="carousel-track" bind:this={carouselTrackEl}>
            {#each [...carouselItems, ...carouselItems] as project, dupIdx}
              <article class="carousel-card" style="width: calc(100% / var(--visible-count));" aria-hidden={dupIdx >= carouselItems.length || undefined}>
                <div class="carousel-card-inner">
                  <a href={projectUrl(project.id, lang)} class="carousel-img-link" tabindex="-1" aria-hidden="true">
                    <div class="carousel-img-wrap">
                      {#if project.location}<span class="carousel-loc-badge">{project.location}</span>{/if}
                      <span class="carousel-loading" aria-hidden="true">{lang === 'es' ? 'cargando…' : 'loading…'}</span>
                      <img src={project.image.replace('.avif', '-thumb.avif')} alt={dupIdx < carouselItems.length ? carouselAlt(project) : ''} width="480" height="360" loading="lazy" use:imgLoaded on:error={(e) => handleThumbError(e, project)} />
                    </div>
                  </a>
                  <a href={projectUrl(project.id, lang)} class="carousel-overlay" tabindex="-1" aria-hidden="true">
                    <span class="view-btn-gold">{copy.projects3D?.viewBtn || 'Ver Proyecto'}</span>
                  </a>
                  <div class="carousel-caption">
                    <a href={projectUrl(project.id, lang)} class="carousel-caption-link" title={getProjectTitle(project)}>
                      <!-- La copia duplicada para el bucle no repite el encabezado. -->
                      <svelte:element this={dupIdx < carouselItems.length ? 'h3' : 'p'} class="carousel-caption-title">{getProjectTitle(project)}</svelte:element>
                    </a>
                  </div>
                </div>
              </article>
            {/each}
          </div>
        </div>

        <button class="carousel-nav next" type="button" on:click={nextSlide} aria-label={lang === 'es' ? 'Siguiente' : (lang === 'de' ? 'Weiter' : (lang === 'pt' ? 'Seguinte' : (lang === 'fr' ? 'Suivant' : (lang === 'it' ? 'Successivo' : (lang === 'zh' ? '下一页' : (lang === 'hi' ? 'अगla' : 'Next'))))))}>›</button>
      </div>

      <!-- Enlaces a TODOS los proyectos para rastreo SEO (las fichas del carrusel se
           descargan por tramos; estos enlaces no cargan imágenes, coste nulo). -->
      <nav class="carousel-seo-links" aria-hidden="true">
        {#each shuffledProjects as project}
          <a href={projectUrl(project.id, lang)}>{getProjectTitle(project)}</a>
        {/each}
      </nav>
    </section>

    <!-- Herramientas propias de Standarte, en HTML crawlable para buscadores y motores
         de IA: el asesor Pat (servicio de asesoramiento) y el Proyecto Auditado
         (garantía 100%). El panel de Pat se carga por JS y un rastreador no lo ve, así
         que aquí queda nombrado y descrito, con entrada real para abrirlo. -->
    {#if !BRAND.leadGen}
    <section id="herramientas-standarte" class="section tools-section" aria-label={toolsCopy(lang).heading}>
      <div class="section-header">
        <h2>{toolsCopy(lang).heading}</h2>
      </div>
      <div class="tools-grid">
        <article class="tool-card" itemscope itemtype="https://schema.org/Service">
          <h3 itemprop="name">{toolsCopy(lang).patTitle}</h3>
          <p itemprop="description">{toolsCopy(lang).patText}</p>
          <button type="button" class="tool-cta" on:click={openPatAndScroll}>{toolsCopy(lang).patCta} →</button>
        </article>
        {#if !BRAND.leadGen}
          <!-- El Proyecto Auditado (garantía 100%) es un concepto exclusivo de Standarte;
               la marca de captación de leads no lo ofrece. -->
          <article class="tool-card" itemscope itemtype="https://schema.org/Service">
            <h3 itemprop="name">{toolsCopy(lang).guaranteeTitle}</h3>
            <p itemprop="description">{toolsCopy(lang).guaranteeText}</p>
            <a class="tool-cta" href={pathFor(lang, 'proyecto_auditado')}>{toolsCopy(lang).guaranteeCta} →</a>
          </article>
        {/if}
        <article class="tool-card" itemscope itemtype="https://schema.org/Service">
          <h3 itemprop="name">{toolsCopy(lang).estimateTitle}</h3>
          <p itemprop="description">{toolsCopy(lang).estimateText}</p>
          <a class="tool-cta" href={pathFor(lang, 'precios')}>{toolsCopy(lang).estimateCta} →</a>
        </article>
      </div>
    </section>
    {/if}

    <!-- LuzPavilion, la unidad de verano (25/12/2026): texto y enlaces, sin imágenes. -->
    {#if !BRAND.leadGen}<section class="section"><LuzPavilion bloque={luzPortada(lang)} /></section>{/if}

    <!-- Los contadores no forman parte de StandQuote (2026-08-27). -->
    {#if !BRAND.leadGen}
    <section class="counters section">
      <div class="counter-grid">
        {#each counterItems as item, index}
          <article class="facts-item">
            <div class="icon">
              <i class={`counter-symbol ${item.icon}`} aria-hidden="true"></i>
            </div>
            <div class="fact-count">
              <h3><span class="counter">{displayedCounters[index]}</span></h3>
              <h4>{copy.counters?.[item.key]}</h4>
            </div>
          </article>
        {/each}
      </div>
    </section>
    {/if}

    <!-- El Pabellón de luz (carpas de verano) no forma parte de StandQuote (2026-08-27). -->
    {#if !BRAND.leadGen && !HIDE_IMAGE_SECTIONS}<MicroStand labels={copy.micro} />{/if}

    <!-- La sección de Equipo no forma parte de StandQuote (2026-08-27). -->
    {#if !BRAND.leadGen && !HIDE_IMAGE_SECTIONS}
    <section id="team" class="section team">
      <div class="section-header">
        <h2>{copy.teamTitle}</h2>
        <span></span>
        <p>{copy.teamSubtitle}</p>
      </div>
      <div class="team-grid">
        <article class="team-member">
          <div class="member-photo-container team-fade-container">
            <img
              src="/img/team/victoria_idiaquez.avif"
              srcset="/img/team/victoria_idiaquez-mobile.avif 400w, /img/team/victoria_idiaquez.avif 1920w"
              sizes="(max-width: 768px) 170px, 200px"
              alt="Equipo de Victoria"
              class="member-photo fade-img img-1"
              loading="lazy"
              decoding="async"
            />
            <img
              src="/img/team/team2.avif"
              srcset="/img/team/team2-mobile.avif 400w, /img/team/team2.avif 1200w"
              sizes="(max-width: 768px) 170px, 200px"
              alt="Equipo de Victoria"
              class="member-photo fade-img img-2"
              loading="lazy"
              decoding="async"
            />
            <img
              src="/img/team/team5.avif"
              srcset="/img/team/team5-mobile.avif 400w, /img/team/team5.avif 1200w"
              sizes="(max-width: 768px) 170px, 200px"
              alt="Equipo de Victoria"
              class="member-photo fade-img img-3"
              loading="lazy"
              decoding="async"
            />
          </div>
          <h3>{teamMemberName[lang] || teamMemberName.es}</h3>
          <p class="role">{copy.teamRoles[0]}</p>
        </article>

        <article class="team-member">
          <div class="member-photo-container">
            <img
              src="/img/team/javier_garcia.avif"
              srcset="/img/team/javier_garcia-mobile.avif 400w, /img/team/javier_garcia.avif 1696w"
              sizes="(max-width: 768px) 170px, 200px"
              alt="Javier G. Márquez"
              class="member-photo"
              style="transform: scale(1.35) translateY(8px); transform-origin: center 18%;"
              loading="lazy"
              decoding="async"
            />
          </div>
          <h3>Javier G. Márquez</h3>
          <p class="role">{copy.teamRoles[1]}</p>
        </article>

        <article class="team-member">
          <div class="member-photo-container">
            <img
              src="/img/team/pablo_alminar.avif"
              srcset="/img/team/pablo_alminar-mobile.avif 400w, /img/team/pablo_alminar.avif 1696w"
              sizes="(max-width: 768px) 170px, 200px"
              alt="Pablo Alminar"
              class="member-photo"
              style="object-position: center top; transform: scale(2.3) translateY(20px);"
              loading="lazy"
              decoding="async"
            />
          </div>
          <h3>Pablo Alminar</h3>
          <p class="role">{copy.teamRoles[2]}</p>
        </article>

        <article class="team-member">
          <div class="member-photo-container">
            <img
              src="/img/team/patricia_jimenez.avif"
              srcset="/img/team/patricia_jimenez-mobile.avif 400w, /img/team/patricia_jimenez.avif 1920w"
              sizes="(max-width: 768px) 170px, 200px"
              alt="Patricia Jiménez"
              class="member-photo"
              loading="lazy"
              decoding="async"
            />
          </div>
          <h3>Patricia Jiménez</h3>
          <p class="role">{copy.teamRoles[3]}</p>
        </article>
      </div>
    </section>
    {/if}
  {:else if seoContent}
    <div class="dedicated-seo-page">
      <div class="seo-container">
        <div class="seo-layout">
          <!-- Artículo principal de redacción profesional -->
          <!-- svelte-ignore a11y-click-events-have-key-events a11y-no-static-element-interactions -->
          <article class="seo-article" on:click={handleSeoBodyClick}>
            <!-- Sello del Sistema de Proyecto Auditado: en TODAS las páginas de ciudad
                 (igual que en las de feria) y en la propia página de la garantía. -->
            {#if (isCityPage || section === 'proyecto_auditado') && !BRAND.leadGen}
              {#if !HIDE_IMAGE_SECTIONS}
              <a class="guarantee-stamp" href={pathFor(lang, 'proyecto_auditado')} aria-label="Sistema de Proyecto Auditado">
                <img src="/img/100x100-guaranted.png" alt="" loading="lazy" width="400" height="400" />
              </a>
              {/if}
            {/if}
            {#if isCityPage || section === 'proyecto_auditado'}
              <nav class="breadcrumbs feria-breadcrumbs" aria-label="Breadcrumb">
                <ol itemscope itemtype="https://schema.org/BreadcrumbList">
                  <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                    <a itemprop="item" href={pathFor(lang, 'home')}><span itemprop="name">{lang === 'es' ? 'Inicio' : 'Home'}</span></a>
                    <meta itemprop="position" content="1" />
                  </li>
                  <li class="bc-sep" aria-hidden="true"><span class="divider">/</span></li>
                  <li itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                    {#if cityFlagCountry}<span class="fair-flag flag-{cityFlagCountry} bc-flag" aria-hidden="true"></span>{/if}
                    <span class="current" itemprop="name" aria-current="page">{seoContent.breadcrumb}</span>
                    <meta itemprop="position" content="2" />
                  </li>
                </ol>
              </nav>
            {/if}
            {#if faderSplit > 0}
              {@html bodyHtml.slice(0, faderSplit)}
              <RenderFader {lang} />
              {@html bodyHtml.slice(faderSplit)}
            {:else}
              {@html bodyHtml}
            {/if}
          </article>
          
          <!-- Sidebar con casos de éxito reales -->
          <aside class="seo-sidebar">
            <div class="sidebar-sticky">
              <!-- Espacio excepcional: homenaje cultural (imagen + pie discreto) sobre la tarjeta del mapa de Pat. -->
              {#if CITY_TRIBUTE[section] && !HIDE_IMAGE_SECTIONS}
                <figure class="city-tribute">
                  <img src="/img/{CITY_TRIBUTE[section].img}.avif" alt={CITY_TRIBUTE[section].lines[0].t} width={CITY_TRIBUTE[section].w} height={CITY_TRIBUTE[section].h} loading="lazy" decoding="async" />
                  <figcaption>
                    {#each CITY_TRIBUTE[section].lines as ln}
                      <span lang={ln.lang}>{ln.t}</span>
                    {/each}
                  </figcaption>
                </figure>
              {/if}
              <!-- B1: prueba de cobertura verificable (recuento real de ferias) + Pat. -->
              {#if (section in cityData) && regionFairs.length && cityDisplayName && !BRAND.leadGen}
                <section class="coverage-proof sidebar-module">
                  {#if !HIDE_IMAGE_SECTIONS}
                  <button type="button" class="coverage-map-thumb" on:click={openPatAndScroll} aria-label={coveragePatCta[lang] || coveragePatCta.es}>
                    <img src="/img/pat-map-preview.avif" alt={coverageMapAlt[lang] || coverageMapAlt.es} width="1287" height="824" loading="lazy" decoding="async" />
                  </button>
                  {/if}
                  <p>{(coverageProof[lang] || coverageProof.es)(regionFairs.length, cityDisplayName)}</p>
                  <button type="button" class="coverage-pat" on:click={openPatAndScroll}>{coveragePatCta[lang] || coveragePatCta.es} →</button>
                </section>
              {/if}

              <!-- Próximas ferias con fecha verificada: frescura que un clúster de
                   páginas-plantilla no puede clonar (capa 2 del plan SEO). -->
              {#if (section in cityData) && upcomingRegionFairs.length}
                <section class="city-fairs sidebar-module city-upcoming" aria-label={upcomingFairsLabel[lang] || upcomingFairsLabel.es}>
                  <h2>{cityDisplayName ? cityH2(lang, cityDisplayName, 'upcoming') : (upcomingFairsLabel[lang] || upcomingFairsLabel.es)}</h2>
                  <ul class="city-upcoming-list">
                    {#each upcomingRegionFairs as fair}
                      <li><a href={fairHrefSite(fair.slug)}>{fair.name}</a><span class="cu-date">{fair.date}</span></li>
                    {/each}
                  </ul>
                </section>
              {/if}

              <!-- El clúster pilar→ferias del sidebar ("Ferias relacionadas con lo que se
                   expone aquí") se retiró el 2026-08-27 en ambas marcas: decenas de
                   enlaces colgando de cada página-pilar diluían su autoridad. La señal
                   para motores se mantiene por la vía del JSON-LD (malla/meshSeo), sin
                   coste de enlazado visible; el módulo sigue en el historial de git. -->

              <div class="city-nav-module">
                <details class="fairs-collapse">
                  <summary class="fairs-collapse-summary">
                    <span class="fairs-stack" aria-hidden="true"><span></span><span></span><span></span></span>
                    <span class="fairs-collapse-open">{CITY_NAV_LABELS[lang] || CITY_NAV_LABELS.es} ({cityNavShownKeys.length})</span>
                    <span class="fairs-collapse-close">{CITY_NAV_LABELS[lang] || CITY_NAV_LABELS.es}</span>
                    <span class="fairs-collapse-chevron" aria-hidden="true"></span>
                  </summary>
                  <ul class="city-fairs-list">
                    {#each cityNavShownKeys as ck}
                      <li>
                        <a href={pathFor(lang, ck)}>
                          {#if navFlagCountry(ck)}<span class="city-nav-flag flag-{navFlagCountry(ck)}" aria-hidden="true"></span>{/if}
                          {cityNavLabel(ck, lang)}
                        </a>
                      </li>
                    {/each}
                    {#if isCityPage}<li class="city-nav-all"><a href={pathFor(lang, 'home')}>{ALL_CITIES_LABELS[lang] || ALL_CITIES_LABELS.es} →</a></li>{/if}
                  </ul>
                </details>
                {#if !BRAND.leadGen}<a class="precios-pill" href={pathFor(lang, 'precios')}>{preciosNav[lang] || preciosNav.es}</a>{/if}
              </div>

              <!-- El navegador de actividades del sidebar ("Actividades asociadas a esta
                   ciudad") se retiró el 2026-08-27 en ambas marcas, igual que la nube de
                   ferias: sus chips diluían la autoridad del pilar. Los hubs /actividad
                   siguen enlazados desde el botón "Actividades" del hero, las etiquetas
                   de las fichas de feria y los cuerpos SEO; el módulo queda en git. -->
            </div>
          </aside>
        </div>

        <!-- FAQs Section (B2B FAQ grids) — siempre en número par -->
        {#if faqsEven.length > 0}
          <section class="seo-faqs">
            <h2>{isCityPage && cityDisplayName ? cityH2(lang, cityDisplayName, 'faqs') : (isBuilderPage(section) ? builderFaqH2(section, lang) : copy.faqsTitle)}</h2>
            <div class="faq-grid">
              {#each faqsEven as faq}
                <article class="faq-item">
                  <h3>{faq.q}</h3>
                  <p>{faq.a}</p>
                </article>
              {/each}
            </div>
          </section>
          {#if !BRAND.leadGen && section in cityData}<LuzPavilion bloque={luzCiudad(section, lang)} />{/if}
          <!-- Separador entre las FAQs y el formulario de contacto. -->
          <hr class="seo-form-divider" />
        {/if}
      </div>
    </div>
  {/if}

  <!-- En la portada de StandQuote el formulario vive arriba (posición del buscador):
       no se duplica al pie. En el resto de páginas y en Standarte, aquí como siempre. -->
  {#if !(BRAND.leadGen && section === 'home')}
    <ContactForm {lang} labels={copy} variant="light" bind:initialFair={initialFair} />
  {/if}

  <!-- Lightbox de proyecto: fuera de las ramas de sección (home / ciudad) para que esté
       disponible en AMBAS. Lo disparan tanto el grid de la galería (home) como las
       tarjetas de "Casos de Éxito" del aside de las páginas de ciudad. -->
  {#if lightboxProject}
    <div class="lightbox-backdrop" role="dialog" aria-modal="true" aria-label={getProjectTitle(lightboxProject)} aria-describedby="project-lightbox-description" tabindex="-1">
      {#if filteredPortfolios.length > 1}
        <button class="lightbox-nav prev" type="button" aria-label={lang === 'es' ? 'Proyecto anterior' : 'Previous project'} on:click={() => navLightbox(-1)}>‹</button>
        <button class="lightbox-nav next" type="button" aria-label={lang === 'es' ? 'Proyecto siguiente' : 'Next project'} on:click={() => navLightbox(1)}>›</button>
      {/if}
      <div class="lightbox-window" role="document">
        <button class="lightbox-close" type="button" aria-label="Cerrar" on:click={closeLightbox}>×</button>
        <div class="lightbox-body">
          <div class="lightbox-media">
            <img src={`/${lightboxProject.full}`} alt={getProjectTitle(lightboxProject)} />
            <div class="lightbox-caption">
              <strong>{getProjectTitle(lightboxProject)}</strong>
              <p id="project-lightbox-description">{projectDescription(lightboxProject)}</p>
            </div>
          </div>
          <ProjectAdvisor {lang} project={lightboxProject} source={lightboxProject?.full} dark />
        </div>
      </div>
    </div>
  {/if}
</main>

<SiteFooter {lang} {copy} langHref={(option) => pathFor(option, section)} />

<style>
  /* Ficha de datos de las páginas paralelas: tabla sobria, sin imágenes y legible de
     un vistazo también en móvil (la clave de estas páginas es ir ligeras). */
  /* ---- Hero claro de las páginas de constructor ---- */
  .static-header.light-hero { background: #f7f6f1 !important; }
  .nav.nav-on-light:not(.scrolled) .brand { background-image: url('/img/logo_stand-arte_negro.svg'); }
  .nav.nav-on-light:not(.scrolled) .nav-links > a:not(.nav-cta-btn),
  .nav.nav-on-light:not(.scrolled) .nav-links button,
  .nav.nav-on-light:not(.scrolled) .lang-menu > span { color: #1b1b1a; text-shadow: none; }
  .nav.nav-on-light:not(.scrolled) .nav-links > a:not(.nav-cta-btn):hover,
  .nav.nav-on-light:not(.scrolled) .nav-links > a:not(.nav-cta-btn):focus { color: #b89400; }
  .nav.nav-on-light:not(.scrolled) .menu-toggle { color: #1b1b1a; }
  .hero-subpage.builder-hero {
    align-items: stretch;
    text-align: left;
    padding: 132px 15px 56px;
    min-height: 0;
    background: linear-gradient(180deg, #fbfaf6 0%, #f3f1ea 100%);
    border-bottom: 1px solid rgba(0, 0, 0, 0.06);
  }
  .hero-subpage.builder-hero::after {
    /* filo dorado bajo la primera pantalla: el acento de marca, sin ruido */
    content: ''; position: absolute; left: 0; right: 0; bottom: -1px; height: 4px;
    background: linear-gradient(90deg, var(--gold) 0%, #ffd84d 55%, rgba(255, 200, 0, 0) 100%);
  }
  .bh-grid {
    width: min(var(--container, 1140px), 100%);
    display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(300px, 0.9fr);
    gap: 40px 56px; align-items: center;
  }
  .bh-text { min-width: 0; }
  .hero-subpage.builder-hero h1 { color: #1b1b1a; font-size: 40px; font-weight: 500; line-height: 1.18; margin: 0 0 16px; }
  .hero-subpage.builder-hero .hero-lead { color: #3d3f42; font-size: 17px; line-height: 1.65; margin: 0; max-width: 60ch; }
  .bh-crumbs { margin-bottom: 14px; }
  .bh-crumbs ol { justify-content: flex-start; }
  .bh-crumbs a { color: #6b6d70; }
  .bh-crumbs a:hover { color: #1b1b1a; }
  .bh-crumbs .divider { color: #b5b7ba; }
  .bh-crumbs .current { color: #9a7a00; }
  .bh-parent { margin: -6px 0 18px; font-size: 15px; color: #5b5d60; }
  .bh-parent a { color: #9a7a00; font-weight: 600; text-decoration: underline; text-underline-offset: 3px; }
  .bh-parent a:hover { color: #1b1b1a; }
  .bh-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 12px 20px; margin-top: 26px; }
  .bh-cta {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 13px 26px; border-radius: 30px;
    background: var(--gold); color: #111; font-weight: 700; font-size: 16px; text-decoration: none;
    box-shadow: 0 6px 18px rgba(255, 200, 0, 0.28);
    transition: transform .25s cubic-bezier(0.16, 1, 0.3, 1), background .25s, box-shadow .25s;
  }
  .bh-cta:hover, .bh-cta:focus { background: #111; color: #fff; transform: translateY(-2px); box-shadow: 0 8px 22px rgba(0, 0, 0, 0.18); }
  .bh-card {
    background: #fff; border-radius: 14px; padding: 22px 24px 14px;
    box-shadow: 0 10px 30px rgba(41, 47, 53, 0.08), 0 1px 0 rgba(0, 0, 0, 0.04);
    border: 1px solid rgba(0, 0, 0, 0.05);
  }
  .bh-card .bf-table { margin: 0; max-width: none; color: #1b1b1a; }
  .bh-card .bf-table caption { color: #1b1b1a; }
  .bh-card .bf-table th { color: #5f6266; opacity: 1; width: 44%; }
  .bh-card .bf-table td a { color: #1b1b1a; text-decoration: underline; text-decoration-color: var(--gold); text-underline-offset: 3px; }
  @media (max-width: 900px) {
    .bh-grid { grid-template-columns: 1fr; gap: 28px; }
    .hero-subpage.builder-hero { padding: 108px 15px 40px; }
    .hero-subpage.builder-hero h1 { font-size: 30px; }
    .bh-card { padding: 16px 16px 8px; }
    .bh-card .bf-table { font-size: 14px; }
  }
  @media (max-width: 480px) {
    .bh-actions { flex-direction: column; align-items: flex-start; }
    .bh-cta { width: 100%; justify-content: center; }
  }

  .bf-table { width: 100%; max-width: 640px; border-collapse: collapse; margin: 18px 0 10px; font-size: 15px; }
  .bf-table caption { text-align: left; font-weight: 700; padding-bottom: 8px; letter-spacing: .02em; }
  .bf-table th, .bf-table td { text-align: left; padding: 7px 10px; border-bottom: 1px solid rgba(0,0,0,.12); vertical-align: top; }
  .bf-table th { font-weight: 400; opacity: .75; width: 42%; }
  .bf-table td { font-weight: 700; }

  /* Header oscuro de las subpáginas con .static-header (custom/luzpavilion/team): su
     hero lleva título blanco, así que conservan el fondo #16191c. La propiedad ya no
     vive en el global .static-header (app.css); se relocaliza aquí, donde se necesita. */
  .static-header {
    background: #16191c !important;
  }

  /* Sello de garantía en /proyecto-auditado y en la sección "Servicios" de la
     home: mismo tamaño y posición que en la ficha pública de proyecto
     (src/routes/proyectos/[id]/+page.svelte), arriba a la derecha. */
  .seo-article,
  .services {
    position: relative;
  }
  .guarantee-stamp {
    display: block;
    position: absolute;
    top: -55px;
    right: 6px;
    width: 150px;
    height: 150px;
    z-index: 5;
    filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.25));
    transition: transform 0.2s ease;
  }
  .guarantee-stamp:hover {
    transform: scale(1.05);
  }
  .guarantee-stamp img {
    display: block;
    width: 100%;
    height: 100%;
  }
  @media (max-width: 768px) {
    .guarantee-stamp {
      width: 100px;
      height: 100px;
      top: -34px;
      right: 4px;
    }
  }

  /* Variante del sello para la sección "Servicios": más grande, más centrada y
     más arriba (pisa a propósito el carrusel de ferias de encima). */
  #services .guarantee-stamp {
    top: -95px;
    left: 83.33%; /* centro de la 3ª de 3 columnas iguales de .service-grid */
    right: auto;
    transform: translateX(-50%);
    width: 190px;
    height: 190px;
  }
  #services .guarantee-stamp:hover {
    transform: translateX(-50%) scale(1.05);
  }
  @media (max-width: 768px) {
    #services .guarantee-stamp {
      top: -60px;
      left: 50%;
      width: 130px;
      height: 130px;
    }
  }

  /* Galería y ciudades: ocultar elementos extra sin sacarlos del DOM (SEO + descarga diferida) */
  .gallery-hidden,
  .cities-hidden {
    display: none !important;
  }
  .gallery-more-wrap {
    display: flex;
    justify-content: center;
    /* margin auto para centrar el contenedor (si no, el estilo scoped pisa el
       margin:auto global de .section > * y queda pegado a la izquierda). */
    margin: 34px auto 10px;
    width: 100%;
  }
  /* Botón secundario, discreto: sin amarillo, para no competir con el CTA del menú. */
  .gallery-more-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 180px;
    padding: 11px 32px;
    background: transparent;
    color: #555;
    border: 1px solid #cfcfcf;
    border-radius: 30px;
    font-family: Inconsolata, monospace;
    font-weight: 600;
    font-size: 14px;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    cursor: pointer;
    transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
  }
  .gallery-more-btn:hover {
    background: #efefef;
    border-color: #999;
    color: #222;
  }

  /* Descargador circular del carrusel 3D (entre tramos de 12 fichas) */
  .carousel-loader-slot {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .carousel-loader-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    background: none;
    border: none;
    cursor: pointer;
    color: #666;
    transition: color 0.2s ease;
  }
  .carousel-loader-circle {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 66px;
    height: 66px;
    border-radius: 50%;
    border: 2px solid #cfcfcf;
    background: #fff;
    transition: border-color 0.2s ease, background-color 0.2s ease, transform 0.2s ease;
  }
  .carousel-loader-btn:hover {
    color: #222;
  }
  .carousel-loader-btn:hover .carousel-loader-circle {
    border-color: #999;
    background: #f5f5f5;
    transform: scale(1.06);
  }
  .carousel-loader-text {
    font-family: Inconsolata, monospace;
    font-weight: 700;
    font-size: 15px;
    letter-spacing: 0.05em;
  }
  /* Enlaces de proyectos para rastreo (no visibles; presentes en el DOM para SEO) */
  .carousel-seo-links {
    display: none;
  }

  .nav-badge-new {
    background-color: #ffc800;
    color: #111 !important; /* Force high-contrast dark text */
    font-size: 16px; /* Increased size */
    font-weight: 700;
    padding: 1px 4px;
    border-radius: 3px;
    margin-left: -2ch; /* Pulls it back horizontally to start exactly above the "on" of LuzPavilion */
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-flex;
    align-items: center;
    line-height: 1;
    transform: translateY(-11px); /* Elevated to sit perfectly as a power exponent */
    transition: background-color 0.2s ease;
  }

  /* Keep indicator visually consistent on link hover */
  :global(.nav-links > a:hover) .nav-badge-new {
    background-color: #e6b400;
  }

  /* LUZPAVILION PREMIUM TEAM GRID STYLE */
  .team-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 30px;
    max-width: var(--container);
    margin: 40px auto 0;
    justify-items: center;
  }

  .team-member {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
  }

  .member-photo-container {
    position: relative;
    width: 200px;
    height: 200px;
    aspect-ratio: 1 / 1;
    border-radius: 50%;
    overflow: hidden;
    box-shadow: 0 12px 32px rgba(22, 25, 28, 0.15);
    transition: transform 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94), box-shadow 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    margin-bottom: 20px;
    background-color: #f7f6f1;
  }

  .member-photo-container:hover {
    transform: scale(1.04);
    box-shadow: 0 16px 40px rgba(22, 25, 28, 0.22);
  }

  .member-photo {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  .team-fade-container {
    position: relative;
  }

  .team-fade-container .fade-img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  .team-fade-container .img-1 {
    animation: fade3 9s infinite;
  }

  .team-fade-container .img-2 {
    animation: fade3 9s infinite;
    animation-delay: -3s;
  }

  .team-fade-container .img-3 {
    animation: fade3 9s infinite;
    animation-delay: -6s;
  }

  @keyframes fade3 {
    0%, 28% {
      opacity: 1;
    }
    33%, 95% {
      opacity: 0;
    }
    100% {
      opacity: 1;
    }
  }

  .team-member h3 {
    font-family: 'Roboto', sans-serif;
    font-size: 19px;
    font-weight: 400;
    color: #333;
    margin: 0 0 6px;
  }

  .team-member .role {
    font-family: 'Inconsolata', monospace;
    font-size: 16px;
    font-weight: 400;
    text-transform: uppercase;
    color: #000;
    letter-spacing: 0.1em;
    margin: 0;
  }

  @media (max-width: 992px) {
    .team-grid {
      grid-template-columns: repeat(2, 1fr);
      gap: 30px;
    }
  }

  @media (max-width: 640px) {
    .team-grid {
      grid-template-columns: 1fr;
      gap: 40px;
    }

    .member-photo-container {
      width: 170px;
      height: 170px;
    }
  }

  :global(.transparent-hero) {
    background: transparent !important;
    border-bottom: none !important;
  }

  /* Navegador de actividades (aside): chips de color hacia los hubs por sector. */
  .activity-module { margin-top: 1.8rem; }
  .activity-chips {
    list-style: none; padding: 0; margin: 0 0 0.9rem;
    display: flex; flex-wrap: wrap; gap: 0.35rem;
  }
  /* Etiquetas estilo "badge": píldora suave y compacta (fondo tenue + punto + texto del
     color de la actividad, oscurecido para legibilidad). Forma simple, sin borde. */
  .activity-chips li a {
    display: inline-flex; align-items: center; gap: 0.35rem;
    padding: 0.2rem 0.62rem; font-size: 0.9rem; font-weight: 500;
    color: color-mix(in srgb, var(--chip) 62%, #12211a); text-decoration: none;
    border: 1px solid var(--chip); border-radius: 999px;
    background: color-mix(in srgb, var(--chip) 12%, #fff);
    transition: background 0.2s ease;
  }
  .activity-chips li a:hover {
    background: color-mix(in srgb, var(--chip) 20%, #fff);
  }
  .activity-chips .chip-dot {
    width: 7px; height: 7px; border-radius: 50%;
    background: var(--chip); flex: 0 0 auto;
  }
  /* Destaque del Sistema de Proyecto Auditado en la home. */
  .audited-teaser { text-align: center; }
  .audited-teaser-inner {
    max-width: 760px; margin: 0 auto; padding: 2.4rem 1.6rem;
    border: 1px solid rgba(224, 180, 0, 0.5);
    border-radius: 12px;
    background: rgba(224, 180, 0, 0.05);
  }
  .audited-teaser-inner h2 { margin: 0 0 0.8rem; }
  .audited-teaser-inner p { margin: 0 auto 1.4rem; max-width: 620px; line-height: 1.6; }
  .audited-cta {
    display: inline-block; padding: 0.85rem 1.8rem;
    background: #1b1b1a; color: #fff; border-radius: 6px;
    font-weight: 700; text-decoration: none;
  }
  .audited-cta:hover { background: #000; }
  /* Sección "Herramientas propias" (asesor Pat + garantía Proyecto Auditado). */
  .tools-grid {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 1.4rem; max-width: 1120px; margin: 0 auto; padding: 0 1rem;
  }
  .tool-card {
    border: none;
    border-radius: 12px; padding: 1.8rem 1.6rem;
    background: transparent;
    display: flex; flex-direction: column;
  }
  .tool-card h3 { margin: 0 0 0.7rem; font-size: 1.3rem; }
  .tool-card p { margin: 0 0 1.3rem; line-height: 1.6; flex: 1; }
  .tool-cta {
    align-self: flex-start; display: inline-block;
    padding: 0.7rem 1.5rem; background: #1b1b1a; color: #fff;
    border: none; border-radius: 6px; font-weight: 700;
    font-family: inherit; font-size: 1rem; cursor: pointer; text-decoration: none;
  }
  .tool-cta:hover { background: #000; }
  /* Los CTA de las tres columnas de "Herramientas propias" son enlaces simples. */
  .tools-grid .tool-cta {
    padding: 0; background: none; border: none; border-radius: 0;
    color: royalblue; font-weight: 700; text-decoration: none;
  }
  .tools-grid .tool-cta:hover { background: none; text-decoration: underline; }
  @media (max-width: 700px) { .tools-grid { grid-template-columns: 1fr; } }
  /* Bloque de posicionamiento de cobertura (España + Portugal). */
  .coverage-claim { max-width: 820px; margin: 0 auto 1.6rem; text-align: center; padding: 0 1rem; }
  .coverage-claim h2 { margin: 0 0 0.6rem; }
  .coverage-claim p { margin: 0; line-height: 1.65; color: var(--text-color); }
  .activity-pitch { margin-top: 2rem; }
  .activity-pitch .tool-cta { margin-top: 1.1rem; }
  /* Segunda línea del H1 (páginas de ciudad): el claim de marca, mismo módulo que en
     las fichas de feria. Bloque propio, algo más pequeño para conservar la jerarquía. */
  .h1-claim {
    display: block;
    margin-top: 0.5em;
    font-size: 0.78em;
    font-weight: 600;
    letter-spacing: 0.01em;
  }
  .h1-plus {
    color: #ff3b30;
    font-weight: 700;
    padding: 0 0.08em;
  }
  /* Carrusel de idiomas (SEO): banda a ancho completo entre el header y el main de las
     páginas de ciudad. Poca altura, texto normal, sin banderas; los H1 traducidos se
     separan con "/" y desfilan en un carrusel CSS (ida y vuelta, pausa al hover).
     Los enlaces están completos en el HTML prerenderizado: Google los ve siempre. */
  .lang-h1-band {
    width: 100%;
    background: #f7f6f1;
    border-bottom: 1px solid #eee;
    overflow: hidden;
    padding: 7px 0;
    white-space: nowrap;
  }
  .lang-h1-track {
    display: inline-block;
    white-space: nowrap;
    padding: 0 1rem;
    animation: lang-h1-scroll 90s linear infinite alternate;
  }
  .lang-h1-band:hover .lang-h1-track,
  .lang-h1-band:focus-within .lang-h1-track { animation-play-state: paused; }
  .lang-h1-track a {
    color: #555;
    text-decoration: none;
  }
  .lang-h1-track a:hover { color: #111; text-decoration: underline; }
  .lang-h1-sep { color: #b8860b; margin: 0 0.65em; }
  @keyframes lang-h1-scroll {
    from { transform: translateX(0); }
    to { transform: translateX(min(0px, calc(100vw - 100%))); }
  }
  @media (prefers-reduced-motion: reduce) {
    .lang-h1-band { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .lang-h1-track { animation: none; }
  }
</style>
