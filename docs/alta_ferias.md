# Alta de ferias — procedimiento SEO «Absolutista»

Guía para dar de alta una feria nueva con **tratamiento completo**: ficha en 11 idiomas, fechas, etiquetas, enlace desde la página matriz de su ciudad y señales de frescura. La sigue tanto una persona como la Routine automática que amplía la red de ferias en Madrid, Lisboa y el norte de Portugal.

Regla de oro: **pocas ferias por vez y cada una de verdad**. Máximo 1 o 2 por plaza en cada tanda, para que la indexación crezca de forma gradual y cada URL nueva llegue con contenido propio, no de plantilla.

## 0. Antes de empezar

1. Comprueba que la feria **no existe** ya: busca por nombre (y sinónimos, siglas, nombre en portugués/inglés) y por slug en `src/lib/fairsData.js`.
2. Verifica los datos en la **web oficial** del organizador o del recinto (IFEMA, FIL/AIP Lisboa, Exponor, Altice Forum Braga, Exposalão Batalha…). Desde las sesiones en la nube esas webs suelen estar **bloqueadas por el proxy de red** (la descarga directa devuelve EGRESS_BLOCKED): usa la **búsqueda web** con consultas concretas («MATELEC 2026 IFEMA fechas», «inProjecta 2027 Exponor datas»), que devuelve los datos oficiales en los resultados, y anota como `source` la URL oficial que aparezca en ellos. Nunca inventes fechas: si la próxima edición no está publicada, se usa la última confirmada y se anota «por confirmar» en el comentario. Guarda la URL de la fuente.
3. Prioriza ferias **profesionales con expositores que contratan stands** (industria, tecnología, construcción, alimentación, salud, turismo, moda, energía). Descarta eventos sin zona expositiva.

## 1. Ficheros que se tocan (y nada más)

| Fichero | Qué se añade |
|---|---|
| `src/lib/fairsData.js` | Entrada `{ name, country, slug, city, sector }` |
| `src/lib/fairDates.js` | `'slug': { start, end, cadence, source }` |
| `src/lib/fairTags.js` | `"slug": ["actividad", …]` en `fairActivities` |
| `src/lib/server/fairSeoData.js` | Texto único en 11 idiomas en `fairSeoData` y FAQ es/pt/en en `fairFaqExtra` |
| `src/lib/server/richSeoData.js` | Enlace a la feria en el párrafo «Ferias y sectores» de su ciudad, en los 11 idiomas |
| `src/lib/seoFreshness.js` | Fecha de hoy en `fairFreshness['slug']` y en `seoFreshness.<ciudad>` |

El sitemap, el hreflang, el buscador de ferias de la portada y los hubs de actividad se generan solos a partir de estos ficheros. No hay que tocar rutas ni componentes.

### 1.1 `fairsData.js`

```js
{
  "name": "SICAB",                    // nombre oficial corto, tal como lo escribe el organizador
  "country": "es",                    // es | pt | fr | ma | …
  "slug": "stands-sicab-sevilla",     // ver política de slugs
  "city": "Sevilla",                  // exactamente como el resto de fichas de esa ciudad
  "sector": "Agroalimentario y Naturaleza"
}
```

- **Slug**: siempre en plural, `stands-<nombre>-<ciudad>` (minúsculas, sin acentos, guiones). El plural evita coincidir literalmente con la marca registrada de la feria (política anti-denuncia). El guardián `check_fair_slugs` solo admite `stand-`/`stands-`.
- **city**: usa el mismo literal que las fichas existentes de esa plaza: `Madrid`, `Lisboa`, `Oporto`, `Batalha`, `Braga`… (una ciudad nueva necesitaría su página matriz; no la crea este procedimiento).
- **sector**: uno de los sectores ya usados (los más comunes: `Agroalimentario y Naturaleza`, `Industria y Logística`, `Multisectorial y Profesional`, `Enología y Vinos`, `Aeronáutica y Transporte`, `Turismo y Hostelería`, `Tecnología e Innovación`, `Comercio y Packaging`, `Salud y Medicina`, `Arte y Ocio`, `Construcción e Infraestructuras`, `Belleza y Estética`). No inventes sectores nuevos.
- Colócala junto a las demás fichas de su ciudad.

### 1.2 `fairDates.js`

```js
'stands-sicab-sevilla': { start: '2026-11-17', end: '2026-11-22', cadence: 'annual', source: 'https://fibes.es/evento/sicab-2026/' },
```

`cadence` es `annual` o `biennial`. Una edición ya celebrada no rompe el build (el guardián solo avisa) y el sitio no la muestra, pero deja el comentario «por confirmar» encima.

### 1.3 `fairTags.js`

```js
"stands-sicab-sevilla": ["ganaderia"],
```

Solo etiquetas definidas en `fairTags` (por ejemplo `alimentacion, ganaderia, agricultura-maquinaria, maquinaria-industrial, metal-subcontratacion, logistica, energia, dental, farmacia, veterinaria, congreso-medico, digital-software, audiovisual, packaging, seguridad, moda-textil, regalo-decoracion, construccion, turismo, gastronomia-hosteleria, automocion, nautica, aeronautica, transporte, movilidad, vino, cultura-arte, belleza-peluqueria, multisectorial, congreso-profesional`; la lista completa está en el fichero). Una o dos por feria, las que de verdad describen a sus expositores.

### 1.4 `fairSeoData.js` — el texto que hace única a la ficha

Entrada en `fairSeoData` con las **11 lenguas**: `es, pt, en, de, fr, it, nl, zh, hi, ko, ja`. Cada una son **dos párrafos `<p>`**:

1. **Qué es la feria**: organizador, recinto, trayectoria, sectores, perfil de expositor y visitante. Datos estables y verificables; nada de fechas, ediciones numeradas ni cifras que caduquen.
2. **Qué stand pide esa feria**: el ángulo constructivo concreto de ese sector (producto a la altura de la mano, luz fiel al color, carga pesada en suelo, zona de reunión cerrada, demostración en vivo, almacén, reutilización edición tras edición…) y cómo lo resolvemos desde nuestro taller.

Entrada en `fairFaqExtra` con **es, pt, en**: dos pares `[pregunta, respuesta]` propios de esa feria (una sobre el tipo de stand que pide, otra sobre plazos, logística del recinto o reutilización). Las preguntas deben variar de una feria a otra.

### 1.5 `richSeoData.js` — el camino desde la página matriz

La página de la ciudad (`richSeoData.<ciudad>`) tiene, en cada idioma, un párrafo bajo el H2 «Ferias y sectores en …» donde **cada feria cubierta enlaza a su ficha**. Añade la nueva en los 11 idiomas con la forma:

```html
<a href="/ferias/stands-sicab-sevilla">SICAB</a>
```

Prefijo por idioma: `/ferias/` (es), `/en/ferias/`, `/pt/ferias/`, `/de/ferias/`, `/fr/ferias/`, `/it/ferias/`, `/nl/ferias/`, `/zh/ferias/`, `/hi/ferias/`, `/ko/ferias/`, `/ja/ferias/`. Cuando encaje, acompaña el nombre con una aposición breve y el enlace a su actividad (`/actividad/<etiqueta>`), como hacen las frases ya existentes. Respeta la puntuación de cada lengua: en zh la enumeración usa `、` y el punto es `。`; en ja el punto es `。`; en hi el punto es `।`.

Estructura del fichero: `richSeoData.<ciudad>.es.body`, `.en.body`, `.pt.body`… (todas las lenguas al mismo nivel dentro de la ciudad). Las claves de ciudad son `madrid`, `lisboa`, `oporto`, `batalha`… Localiza el párrafo con `grep -n 'Ferias y sectores en Lisboa' src/lib/server/richSeoData.js` y sus equivalentes en cada idioma.

### 1.6 `seoFreshness.js` — señales de frescura (obligatorio)

Sin esto los buscadores no ven motivo para volver a rastrear la página matriz ni encuentran la URL nueva a tiempo.

- `fairFreshness['stands-sicab-sevilla'] = 'AAAA-MM-DD'` (fecha de hoy).
- `seoFreshness.<ciudad> = 'AAAA-MM-DD'` (fecha de hoy) con un comentario corto: `// alta de SICAB`.
- Si la feria también se ha enlazado desde una página de constructor (`constructor_stand_<ciudad>`), actualiza también esa clave.

## 2. Cómo escribir los textos

El objetivo es que los textos **parezcan escritos por una persona del oficio**, no generados. Un lector que compare dos fichas no debe reconocer una plantilla.

- Empieza por el dato, no por la fórmula. Prohibido abrir con «X es una feria líder…», «un evento imprescindible…», «en el corazón de…».
- Cada feria tiene un rasgo propio (el tipo de visitante, un pabellón concreto, una norma del recinto, un producto que se prueba in situ): apóyate en él. Si no lo has encontrado en la fuente, sigue buscando antes de escribir.
- Frases de longitud variada, alguna corta. Una idea por frase. Sin adjetivos huecos («único», «inigualable», «excepcional»), sin listas de tres adjetivos, sin exclamaciones.
- Cero cifras que caduquen (fechas, número de edición, expositores exactos de un año). Trayectoria en términos estables («más de treinta ediciones», «cada año»).
- Traduce **pensando en cada lengua**, no palabra por palabra: en de/fr/it/nl/pt reescribe con la sintaxis natural del idioma; en zh/ja/ko/hi usa los nombres de recinto y ciudad como los escribe la prensa local del idioma. Mantén el nombre oficial de la feria sin traducir.
- Las FAQ responden como respondería un jefe de producción por teléfono: concreto, con plazos y materiales, sin venderse de más.
- Lee la ficha de una feria vecina ya publicada para **no repetir sus giros**. Si dos fichas de la misma ciudad comparten una frase, reescribe una.

## 3. Comprobación, publicación y despliegue

1. `npm install` (una vez) y `npm run build`. El postbuild ejecuta los guardianes; deben salir **todos en ✔** (`check-fair-search`, `check-fair-slugs`, `check-fair-tags`, `check-h2`, `check-htaccess`, `check-fair-dates` sin errores…). Un ✘ se corrige antes de seguir.
2. Revisa en `dist/ferias/<slug>.html` y `dist/en/ferias/<slug>.html` que la ficha se ha generado con el texto propio, y en `dist/<ciudad>.html` que el enlace nuevo aparece.
3. Commit en `main` con mensaje `seo(<ciudad>): alta de <Feria> …` explicando fuente y fechas. Antes de empujar, `git fetch origin main && git rebase origin/main` (el bot de noticias commitea a diario a las 08:00 UTC). `git push origin HEAD:main`.
4. Despliegue: workflow **`deploy.yml`** («Despliegue Manual a OVH») en `main` con el input `fast` = `true`. Espera a que termine en verde (suele tardar entre 15 y 30 minutos, casi todo en el paso FTP). Si no se puede lanzar el workflow desde la sesión, díselo al usuario: el push por sí solo **no** publica.
5. Informe final en español: ferias dadas de alta con su URL (`https://standarte.es/ferias/<slug>`), fuente de las fechas, ciudad enlazada, y recordatorio de pedir la indexación en Search Console para las URL nuevas.

## 4. Candidatas pendientes (actualizar en cada tanda)

- Lisboa: Motorclássico (FIL, abril), Intercasa (FIL, octubre), Pet Festival (FIL, enero) y Exponoivos (MEO Arena, enero) son de público general; solo si faltan candidatas profesionales. El calendario de ferias de la FIL para 2027 está cubierto; la veta que queda son los congresos con exposición (CCL y FIL): cubiertos ESVS, ESGE Days y EAIE; pendiente de verificar el CDC 2027 del IEEE (CCL, 13-17 dic 2027; conferencia académica, exposición por confirmar). Expo RH (`approx`) y FILDecor/Homeing (2027 por confirmar): quitar `approx` o actualizar fecha cuando se publiquen.
- Madrid: Expofranquicia (ya en catálogo sin fecha: solo actualizar fecha). Organic Food Iberia (junio; 2027 sin fechas), Vendibérica y ChemPlast (sin edición confirmada), LIBER (alterna Madrid/Barcelona; 2027 sin fechas). Feriarte (IFEMA, 21-29 nov 2026, anticuarios; público comprador) queda como reserva de menor peso. C&R cubierta con `approx` → quitar cuando IFEMA publique los días de noviembre de 2027. IFEMA está casi agotada en ferias profesionales con stand.
- Oporto/norte: Expoprocessos (Exponor, bienal en años pares; la de 2028 sin fecha). Exponor no publica aún el segundo semestre de 2027 (solo «Architecture & Interiors Trends, nov 2027 (?)» en agregadores); 360 Tech Industry cubierta (15/11/2026) con la última edición → actualizar cuando Exponor publique la de 2027. AgroSemana (Póvoa de Varzim, septiembre; mixta, sin fechas 2027) y Techdays Aveiro (octubre; sin fechas) como reserva. Los salones de Exposalão de noviembre (3D Additive, i4.0, Subcontratação) van bajo Expometal, ya cubierta. Braga: AGRO cubierta; el Forum Braga no tiene más ferias profesionales en 2027. Batalha: posible cierre de Exposalão tras 2027 (Jornal de Leiria): no ampliar sin confirmar.
- Tanda 12/09/2026 publicada: MATELEC, SIMA, Expodentária, inProjecta, Maquishoes.
- Alta suelta 24/09/2026: Vintec (Fexdega, Vilagarcía de Arousa, 21-23 oct 2026), colgada de Santiago de Compostela como municipio satélite (`city: "Vilagarcía de Arousa"` + `CITY_TO_PILLAR`/`FAIR_CITY_PILLAR`/`CITY_PILLAR` → `santiago`, región `galicia`, coordenadas en `iberiaMeshData`). Precedente para ferias de municipios sin página propia.
- Alta suelta 29/09/2026: AVISAN (CNEMA, Santarém, 27-29 nov 2026, anual; aves y animales de compañía, etiqueta `mascotas`, sector «Arte y Ocio»), colgada de Santarém y enlazada a Iberpet (Madrid).
- Alta suelta 30/09/2026: Congreso AEdG de Greenkeepers (itinerante; edición 2026 en Baluarte, Pamplona, 9-12 nov, exposición comercial 11-12; etiquetas `congreso-profesional` + `agricultura-maquinaria`). Al cambiar de ciudad cada año, revisar sede y fechas en cada edición.
- Alta suelta 02/10/2026: IEEE NSS MIC RTSD (congreso itinerante del IEEE; edición 2026 en el Palacio de Congresos de Granada, 7-14 nov; etiquetas `fotonica` + `congreso-medico` + `congreso-profesional`). Revisar sede en cada edición.
- Alta suelta 13/10/2026: Rail Live (IFEMA Madrid, 24-26 nov 2027; bienal de facto, sin edición en 2026). Organiza Terrapinn con Adif, Renfe y Mafex; etiquetas `transporte` + `movilidad` + `congreso-profesional`. Ángulo constructivo: carga pesada (bogies, catenaria, agujas), salas de reunión cerradas, red cableada para demos y estructura guardada dos años entre ediciones.
- Alta suelta 13/10/2026: InteriHOTEL (IFEMA Madrid, 17-19 nov 2026, anual; pabellones 1 y 3). Feria del interiorismo hotelero del clúster AMBIT Living Spaces (heredero de CENFIM), trasladada desde Barcelona; etiquetas `regalo-decoracion` + `turismo`, sector «Turismo y Hostelería». Ángulo constructivo: el visitante es prescriptor y juzga acabados, muestras tocables a la altura de la mano, luz de buena reproducción cromática y producción de stands diseñados por estudios de interiorismo.
- Alta suelta 14/10/2026: Congreso SEdO de Alineadores y Nuevas Tecnologías (Palacio de Congresos de Granada, 20-21 nov 2026; congreso temático itinerante de la Sociedad Española de Ortodoncia, edición V). Etiquetas `dental` + `congreso-medico`, sector «Salud y Medicina». Ángulo constructivo: exposición que solo vive en las pausas, alineadores transparentes que piden fondo oscuro o retroiluminación, puesto de escáner intraoral (altura de encimera, dónde se sienta el visitante, luz) y módulos que viajan a la sede siguiente. Revisar sede en cada edición.
- Alta suelta 19/10/2026: Madrid Horse Week (IFEMA, 26-29 nov 2026; anual, sin edición en 2025). Competición en el pabellón 12 (Copas del Mundo FEI de salto, doma y enganche) y Salón del Caballo —la zona comercial— en el 14; etiquetas `ganaderia` + `moda-textil`, sector «Agroalimentario y Naturaleza». Slug sin repetir ciudad (`stands-madrid-horse-week`), como `stand-madrid-tech-show`. Ángulo constructivo: el stand es una tienda de cuatro días —mostrador para cobrar y empaquetar, cola dentro y no en el pasillo, trastienda para el stock de textil— y el público llega a oleadas con el programa de la pista.
- Revisión 22/10/2026 (consulta «OMD Lisboa»): el **Congresso da OMD** —el congreso anual de la Ordem dos Médicos Dentistas, 35.ª edición 19-21 nov 2026 en la FIL— ya estaba cubierto por la ficha de su feria comercial, `stands-expodentaria-lisboa`, pero la sigla `OMD` no aparecía en NINGÚN sitio del sitio web: el texto escribía siempre «Ordem dos Médicos Dentistas» desarrollado, que es correcto pero no es como lo busca el sector. Añadida la sigla y el nombre «Congresso da OMD» en los 11 idiomas de la ficha y de la página de Lisboa. **Lección para altas futuras: incluir siempre la sigla además del nombre desarrollado**, porque la sigla es lo que se teclea. De paso se detectó que `stand-cioc-lisboa` (CIOC, optometría de UPOOP) llevaba en `fairDates` las fechas y la fuente del congreso de odontología, es decir publicaba las fechas de otro evento: retiradas.
- **CIOC pasa a itinerante (23/10/2026)**, resuelto así por indicación del usuario. Precedente para cualquier congreso que cambie de sede: **el slug NO se toca** (`stand-cioc-lisboa` es una URL indexada), la ciudad pasa a `"Itinerante"` —como los otros 14 congresos itinerantes del catálogo (SEME, SECPRE, SEO de Oftalmología, Infarma, SECOIR, RNO…), y entonces el `<title>` y el H1 salen sin ciudad entre paréntesis—, y el texto nombra la itinerancia y las sedes por las que pasa en lugar de fijar una. Las sedes van además a `fairAliases` (`Évora`, `Leiria`), porque al no tener ciudad propia nadie la encontraría buscándola por su sede; «cioc lisboa» sigue funcionando por el slug. Fechas de la XXIX: 12-14 de marzo de 2027 en el Hotel Vila Galé de Évora, de la propia UPOOP. Ángulo constructivo propio, que no repite ninguna otra ficha: la sede es un hotel y no un pabellón, así que no hay muelle ni carretilla —el material sube por el montacargas de servicio y los módulos se dimensionan para ese ascensor—, la altura la marca el techo del salón, no se puede colgar nada y el montaje cae la tarde anterior.
- Alta suelta 22/10/2026: Babykid Spain + FIMI (Feria Valencia, 20-22 ene 2027, anual; 7.ª edición del formato conjunto y más de cien de FIMI). Coorganizan Feria Valencia y ASEPRI; ocupa dos niveles del pabellón 7 y solo abre al comercio. Cuatro ofertas —puericultura (el bloque mayor), moda infantil y juvenil, calzado y juguete— ante detallistas, cadenas y centrales de compra, buena parte extranjeros (Italia, Portugal y arco mediterráneo, Latinoamérica y Oriente Medio), muchos invitados vía ICEX e IVACE. Etiquetas `moda-textil` + `regalo-decoracion`, sector «Comercio y Packaging». Ángulo constructivo: el stand es un despacho de ventas donde se escribe el pedido de la temporada siguiente, así que la medida la fija el número de reuniones simultáneas; en moda, metros lineales de barra de verdad y mesa para extender la prenda en plano; en puericultura, suelo libre para desplegar y plegar el carro y pavimento que aguante tres días de ruedas. FAQ sobre el montacargas del nivel superior del pabellón 7 y sobre encargar en octubre-noviembre porque la producción cae en Navidad.
- Alta suelta 11/12/2026: Padel World Summit (Fira de Barcelona, 4-6 may 2027, anual; 2026 en el pabellón 6 de Gran Via, pabellón de 2027 por confirmar). Coorganizan Fira de Barcelona y el International Padel Cluster; feria B2B de toda la cadena del pádel (material, construcción de pistas, césped y pavimentos, iluminación y cubiertas, software de clubes) con Global Padel Conference, foro de inversión con compradores invitados e Innovation Arena. Slug `stands-padel-world-summit-barcelona`, etiquetas `construccion` + `digital-software` (no hay etiqueta de deporte), sector «Arte y Ocio», alias `PWS`. Ángulo constructivo propio: los fabricantes montan pistas completas dentro del pabellón —para ellos la pista es el escaparate y el stand se resuelve alrededor, coordinando el montaje con el instalador—; zona de reunión resguardada del ruido del juego; palas que se descuelgan, césped que se pisa. Enlazada en la página de Barcelona tras la frase de Piscina &amp; Wellness, en los 11 idiomas. Fuente: notas de prensa de Fira de Barcelona (28/05/2026).
- Tanda 15/09/2026 publicada: InterSICOP (Madrid, 16-18 feb 2027), FILDecor (Lisboa, última edición 25-28 jun 2026, 2027 por confirmar), Portugal Print (Oporto, 25-27 feb 2027). Referencia tras esta tanda: Madrid 37, Lisboa 29, Oporto 24, Batalha 5; 480 ferias.
- Tanda 01/10/2026 (rama `routine/alta-ferias-2026-10-01`, PR #1, pendiente de merge a 15/10): C&R Climatización y Refrigeración (Madrid, nov 2027, días por confirmar → `approx`), World Olive Oil Exhibition (Madrid, 10-11 mar 2027), Segurex (Lisboa, 20-22 oct 2026, ahora anual), Homeing (Lisboa, Pavilhão Carlos Lopes; última edición 24-26 sep 2026, 2027 por confirmar), Expoalimenta (Oporto, 4-6 nov 2026, bienal con Expocarne). Referencia tras esta tanda: Madrid 39, Lisboa 31, Oporto 25, Batalha 5; 488 ferias.
- Tanda 15/10/2026 (rama `routine/alta-ferias-2026-10-15`, encadenada sobre la del 01/10 para no chocar en el párrafo de Madrid): PMG Promogift (Madrid, 12-14 ene 2027, anual, con C!Print), SIMO Educación (Madrid, 11-13 nov 2026, anual), World of Coffee (Lisboa, FIL, 17-19 jun 2027; itinerante), Expo RH (Lisboa/Estoril, marzo 2027 → `approx`), Maquitex (Oporto, 15-17 abr 2027, bienal con Maquishoes), AGRO (Braga, Forum Braga, 8-11 abr 2027, anual). Referencia tras las dos tandas: Madrid 43, Lisboa 33, Oporto 27, Batalha 5; 498 ferias (incluye las altas sueltas de Rail Live e InteriHOTEL).
- Tanda 01/11/2026 (rama `routine/alta-ferias-2026-11-01`, encadenada sobre las del 01/10 y 15/10, que siguen sin fusionar): C!Print Madrid (IFEMA, 12-14 ene 2027, anual, misma semana que PMG Promogift), TECMA (IFEMA, 6-8 jun 2028, bienal, con SRR y Foro de las Ciudades) y ESVS Annual Meeting (Centro de Congressos de Lisboa, 28 sep-1 oct 2027; congreso itinerante con `city: "Lisboa"` como ESICM/ESRA; si cambia de sede, pasar a «Itinerante» como el CIOC). Oporto/norte en 0 por falta de candidata sólida. Se añaden alias en `fairMatch.js`. Referencia tras las tres tandas: Madrid 46, Lisboa 33, Oporto 27, Batalha 5; 504 ferias.
- Tanda 15/11/2026 (rama `routine/alta-ferias-2026-11-15`, encadenada sobre las del 01/10, 15/10 y 01/11, todas sin fusionar): Anuga Select Ibérica (IFEMA, 16-18 feb 2027, primera edición, Koelnmesse + IFEMA; absorbe Meat Attraction e InterSICOP), Estampa (IFEMA, 14-17 oct 2027, anual), ESGE Days (CCL Lisboa, 29 abr-1 may 2027; congreso itinerante, `city: "Lisboa"`), EAIE Conference and Exhibition (FIL Lisboa, 7-10 sep 2027; itinerante) y 360 Tech Industry (Exponor; última edición 20-21 may 2026, 2027 por confirmar). Referencia tras las cuatro tandas: Madrid 48, Lisboa 35, Oporto 28, Batalha 5; 509 ferias.

## 5. Lo que este procedimiento NO hace

- No crea ciudades ni páginas de constructor nuevas (eso es el plan Oro, `docs/plan_oro.md`).
- No toca PHP, noticias ni el gestor de proyectos.
- No borra ni renombra ferias existentes: un slug publicado es una URL indexada.
