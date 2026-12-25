# Supermodelo de página de ciudad

Creado el 25/12/2026 a petición del usuario: lo mejor de la estructura de la página de stands de PAC Publicidad más lo mejor de nuestras páginas de ciudad. Plazas: **Madrid, Barcelona y Bilbao** (esta, el mismo día, para competir con la propia página de PAC), en español e inglés.

De PAC se toma **solo la estructura** (qué bloques hay y en qué orden). Ni una frase suya: hubo un conflicto de propiedad intelectual con esa empresa, cerrado el 25/12/2026.

## Qué aporta cada modelo

| Elemento | PAC | Nuestro modelo anterior | Supermodelo |
|---|---|---|---|
| Descripción para Google | Completa, con servicio y ciudad | Cortada con «…» | Completa, 155 caracteres como máximo |
| Qué incluye el servicio | Cinco bloques: título, texto corto y lista | Repartido y plegado | Cinco bloques visibles, justo tras la introducción |
| Permisos y trámites | Bloque propio, sin cifras | Un párrafo plegado | Bloque propio, con normas oficiales y cifras |
| Llamada a la acción a media página | Sí | No | Sí |
| Argumentos con título propio | Sí | Un párrafo plegado | Cuatro, visibles |
| Preguntas frecuentes | 8, conversacionales, sin marcado FAQPage | 8, con FAQPage | 13-14, con FAQPage |
| Ferias enlazadas con fechas | No | Sí | Sí |
| Datos del recinto | No | Sí | Sí |
| Precios | No | Calculadora | Calculadora y cifras «desde» en el texto |
| Idiomas | 1 | 11 | 11 (los bloques nuevos, en es y en) |

## Orden de la página

1. H1 e introducción (sin cambios) y descripción completa para Google.
2. Primer apartado: un solo proveedor (sin cambios).
3. **«Stands para ferias en X: qué incluye…»**, con cinco H3 de texto corto y lista:
   diseño y prototipo 3D · fabricación en taller propio y montaje · modulares y reutilizables · a medida y de doble planta · permisos y trámites con el recinto.
4. **Botón** al formulario, con una frase propia de la plaza.
5. Ferias y sectores, con sus enlaces (sin cambios).
6. **«Diseño de stands en X: …»**, con cuatro H3 de argumentos: un responsable, precio publicado, todo por escrito, conocemos tu feria.
7. Cómo trabajamos, tipos, documentación técnica, por qué elegirnos, próxima feria y próximas fechas (sin cambios).
8. Preguntas frecuentes: las que había **más** las nuevas (altura, plazos y costes del recinto, colgados, desmontaje, stands pequeños, audiovisual).

## Reglas

- **Solo sumar.** No se quita ningún término, H2, pregunta ni URL.
- «Constructor de stands en X» no se usa: es la expresión de la página paralela.
- Los H2 nuevos abren con un prefijo de `src/lib/h2Seo.js` (`check_h2_pattern` rompe el build si no).
- **Normas del recinto, solo de documentos oficiales leídos.** Citar feria y año cuando la norma es de una feria. Se leen con el workflow `leer_fuentes.yml`; el extracto de un buscador no vale.
- Nada de reseñas ni cifras inventadas. Los proyectos de `/proyectos/` son **propuestas 3D**: no se presentan como stands construidos.
- Cada plaza lleva redacción propia. Dos ciudades no comparten frases.

## Cómo aplicarlo a otra plaza

1. Leer las normas oficiales del recinto y de dos o tres de sus ferias.
2. Añadir la entrada en `src/lib/server/supermodelo.js` (`metaDescription`, `servicios`, `equipo`, `faqs`), por idioma. La plantilla la coloca sola; `richSeoData` no se toca.
3. Medir rachas de 8 palabras contra fichas, ciudades, paralelas y las demás entradas del supermodelo. Reescribir la prosa que coincida.
4. Poner la fecha del día en `src/lib/seoFreshness.js`.
5. `npm run build`, comparar el esquema con el anterior y revisar en móvil y escritorio.
6. Esperar 2-3 semanas y mirar Search Console antes de extenderlo.

No aplicarlo a Málaga mientras el usuario mantenga la decisión del 10/12/2026 de no tocar esa plaza.

## Fuentes de las normas publicadas (leídas el 25/12/2026)

- **IFEMA**: guías del expositor 2026 de SICUR (`sc26-v2`), Expodental (`ed26-v6`) y Fruit Attraction (`fa26-v7`). Las tres coinciden en alturas (4 / 6 / 7 m), retranqueos, cerramientos ciegos, segunda planta y derechos de montaje (8,85 €/m² + IVA el tipo C). Fechas límite del proyecto: SICUR 18/01 con montaje el 18/02; Expodental 11/02 con montaje el 04/03; Fruit Attraction 30/08 con montaje el 24/09.
- **Fira de Barcelona**: normativas de Gran Via y de Montjuïc (PDF de febrero de 2025), apartados 1.4, 3.3, 3.4 y 3.7.
- **BEC (Bilbao)**: normativa general de participación (PDF sin fecha), artículos 35, 36, 40, 41 y 44-51: 3 m en medianeras, 4 m a pasillo, 6 m retranqueando 1 m, proyecto un mes antes, servicios con 30 días (después, +30 %), horario 8-20 h y víspera hasta las 15 h. No publica un tope de altura para dos plantas: no inventarlo. La web del BEC responde 403 al runner, pero el PDF sí se lee.

Estas cifras caducan: revisarlas cuando se publiquen las guías de 2027.
