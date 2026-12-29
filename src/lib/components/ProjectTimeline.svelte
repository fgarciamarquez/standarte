<script>
  // Cronograma de hitos de un proyecto de cliente (30/11/2026).
  // Lo pidió un cliente (31C): fechas previstas e hitos de cada etapa —producción en
  // taller, contenidos, trabajo in situ—, lo que ya está en curso y los días en que se
  // necesita su opinión o aprobación, «todo en un solo lugar» y en un archivo al que
  // recurrir. Con el proyecto aprobado es el cronograma vigente; sin aprobar (29/12/2026,
  // prop `preview`) es una PREVISIÓN de cómo se desarrollaría, y así lo dicen los textos.
  //
  // - Línea de tiempo horizontal, un carril por etapa, con hitos puntuales (círculo) o de
  //   varios días (barra). Cada hito lleva título, fecha y una explicación en un tooltip
  //   (ratón, teclado o toque).
  // - Marca de «hoy», resumen (próximo hito, aprobaciones pendientes, días a la feria),
  //   estado de cada hito y enlace a fotos/vídeo de la etapa.
  // - Archivo: «Imprimir / PDF» (documento limpio en una ventana nueva) y «Añadir al
  //   calendario» (.ics con todos los hitos).
  // - Modo edición: editor de la lista, propuesta automática a partir de las fechas de la
  //   feria y guardado de la lista entera (acción save_milestones).
  import { adminAction } from '$lib/clientProject.js';

  export let milestones = [];      // tal y como los devuelve get_client_project
  export let lang = 'es';
  export let admin = false;
  export let preview = false;      // proyecto aún sin aprobar: previsión, no compromiso
  export let token = '';
  export let reload = async () => {};
  export let projectTitle = '';
  export let projectRef = '';
  export let approvedAt = '';      // ISO
  export let fairName = '';
  export let fairStart = '';       // 'YYYY-MM-DD' (del catálogo de ferias), si se conoce
  export let fairEnd = '';

  const PHASES = ['general', 'diseno', 'taller', 'contenido', 'in_situ'];
  const PHASE_COLOR = { general: '#6b6b63', diseno: '#2f6fb3', taller: '#b8860b', contenido: '#8e44ad', in_situ: '#2e7d32' };

  const T = {
    es: {
      title: 'Cronograma del proyecto',
      intro: 'Fechas previstas de cada etapa. Pase el cursor o pulse sobre un hito para ver el detalle.',
      estimated: 'Fechas estimadas: se irán ajustando y verá aquí siempre la versión vigente.',
      titlePreview: 'Así se desarrollaría su proyecto',
      introPreview: 'Cronograma previsto si aprueba esta propuesta. Pase el cursor o pulse sobre un hito para ver el detalle.',
      estimatedPreview: 'Fechas estimadas: se confirman al aprobar el presupuesto y con la normativa del recinto.',
      previewApprovals: (n) => n === 1 ? '1 momento en el que contaremos con usted' : `${n} momentos en los que contaremos con usted`,
      phase: { general: 'Hitos generales', diseno: 'Diseño y documentación', taller: 'Producción en taller', contenido: 'Gráfica y contenidos', in_situ: 'Trabajo in situ' },
      status: { pendiente: 'Pendiente', en_curso: 'En curso', hecho: 'Hecho' },
      clientAction: 'Necesitamos su revisión o aprobación',
      clientShort: 'Su aprobación',
      next: 'Próximo hito', inDays: (n) => n === 0 ? 'hoy' : n === 1 ? 'mañana' : `en ${n} días`,
      pendingApprovals: (n) => n === 1 ? '1 aprobación pendiente' : `${n} aprobaciones pendientes`,
      noApprovals: 'Ninguna aprobación pendiente',
      toFair: (n, f) => n > 0 ? `${n} días para ${f}` : n === 0 ? `${f} empieza hoy` : `${f} en curso o terminada`,
      today: 'Hoy', media: 'Ver fotos / vídeo', swipe: 'Deslice para ver todo el cronograma →',
      print: 'Imprimir / PDF', ics: 'Añadir al calendario', list: 'Ver como lista',
      date: 'Fecha', milestone: 'Hito', state: 'Estado', generated: 'Generado el',
      empty: 'El equipo está preparando el cronograma de su proyecto.',
      // edición
      editTitle: 'Editar cronograma', add: '+ Añadir hito', save: 'Guardar cronograma', saving: 'Guardando…',
      saved: 'Cronograma guardado.', err: 'No se ha guardado', del: 'Quitar',
      propose: 'Proponer cronograma', proposeHint: 'Crea una propuesta a partir de la fecha del evento. Revise y ajuste cada fecha antes de guardar.',
      eventStart: 'Inicio del evento', eventEnd: 'Fin del evento', replaceConfirm: 'Ya hay hitos. ¿Sustituirlos por la propuesta?',
      needDate: 'Indique la fecha de inicio del evento.',
      fPhase: 'Etapa', fStart: 'Fecha', fEnd: 'Hasta (opcional)', fTitleEs: 'Título (ES)', fTitleEn: 'Título (EN)',
      fDescEs: 'Explicación (ES)', fDescEn: 'Explicación (EN)', fStatus: 'Estado', fClient: 'Requiere al cliente', fMedia: 'Enlace a fotos/vídeo (opcional)',
      unsaved: 'Hay cambios sin guardar en el cronograma.',
      errs: { not_approved: 'el proyecto no está aprobado', bad_date: 'fecha no válida en el hito', bad_end: 'la fecha final es anterior a la inicial en el hito', no_title: 'falta el título del hito', bad_url: 'el enlace debe empezar por http(s) en el hito', too_many: 'demasiados hitos' }
    },
    en: {
      title: 'Project schedule',
      intro: 'Planned dates for each stage. Hover over or tap a milestone to see the details.',
      estimated: 'Estimated dates: they will be adjusted as we go, and this page always shows the current version.',
      titlePreview: 'How your project would unfold',
      introPreview: 'Planned schedule if you approve this proposal. Hover over or tap a milestone to see the details.',
      estimatedPreview: 'Estimated dates: they are confirmed once the quote is approved and against the venue’s rules.',
      previewApprovals: (n) => n === 1 ? '1 point where we will need your input' : `${n} points where we will need your input`,
      phase: { general: 'Key milestones', diseno: 'Design and documentation', taller: 'Workshop production', contenido: 'Graphics and content', in_situ: 'On-site work' },
      status: { pendiente: 'Upcoming', en_curso: 'In progress', hecho: 'Done' },
      clientAction: 'We need your review or approval',
      clientShort: 'Your approval',
      next: 'Next milestone', inDays: (n) => n === 0 ? 'today' : n === 1 ? 'tomorrow' : `in ${n} days`,
      pendingApprovals: (n) => n === 1 ? '1 approval pending' : `${n} approvals pending`,
      noApprovals: 'No approvals pending',
      toFair: (n, f) => n > 0 ? `${n} days to ${f}` : n === 0 ? `${f} starts today` : `${f} under way or finished`,
      today: 'Today', media: 'See photos / video', swipe: 'Swipe to see the whole schedule →',
      print: 'Print / PDF', ics: 'Add to calendar', list: 'View as list',
      date: 'Date', milestone: 'Milestone', state: 'Status', generated: 'Generated on',
      empty: 'The team is preparing your project schedule.',
      editTitle: 'Edit schedule', add: '+ Add milestone', save: 'Save schedule', saving: 'Saving…',
      saved: 'Schedule saved.', err: 'Not saved', del: 'Remove',
      propose: 'Suggest schedule', proposeHint: 'Builds a proposal from the event date. Review and adjust every date before saving.',
      eventStart: 'Event start', eventEnd: 'Event end', replaceConfirm: 'There are milestones already. Replace them with the proposal?',
      needDate: 'Enter the event start date.',
      fPhase: 'Stage', fStart: 'Date', fEnd: 'Until (optional)', fTitleEs: 'Title (ES)', fTitleEn: 'Title (EN)',
      fDescEs: 'Explanation (ES)', fDescEn: 'Explanation (EN)', fStatus: 'Status', fClient: 'Needs the client', fMedia: 'Photos/video link (optional)',
      unsaved: 'The schedule has unsaved changes.',
      errs: { not_approved: 'the project is not approved', bad_date: 'invalid date in milestone', bad_end: 'end date before start date in milestone', no_title: 'missing title in milestone', bad_url: 'the link must start with http(s) in milestone', too_many: 'too many milestones' }
    }
  };
  $: base = T[lang] || T.es;
  $: t = preview ? { ...base, title: base.titlePreview, intro: base.introPreview, estimated: base.estimatedPreview } : base;

  // ── Fechas: siempre 'YYYY-MM-DD' en UTC, para que la zona horaria no mueva un día ──
  const DAY = 86400000;
  const toMs = (s) => { const [y, m, d] = String(s).split('-').map(Number); return Date.UTC(y, m - 1, d); };
  const toIso = (ms) => new Date(ms).toISOString().slice(0, 10);
  const addDays = (s, n) => toIso(toMs(s) + n * DAY);
  const todayIso = () => { const n = new Date(); return toIso(Date.UTC(n.getFullYear(), n.getMonth(), n.getDate())); };
  const locale = (l) => (l === 'en' ? 'en-GB' : 'es-ES');
  const fmt = (s, l, opts = { day: 'numeric', month: 'short', year: 'numeric' }) =>
    new Date(toMs(s)).toLocaleDateString(locale(l), { ...opts, timeZone: 'UTC' });
  const fmtRange = (m, l) => (m.end && m.end !== m.start) ? `${fmt(m.start, l, { day: 'numeric', month: 'short' })} – ${fmt(m.end, l)}` : fmt(m.start, l);

  // ── Buffer de edición (solo admin): la línea de tiempo se pinta desde él ──
  let rows = [];
  let loadedKey = '';
  const fromServer = (list) => (list || []).map((m) => ({
    phase: m.phase || 'general', start: m.start || '', end: m.end || '',
    title_es: m.title?.es || '', title_en: m.title?.en || '', desc_es: m.desc?.es || '', desc_en: m.desc?.en || '',
    status: m.status || 'pendiente', client_action: !!m.client_action, media_url: m.media_url || '', id: m.id || ''
  }));
  $: {
    const key = JSON.stringify(milestones || []);
    if (key !== loadedKey) { loadedKey = key; rows = fromServer(milestones); dirty = false; }
  }
  let dirty = false;
  const touch = () => { dirty = true; rows = rows; };

  // Lo que se pinta: en edición, el buffer (vista previa en vivo); fuera, lo guardado.
  $: items = (admin ? rows : fromServer(milestones))
    .filter((m) => /^\d{4}-\d{2}-\d{2}$/.test(m.start))
    .map((m, i) => ({ ...m, key: m.id || `n${i}`, end: (m.end && m.end >= m.start) ? m.end : '',
      title: (lang === 'en' ? m.title_en : m.title_es) || m.title_es || m.title_en,
      desc: (lang === 'en' ? m.desc_en : m.desc_es) || '' }))
    .sort((a, b) => a.start.localeCompare(b.start));

  // ── Resumen ──
  $: today = todayIso();
  $: nextItem = items.find((m) => m.status === 'en_curso') || items.find((m) => m.status !== 'hecho' && (m.end || m.start) >= today);
  $: pendingClient = items.filter((m) => m.client_action && m.status !== 'hecho').length;
  $: daysToFair = fairStart ? Math.round((toMs(fairStart) - toMs(today)) / DAY) : null;

  // ── Geometría de la línea de tiempo (px) ──
  let cw = 800;                    // ancho visible del contenedor
  const LABEL_W = 150, PAD_DAYS = 4, LANE_TOP = 30, LEVEL_H = 46;
  $: minMs = items.length ? Math.min(...items.map((m) => toMs(m.start)), ...(items.length ? [toMs(today)] : [])) : 0;
  $: maxMs = items.length ? Math.max(...items.map((m) => toMs(m.end || m.start)), toMs(today)) : 0;
  // La ventana no se estira a «hoy» si hoy queda muy lejos de los hitos.
  $: rangeStart = items.length ? Math.max(minMs, toMs(items[0].start) - 30 * DAY) - PAD_DAYS * DAY : 0;
  $: rangeEnd = items.length ? Math.min(maxMs, Math.max(...items.map((m) => toMs(m.end || m.start))) + 30 * DAY) + (PAD_DAYS + 6) * DAY : 0;
  $: days = Math.max(1, (rangeEnd - rangeStart) / DAY);
  $: ppd = Math.max((cw - 24 - LABEL_W * 0.6) / days, 6);
  $: innerW = Math.ceil(days * ppd + LABEL_W);
  const xOf = (ms) => (ms - rangeStart) / DAY * ppd;

  $: lanes = PHASES.filter((p) => items.some((m) => m.phase === p)).map((p) => {
    const list = items.filter((m) => m.phase === p).map((m) => ({ ...m, x: xOf(toMs(m.start)), w: m.end ? (toMs(m.end) - toMs(m.start) + DAY) / DAY * ppd : 0 }));
    // Niveles para que las etiquetas no se monten unas sobre otras.
    const lastRight = [];
    for (const m of list) {
      let l = lastRight.findIndex((r) => r <= m.x - 8);
      if (l < 0) { l = lastRight.length; lastRight.push(0); }
      lastRight[l] = Math.max(m.x + LABEL_W, m.x + m.w);
      m.level = l;
    }
    return { phase: p, list, height: LANE_TOP + 22 + Math.max(1, lastRight.length) * LEVEL_H };
  });

  $: months = (() => {
    if (!items.length) return [];
    const out = []; const d = new Date(rangeStart);
    let y = d.getUTCFullYear(), m = d.getUTCMonth() + 1;
    for (let guard = 0; guard < 60; guard++) {
      if (m > 11) { m = 0; y++; }
      const ms = Date.UTC(y, m, 1);
      if (ms > rangeEnd) break;
      out.push({ x: xOf(ms), label: new Date(ms).toLocaleDateString(locale(lang), { month: 'short', year: 'numeric', timeZone: 'UTC' }) });
      m++;
    }
    return out;
  })();
  $: todayX = (toMs(today) >= rangeStart && toMs(today) <= rangeEnd) ? xOf(toMs(today)) : null;

  // ── Tooltip ──
  // Fuera de la caja con desplazamiento y con posición fija respecto a la ventana: dentro
  // de un contenedor con overflow-x, el tooltip quedaría recortado.
  let active = null;               // { item, pos }
  let pinned = false;
  function place(el) {
    const r = el.getBoundingClientRect();
    const W = window.innerWidth, H = window.innerHeight, tw = Math.min(300, W - 24);
    const left = Math.min(Math.max(r.left + r.width / 2 - 30, 12), W - tw - 12);
    return r.bottom + 230 < H ? `left:${left}px; top:${r.bottom + 10}px` : `left:${left}px; bottom:${H - r.top + 10}px`;
  }
  function show(item, e) { if (!pinned) active = { item, pos: place(e.currentTarget) }; }
  function hide() { if (!pinned) active = null; }
  function toggle(item, e) {
    if (active && active.item.key === item.key && pinned) { pinned = false; active = null; return; }
    active = { item, pos: place(e.currentTarget) }; pinned = true;
  }
  function close() { pinned = false; active = null; }
  function onKey(e) { if (e.key === 'Escape') close(); }
  // Un toque fuera del tooltip fijado lo cierra (en el móvil no hay «salir del ratón»).
  function onDocClick(e) {
    if (!pinned) return;
    const el = e.target;
    if (el && el.closest && (el.closest('.tl-tip') || el.closest('.tl-mark'))) return;
    close();
  }

  // ── Archivo: imprimir / PDF y calendario ──
  const esc = (s) => String(s || '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  function printDoc() {
    const w = window.open('', '_blank');
    if (!w) return;
    const groups = PHASES.filter((p) => items.some((m) => m.phase === p)).map((p) => `
      <h2>${esc(t.phase[p])}</h2>
      <table><thead><tr><th>${t.date}</th><th>${t.milestone}</th><th>${t.state}</th></tr></thead><tbody>
      ${items.filter((m) => m.phase === p).map((m) => `<tr>
        <td class="d">${esc(fmtRange(m, lang))}</td>
        <td><strong>${esc(m.title)}</strong>${m.client_action ? ` <span class="c">★ ${esc(t.clientShort)}</span>` : ''}${m.desc ? `<br><span class="x">${esc(m.desc)}</span>` : ''}${m.media_url ? `<br><a href="${esc(m.media_url)}">${esc(m.media_url)}</a>` : ''}</td>
        <td>${esc(t.status[m.status])}</td></tr>`).join('')}
      </tbody></table>`).join('');
    w.document.write(`<!doctype html><html lang="${lang}"><head><meta charset="utf-8"><title>${esc(t.title)} · ${esc(projectRef)}</title>
      <style>body{font:14px/1.45 system-ui,Arial,sans-serif;color:#222;margin:32px}h1{font-size:22px;margin:0 0 4px}h2{font-size:16px;margin:26px 0 8px}
      .meta{color:#666;font-size:12px}table{width:100%;border-collapse:collapse}th,td{text-align:left;vertical-align:top;border-bottom:1px solid #ddd;padding:7px 8px}
      th{font-size:12px;color:#555}.d{white-space:nowrap;width:1%}.c{color:#b35c00;font-size:12px}.x{color:#555}a{color:#2f6fb3;word-break:break-all}
      @media print{body{margin:12mm}}</style></head><body>
      <h1>${esc(t.title)}</h1><p class="meta">${esc(projectTitle)}${projectRef ? ' · ' + esc(projectRef) : ''}${fairName ? ' · ' + esc(fairName) : ''} · Standarte · ${t.generated} ${esc(fmt(today, lang))}</p>
      <p class="meta">${esc(t.estimated)}</p>${groups}
      <script>window.onload=function(){window.print()}<\/script></body></html>`);
    w.document.close();
  }
  function icsDoc() {
    const icsEsc = (s) => String(s || '').replace(/\\/g, '\\\\').replace(/;/g, '\\;').replace(/,/g, '\\,').replace(/\r?\n/g, '\\n');
    const stamp = new Date().toISOString().replace(/[-:]/g, '').replace(/\.\d+/, '');
    const ev = items.map((m, i) => [
      'BEGIN:VEVENT',
      `UID:${(m.id || 'm' + i)}-${projectRef.replace(/\W+/g, '')}@standarte.es`,
      `DTSTAMP:${stamp}`,
      `DTSTART;VALUE=DATE:${m.start.replace(/-/g, '')}`,
      `DTEND;VALUE=DATE:${addDays(m.end || m.start, 1).replace(/-/g, '')}`,
      `SUMMARY:${icsEsc((m.client_action ? '★ ' : '') + m.title + (projectRef ? ' · ' + projectRef : ''))}`,
      `DESCRIPTION:${icsEsc([t.phase[m.phase], t.status[m.status], m.desc, m.client_action ? t.clientAction : '', m.media_url].filter(Boolean).join('\n'))}`,
      'END:VEVENT'].join('\r\n')).join('\r\n');
    const body = `BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Standarte//Cronograma//${lang.toUpperCase()}\r\nCALSCALE:GREGORIAN\r\n${ev}\r\nEND:VCALENDAR\r\n`;
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([body], { type: 'text/calendar;charset=utf-8' }));
    a.download = `cronograma-${(projectRef || 'proyecto').replace(/[^\w-]+/g, '-').toLowerCase()}.ics`;
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 2000);
  }

  // ── Edición ──
  let evStart = '';
  let evEnd = '';
  $: if (admin && !evStart && fairStart) { evStart = fairStart; evEnd = fairEnd || fairStart; }
  let msg = '';
  let saving = false;

  function addRow() {
    const last = rows.length ? rows[rows.length - 1] : null;
    rows = [...rows, { phase: last ? last.phase : 'general', start: last ? last.start : today, end: '', title_es: '', title_en: '', desc_es: '', desc_en: '', status: 'pendiente', client_action: false, media_url: '', id: '' }];
    dirty = true;
  }
  function delRow(i) { rows = rows.filter((_, k) => k !== i); dirty = true; }

  // Propuesta a partir de la fecha del evento. Son fechas ESTIMADAS para revisar: los
  // días de montaje y los plazos de planos los fija cada recinto en su normativa.
  function propose() {
    if (!evStart) { msg = t.needDate; return; }
    if (rows.length && !confirm(t.replaceConfirm)) return;
    const F = evStart, E = (evEnd && evEnd >= evStart) ? evEnd : evStart;
    const A = approvedAt ? String(approvedAt).slice(0, 10) : preview ? addDays(today, 14) : today;   // sin aprobar: dos semanas para decidir
    const later = (a, b) => (a > b ? a : b);
    const r = (phase, start, end, es, en, des, den, opts = {}) => ({ phase, start, end: end || '', title_es: es, title_en: en, desc_es: des, desc_en: den,
      status: opts.status || 'pendiente', client_action: !!opts.client, media_url: '', id: '' });
    rows = [
      r('general', A, '', 'Aprobación del presupuesto', 'Quote approved', 'Punto de partida del proyecto.', 'Starting point of the project.', preview ? { client: true } : { status: 'hecho' }),
      r('general', later(addDays(A, 7), today), '', 'Contrato y anticipo', 'Contract and advance payment', 'Firma del contrato y pago del anticipo según la forma de pago acordada.', 'Contract signature and advance payment as agreed.', { client: true }),
      r('diseno', later(addDays(A, 10), today), '', 'Planos técnicos definitivos', 'Final technical drawings', 'Planta, alzados y detalles constructivos para su validación.', 'Floor plan, elevations and construction details for your sign-off.', { client: true }),
      r('diseno', addDays(F, -45), '', 'Documentación al recinto', 'Documents to the venue', 'Envío de planos y documentación técnica al organizador o al recinto para su aprobación. Fecha estimada: el plazo real lo fija la normativa de cada feria.', 'Drawings and technical documents sent to the organiser or venue for approval. Estimated date: the actual deadline is set by each show’s rules.'),
      r('contenido', addDays(F, -30), '', 'Artes finales de gráfica', 'Final graphic artwork', 'Necesitamos los archivos definitivos de la gráfica (logos, imágenes, textos) para producirla a tiempo.', 'We need the final graphic files (logos, images, copy) to produce them in time.', { client: true }),
      r('contenido', addDays(F, -21), '', 'Contenidos multimedia: versión final', 'Multimedia content: final version', 'Versión final de vídeos y animaciones para su aprobación antes de la prueba en taller.', 'Final version of videos and animations for your approval before the workshop test.', { client: true }),
      r('taller', addDays(F, -28), addDays(F, -12), 'Fabricación en taller', 'Workshop manufacturing', 'Producción de estructuras, carpintería y acabados en nuestro taller. Le enviaremos fotos o vídeos cortos al completar cada etapa.', 'Manufacturing of structures, joinery and finishes in our workshop. We will send you photos or short videos as each stage is completed.'),
      r('taller', addDays(F, -11), addDays(F, -8), 'Premontaje y pruebas en taller', 'Pre-assembly and tests in the workshop', 'Montaje previo del stand en taller y prueba conjunta de iluminación y multimedia.', 'Trial assembly of the stand in the workshop and joint test of lighting and multimedia.', { client: true }),
      r('taller', addDays(F, -5), '', 'Embalaje y carga', 'Packing and loading', 'Embalaje de piezas y carga para el transporte al recinto.', 'Packing and loading for transport to the venue.'),
      r('in_situ', addDays(F, -3), '', 'Entrega en el recinto', 'Delivery to the venue', 'Llegada del material al recinto en la franja de montaje asignada.', 'Material arrives at the venue in the assigned build-up slot.'),
      r('in_situ', addDays(F, -3), addDays(F, -2), 'Montaje e instalación', 'Build-up and installation', 'Montaje del stand, electricidad, iluminación y multimedia. Fechas estimadas: dependen del calendario de montaje del recinto.', 'Stand build-up, electrics, lighting and multimedia. Estimated dates: they depend on the venue’s build-up schedule.'),
      r('in_situ', addDays(F, -1), '', 'Pruebas, recorrido final y entrega', 'Tests, final walkthrough and handover', 'Prueba de todos los equipos, recorrido con usted y entrega del stand terminado.', 'All equipment tested, walkthrough with you and handover of the finished stand.', { client: true }),
      r('in_situ', F, E, fairName || 'Feria', fairName || 'Show', 'Días de celebración del evento.', 'Show days.'),
      r('in_situ', addDays(E, 1), '', 'Desmontaje', 'Dismantling', 'Desmontaje y retirada del stand en el plazo que fije el recinto.', 'Dismantling and removal of the stand within the venue’s deadline.')
    ];
    dirty = true; msg = '';
  }

  async function save() {
    saving = true; msg = '';
    const payload = rows.map((m) => ({ phase: m.phase, start: m.start, end: m.end || '', title_es: m.title_es, title_en: m.title_en,
      desc_es: m.desc_es, desc_en: m.desc_en, status: m.status, client_action: m.client_action, media_url: m.media_url }));
    let r;
    try { r = await adminAction(token, 'save_milestones', { milestones: JSON.stringify(payload) }); } catch (e) { r = { ok: false }; }
    saving = false;
    if (r && r.ok) { msg = t.saved; dirty = false; await reload(); }
    else msg = `${t.err}: ${(r && t.errs[r.error]) || (r && r.error) || 'error'}${r && r.item ? ' ' + r.item : ''}`;
  }
</script>

<svelte:window on:keydown={onKey} on:scroll|passive={close} on:resize={close} on:click={onDocClick} />

<section class="tl" aria-labelledby="tl-h">
  <div class="tl-head">
    <h2 class="tl-h2" id="tl-h">{t.title}</h2>
    {#if items.length}
      <div class="tl-actions">
        <button type="button" class="tl-btn" on:click={printDoc}>⎙ {t.print}</button>
        <button type="button" class="tl-btn" on:click={icsDoc}>📅 {t.ics}</button>
      </div>
    {/if}
  </div>

  {#if !items.length}
    {#if !admin}<p class="tl-empty">{t.empty}</p>{/if}
  {:else}
    <p class="tl-intro">{t.intro} <span class="tl-est">{t.estimated}</span></p>

    <div class="tl-summary">
      {#if nextItem}
        <div class="tl-chip"><span class="tl-chip-k">{t.next}</span><strong>{nextItem.title}</strong> · {fmtRange(nextItem, lang)}{#if nextItem.start >= today}{' · '}{t.inDays(Math.round((toMs(nextItem.start) - toMs(today)) / DAY))}{/if}</div>
      {/if}
      {#if !preview}<div class="tl-chip" class:tl-chip-warn={pendingClient > 0}>{pendingClient ? '★ ' + t.pendingApprovals(pendingClient) : '✓ ' + t.noApprovals}</div>
      {:else if pendingClient}<div class="tl-chip">★ {t.previewApprovals(pendingClient)}</div>{/if}
      {#if daysToFair !== null && fairName}<div class="tl-chip">{t.toFair(daysToFair, fairName)}</div>{/if}
    </div>

    <div class="tl-legend" aria-hidden="true">
      <span><i class="tl-dot hecho"></i>{t.status.hecho}</span>
      <span><i class="tl-dot en_curso"></i>{t.status.en_curso}</span>
      <span><i class="tl-dot pendiente"></i>{t.status.pendiente}</span>
      <span><i class="tl-star">★</i>{t.clientShort}</span>
    </div>

    <div class="tl-scroll" bind:clientWidth={cw} on:scroll|passive={close}>
      <div class="tl-inner" style="width:{innerW}px">
        <div class="tl-axis">
          {#each months as mo}
            <span class="tl-month" style="left:{mo.x}px">{mo.label}</span>
          {/each}
        </div>
        {#if todayX !== null}
          <div class="tl-today" style="left:{todayX}px"><span>{t.today}</span></div>
        {/if}
        {#each lanes as lane}
          <div class="tl-lane" style="height:{lane.height}px; --c:{PHASE_COLOR[lane.phase]}">
            <span class="tl-lane-name">{t.phase[lane.phase]}</span>
            <div class="tl-line"></div>
            {#each lane.list as m (m.key)}
              {#if m.w}
                <span class="tl-bar" class:hecho={m.status === 'hecho'} style="left:{m.x}px; width:{Math.max(m.w, 10)}px"></span>
              {/if}
              <button type="button" class="tl-mark {m.status}" class:tl-mark-client={m.client_action}
                style="left:{m.x}px"
                aria-label="{m.title} · {fmtRange(m, lang)} · {t.status[m.status]}{m.client_action ? ' · ' + t.clientAction : ''}"
                aria-expanded={active && active.item.key === m.key}
                on:mouseenter={(e) => show(m, e)} on:mouseleave={hide}
                on:focus={(e) => show(m, e)} on:blur={hide}
                on:click={(e) => toggle(m, e)}>
                {#if m.status === 'hecho'}✓{/if}
              </button>
              <div class="tl-label" style="left:{m.x}px; top:{LANE_TOP + 22 + m.level * LEVEL_H}px">
                <span class="tl-label-t">{#if m.client_action}<b class="tl-star">★</b> {/if}{m.title}</span>
                <span class="tl-label-d">{fmtRange(m, lang)}</span>
              </div>
            {/each}
          </div>
        {/each}

      </div>
    </div>
    {#if innerW > cw + 4}<p class="tl-swipe">{t.swipe}</p>{/if}
    {#if active}
      {@const m = active.item}
      <div class="tl-tip" role="tooltip" style="{active.pos}; --c:{PHASE_COLOR[m.phase]}">
        <p class="tl-tip-phase">{t.phase[m.phase]} · <span class="tl-tip-st {m.status}">{t.status[m.status]}</span></p>
        <p class="tl-tip-t">{m.title}</p>
        <p class="tl-tip-d">{fmtRange(m, lang)}</p>
        {#if m.desc}<p class="tl-tip-x">{m.desc}</p>{/if}
        {#if m.client_action}<p class="tl-tip-c">★ {t.clientAction}</p>{/if}
        {#if m.media_url}<p><a href={m.media_url} target="_blank" rel="noopener">{t.media} ↗</a></p>{/if}
      </div>
    {/if}


    <details class="tl-listbox">
      <summary>{t.list}</summary>
      {#each lanes as lane}
        <h3 class="tl-list-h" style="--c:{PHASE_COLOR[lane.phase]}">{t.phase[lane.phase]}</h3>
        <ul class="tl-list">
          {#each lane.list as m (m.key)}
            <li>
              <span class="tl-list-d">{fmtRange(m, lang)}</span>
              <span class="tl-list-b"><strong>{m.title}</strong> <span class="tl-tip-st {m.status}">{t.status[m.status]}</span>{#if m.client_action} <span class="tl-tip-c">★ {t.clientShort}</span>{/if}
                {#if m.desc}<br /><span class="tl-list-x">{m.desc}</span>{/if}
                {#if m.media_url}<br /><a href={m.media_url} target="_blank" rel="noopener">{t.media} ↗</a>{/if}</span>
            </li>
          {/each}
        </ul>
      {/each}
    </details>
  {/if}

  {#if admin}
    <div class="tl-edit">
      <h3 class="tl-edit-h">✎ {t.editTitle}</h3>
      <div class="tl-propose">
        <label><span>{t.eventStart}</span><input type="date" bind:value={evStart} /></label>
        <label><span>{t.eventEnd}</span><input type="date" bind:value={evEnd} /></label>
        <button type="button" class="tl-btn" on:click={propose}>{t.propose}</button>
        <p class="tl-hint">{t.proposeHint}</p>
      </div>
      {#each rows as m, i}
        <div class="tl-row" style="--c:{PHASE_COLOR[m.phase] || '#999'}">
          <div class="tl-row-grid">
            <label><span>{t.fPhase}</span>
              <select bind:value={m.phase} on:change={touch}>{#each PHASES as p}<option value={p}>{t.phase[p]}</option>{/each}</select></label>
            <label><span>{t.fStart}</span><input type="date" bind:value={m.start} on:input={touch} /></label>
            <label><span>{t.fEnd}</span><input type="date" bind:value={m.end} min={m.start} on:input={touch} /></label>
            <label><span>{t.fStatus}</span>
              <select bind:value={m.status} on:change={touch}>{#each ['pendiente', 'en_curso', 'hecho'] as s}<option value={s}>{t.status[s]}</option>{/each}</select></label>
            <label class="tl-check"><input type="checkbox" bind:checked={m.client_action} on:change={touch} /> {t.fClient}</label>
            <label class="tl-wide"><span>{t.fTitleEs}</span><input bind:value={m.title_es} on:input={touch} maxlength="120" /></label>
            <label class="tl-wide"><span>{t.fTitleEn}</span><input bind:value={m.title_en} on:input={touch} maxlength="120" /></label>
            <label class="tl-wide"><span>{t.fDescEs}</span><textarea rows="2" bind:value={m.desc_es} on:input={touch} maxlength="600"></textarea></label>
            <label class="tl-wide"><span>{t.fDescEn}</span><textarea rows="2" bind:value={m.desc_en} on:input={touch} maxlength="600"></textarea></label>
            <label class="tl-full"><span>{t.fMedia}</span><input type="url" bind:value={m.media_url} on:input={touch} placeholder="https://" /></label>
          </div>
          <button type="button" class="tl-del" on:click={() => delRow(i)}>{t.del}</button>
        </div>
      {/each}
      <div class="tl-edit-actions">
        <button type="button" class="tl-btn" on:click={addRow}>{t.add}</button>
        <button type="button" class="tl-btn tl-btn-main" on:click={save} disabled={saving}>{saving ? t.saving : t.save}</button>
        {#if dirty}<span class="tl-dirty">{t.unsaved}</span>{/if}
        {#if msg}<span class="tl-msg">{msg}</span>{/if}
      </div>
    </div>
  {/if}
</section>

<style>
  .tl { margin: 0; }
  .tl-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; }
  .tl-h2 { margin: 0; font-size: 22px; }
  .tl-actions { display: flex; gap: 8px; flex-wrap: wrap; }
  .tl-btn { border: 1px solid #cfcabd; background: #fff; border-radius: 999px; padding: 7px 14px; font: inherit; font-size: 13px; cursor: pointer; color: #222; }
  .tl-btn:hover { background: #f4f1e8; }
  .tl-btn-main { background: #ffc400; border-color: #e0ac00; font-weight: 700; }
  .tl-intro { margin: 10px 0 12px; font-size: 14px; color: #444; }
  .tl-est { color: #777; }
  .tl-empty { color: #666; font-size: 14px; }
  .tl-summary { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 12px; }
  .tl-chip { background: #f4f1e8; border-radius: 10px; padding: 8px 12px; font-size: 13px; color: #333; }
  .tl-chip-k { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #777; }
  .tl-chip-warn { background: #fff3e0; color: #8a4b00; font-weight: 600; }
  .tl-legend { display: flex; flex-wrap: wrap; gap: 14px; font-size: 12px; color: #555; margin: 0 0 8px; }
  .tl-legend span { display: inline-flex; align-items: center; gap: 6px; }
  .tl-dot { width: 12px; height: 12px; border-radius: 50%; display: inline-block; border: 2px solid #555; background: #fff; }
  .tl-dot.hecho { background: #555; }
  .tl-dot.en_curso { background: #fff; box-shadow: 0 0 0 3px rgba(255, 196, 0, .7); }
  .tl-star { color: #d97800; font-style: normal; }

  .tl-scroll { overflow-x: auto; overflow-y: visible; border: 1px solid #e6e1d4; border-radius: 12px; background: #fff; -webkit-overflow-scrolling: touch; }
  .tl-inner { position: relative; padding: 26px 0 8px; min-height: 120px; }
  .tl-axis { position: absolute; top: 0; left: 0; right: 0; height: 24px; border-bottom: 1px solid #eee; }
  .tl-month { position: absolute; top: 5px; font-size: 11px; color: #888; padding-left: 4px; border-left: 1px solid #e3e3e3; height: 18px; white-space: nowrap; text-transform: capitalize; }
  .tl-today { position: absolute; top: 0; bottom: 0; width: 0; border-left: 2px dashed #e53935; z-index: 5; pointer-events: none; }
  .tl-today span { position: absolute; top: 3px; left: 3px; font-size: 10px; font-weight: 700; color: #e53935; background: #fff; padding: 1px 4px; border-radius: 3px; z-index: 6; }
  .tl-lane { position: relative; border-bottom: 1px solid #f0ede4; }
  .tl-lane-name { position: sticky; left: 0; display: inline-block; margin: 6px 0 0 8px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--c); background: rgba(255,255,255,.9); padding: 1px 6px; border-radius: 4px; z-index: 3; }
  .tl-line { position: absolute; left: 0; right: 0; top: 37px; height: 2px; background: color-mix(in srgb, var(--c) 25%, #fff); }
  .tl-bar { position: absolute; top: 33px; height: 10px; border-radius: 6px; background: color-mix(in srgb, var(--c) 45%, #fff); }
  .tl-bar.hecho { background: var(--c); }
  .tl-mark { position: absolute; top: 29px; margin-left: -9px; width: 18px; height: 18px; border-radius: 50%; border: 3px solid var(--c); background: #fff; padding: 0; cursor: pointer; z-index: 4; color: #fff; font-size: 11px; line-height: 12px; font-weight: 900; }
  .tl-mark.hecho { background: var(--c); }
  .tl-mark.en_curso { box-shadow: 0 0 0 4px rgba(255, 196, 0, .75); animation: tl-pulse 1.8s ease-in-out infinite; }
  .tl-mark-client { outline: 2px solid #d97800; outline-offset: 2px; }
  .tl-mark:focus-visible { outline: 3px solid #222; outline-offset: 3px; }
  @keyframes tl-pulse { 50% { box-shadow: 0 0 0 7px rgba(255, 196, 0, .25); } }
  @media (prefers-reduced-motion: reduce) { .tl-mark.en_curso { animation: none; } }
  .tl-label { position: absolute; width: 140px; font-size: 12px; line-height: 1.25; pointer-events: none; }
  .tl-label-t { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; color: #222; font-weight: 600; }
  .tl-label-d { display: block; color: #777; font-size: 11px; margin-top: 2px; }
  .tl-tip { position: fixed; width: 300px; max-width: calc(100vw - 48px); background: #1f1f1d; color: #f3f3f0; border-radius: 10px; padding: 12px 14px; font-size: 13px; line-height: 1.45; z-index: 10; box-shadow: 0 8px 28px rgba(0,0,0,.25); border-top: 4px solid var(--c); }
  .tl-tip p { margin: 0 0 6px; }
  .tl-tip p:last-child { margin-bottom: 0; }
  .tl-tip-phase { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: #bbb; }
  .tl-tip-t { font-weight: 700; font-size: 15px; }
  .tl-tip-d { color: #ddd; }
  .tl-tip-c { color: #ffb74d; font-weight: 600; }
  .tl-tip a { color: #ffd54f; }
  .tl-tip-st { font-size: 11px; font-weight: 700; border-radius: 999px; padding: 1px 7px; background: #e0e0e0; color: #333; }
  .tl-tip-st.hecho { background: #c8e6c9; color: #1b5e20; }
  .tl-tip-st.en_curso { background: #ffe082; color: #6d4c00; }
  .tl-swipe { font-size: 12px; color: #888; margin: 6px 0 0; text-align: right; }

  .tl-listbox { margin-top: 14px; font-size: 14px; }
  .tl-listbox summary { cursor: pointer; font-weight: 600; color: #333; }
  .tl-list-h { font-size: 14px; margin: 14px 0 6px; color: var(--c); }
  .tl-list { list-style: none; margin: 0; padding: 0; }
  .tl-list li { display: flex; gap: 14px; padding: 7px 0; border-bottom: 1px solid #eee; }
  .tl-list-d { flex: 0 0 150px; color: #666; font-size: 13px; }
  .tl-list-x { color: #555; font-size: 13px; }
  .tl-list .tl-tip-c { color: #b35c00; font-size: 12px; }

  .tl-edit { margin-top: 22px; padding: 16px; border: 2px dashed #e0ac00; border-radius: 12px; background: #fffdf5; }
  .tl-edit-h { margin: 0 0 10px; font-size: 16px; }
  .tl-propose { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px; margin-bottom: 14px; }
  .tl-propose label, .tl-row-grid label { display: flex; flex-direction: column; gap: 3px; font-size: 12px; color: #555; }
  .tl-hint { flex-basis: 100%; margin: 0; font-size: 12px; color: #777; }
  .tl-row { position: relative; border-left: 4px solid var(--c); background: #fff; border-radius: 8px; padding: 10px 12px; margin-bottom: 10px; box-shadow: 0 1px 2px rgba(0,0,0,.05); }
  .tl-row-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 8px; }
  .tl-row-grid input, .tl-row-grid select, .tl-row-grid textarea, .tl-propose input { font: inherit; font-size: 13px; padding: 6px 8px; border: 1px solid #d6d1c4; border-radius: 6px; background: #fff; }
  .tl-wide { grid-column: span 2; }
  .tl-full { grid-column: 1 / -1; }
  .tl-check { flex-direction: row !important; align-items: center; gap: 6px !important; align-self: end; }
  .tl-del { position: absolute; top: 8px; right: 10px; border: 0; background: none; color: #c62828; cursor: pointer; font-size: 12px; }
  .tl-edit-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
  .tl-dirty { color: #b35c00; font-size: 13px; font-weight: 600; }
  .tl-msg { font-size: 13px; }
  @media (max-width: 640px) {
    .tl-wide { grid-column: 1 / -1; }
    .tl-list li { flex-direction: column; gap: 2px; }
    .tl-list-d { flex-basis: auto; }
  }
</style>
