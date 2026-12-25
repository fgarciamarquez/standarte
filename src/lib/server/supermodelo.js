// SUPERMODELO de página de ciudad (25/12/2026). Qué es, por qué y cómo se aplica a otra
// plaza: docs/supermodelo.md.
//
// Cada entrada SUMA a richSeoData[<ciudad>][<idioma>], sin tocar su cuerpo:
//   metaDescription  descripción completa para Google (≤155 caracteres, sin cortar)
//   servicios        bloque «qué incluye el servicio» (H3 + texto + lista) y CTA; se pinta
//                    tras el primer apartado
//   equipo           bloque de argumentos en H3; se pinta tras «Ferias y sectores»
//   faqs             preguntas que se añaden a las que ya hay (visibles y en FAQPage)
//
// Los H2 van escritos enteros y deben abrir con uno de los prefijos de h2Seo.js (lo vigila
// check_h2_pattern). «Constructor de stands en X» no se usa: es la expresión de la paralela.
//
// FUENTES de las normas (leídas el 25/12/2026 en los documentos oficiales):
//   IFEMA  · guías del expositor 2026 de SICUR, Expodental y Fruit Attraction (dicen lo mismo
//            en alturas, retranqueos, cerramientos, segunda planta y derechos de montaje)
//   Fira   · normativa de Gran Via y de Montjuïc (PDF de febrero de 2025)
// Cada edición puede cambiarlas: revisar al renovar el texto.

export const supermodelo = {
  madrid: {
    es: {
      metaDescription: 'Diseño, construcción y montaje de stands en IFEMA Madrid con taller propio. Prototipo 3D en 72 h, trámites con el recinto y precio al instante por m².',
      servicios: `
        <h2>Stands para ferias en Madrid: qué incluye nuestro servicio, del plano al desmontaje</h2>
        <p>Preparar un stand para IFEMA son cinco trabajos distintos y los cinco los hacemos nosotros. Esto es lo que entra en cada uno.</p>
        <h3>Diseño del stand y prototipo 3D</h3>
        <p>Partimos de tu espacio real: metros, lados abiertos, pabellón y stands vecinos. En 72 h tienes un prototipo 3D y lo corregimos contigo antes de cortar un solo tablero.</p>
        <ul>
          <li>Planta pensada para tu objetivo: exponer producto, reunirte o hacer demostraciones.</li>
          <li>Imagen fotorrealista del stand con tu marca aplicada.</li>
          <li>Alturas y retranqueos comprobados con las normas de tu feria.</li>
          <li>Cada cambio que apruebas queda anotado en tu <a href="/proyecto-auditado">Proyecto Auditado</a>.</li>
        </ul>
        <h3>Fabricación en taller propio y montaje en IFEMA</h3>
        <p>La carpintería, el mobiliario y la gráfica se hacen en nuestro taller de San Fernando de Henares. Al pabellón llega un stand ya probado, que allí se ensambla y se remata.</p>
        <ul>
          <li>Premontaje en taller, para que los ajustes aparezcan antes del transporte.</li>
          <li>Montadores y carpinteros de la casa, sin subcontratas.</li>
          <li>Stand terminado y revisado 24&nbsp;h antes de la apertura.</li>
          <li>Desmontaje y retirada cuando cierra la feria.</li>
        </ul>
        <h3>Stands modulares y reutilizables</h3>
        <p>¿Expones varias veces al año en IFEMA? Una base modular reparte el gasto entre todas las citas, porque la estructura se queda y lo que cambia es la gráfica.</p>
        <ul>
          <li>Crece o se reduce según los metros que contrates en cada edición.</li>
          <li>Mensaje nuevo en cada feria sin volver a fabricar el stand.</li>
          <li>Desde 4.900&nbsp;€ sin IVA; tienes todos los tramos en <a href="/precios">precios de stands</a>.</li>
        </ul>
        <h3>Stands a medida y de doble planta</h3>
        <p>El pabellón puede tener 15&nbsp;m libres, pero la altura de tu stand la fija la norma de cada feria. En las guías de 2026 de <a href="/ferias/stand-sicur-madrid">SICUR</a>, <a href="/ferias/stand-expodental-madrid">Expodental</a> y <a href="/ferias/stand-fruit-attraction-madrid">Fruit Attraction</a> los límites son estos:</p>
        <ul>
          <li><strong>4&nbsp;m</strong> en la línea del perímetro.</li>
          <li><strong>6&nbsp;m</strong> si el elemento se separa 1&nbsp;m hacia dentro por todos los lados.</li>
          <li><strong>7&nbsp;m</strong> en stands de dos plantas, con la planta alta retranqueada 1&nbsp;m y un certificado de dimensiones, carga de uso y aforo.</li>
          <li>Paredes ciegas en la mitad de cada fachada a pasillo como máximo, o hasta el 80&nbsp;% si se retiran 3&nbsp;m.</li>
          <li>Sin segunda planta en los núcleos de conexión entre pabellones ni en los laterales de entrada del 9 y el 10.</li>
        </ul>
        <h3>Permisos y trámites con IFEMA</h3>
        <p>En un stand de diseño libre, IFEMA tiene que aprobar el proyecto antes de que empiece el montaje. Preparamos los planos y los certificados y los presentamos en plazo.</p>
        <ul>
          <li><strong>Proyecto en la Zona Expo.</strong> En esas tres ferias, la fecha límite cae entre tres semanas y un mes antes del primer día de montaje.</li>
          <li><strong>Rigging.</strong> Si cuelgas truss o rótulos del techo hace falta un segundo proyecto, y tienen que estar aprobados los dos.</li>
          <li><strong>Derechos de montaje.</strong> Los abona la empresa montadora antes de empezar, salvo que el expositor prefiera asumirlos. En 2026, 8,85&nbsp;€/m² más IVA para un stand de carpintería.</li>
          <li><strong>Paredes medianeras.</strong> Hay que levantarlas siempre que tengas un stand al lado.</li>
        </ul>
        <p>IFEMA publica una guía por feria y puede cambiarla de un año a otro, así que consultamos la de tu edición antes de dibujar.</p>
        <a class="oro-cta-espacio" href="#contact">¿Expones en IFEMA? Dinos feria y metros</a>
`,
      equipo: `
        <h2>Diseño de stands en Madrid: qué ganas cuando diseña y monta el mismo equipo</h2>
        <h3>Una sola empresa a la que llamar</h3>
        <p>La empresa que te enseña el 3D es la que lo fabrica y la que lo levanta en el pabellón. Si surge un imprevisto durante el montaje, lo resolvemos nosotros, con el taller a unos diez kilómetros del recinto.</p>
        <h3>Sabes el precio antes de pedirlo</h3>
        <p>Nuestros tramos están publicados: modular desde 4.900&nbsp;€, a medida desde 9.900&nbsp;€ y premium desde 24.000&nbsp;€, sin IVA. Con tus metros obtienes una previsión inmediata en <a href="/precios">precios</a>.</p>
        <h3>Todo queda por escrito</h3>
        <p>Tu proyecto tiene una página privada con el prototipo, el presupuesto, el contrato y las facturas. Lo que apruebas ahí es lo que se construye: así funciona el <a href="/proyecto-auditado">Sistema de Proyecto Auditado</a>.</p>
        <h3>Conocemos tu feria por su nombre</h3>
        <p>Cada certamen de IFEMA que cubrimos tiene su ficha en esta web, con su sector y las fechas de la próxima edición cuando el organizador las ha confirmado. Las tienes enlazadas en esta misma página.</p>
`,
      faqs: [
        { q: '¿Qué altura máxima puede tener un stand en IFEMA?', a: 'Depende de la feria. En las guías de 2026 de SICUR, Expodental y Fruit Attraction son 4 m en la línea perimetral, 6 m si el elemento se retranquea 1 m en todo el perímetro y 7 m en los stands de dos plantas. En los núcleos de conexión entre pabellones y en los laterales de entrada de los pabellones 9 y 10 no se pasa de 4 m. Confirmamos la norma de tu edición antes de diseñar.' },
        { q: '¿Cuándo hay que presentar a IFEMA el proyecto del stand?', a: 'Lo fija cada feria. En 2026, Expodental lo pidió tres semanas antes del inicio del montaje y SICUR un mes antes. Si el stand lleva elementos colgados del techo, se presenta además un proyecto de rigging. Por eso recomendamos encargar un stand a medida con 6-8 semanas.' },
        { q: '¿Qué son los derechos de montaje de IFEMA y quién los paga?', a: 'Son una tarifa por metro cuadrado que IFEMA cobra por los servicios que presta durante el montaje y el desmontaje. La abona la empresa montadora, salvo que el expositor decida asumirla. En 2026 son 8,85 €/m² más IVA para stands de carpintería, con un 5 % de descuento si se contratan 30 días antes del montaje y un 25 % de recargo en la última semana.' },
        { q: '¿El desmontaje del stand está incluido?', a: 'Sí. Desmontamos y retiramos el stand cuando cierra la feria, dentro del horario que marca IFEMA. Si es modular, la estructura se puede volver a montar en tu siguiente cita.' },
        { q: '¿Hacéis stands pequeños o solo proyectos grandes?', a: 'Las dos cosas. En muchas ferias de IFEMA el espacio mínimo para un stand de diseño libre es de 16 m², y a esa escala un modular o un diseño a medida sencillo funcionan muy bien. Los modulares parten de 4.900 € sin IVA y los proyectos singulares, de 60.000 €.' },
        { q: '¿Os encargáis de la iluminación, las pantallas y el audiovisual?', a: 'Sí. La iluminación LED, las pantallas y los equipos multimedia se integran en el diseño desde el prototipo 3D, con sus tomas eléctricas previstas, y se conectan durante el montaje.' }
      ]
    },
    en: {
      metaDescription: 'Exhibition stand design, construction and installation at IFEMA Madrid. Own workshop, 3D prototype in 72h, venue paperwork and instant price per m².',
      servicios: `
        <h2>Trade fair stands in Madrid: what our service includes, from floor plan to dismantling</h2>
        <p>Getting a stand ready for IFEMA involves five separate jobs, and we do all five. Here is what each one covers.</p>
        <h3>Stand design and 3D prototype</h3>
        <p>We start from your actual space: size, open sides, hall and neighbouring stands. You have a 3D prototype within 72h, and we refine it with you before a single panel is cut.</p>
        <ul>
          <li>A layout built around your goal: showing products, holding meetings or running demos.</li>
          <li>Photorealistic views of the stand with your branding applied.</li>
          <li>Heights and setbacks checked against the rules of your fair.</li>
          <li>Every change you approve is logged in your <a href="/en/audited-project">Audited Project</a>.</li>
        </ul>
        <h3>In-house manufacturing and installation at IFEMA</h3>
        <p>Our San Fernando de Henares workshop produces the carpentry, furniture and graphics. What reaches the hall is a stand that has already been tested, ready to be put together and finished.</p>
        <ul>
          <li>Trial assembly in the workshop, so adjustments show up before transport.</li>
          <li>Our own fitters and carpenters, with no subcontractors.</li>
          <li>Stand finished and checked 24&nbsp;h before opening.</li>
          <li>Dismantling and removal once the fair closes.</li>
        </ul>
        <h3>Modular and reusable stands</h3>
        <p>Do you exhibit at IFEMA several times a year? A modular base spreads the cost over every show: the structure stays and the graphics change.</p>
        <ul>
          <li>It grows or shrinks with the space you book each time.</li>
          <li>A new message at every fair without building the stand again.</li>
          <li>From €4,900 excluding VAT; every price band is on our <a href="/en/prices">stand prices</a> page.</li>
        </ul>
        <h3>Custom and double-decker stands</h3>
        <p>A hall may offer 15&nbsp;m of free height, but how tall your stand can be is set by each fair. The 2026 guides for <a href="/en/ferias/stand-sicur-madrid">SICUR</a>, <a href="/en/ferias/stand-expodental-madrid">Expodental</a> and <a href="/en/ferias/stand-fruit-attraction-madrid">Fruit Attraction</a> set these limits:</p>
        <ul>
          <li><strong>4&nbsp;m</strong> on the perimeter line.</li>
          <li><strong>6&nbsp;m</strong> if the element is set back 1&nbsp;m on every side.</li>
          <li><strong>7&nbsp;m</strong> for two-storey stands, with the upper floor set back 1&nbsp;m and a certificate stating dimensions, working load and capacity.</li>
          <li>Solid walls along half of each aisle frontage at most, or up to 80&nbsp;% if they are moved 3&nbsp;m inwards.</li>
          <li>No upper floor in the connecting areas between halls or along the entrance sides of halls 9 and 10.</li>
        </ul>
        <h3>Permits and paperwork with IFEMA</h3>
        <p>IFEMA has to approve the project of any free-design stand before the build starts. We prepare the drawings and certificates and submit them on time.</p>
        <ul>
          <li><strong>Project uploaded to Zona Expo.</strong> At those three fairs the deadline falls between three weeks and one month before the first build day.</li>
          <li><strong>Rigging.</strong> Hanging truss or signs from the ceiling requires a second project, and both must be approved.</li>
          <li><strong>Assembly fees.</strong> Paid by the stand contractor before work starts, unless the exhibitor chooses to cover them. In 2026, €8.85 per m² plus VAT for a carpentry stand.</li>
          <li><strong>Party walls.</strong> They are compulsory whenever another stand adjoins yours.</li>
        </ul>
        <p>IFEMA publishes one guide per fair and may change it from year to year, so we check the one for your edition before drawing anything.</p>
        <a class="oro-cta-espacio" href="#contact">Exhibiting at IFEMA? Tell us the fair and the m²</a>
`,
      equipo: `
        <h2>Stand design in Madrid: what you gain when one team designs and installs</h2>
        <h3>One company to call</h3>
        <p>The company that shows you the 3D design is the one that makes it and puts it up in the hall. If something unexpected comes up during the build, we solve it ourselves, with a workshop some ten kilometres from the venue.</p>
        <h3>You know the price before asking</h3>
        <p>Our price bands are public: modular from €4,900, custom from €9,900 and premium from €24,000, excluding VAT. Enter your square metres on the <a href="/en/prices">prices</a> page and you get an estimate straight away.</p>
        <h3>Everything in writing</h3>
        <p>Your project has a private page with the prototype, quote, contract and invoices. What you approve there is what gets built: that is how the <a href="/en/audited-project">Audited Project system</a> works.</p>
        <h3>We know your fair by name</h3>
        <p>Each IFEMA show we cover has its own page on this website, with its sector and the dates of the next edition once the organiser has confirmed them. You will find them linked on this page.</p>
`,
      faqs: [
        { q: 'What is the maximum stand height at IFEMA?', a: 'It depends on the fair. The 2026 guides for SICUR, Expodental and Fruit Attraction allow 4 m on the perimeter line, 6 m if the element is set back 1 m all around, and 7 m for two-storey stands. In the connecting areas between halls and along the entrance sides of halls 9 and 10 the limit is 4 m. We confirm the rules for your edition before designing.' },
        { q: 'When does the stand project have to be submitted to IFEMA?', a: 'Each fair sets its own date. In 2026 Expodental asked for it three weeks before the build started and SICUR one month before. If the stand has elements hanging from the ceiling, a rigging project is needed as well. That is why we recommend ordering a custom stand 6-8 weeks ahead.' },
        { q: 'What are IFEMA assembly fees and who pays them?', a: 'They are a charge per square metre for the services IFEMA provides during build-up and dismantling. The stand contractor pays them unless the exhibitor decides to. In 2026 they are €8.85 per m² plus VAT for carpentry stands, with a 5% discount if booked 30 days before the build and a 25% surcharge in the last week.' },
        { q: 'Is dismantling the stand included?', a: 'Yes. We take the stand down and remove it when the fair closes, within the timetable set by IFEMA. If it is modular, the structure can be put up again at your next show.' },
        { q: 'Can you take on a small stand, or just big projects?', a: 'We do both. At many IFEMA fairs the minimum space for a free-design stand is 16 m², and at that size a modular stand or a simple custom design works very well. Modular stands start at €4,900 excluding VAT and signature projects at €60,000.' },
        { q: 'Do you handle lighting, screens and audiovisual equipment?', a: 'Yes. LED lighting, screens and multimedia equipment are part of the design from the 3D prototype onwards, with their power supply planned, and are connected during installation.' }
      ]
    }
  },
  barcelona: {
    es: {
      metaDescription: 'Diseño, construcción y montaje de stands en Fira de Barcelona, Gran Via y Montjuïc. Taller propio, prototipo 3D en 72 h y trámites con el recinto.',
      servicios: `
        <h2>Stands para ferias en Barcelona: qué incluye el servicio en Gran Via y en Montjuïc</h2>
        <p>Exponer en Fira de Barcelona obliga a coordinar diseño, taller, papeles y montaje con un calendario que no se mueve. Nos ocupamos de todo, y así se reparte el trabajo.</p>
        <h3>Diseño según lo que vas a enseñar</h3>
        <p>Un stand para el MWC gira alrededor de una demostración; uno para Alimentaria, de una degustación; uno para Hispack, de una máquina. Empezamos por ahí y después dibujamos.</p>
        <ul>
          <li>Reparto del espacio entre demostración, reuniones y almacén.</li>
          <li>Prototipo 3D en 72&nbsp;h, para revisarlo en pantalla con tu equipo.</li>
          <li>Medidas ajustadas a tu pabellón, porque hay zonas con la altura limitada.</li>
          <li>Aprobaciones y cambios registrados en el <a href="/proyecto-auditado">Proyecto Auditado</a>.</li>
        </ul>
        <h3>Fabricación propia, transporte y montaje en Fira</h3>
        <p>Carpintería, muebles y gráfica salen de nuestro taller. Armamos allí el stand antes de cargarlo, de modo que en el pabellón solo queda unir, conectar y repasar.</p>
        <ul>
          <li>A montarlo viajan nuestros propios montadores y carpinteros.</li>
          <li>Transporte hasta el recinto y descarga a pie de pabellón.</li>
          <li>Entrega 24&nbsp;h antes de que abra el salón.</li>
          <li>Desmontaje al cierre y piezas reutilizables guardadas para tu próxima convocatoria.</li>
        </ul>
        <h3>Stands modulares que viajan contigo</h3>
        <p>Si Barcelona es una parada más de tu calendario, una estructura modular se mueve de feria en feria y solo renuevas la imagen.</p>
        <ul>
          <li>Sirve para isla, esquina o espacio en línea.</li>
          <li>La montamos también en Madrid, Valencia, Zaragoza, Bilbao, Lisboa u Oporto.</li>
          <li>A partir de 4.900&nbsp;€ sin IVA, con los demás tramos en <a href="/precios">precios de stands</a>.</li>
        </ul>
        <h3>Stands a medida, altos y de dos pisos</h3>
        <p>La normativa de Fira admite stands de hasta <strong>5&nbsp;m de altura</strong>. Si superas esa cota, o si el público sube a un segundo piso, pasa a ser una «estructura compleja» y necesita proyecto y supervisión de un técnico competente.</p>
        <ul>
          <li>Tope de <strong>4&nbsp;m</strong> en la conexión entre los pabellones 4-6 y 5-7.</li>
          <li>Piso superior de la mitad de tu superficie como máximo, en los eventos que organiza Fira.</li>
          <li>Tarima de 18&nbsp;cm como mucho, con la rampa dentro de tu espacio.</li>
          <li>Tótems y paredes sueltas de más de 4&nbsp;m, con cálculo si son muy esbeltos.</li>
        </ul>
        <h3>Permisos y trámites con Fira de Barcelona</h3>
        <p>Preparamos los planos, los certificados y los formularios que pide el recinto y hablamos con su oficina técnica para que tú no tengas que hacerlo.</p>
        <ul>
          <li><strong>Aprobación del proyecto.</strong> Planta y alzados del stand, que Fira revisa antes del montaje en sus propios eventos.</li>
          <li><strong>Estructuras complejas.</strong> Proyecto firmado por un técnico, visado o con declaración responsable, y certificado de solidez al terminar.</li>
          <li><strong>Elementos colgados.</strong> Los puntos de anclaje los pone el proveedor oficial de Fira, con un máximo de 15&nbsp;kg por m² de stand y el truss a 7&nbsp;m como tope.</li>
          <li><strong>Reacción al fuego.</strong> Certificados de laboratorio de menos de cinco años; en paredes y techos se exige la clase C-s2,&nbsp;d0.</li>
        </ul>
        <p>Cada evento puede fijar límites distintos en su propia normativa. Miramos la del tuyo antes de diseñar.</p>
        <a class="oro-cta-espacio" href="#contact">¿Gran Via o Montjuïc? Cuéntanos tu feria</a>
`,
      equipo: `
        <h2>Diseño de stands en Barcelona: por qué conviene un único responsable</h2>
        <h3>Nadie se pasa la pelota</h3>
        <p>Diseño, taller y montaje son la misma empresa. Cuando algo cambia a última hora, la decisión y la solución están en el mismo sitio.</p>
        <h3>Puedes seguir el proyecto desde cualquier país</h3>
        <p>Tienes una página privada con el prototipo 3D, el presupuesto y los documentos. Una vez aprobado el proyecto, incluye un cronograma con lo que está en marcha y las fechas en que necesitamos tu visto bueno.</p>
        <h3>Cifras claras desde el principio</h3>
        <p>Un stand a medida parte de 9.900&nbsp;€, uno premium de 24.000&nbsp;€ y los proyectos singulares de 60.000&nbsp;€, siempre sin IVA. Calcula el tuyo por metros en la página de <a href="/precios">precios</a>.</p>
        <h3>Una ficha para cada salón de Fira</h3>
        <p>Hemos preparado una página para cada feria de Barcelona en la que trabajamos, con su sector y las fechas que el organizador ha confirmado. Busca la tuya entre los enlaces de esta página.</p>
`,
      faqs: [
        { q: '¿Qué altura puede tener un stand en Fira de Barcelona?', a: 'Hasta 5 m como norma general, tanto en Gran Via como en Montjuïc, siempre que el evento no fije otra cosa. En la zona de conexión entre los pabellones 4-6 y 5-7 el máximo es de 4 m. Un stand más alto se puede hacer, pero Fira lo trata como estructura compleja y tiene que autorizarlo.' },
        { q: '¿Qué documentación necesita un stand de dos pisos en Fira?', a: 'Un proyecto con memoria, estudio estructural y planos acotados, firmado por un técnico competente y visado o acompañado de su declaración responsable. Ese técnico supervisa el montaje y al terminar emite un certificado de solidez. En los eventos que organiza Fira, el piso superior no puede ocupar más del 50 % de la superficie contratada.' },
        { q: '¿Se pueden colgar rótulos o truss del techo en Fira de Barcelona?', a: 'Sí, si el pabellón lo permite en tu zona. Los puntos de anclaje los instala en exclusiva el proveedor oficial de Fira y hay que solicitarlos con un dibujo que indique altura, pesos y orientación. El máximo es de 15 kg por m² de stand contratado y el truss no puede pasar de 7 m de altura.' },
        { q: '¿Qué pasa con el stand cuando termina la feria?', a: 'Lo desmontamos y lo retiramos. Si tiene piezas reutilizables, las guardamos para tu siguiente convocatoria, sea en Barcelona o en otra ciudad.' },
        { q: '¿Trabajáis también con espacios pequeños?', a: 'Sí. Un espacio pequeño agradece todavía más un buen diseño: pocos elementos, un mensaje que se lea desde el pasillo y almacenaje escondido. Los stands modulares parten de 4.900 € sin IVA.' }
      ]
    },
    en: {
      metaDescription: 'Exhibition stand design, construction and installation at Fira de Barcelona, Gran Via and Montjuïc. Own workshop, 3D prototype in 72h, venue paperwork.',
      servicios: `
        <h2>Trade fair stands in Barcelona: what the service includes at Gran Via and Montjuïc</h2>
        <p>Exhibiting at Fira de Barcelona means coordinating design, workshop, paperwork and installation against a calendar that does not move. We take care of all of it, and this is how the work is split.</p>
        <h3>Design based on what you will show</h3>
        <p>A stand for MWC revolves around a demo; one for Alimentaria, around a tasting; one for Hispack, around a machine. We begin there and draw afterwards.</p>
        <ul>
          <li>Space divided between demo area, meetings and storage.</li>
          <li>3D prototype in 72&nbsp;h, ready to review on screen with your team.</li>
          <li>Dimensions adapted to your hall, as some areas have limited height.</li>
          <li>Approvals and changes recorded in the <a href="/en/audited-project">Audited Project</a>.</li>
        </ul>
        <h3>In-house production, transport and installation at Fira</h3>
        <p>Carpentry, furniture and graphics come out of our own workshop. We assemble the stand there before loading it, so all that remains in the hall is joining, connecting and going over the details.</p>
        <ul>
          <li>Our own fitters and carpenters travel to install it.</li>
          <li>Transport to the venue and unloading at the hall doors.</li>
          <li>Handover 24&nbsp;h before the show opens.</li>
          <li>Dismantling at closing time, with reusable parts stored for your next event.</li>
        </ul>
        <h3>Modular stands that travel with you</h3>
        <p>If Barcelona is one more stop on your calendar, a modular structure moves from fair to fair and you only renew the graphics.</p>
        <ul>
          <li>Suitable for island, corner or in-line spaces.</li>
          <li>We also install it in Madrid, Valencia, Zaragoza, Bilbao, Lisbon or Porto.</li>
          <li>Starting at €4,900 excluding VAT, with the other bands on the <a href="/en/prices">stand prices</a> page.</li>
        </ul>
        <h3>Custom, tall and two-storey stands</h3>
        <p>Fira's regulations accept stands up to <strong>5&nbsp;m high</strong>. Go above that, or let visitors walk on an upper floor, and the stand becomes a “complex structure” that needs a project and supervision by a qualified technician.</p>
        <ul>
          <li>Limit of <strong>4&nbsp;m</strong> in the connection between halls 4-6 and 5-7.</li>
          <li>Upper floor no larger than half your space, at events organised by Fira.</li>
          <li>Raised flooring of 18&nbsp;cm at most, with the ramp inside your own space.</li>
          <li>Totems and free-standing walls over 4&nbsp;m, with calculations if they are very slender.</li>
        </ul>
        <h3>Permits and paperwork with Fira de Barcelona</h3>
        <p>We prepare the drawings, certificates and forms the venue asks for and deal with its technical office so that you do not have to.</p>
        <ul>
          <li><strong>Project approval.</strong> Floor plan and elevations of the stand, reviewed by Fira before the build at its own events.</li>
          <li><strong>Complex structures.</strong> A project signed by a qualified technician, certified by the professional body or with a sworn statement, plus a structural certificate on completion.</li>
          <li><strong>Hanging elements.</strong> Anchor points are fitted by Fira's official supplier, with a maximum of 15&nbsp;kg per m² of stand and truss no higher than 7&nbsp;m.</li>
          <li><strong>Reaction to fire.</strong> Laboratory certificates less than five years old; walls and ceilings must be class C-s2,&nbsp;d0.</li>
        </ul>
        <p>Each event may set different limits in its own regulations. We look at yours before designing.</p>
        <a class="oro-cta-espacio" href="#contact">Gran Via or Montjuïc? Tell us about your fair</a>
`,
      equipo: `
        <h2>Stand design in Barcelona: why a single responsible company pays off</h2>
        <h3>Nobody passes the buck</h3>
        <p>Design, workshop and installation are the same company. When something changes at the last minute, the decision and the solution sit in the same place.</p>
        <h3>Follow the project from any country</h3>
        <p>You get a private page with the 3D prototype, the quote and the documents. Once the project is approved, it includes a timeline showing what is under way and the dates when we need your go-ahead.</p>
        <h3>Clear figures from the start</h3>
        <p>A custom stand starts at €9,900, a premium one at €24,000 and signature projects at €60,000, always excluding VAT. Work out yours by square metres on the <a href="/en/prices">prices</a> page.</p>
        <h3>A page for every Fira show</h3>
        <p>We have prepared a page for each Barcelona fair we work at, with its sector and the dates the organiser has confirmed. Look for yours among the links on this page.</p>
`,
      faqs: [
        { q: 'How tall can a stand be at Fira de Barcelona?', a: 'Up to 5 m as a general rule, at both Gran Via and Montjuïc, unless the event sets something else. In the connecting area between halls 4-6 and 5-7 the maximum is 4 m. A taller stand is possible, but Fira treats it as a complex structure and has to authorise it.' },
        { q: 'What documents does a two-storey stand need at Fira?', a: 'A project with a report, structural study and dimensioned drawings, signed by a qualified technician and either certified by the professional body or backed by a sworn statement. That technician supervises the build and issues a structural certificate at the end. At events organised by Fira, the upper floor cannot take up more than 50% of the space booked.' },
        { q: 'Can signs or truss be hung from the ceiling at Fira de Barcelona?', a: 'Yes, if the hall allows it in your area. Anchor points are installed exclusively by Fira’s official supplier and must be requested with a drawing showing height, weights and orientation. The maximum is 15 kg per m² of stand booked, and truss cannot go above 7 m.' },
        { q: 'What happens to the stand when the fair ends?', a: 'We take it down and remove it. If it has reusable parts, we store them for your next event, whether in Barcelona or in another city.' },
        { q: 'Do you also work with small spaces?', a: 'Yes. A small space benefits even more from good design: few elements, a message that can be read from the aisle and hidden storage. Modular stands start at €4,900 excluding VAT.' }
      ]
    }
  }
};

// Suma el supermodelo a una entrada de richSeoData. Devuelve copias: no modifica el origen.
export function withSupermodelo(section, richSeo) {
  const sm = supermodelo[section];
  if (!sm || !richSeo) return richSeo;
  const out = { ...richSeo };
  for (const [lang, extra] of Object.entries(sm)) {
    if (!out[lang]) continue;
    const { faqs, ...rest } = extra;
    out[lang] = { ...out[lang], supermodelo: rest, faqs: [...(out[lang].faqs || []), ...(faqs || [])] };
  }
  return out;
}
