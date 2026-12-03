<script>
  // Presentación de un proyecto de cliente (zona privada).
  // - Modo cliente: lee, comenta y envía.
  // - Modo edición (admin=true): la misma página se vuelve editable in situ
  //   (títulos, memoria, incluye/excluye, presupuesto, media con arrastrar y
  //   soltar, respuestas, pagado) usando el endpoint PHP con la service key.
  import { createEventDispatcher, onMount } from 'svelte';
  import { BRAND } from '$lib/brand.js';
  import { adminAction, adminUpload, notifySend, toggleClientOption, approveProject, saveBilling, saveFairPanel, saveTestimonial } from '$lib/clientProject.js';
  import ProjectDocs from '$lib/components/ProjectDocs.svelte';
  import ProjectTimeline from '$lib/components/ProjectTimeline.svelte';
  import RichEditor from '$lib/components/RichEditor.svelte';
  import { paymentAccounts, paymentAccountById, paymentAccountByIban } from '$lib/paymentAccounts.js';
  const dispatch = createEventDispatcher();

  export let data;
  export let role = 'client';      // 'client' | 'internal'
  export let busy = false;
  export let sent = false;
  export let admin = false;        // modo edición interno
  export let token = '';
  export let reload = async () => {};  // recarga los datos desde Supabase

  // El idioma sale del componente (bind:lang) para que la página que lo envuelve —con
  // sus estados de carga y el acceso interno— hable el mismo que el proyecto.
  export let lang = 'es';
  let lightbox = null;
  let drafts = {};
  let saving = false;
  let uploading = false;
  let dragOver = false;
  let adminMsg = '';

  const t = {
    es: { guaranteeAria: 'Sistema de Proyecto Auditado', langAria: 'idioma', moveUp: 'Subir en el orden', moveDown: 'Bajar en el orden', playVideo: 'Reproducir vídeo', errGeneric: 'Error', errOrder: 'No se pudo guardar el orden.', errNotify: 'No se pudo avisar al cliente.', errUploading: 'Error subiendo', errDriveUrl: 'Enlace de Google Drive no válido.', errDriveLink: 'No se pudo enlazar el archivo.', upErrUnauthorized: 'Sesión caducada. Recarga la página y vuelve a entrar en modo edición.', upErrServerLimit: 'El archivo supera el límite de subida del servidor.', upErrTooBig: 'El archivo supera los 100 MB permitidos.', upErrTooBigPost: 'El archivo es demasiado grande para subirlo de una vez.', upErrBadMime: 'Formato no admitido (usa imagen, vídeo o .glb).', upErrPartial: 'La subida se interrumpió; inténtalo de nuevo.', upErrStorage: 'No se pudo guardar en el almacenamiento.', interlocutor: 'Interlocutor', media: 'Propuesta gráfica', inclusive: '(incluido, hasta las 24:00)', synopsis: 'Sinopsis', synopsisPh: 'Sinopsis del proyecto: qué es, para quién y qué lo hace especial…', memoria: 'Memoria de producción', includes: 'Este presupuesto incluye', excludes: 'Este presupuesto no incluye', budget: 'Presupuesto', concept: 'Concepto', amount: 'Importe', base: 'Base imponible', iva: 'IVA (21%)', irpf: 'IRPF (−15%)', total: 'TOTAL', account: 'Cuenta de ingreso', paid: 'PAGADO', ref: 'Ref', commentPh: 'Escribe un comentario…', replyPh: 'Responder al cliente…', comment: 'Comentar', reply: 'Responder', noComments: 'Sin comentarios todavía.', send: 'Enviar comentarios', sentClient: 'Comentarios enviados. Hemos avisado al equipo de Standarte.', sentInternal: 'Aviso enviado al cliente.', image: 'Imagen', video: 'Vídeo', model: 'Modelo 3D', client: 'Cliente', team: 'Standarte', viewModel: 'Ver modelo 3D interactivo', edit: 'Modo edición', save: 'Guardar cambios', notify: 'Avisar al cliente', drop: 'Arrastra aquí imágenes, vídeos o un .glb (o haz clic)', addLine: 'Añadir concepto', optional: 'Opcional', optInactive: 'no incluido', optionalToggle: 'Activar o desactivar esta opción (si está activada, suma al total)', optionalHint: 'Marca para dar de alta el concepto como opcional: se muestra con su importe pero solo suma cuando se active.', optionalClient: 'Marque esta casilla para incluir la opción en su presupuesto; desmárquela para dejarla fuera', optLocked: 'Las opciones no se pueden cambiar en un proyecto aprobado o paralizado: contacte con su interlocutor.', del: 'Eliminar', saved: 'Cambios guardados.', offerNotified: 'Guardado. Hemos avisado al cliente de la nueva fecha de la oferta.', validNotified: 'Guardado. Hemos avisado al cliente de la nueva validez de la propuesta.', datesNotified: 'Guardado. Hemos avisado al cliente de las nuevas fechas.', priceNotified: 'Guardado. El precio ha bajado y hemos avisado al cliente del mejor precio.', titlePh: 'Título del proyecto', event: 'Evento', eventPh: 'Relaciona el proyecto con una feria o congreso…', eventNone: 'Sin evento asociado', eventClear: 'quitar', memoriaPh: 'Memoria de producción…', accountPh: 'IBAN / cuenta de ingreso', bicPh: 'BIC / SWIFT del banco', pausedTitle: 'Proyecto paralizado', pausedLabel: 'Paralizar proyecto', pausedReasonLabel: 'Motivo', pausedReasonPh: 'Motivo (p. ej., falta de pago)…', pausedClientNote: 'Este proyecto está temporalmente paralizado. Para reactivarlo, contacta con nosotros.', validUntil: 'Propuesta válida hasta el', proposalExpired: 'propuesta caducada', proposalExpiredNote: 'La propuesta ha caducado: contacta con nosotros para renovarla.', payTerms: 'Forma de pago', payTermsPh: 'Forma de pago (texto libre)…', paySplit: 'Reparto de la facturación', paySplitPh: '100  ·  50/50  ·  70/30  ·  80/20', paySplitHint: 'Esto es lo que manda: con estos porcentajes se redacta la cláusula de pago del CONTRATO y se emiten las FACTURAS. «100» = un pago único por adelantado y una sola factura. Dos tramos que sumen 100 (p. ej. 50/50) = anticipo y resto a la entrega, dos facturas. Vacío: 80/20. El texto de arriba es opcional: si lo escribes, el contrato lo añade detrás de su cláusula de pago, y si contradice a estos porcentajes el contrato no se emite.', badSplit: 'NO GUARDADO:', validUntilLabel: 'Propuesta válida hasta', sessionExpired: 'Sesión caducada: entra de nuevo con «acceso interno» y repite el último cambio.', taxesTitle: 'Impuestos', applyIva: 'Aplicar IVA (suma a la base)', applyIrpf: 'Aplicar IRPF (resta a la base)', totalUsd: 'Total en dólares (USD)', taxHint: 'Desactívalos para clientes extranjeros, o ajusta el porcentaje si facturas desde una sucursal en otro país. Por defecto: IVA 21%, IRPF 15%.', linesHint: '(una por línea)', driveTitle: 'O enlaza desde Google Drive', driveHint: 'El archivo debe estar compartido como «Cualquiera con el enlace».', driveUrlPh: 'Pega el enlace de Google Drive…', driveTitlePh: 'Título (opcional)', driveAdd: 'Enlazar', subtotal: 'Subtotal', promptDiscount: 'Descuento por pronta decisión', until: 'hasta el', expired: 'caducado', discAmountPh: 'Importe del descuento (€)', discLabelPh: 'Texto del descuento (opcional)', discHint: 'Se resta entera de la base imponible hasta la fecha límite; después se reduce 1.000 € por semana transcurrida hasta extinguirse, y la fecha que ve el cliente avanza una semana con cada reducción.', mediaDescLabel: 'Descripción (solo en la ampliada)', mediaDescPh: 'Descripción breve del archivo…', clientEmail: 'Email del cliente (para los avisos; varios separados por comas)', clientEmailPh: 'compras@empresa.com, marketing@empresa.com', approve: 'Aprobar proyecto', approveWithOffer: 'Aprobar proyecto con oferta', testimonialPh: '¿Una frase sobre cómo fue trabajar con nosotros? (opcional, la usaríamos con tu permiso)', approved: 'APROBADO', approvedOn: 'Aprobado el', payTitle: 'Datos para el ingreso', subject: 'Asunto', beneficiary: 'Beneficiario', owner: 'titular de Standarte', billingTitle: 'Datos para la factura', razon: 'Razón social', cif: 'CIF', address: 'Dirección', postal: 'Código postal', city: 'Ciudad', country: 'País', saveBilling: 'Guardar datos de facturación', billingSaved: 'Datos guardados. Gracias.', panelTitle: 'Acceso al panel de la feria', panelIntro: 'El organizador de la feria da a cada expositor un panel de control donde se contratan la electricidad, el rigging, el agua, el mobiliario y el resto de servicios. Si nos dejas el acceso, lo tramitamos nosotros.', panelPending: 'Pendiente. En cuanto tengas el acceso, pégalo aquí. Si tu feria no trabaja con panel, déjalo en blanco y dínoslo.', panelUrl: 'URL del panel', panelUser: 'Usuario', panelPass: 'Contraseña', panelShow: 'Mostrar', panelHide: 'Ocultar', savePanel: 'Guardar acceso al panel', panelSaved: 'Acceso guardado. Gracias.', panelStored: 'guardado', panelPrivacy: 'Por seguridad, una vez guardado solo lo ve nuestro equipo: no vuelve a mostrarse en esta página.', panelKeepPh: 'Déjalo en blanco para no cambiarlo', genContract: 'Generar contrato', regenContract: '↻ Regenerar contrato', genContractAnnex: 'Anexo:', genContractHint: 'Con los datos de facturación completos ya se puede emitir el contrato: se genera el PDF con los datos del cliente y los nuestros, se guarda en la Documentación y se le envía. Si ya hay uno emitido, el botón lo REGENERA con las imágenes y los datos que el proyecto tiene ahora (el anexo lleva las seis primeras imágenes, en su orden) y el nuevo sustituye al anterior.', genContractConfirm: 'Vas a EMITIR EL CONTRATO: se genera el PDF, se guarda en la Documentación del proyecto y se envía al cliente por correo.', genContractPay: 'Cláusula de pago que llevará (sale del reparto de pago del proyecto):', genContractWarn: 'OJO:', genContractReplaces: 'SUSTITUYE al contrato ya emitido', genContractReplacesTail: 'sale de la Documentación, y el contrato nuevo y su correo le dicen al cliente que queda sin efecto', genContractSigned: '(que consta como CURSADO: firmado y devuelto)', genContractTo: 'Se enviará a:', genContractAsk: '¿Es correcto? Aceptar = emitir y enviar.', genContractPayOk: 'Forma de pago:', genContractReplaced: 'Sustituye a', genContractOk: 'Contrato emitido con el sello', genContractSent: 'y enviado a', genContractFail: 'No se ha podido emitir el contrato:', invTitle: 'Facturas', invSingle: 'Factura única (100 % por anticipado)', invOne: 'Factura 1', invTwo: 'Factura 2', invNumberPh: 'Número de factura (p. ej. 2026-014)', genInvoice: 'Generar factura', genInvoiceNeedNumber: 'Escribe antes el número de la factura.', genInvoiceConfirm: '¿Emitir la factura con el número', genInvoiceConfirm2: '? Se genera el PDF, se guarda en la Documentación y se envía al cliente.', genInvoiceOk: 'Factura emitida con el número', genInvoiceFail: 'No se ha podido emitir la factura:', invSplitIs: 'Reparto:', invTwoLocked: 'La Factura 2 se emite cuando la 1 esté cursada (cobrada).', invExtraTitle: 'Factura EXTRA (no prevista en el reparto)', invExtraHint: 'Para un cargo que no estaba en el presupuesto aprobado, por ejemplo un extra pedido después de pagar. Escribe el número de la serie, el concepto y el importe SIN impuestos. Los impuestos son los mismos que llevó la última factura del proyecto. La factura se guarda en la Documentación y se envía al cliente con copia a Javier.', taxFromInvoice: 'Impuestos de esta factura: {t}, igual que en la factura {n}.', taxFromProject: 'Este proyecto aún no tiene facturas: se aplicarán sus impuestos ({t}).', taxNone: 'sin IVA ni IRPF', taxIvaOnly: 'IVA {iva} %, sin IRPF', taxIrpfOnly: 'sin IVA, IRPF {irpf} %', taxBoth: 'IVA {iva} % e IRPF {irpf} %', invExtraTotal: 'total con impuestos', invConceptPh: 'Concepto (p. ej. Truss adicional con iluminación)', invAmountPh: 'Importe sin impuestos (€)', genInvoiceExtra: 'Emitir factura extra', testInvoiceExtra: 'Probar (PDF solo a Javier)', invExtraNeed: 'Escribe el número, el concepto y el importe.', invExtraBadAmount: 'Importe no reconocido: escribe 900, 900,50 o 1.200,50.', docHasInvoice: 'Es el PDF de una factura extra emitida: no se puede borrar.', docDelInvoice: 'Borrar este PDF ANULA la factura: deja de contar para el contrato y para las demás facturas, su estado vuelve a «Pendiente» para poder emitir otra, y su número queda gastado (no se reutiliza). Si ya se la había enviado al cliente, conviene emitirle una factura rectificativa. ¿Anular y borrar?', docAnnulled: 'Factura anulada:', invExtraConfirm: '¿Emitir la factura extra', invExtraConfirm2: '? Se genera el PDF, se guarda en la Documentación y se envía al cliente.', invExtraTestOk: 'Prueba enviada a', invExtraList: 'Facturas extra emitidas', extraPaid: 'cobrada', extraPending: 'pendiente de cobro', markPaid: 'Marcar cobrada', markUnpaid: 'Volver a pendiente', docsTitle: 'Documentación', docsEmpty: 'Todavía no hay documentos.', docsEmptyAdmin: 'Sube aquí el contrato y las facturas (PDF).', docAdd: 'Subir PDF', docKind: 'Tipo', docTitlePh: 'Nombre del documento (opcional)', docContract: 'Contrato', docAdvance: 'Factura de anticipo', docFinal: 'Factura final', docOther: 'Otro documento', docExtra: 'Factura extra', docDownload: 'Descargar', dlImage: 'Descargar la imagen original', docNotPdf: 'Solo se admiten archivos PDF.', docTooBig: 'El archivo supera los 20 MB.', docError: 'No se pudo subir el documento.', stContractWait: 'Pendiente de recibir el contrato de vuelta firmado', stContractDone: 'Contrato firmado por el cliente recibido', signBtn: 'Marcar como firmado', signTitle: 'El cliente ha devuelto el contrato firmado: lo marca como recibido (en el panel pasa a «Cursado»). No envía nada.', signConfirm: '¿Marcar el contrato como firmado por el cliente? No se envía nada; solo cambia su estado a «firmado recibido». Si tiene el PDF firmado, súbalo después a la Documentación con el tipo «Contrato».', unsignBtn: 'Desmarcar firmado', unsignTitle: 'Vuelve a dejar el contrato como pendiente de recibir firmado.', unsignConfirm: '¿Volver a dejar el contrato como pendiente de recibir firmado?', signError: 'No se ha podido cambiar el estado del contrato', stInvoiceWait: 'Pendiente de la recepción de transferencia', stInvoiceDone: 'Transferencia recibida', resend: 'Reenviar', resendTitle: 'Volver a enviar este documento al cliente por correo (con copia a ti)', resent: 'Reenviado a', resendError: 'No se pudo reenviar el documento.', relatedTitle: 'Sus otros proyectos', relatedIntro: 'Tiene a su disposición estas otras propuestas. Si alguna encaja mejor con lo que busca, coménteselo a su interlocutor.', relatedOpen: 'Abrir el proyecto', relatedPaused: 'paralizado', notifyNoImage: 'Ojo: este proyecto no tiene ninguna imagen, así que en los enlaces desde sus otros proyectos saldrá sin miniatura.', enHint: 'Vista en inglés: lo que no tenga texto propio en inglés muestra y guarda el español. Si cambia un texto aquí, solo cambia el inglés.', enOwn: 'Con texto propio en inglés', enConcepts: (n) => n === 1 ? '1 concepto del presupuesto' : n + ' conceptos del presupuesto', useEs: 'Usar el español en todo', useEsConfirm: 'Los textos propios en inglés se borran y el inglés vuelve a mostrar el español (y a seguirlo cuando cambie). ¿Continuar?', fieldNames: { title: 'Título', memoria: 'Memoria', synopsis: 'Sinopsis', includes: 'Incluye', excludes: 'No incluye', discLabel: 'Texto del descuento', payTerms: 'Forma de pago' }, unsaved: 'Cambios sin guardar', quotePdf: 'Descargar presupuesto (PDF)', quotePdfTitle: 'Presupuesto formal en PDF, con cada partida en su fila, para guardarlo o reenviarlo', billingWarn: 'Le recordamos que el acuerdo de descuento por pronta decisión no tendrá efecto hasta que complete los datos de facturación que faltan (razón social, CIF y dirección).', thanks: 'Gracias por su confianza. Nuestro equipo le hará llegar la factura y el contrato en breve. Un cordial saludo. El equipo de Standarte.' },
    en: { guaranteeAria: 'Audited Project System', langAria: 'language', moveUp: 'Move up in the order', moveDown: 'Move down in the order', playVideo: 'Play video', errGeneric: 'Error', errOrder: 'The new order could not be saved.', errNotify: 'The client could not be notified.', errUploading: 'Error uploading', errDriveUrl: 'Invalid Google Drive link.', errDriveLink: 'The file could not be linked.', upErrUnauthorized: 'Session expired. Reload the page and log in again to edit.', upErrServerLimit: 'The file exceeds the server upload limit.', upErrTooBig: 'The file is larger than the 100 MB allowed.', upErrTooBigPost: 'The file is too large to upload in one go.', upErrBadMime: 'Unsupported format (use an image, a video or a .glb).', upErrPartial: 'The upload was interrupted; please try again.', upErrStorage: 'The file could not be saved to storage.', interlocutor: 'Contact', media: 'Visual proposal', inclusive: '(inclusive, until midnight)', synopsis: 'Synopsis', synopsisPh: 'Project synopsis: what it is, who it is for and what makes it special…', memoria: 'Production memo', includes: 'This quote includes', excludes: 'This quote does not include', budget: 'Quote', concept: 'Item', amount: 'Amount', base: 'Taxable base', iva: 'VAT (21%)', irpf: 'IRPF (−15%)', total: 'TOTAL', account: 'Payment account', paid: 'PAID', ref: 'Ref', commentPh: 'Write a comment…', replyPh: 'Reply to the client…', comment: 'Comment', reply: 'Reply', noComments: 'No comments yet.', send: 'Send comments', sentClient: 'Comments sent. The Standarte team has been notified.', sentInternal: 'Notification sent to the client.', image: 'Image', video: 'Video', model: '3D model', client: 'Client', team: 'Standarte', viewModel: 'Open interactive 3D model', edit: 'Edit mode', save: 'Save changes', notify: 'Notify client', drop: 'Drag images, videos or a .glb here (or click)', addLine: 'Add item', optional: 'Optional', optInactive: 'not included', optionalToggle: 'Enable or disable this option (when enabled it is added to the total)', optionalHint: 'Tick to add the item as optional: it is shown with its amount but only counts once enabled.', optionalClient: 'Tick to include this option in your quote; untick to leave it out', optLocked: 'Options cannot be changed on an approved or on-hold project: please contact your Standarte contact.', del: 'Delete', saved: 'Changes saved.', offerNotified: 'Saved. The client has been notified of the new offer date.', validNotified: 'Saved. The client has been notified of the new proposal validity.', datesNotified: 'Saved. The client has been notified of the new dates.', priceNotified: 'Saved. The price went down and the client has been notified of the better price.', titlePh: 'Project title', event: 'Event', eventPh: 'Link the project to a trade fair or congress…', eventNone: 'No event linked', eventClear: 'remove', memoriaPh: 'Production memo…', accountPh: 'IBAN / payment account', bicPh: 'Bank BIC / SWIFT', pausedTitle: 'Project on hold', pausedLabel: 'Put project on hold', pausedReasonLabel: 'Reason', pausedReasonPh: 'Reason (e.g., pending payment)…', pausedClientNote: 'This project is temporarily on hold. To reactivate it, please contact us.', validUntil: 'Proposal valid until', proposalExpired: 'proposal expired', proposalExpiredNote: 'This proposal has expired: contact us to renew it.', payTerms: 'Payment terms', payTermsPh: 'Payment terms (free text)…', paySplit: 'Invoicing split', paySplitPh: '100  ·  50/50  ·  70/30  ·  80/20', paySplitHint: 'This is what rules: the CONTRACT payment clause is written and the INVOICES are issued with these percentages. «100» = a single payment in advance and one invoice. Two parts adding up to 100 (e.g. 50/50) = advance and balance on delivery, two invoices. Blank: 80/20. The text above is optional: if you write it, the contract adds it after its payment clause, and if it contradicts these percentages the contract is not issued.', badSplit: 'NOT SAVED:', validUntilLabel: 'Proposal valid until', sessionExpired: 'Session expired: log in again via “internal access” and repeat your last change.', taxesTitle: 'Taxes', applyIva: 'Apply VAT (added to the base)', applyIrpf: 'Apply IRPF (subtracted from the base)', totalUsd: 'Total in US dollars (USD)', taxHint: 'Disable them for foreign clients, or adjust the percentage if invoicing from a branch in another country. Defaults: VAT 21%, IRPF 15%.', linesHint: '(one per line)', driveTitle: 'Or link from Google Drive', driveHint: 'The file must be shared as “Anyone with the link”.', driveUrlPh: 'Paste the Google Drive link…', driveTitlePh: 'Title (optional)', driveAdd: 'Link', subtotal: 'Subtotal', promptDiscount: 'Early-decision discount', until: 'until', expired: 'expired', discAmountPh: 'Discount amount (€)', discLabelPh: 'Discount label (optional)', discHint: 'Subtracted in full from the taxable base until the deadline; afterwards it shrinks by €1,000 per elapsed week until it runs out, and the date shown to the client rolls forward one week with each reduction.', mediaDescLabel: 'Description (shown only when enlarged)', mediaDescPh: 'Short description of the file…', clientEmail: 'Client email (for notifications; several, comma-separated)', clientEmailPh: 'purchasing@company.com, marketing@company.com', approve: 'Approve project', approveWithOffer: 'Approve project with offer', testimonialPh: 'A line about how it was to work with us? (optional, used with your permission)', approved: 'APPROVED', approvedOn: 'Approved on', payTitle: 'Payment details', subject: 'Subject', beneficiary: 'Beneficiary', owner: 'Standarte owner', billingTitle: 'Billing details', razon: 'Legal name', cif: 'Tax ID (CIF)', address: 'Address', postal: 'Postal code', city: 'City', country: 'Country', saveBilling: 'Save billing details', billingSaved: 'Details saved. Thank you.', panelTitle: 'Fair exhibitor panel access', panelIntro: 'The fair organiser gives every exhibitor a control panel where electricity, rigging, water, furniture and the rest of the services are ordered. Give us the login and we take care of it.', panelPending: 'Pending. As soon as you have the login, paste it here. If your fair does not work with a panel, leave it blank and let us know.', panelUrl: 'Panel URL', panelUser: 'Username', panelPass: 'Password', panelShow: 'Show', panelHide: 'Hide', savePanel: 'Save panel access', panelSaved: 'Access saved. Thank you.', panelStored: 'saved', panelPrivacy: 'For security, once saved only our team can see it: it is not shown on this page again.', panelKeepPh: 'Leave blank to keep it', genContract: 'Generate contract', regenContract: '↻ Regenerate contract', genContractAnnex: 'Annex:', genContractHint: 'With the billing details complete the contract can now be issued: the PDF is generated with the client details and ours, saved to Documents and emailed to them. If one has already been issued, the button REGENERATES it with the images and details the project has now (the annex carries the first six images, in their order) and the new one replaces the previous one.', genContractConfirm: 'You are about to ISSUE THE CONTRACT: the PDF is generated, saved to the project Documents and emailed to the client.', genContractPay: 'Payment clause it will carry (taken from the project payment split):', genContractWarn: 'NOTE:', genContractReplaces: 'It REPLACES the contract already issued', genContractReplacesTail: 'it leaves Documents, and the new contract and its email tell the client it is void', genContractSigned: '(which is marked as COMPLETED: signed and returned)', genContractTo: 'It will be sent to:', genContractAsk: 'Is this correct? OK = issue and send.', genContractPayOk: 'Payment terms:', genContractReplaced: 'Replaces', genContractOk: 'Contract issued with stamp', genContractSent: 'and sent to', genContractFail: 'The contract could not be issued:', invTitle: 'Invoices', invSingle: 'Single invoice (100 % in advance)', invOne: 'Invoice 1', invTwo: 'Invoice 2', invNumberPh: 'Invoice number (e.g. 2026-014)', genInvoice: 'Generate invoice', genInvoiceNeedNumber: 'Type the invoice number first.', genInvoiceConfirm: 'Issue the invoice with number', genInvoiceConfirm2: '? The PDF is generated, saved to Documents and emailed to the client.', genInvoiceOk: 'Invoice issued with number', genInvoiceFail: 'The invoice could not be issued:', invSplitIs: 'Split:', invTwoLocked: 'Invoice 2 is issued once Invoice 1 is settled (paid).', invExtraTitle: 'EXTRA invoice (not in the payment split)', invExtraHint: 'For a charge that was not in the approved quote, for example an extra requested after paying. Type the number in the series, the concept and the amount WITHOUT taxes. Taxes are the same as on the project’s last invoice. The invoice is saved to Documents and emailed to the client with a copy to Javier.', taxFromInvoice: 'Taxes on this invoice: {t}, same as invoice {n}.', taxFromProject: 'This project has no invoices yet: its own taxes will apply ({t}).', taxNone: 'no VAT and no IRPF', taxIvaOnly: 'VAT {iva}%, no IRPF', taxIrpfOnly: 'no VAT, IRPF {irpf}%', taxBoth: 'VAT {iva}% and IRPF {irpf}%', invExtraTotal: 'total with taxes', invConceptPh: 'Concept (e.g. Additional truss with lighting)', invAmountPh: 'Amount before taxes (€)', genInvoiceExtra: 'Issue extra invoice', testInvoiceExtra: 'Test (PDF to Javier only)', invExtraNeed: 'Type the number, the concept and the amount.', invExtraBadAmount: 'Amount not recognised: type 900, 900.50 or 1,200.50.', docHasInvoice: 'This is the PDF of an issued extra invoice: it cannot be deleted.', docDelInvoice: 'Deleting this PDF VOIDS the invoice: it no longer counts for the contract or the other invoices, its status goes back to «Pending» so another can be issued, and its number stays used (it is not reused). If it was already sent to the client, a corrective invoice should be issued. Void and delete?', docAnnulled: 'Invoice voided:', invExtraConfirm: 'Issue the extra invoice', invExtraConfirm2: '? The PDF is generated, saved to Documents and emailed to the client.', invExtraTestOk: 'Test sent to', invExtraList: 'Extra invoices issued', extraPaid: 'paid', extraPending: 'awaiting payment', markPaid: 'Mark as paid', markUnpaid: 'Back to pending', docsTitle: 'Documents', docsEmpty: 'No documents yet.', docsEmptyAdmin: 'Upload the contract and invoices here (PDF).', docAdd: 'Upload PDF', docKind: 'Type', docTitlePh: 'Document name (optional)', docContract: 'Contract', docAdvance: 'Advance invoice', docFinal: 'Final invoice', docOther: 'Other document', docExtra: 'Additional invoice', docDownload: 'Download', dlImage: 'Download the original image', docNotPdf: 'Only PDF files are accepted.', docTooBig: 'The file is larger than 20 MB.', docError: 'The document could not be uploaded.', stContractWait: 'Awaiting the signed contract back', stContractDone: 'Signed contract received', signBtn: 'Mark as signed', signTitle: 'The client has returned the signed contract: marks it as received (in the panel it becomes «Cursado»). Nothing is sent.', signConfirm: 'Mark the contract as signed by the client? Nothing is sent; only its status changes to «signed contract received». If you have the signed PDF, upload it to Documents afterwards with type «Contract».', unsignBtn: 'Undo signed', unsignTitle: 'Sets the contract back to awaiting the signed copy.', unsignConfirm: 'Set the contract back to awaiting the signed copy?', signError: 'The contract status could not be changed', stInvoiceWait: 'Awaiting receipt of the bank transfer', stInvoiceDone: 'Transfer received', resend: 'Resend', resendTitle: 'Email this document to the client again (with a copy to you)', resent: 'Resent to', resendError: 'The document could not be resent.', relatedTitle: 'Your other projects', relatedIntro: 'These other proposals are also available to you. If one of them is a better fit for what you are looking for, let your contact know.', relatedOpen: 'Open the project', relatedPaused: 'on hold', notifyNoImage: 'Note: this project has no images, so it will show without a thumbnail in the links from the client’s other projects.', enHint: 'English view: anything without its own English text shows and keeps the Spanish. Changing a text here changes the English only.', enOwn: 'With their own English text', enConcepts: (n) => n === 1 ? '1 quote item' : n + ' quote items', useEs: 'Use the Spanish everywhere', useEsConfirm: 'The English-only texts will be removed and the English will show the Spanish again (and follow it when it changes). Continue?', fieldNames: { title: 'Title', memoria: 'Production memo', synopsis: 'Synopsis', includes: 'Includes', excludes: 'Does not include', discLabel: 'Discount label', payTerms: 'Payment terms' }, unsaved: 'Unsaved changes', quotePdf: 'Download quotation (PDF)', quotePdfTitle: 'Formal quotation in PDF, with every item on its own line, to keep or forward', billingWarn: 'Please note that the early-decision discount agreement will not take effect until the missing billing details (company name, tax ID and address) are completed.', thanks: 'Thank you for your trust. Our team will send you the invoice and the contract shortly. Best regards, the Standarte team.' }
  };
  $: L = t[lang];

  // Proyecto piloto público: se enseña a mucha gente, así que la interfaz se ve
  // entera (aprobar, comentar, enviar) pero esos botones quedan inertes. En modo
  // edición interno (admin) sigue siendo plenamente operativo.
  $: demo = !admin && !!data?.is_demo;

  // Otros proyectos del MISMO cliente (mismo nombre y TODAS las direcciones de contacto
  // de este proyecto presentes en el otro), que la RPC devuelve en `related_projects` ya
  // filtrados: nunca el propio, nunca demos, nunca sin comunicar. Se enseñan al final
  // de la página para que el cliente pueda comparar propuestas y quedarse con la que
  // mejor le encaje (decisión del usuario, 02/11/2026). La miniatura es la primera
  // imagen de cada proyecto, con la misma regla que la rejilla: Drive → thumbnail.
  $: related = Array.isArray(data?.related_projects) ? data.related_projects : [];
  const relatedThumb = (r) => (r && r.thumb) ? (isDriveUrl(r.thumb) ? driveThumb(r.thumb) : r.thumb) : null;
  // Propuesta caducada: ambas son fechas ISO 'AAAA-MM-DD', así que basta comparar cadenas.
  const relatedExpired = (r) => !!(r && r.proposal_valid_until && String(r.proposal_valid_until).slice(0, 10) < new Date().toISOString().slice(0, 10));

  // Buffer de edición, UNO POR IDIOMA. Nunca se reconstruye al recargar datos: cada
  // guardado parcial (celda del presupuesto, descripción de un archivo, mover un
  // archivo…) recarga `data` del servidor, y si el buffer se reconstruyera entonces,
  // machacaría lo tecleado y aún sin guardar — así se perdió un descuento por pronta
  // decisión que se escribió antes de tocar otra cosa.
  // Dentro de la sesión el único que escribe es el propio editor, así que el buffer es
  // la verdad más reciente; lo guardado converge con él en cada "Guardar cambios".
  // Al CAMBIAR DE IDIOMA se guarda el buffer del idioma que se deja y se recupera el
  // del nuevo (o se crea del servidor la primera vez). Antes se reconstruía, y eso
  // borraba en silencio lo tecleado y aún sin guardar: quien escribía la sinopsis en
  // español, cambiaba a inglés, la escribía también y pulsaba "Guardar cambios" perdía
  // la española — y además el guardado solo mandaba el idioma a la vista, así que ni
  // sobreviviendo en el buffer habría llegado al servidor (ROCACORBA y MEERMEAT se
  // quedaron con la sinopsis española y la inglesa vacía).
  // ── El español es el texto de los dos idiomas (03/12/2026, petición del usuario) ──
  // «Lo que escribo en español es por defecto en las dos versiones y, si cambio el inglés,
  // solo cambia el inglés.» Un texto en inglés VACÍO hereda el español: la página, el PDF,
  // el contrato, las facturas y los correos lo leen con esa misma regla (tx() aquí; en PHP,
  // cada consumidor cae al español). En edición, la vista inglesa enseña el español
  // heredado y solo se guarda como texto propio si se cambia; lo que queda igual que el
  // español se guarda vacío, para que siga heredando cuando el español cambie.
  const plainTxt = (v) => (Array.isArray(v) ? v.join(' ') : String(v ?? '')).replace(/<[^>]*>/g, ' ').replace(/&nbsp;/g, ' ').replace(/\s+/g, ' ').trim();
  const hasTxt = (v) => plainTxt(v) !== '';
  const pickLang = (obj, lg) => {
    if (!obj) return '';
    if (hasTxt(obj[lg])) return obj[lg];
    if (hasTxt(obj.es)) return obj.es;
    return hasTxt(obj.en) ? obj.en : (obj[lg] ?? '');
  };
  $: tx = (obj) => pickLang(obj, lang);
  // Campos del buffer que van por idioma (con herencia) y los que son de todo el proyecto.
  const LANG_FIELDS = ['title', 'memoria', 'synopsis', 'includes', 'excludes', 'discLabel', 'payTerms'];
  const COMMON_FIELDS = ['income', 'bic', 'paid', 'accountId', 'clientEmail', 'discAmount', 'discDeadline',
    'pausedOn', 'pausedReason', 'validUntil', 'paySplit', 'ivaOn', 'ivaPct', 'irpfOn', 'irpfPct', 'fairSlug'];
  const srcOf = (field) => ({
    title: data.title, memoria: data.memoria, synopsis: data.synopsis || {},
    includes: data.includes, excludes: data.excludes,
    discLabel: data.discount?.label || {}, payTerms: data.payment_terms || {}
  })[field];
  const asText = (field, v) => (field === 'includes' || field === 'excludes') ? (Array.isArray(v) ? v.join('\n') : (v || '')) : (v || '');
  // Valor del ESPAÑOL vigente: el del buffer español si se ha abierto, si no el guardado.
  const esNow = (field) => (ebAll.es && ebLang !== 'es' ? ebAll.es[field] : (ebLang === 'es' ? eb[field] : asText(field, srcOf(field)?.es)));
  // Lo que se guarda para un idioma que no es el español: vacío si coincide con el
  // español (sigue heredando) o si es el español heredado sin tocar.
  function langOut(lg, field, value, buf) {
    if (lg === 'es') return value || '';
    const v = plainTxt(value);
    if (v === '') return '';
    if (buf && buf.__inh && buf.__inh[field] && v === plainTxt(buf.__pre[field])) return '';
    if (v === plainTxt(esNow(field))) return '';
    return value;
  }
  // Textos que en la vista inglesa tienen versión PROPIA (distinta del español): se nombran
  // en el aviso de edición y se pueden devolver a la herencia con un botón.
  $: enOverrides = (admin && lang !== 'es' && data) ? LANG_FIELDS.filter((f) => { const o = srcOf(f) || {}; return hasTxt(o[lang]) && plainTxt(o[lang]) !== plainTxt(o.es); }) : [];
  $: enConceptOverrides = (admin && lang !== 'es' && data) ? (data.budget || []).filter((b) => hasTxt(b.concept?.[lang]) && plainTxt(b.concept[lang]) !== plainTxt(b.concept?.es)) : [];
  async function useSpanishEverywhere() {
    if (!confirm(L.useEsConfirm)) return;
    for (const f of enOverrides) { eb[f] = esNow(f); eb.__inh[f] = true; eb.__pre[f] = eb[f]; }
    eb = eb;
    for (const b of enConceptOverrides) await adminAction(token, 'edit_budget', { item_id: b.id, concept_en: '' });
    await saveFields();
  }
  let eb = {};
  let ebAll = {};
  let ebLang = null;
  const buildEb = (lg) => {
    const b = {
    title: asText('title', pickLang(data.title, lg)), memoria: asText('memoria', pickLang(data.memoria, lg)),
    synopsis: asText('synopsis', pickLang(data.synopsis || {}, lg)),
    includes: asText('includes', pickLang(data.includes, lg)), excludes: asText('excludes', pickLang(data.excludes, lg)),
    income: data.income_account || '', bic: data.bic_code || '', paid: !!data.paid,
    accountId: (paymentAccountByIban(data.income_account)?.id) || '',
    clientEmail: data.client_email || '',
    discAmount: data.discount?.amount ? String(data.discount.amount) : '',
    discLabel: asText('discLabel', pickLang(data.discount?.label || {}, lg)), discDeadline: data.discount?.deadline || '',
    pausedOn: !!data.paused, pausedReason: data.paused_reason || '',
    validUntil: data.proposal_valid_until || '',
    payTerms: asText('payTerms', pickLang(data.payment_terms || {}, lg)),
    paySplit: data.payment_split || '',
    ivaOn: Number(data.iva_rate ?? 0.21) > 0,
    ivaPct: String(Math.round(Number(data.iva_rate ?? 0.21) * 10000) / 100 || 21),
    irpfOn: Number(data.irpf_rate ?? 0.15) > 0,
    irpfPct: String(Math.round(Number(data.irpf_rate ?? 0.15) * 10000) / 100 || 15)
    };
    // Qué campos de este idioma vienen heredados del español (y con qué texto): si siguen
    // igual, al guardar se mandan vacíos y siguen heredando.
    b.__inh = {}; b.__pre = {};
    if (lg !== 'es') for (const f of LANG_FIELDS) { const o = srcOf(f) || {}; b.__inh[f] = !hasTxt(o[lg]); b.__pre[f] = b[f]; }
    return b;
  };
  $: if (admin && data && lang !== ebLang) {
    const prev = ebLang !== null ? eb : null;
    if (ebLang !== null) ebAll[ebLang] = eb;
    ebLang = lang;
    const next = ebAll[lang] || buildEb(lang);
    if (prev) {
      // Lo que es de todo el proyecto (forma de pago, oferta, validez, impuestos, cuenta…)
      // viaja con quien edita: antes cada idioma tenía su copia y la de la vista que se
      // guardaba pisaba a la otra.
      for (const f of COMMON_FIELDS) if (prev[f] !== undefined) next[f] = prev[f];
      // Lo heredado y sin tocar se pone al día con el español actual (aunque aún no esté guardado).
      if (lang !== 'es' && next.__inh) {
        const wasClean = snap[lang] === undefined || textKey(next) === snap[lang];
        for (const f of LANG_FIELDS) {
          if (next.__inh[f] && plainTxt(next[f]) === plainTxt(next.__pre[f])) {
            next[f] = ebAll.es ? ebAll.es[f] : asText(f, srcOf(f)?.es);
            next.__pre[f] = next[f];
          }
        }
        if (wasClean && snap[lang] !== undefined) snap = { ...snap, [lang]: textKey(next) };
      }
    }
    eb = next;
    if (snap[lang] === undefined) snap = { ...snap, [lang]: textKey(eb) };
  }

  // ── Textos que se guardan solos (01/12/2026) ──
  // El usuario cambió «Este presupuesto incluye» en dos proyectos y no se guardó: las
  // partidas del presupuesto y el descuento se guardan al salir del campo, y estos textos
  // solo con «Guardar cambios», así que lo tecleado se perdía al pasar a otro proyecto
  // sin aviso (en la BD solo constaban los autoguardados de partida y descuento). Ahora
  // título, memoria, sinopsis, incluye y no incluye se guardan al salir del campo, la
  // barra dice si queda algo sin guardar y el navegador avisa antes de abandonar la página.
  // `snap` guarda, por idioma, cómo estaban esos textos la última vez que se guardaron
  // (o al abrirlos); lo que difiere es lo pendiente.
  let snap = {};
  const textKey = (b) => JSON.stringify([b.title || '', b.memoria || '', b.synopsis || '', b.includes || '', b.excludes || '']);
  $: textDirty = admin && (
    (snap[lang] !== undefined && eb && textKey(eb) !== snap[lang]) ||
    Object.keys(ebAll).some((lg) => lg !== lang && snap[lg] !== undefined && textKey(ebAll[lg]) !== snap[lg])
  );
  let textSaving = false, textQueued = false;
  async function saveText() {
    if (!admin) return;
    if (textSaving) { textQueued = true; return; }
    const buffers = { ...ebAll, [lang]: eb };
    const langs = Object.keys(buffers).filter((lg) => snap[lg] !== undefined && textKey(buffers[lg]) !== snap[lg]);
    if (!langs.length) return;
    textSaving = true;
    try {
      const f = {}, sent = {};
      for (const lg of langs) {
        const b = buffers[lg];
        for (const fl of ['title', 'memoria', 'synopsis', 'includes', 'excludes']) f[fl + '_' + lg] = langOut(lg, fl, b[fl], b);
        sent[lg] = textKey(b);
      }
      const r = await adminAction(token, 'save', f);
      if (saveResult(r)) { snap = { ...snap, ...sent }; await reload(); }
    } finally {
      textSaving = false;
      if (textQueued) { textQueued = false; saveText(); }
    }
  }
  // La sinopsis es un editor enriquecido: su valor se vuelca al salir del campo, así que
  // se espera un instante antes de guardar para leerlo ya actualizado.
  const saveTextSoon = () => setTimeout(saveText, 60);
  function onBeforeUnload(e) {
    if (admin && textDirty) { e.preventDefault(); e.returnValue = ''; return ''; }
  }

  // ── Cuenta de ingreso ──
  // Se elige de la lista cerrada (src/lib/paymentAccounts.js) y de ahí salen el IBAN y
  // el BIC: escribirlos a mano en la página que el cliente usa para pagar era el sitio
  // donde un dígito mal copiado costaba más caro. Si un proyecto antiguo tiene una
  // cuenta que no está en la lista, se conserva y se muestra como opción propia: nada
  // se cambia solo.
  $: legacyAccount = (admin && eb.income && !paymentAccountByIban(eb.income))
    ? { id: '__legacy', bank: L.accountPh, iban: eb.income, bic: eb.bic || '' }
    : null;
  function pickAccount(id) {
    const a = paymentAccountById(id);
    if (!a) return;
    eb.accountId = a.id; eb.income = a.iban; eb.bic = a.bic;
  }

  // Documentación del proyecto aprobado: el bloque vive en ProjectDocs.svelte porque
  // se pinta en las dos ramas de la plantilla (edición y vista de cliente).
  $: docs = data?.docs || [];
  $: quotePdfUrl = `/admin/presupuesto_pdf.php?t=${encodeURIComponent(token)}&lang=${lang === 'en' ? 'en' : 'es'}`;
  // Estado del trámite por tipo de documento (lo devuelve get_client_project como `states`).
  $: states = data?.states || {};

  // ── Evento relacionado (feria o congreso) ──
  // El proyecto guarda solo el slug; el nombre y la fecha se resuelven aquí contra el
  // catálogo del sitio, así que una feria que cambia de fecha se actualiza sola. El
  // catálogo (fairsData + fairDates) pesa demasiado para cargarlo en toda visita: se
  // importa en dinámico y solo cuando hace falta —hay evento que mostrar o se está
  // editando—, de modo que el cliente que abre su proyecto no lo descarga.
  let fairMod = null;
  let fairLoading = false;
  async function loadFairs() {
    if (fairMod || fairLoading) return;
    fairLoading = true;
    try {
      const [a, b] = await Promise.all([import('$lib/fairsData.js'), import('$lib/fairDates.js')]);
      fairMod = { fairs: a.fairsData, fmt: b.formatFairDates, dates: b.fairDates || {} };
    } catch (e) { fairMod = null; } finally { fairLoading = false; }
  }
  $: if (data && (data.fair_slug || admin)) loadFairs();

  const fairHref = (slug, l) => (l === 'es' ? `/ferias/${slug}` : `/${l}/ferias/${slug}`);
  // Evento actual: en modo edición manda lo elegido en el buffer (respuesta inmediata
  // al elegir), y fuera de él, lo guardado.
  $: currentFairSlug = (admin && eb.fairSlug !== undefined) ? eb.fairSlug : (data?.fair_slug || '');
  $: fairInfo = (fairMod && currentFairSlug)
    ? (() => {
        const f = fairMod.fairs.find((x) => x.slug === currentFairSlug);
        const d = (fairMod.dates && fairMod.dates[f.slug]) || {};
        return f ? { slug: f.slug, name: f.name, city: f.city || '', dates: fairMod.fmt(f.slug, lang) || '', start: d.start || '', end: d.end || d.start || '' } : null;
      })()
    : null;

  // Predictor del selector: mismo ranking que el buscador de la portada (primero lo
  // que EMPIEZA por lo tecleado, nombre antes que ciudad).
  const fnorm = (x) => (x || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  let fairQuery = '';
  let fairIdx = -1;
  let fairFocus = false;
  $: fairMatches = (() => {
    const q = fnorm(fairQuery);
    if (!q || !fairMod) return [];
    const rank = (f) => {
      const k = fnorm(f.name), c = fnorm(f.city);
      if (k.startsWith(q)) return 0;
      if (c && c.startsWith(q)) return 1;
      if (k.includes(q)) return 2;
      if (c && c.includes(q)) return 3;
      return 9;
    };
    return fairMod.fairs.map((f) => ({ f, r: rank(f) })).filter((x) => x.r < 9)
      .sort((a, b) => a.r - b.r || a.f.name.localeCompare(b.f.name, 'es'))
      .slice(0, 40)
      .map((x) => ({ slug: x.f.slug, name: x.f.name, city: x.f.city || '', dates: fairMod.fmt(x.f.slug, lang) || '' }));
  })();

  async function pickFair(slug) {
    eb.fairSlug = slug;
    fairQuery = ''; fairIdx = -1; fairFocus = false;
    const r = await adminAction(token, 'save', { fair_slug: slug });
    if (saveResult(r)) await reload();
  }
  function fairKeydown(e) {
    if (fairMatches.length) {
      if (e.key === 'ArrowDown') { e.preventDefault(); fairIdx = Math.min(fairIdx + 1, fairMatches.length - 1); return; }
      if (e.key === 'ArrowUp') { e.preventDefault(); fairIdx = Math.max(fairIdx - 1, 0); return; }
      if (e.key === 'Escape') { fairFocus = false; fairIdx = -1; return; }
      if (e.key === 'Enter') { e.preventDefault(); pickFair(fairMatches[fairIdx >= 0 ? fairIdx : 0].slug); return; }
    }
    if (e.key === 'Enter') e.preventDefault();
  }

  // Impuestos y descuento por pronta decisión.
  // amt(): mismo criterio que el PHP al guardar ((float) con coma aceptada como decimal),
  // para que el total que se ve mientras se teclea coincida con el que quedará fijado.
  const amt = (v) => { const n = Number(String(v ?? '').trim().replace(',', '.')); return Number.isFinite(n) ? n : 0; };
  // IVA/IRPF activables por proyecto (clientes extranjeros: sin impuestos) y con
  // porcentaje editable (facturación desde sucursal en otro país). Tipo 0 = impuesto
  // desactivado: su fila desaparece del presupuesto.
  $: ivaRate = admin && eb.title !== undefined
    ? (eb.ivaOn ? amt(eb.ivaPct) / 100 : 0)
    : Number(data?.iva_rate ?? 0.21);
  $: irpfRate = admin && eb.title !== undefined
    ? (eb.irpfOn ? amt(eb.irpfPct) / 100 : 0)
    : Number(data?.irpf_rate ?? 0.15);
  $: pctStr = (r) => (Math.round(r * 10000) / 100).toLocaleString(lang === 'es' ? 'es-ES' : 'en-GB');
  $: ivaLabel = (lang === 'es' ? 'IVA' : 'VAT') + ` (${pctStr(ivaRate)}%)`;
  $: irpfLabel = `IRPF (−${pctStr(irpfRate)}%)`;
  // Partidas opcionales: se muestran siempre, pero solo suman las activadas. Misma regla
  // que cpx_project_total / cpx_price_snapshot en la BD y cpx_item_counts en PHP.
  $: counts = (b) => !b.optional || !!b.active;
  $: subtotal = (data?.budget || []).reduce((s, b) => s + (counts(b) ? amt(b.amount) : 0), 0);
  $: approved = !!data?.approved;
  // En modo edición los totales siguen lo TECLEADO (buffer eb) en tiempo real; al guardar,
  // reload() trae lo persistido y ambos caminos convergen. Fuera de edición, lo guardado.
  $: discSrc = admin && eb.title !== undefined
    ? { amount: eb.discAmount, deadline: eb.discDeadline }
    : { amount: data?.discount?.amount, deadline: data?.discount?.deadline };
  $: discAmount = amt(discSrc.amount);
  $: discDeadline = discSrc.deadline ? new Date(discSrc.deadline + 'T23:59:59') : null;
  // Vigencia: la oferta se aplica entera hasta la fecha límite; después pierde 1.000 €
  // por semana transcurrida (empezada) hasta extinguirse. Es la misma regla que promete
  // el aviso de vencimiento por email (admin/cron_oferta.php): mantener ambos en sincronía.
  $: discAt = (ms) => {
    if (discAmount <= 0) return 0;
    if (!discDeadline || ms <= discDeadline.getTime()) return discAmount;
    return Math.max(0, discAmount - 1000 * Math.ceil((ms - discDeadline.getTime()) / 604800000));
  };
  $: discValid = discAt(Date.now()) > 0;
  // Fecha de vencimiento que ve el cliente: cada reducción semanal es en la práctica
  // una oferta nueva, así que la fecha mostrada avanza una semana por cada tramo
  // (fin de la semana de decaimiento en curso). La fecha GUARDADA no cambia: el
  // decaimiento y el aviso por email siguen contando desde el vencimiento original.
  // Congelada al aprobar y sin avanzar cuando la oferta ya se extinguió.
  // Validez de la propuesta: pasada la fecha (fin del día), el botón de aprobación
  // se desactiva. En edición sigue lo tecleado; fuera, lo guardado.
  // Paralización: bloquea la aprobación y muestra al cliente el motivo en un aviso.
  $: isPaused = admin && eb.title !== undefined ? !!eb.pausedOn : !!data?.paused;
  $: pausedReasonText = admin && eb.title !== undefined ? eb.pausedReason : (data?.paused_reason || '');
  $: proposalValidUntil = (admin && eb.title !== undefined ? eb.validUntil : data?.proposal_valid_until) || '';
  $: proposalExpired = !!proposalValidUntil && new Date() > new Date(proposalValidUntil + 'T23:59:59');
  $: payTermsText = admin && eb.title !== undefined ? eb.payTerms : (tx(data?.payment_terms) || '');
  $: discShownDeadline = (() => {
    if (!discDeadline) return null;
    if (approved || discAmount <= 0) return discDeadline;
    const past = Date.now() - discDeadline.getTime();
    if (past <= 0) return discDeadline;
    const weeks = Math.ceil(past / 604800000);
    return discAt(Date.now()) > 0 ? new Date(discDeadline.getTime() + weeks * 604800000) : discDeadline;
  })();
  // Al aprobar se congela: si se aprobó con oferta, vale lo que la oferta valía el día de
  // la aprobación; si no, desaparece.
  $: discApplied = approved
    ? (data?.approved_with_offer ? discAt(data?.approved_at ? new Date(data.approved_at).getTime() : Date.now()) : 0)
    : discAt(Date.now());
  $: base = subtotal - discApplied;            // base imponible
  $: iva = base * ivaRate;
  $: irpf = base * irpfRate;
  $: total = base + iva - irpf;
  $: fmt = (n) => new Intl.NumberFormat(lang === 'es' ? 'es-ES' : 'en-GB', { style: 'currency', currency: 'EUR', minimumFractionDigits: 2, useGrouping: 'always' }).format(n);
  $: fmtDate = (d) => d ? d.toLocaleDateString(lang === 'es' ? 'es-ES' : 'en-GB', { day: '2-digit', month: '2-digit', year: 'numeric' }) : '';
  // ── Contravalor en dolares de los balances ────────────────────────────────
  // El presupuesto se emite en EUROS: el dolar es solo una referencia para el
  // cliente internacional, por eso se marca como aproximado y se cita la fuente
  // y la fecha del cambio (BCE via Frankfurter, sin clave ni cookies). Si la
  // peticion falla, `usdRate` queda a null y no se muestra nada: nunca se
  // inventa un cambio.
  let usdRate = null;
  let usdDate = '';
  onMount(async () => {
    try {
      const r = await fetch('https://api.frankfurter.app/latest?from=EUR&to=USD');
      if (!r.ok) return;
      const j = await r.json();
      if (j && j.rates && Number.isFinite(j.rates.USD)) { usdRate = j.rates.USD; usdDate = j.date || ''; }
    } catch (e) { /* sin conexion: el presupuesto se queda solo en euros */ }
  });
  $: fmtUsd = (n) => usdRate
    ? new Intl.NumberFormat(lang === 'es' ? 'es-ES' : 'en-GB', { style: 'currency', currency: 'USD', minimumFractionDigits: 2, useGrouping: 'always' }).format(n * usdRate)
    : '';
  $: rateNote = usdRate
    ? (lang === 'es'
        ? `Contravalor orientativo · 1 € = ${usdRate.toFixed(4)} $ (BCE${usdDate ? ', ' + fmtDate(new Date(usdDate)) : ''})`
        : `Indicative conversion · 1 € = ${usdRate.toFixed(4)} $ (ECB${usdDate ? ', ' + fmtDate(new Date(usdDate)) : ''})`)
    : '';


  const mediaComments = (mid) => (data?.comments || []).filter((c) => c.media_id === mid);
  function fmtTime(ts) {
    try { return new Date(ts).toLocaleString(lang === 'es' ? 'es-ES' : 'en-GB', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' }); }
    catch { return ''; }
  }
  function imageIndex(m) { return (data.media || []).filter((x) => x.type === 'image').indexOf(m) + 1; }
  function videoIndex(m) { return (data.media || []).filter((x) => x.type === 'video').indexOf(m) + 1; }
  // Vídeo embebido de Google Drive → se reproduce con <iframe> dentro del lightbox.
  const isDriveEmbed = (src) => typeof src === 'string' && src.includes('drive.google.com') && src.includes('/preview');
  const driveId = (src) => { const m = /\/file\/d\/([a-zA-Z0-9_-]+)/.exec(src || ''); const n = /[?&]id=([a-zA-Z0-9_-]+)/.exec(src || ''); return m ? m[1] : (n ? n[1] : null); };
  const driveThumb = (src) => { const id = driveId(src); return id ? `https://drive.google.com/thumbnail?id=${id}&sz=w1200` : null; };
  const isDriveUrl = (src) => typeof src === 'string' && src.includes('drive.google.com');
  const drivePreview = (src) => { const id = driveId(src); return id ? `https://drive.google.com/file/d/${id}/preview` : src; };
  /* Descarga del archivo ORIGINAL. Lo que se ve de Google Drive es una reducción
   * (thumbnail?id=…&sz=w2000); el archivo entero se pide por uc?export=download. Lo
   * que está en nuestro almacén se sirve tal cual, pidiéndole que llegue como
   * adjunto (?download) en vez de abrirse en otra pestaña. */
  const downloadUrl = (src) => {
    const id = driveId(src);
    if (id) return `https://drive.google.com/uc?export=download&id=${id}`;
    if (typeof src !== 'string' || !src) return src;
    return src + (src.includes('?') ? '&' : '?') + 'download';
  };
  // Lista navegable del lightbox: imágenes, vídeos y modelos 3D con archivo.
  const isLbItem = (m) => m && (m.type === 'image' || m.type === 'video' || (m.type === 'model' && !!m.src));

  // Carga diferida del visor 3D (solo al abrir un modelo alojado en Storage).
  let mvLoaded = false;
  async function loadModelViewer() { if (mvLoaded) return; try { await import('@google/model-viewer'); } catch (e) {} mvLoaded = true; }
  $: if (lightbox && lightbox.type === 'model' && lightbox.src && !isDriveUrl(lightbox.src)) loadModelViewer();
  $: lbList = (data?.media || []).filter(isLbItem);
  $: lbIndex = lightbox ? lbList.indexOf(lightbox) : -1;
  // Vídeo del lightbox: sin barra de controles, autoplay y BUCLE CONTINUO.
  // El botón de "play" sobreimpreso se mantiene por decisión del usuario (30/10/2026):
  // se quitó esa mañana buscando la pantalla más despejada posible y se devolvió el
  // mismo día. Es el único modo de arrancar el vídeo cuando el navegador bloquea el
  // autoplay silencioso (ahorro de energía o de datos), y solo aparece mientras no se
  // está reproduciendo, así que con el autoplay permitido no se llega a ver.
  let lbVideoEl;
  let lbPlaying = false;
  function playLbVideo() { if (lbVideoEl) { lbVideoEl.play().catch(() => {}); } }
  // PANTALLA COMPLETA (10/11/2026, petición del usuario: «la caja de ampliación está
  // limitada a un tamaño concreto; quiero que se amplíe a pantalla completa y se adapte a
  // la pantalla donde se está viendo»). Además de que el medio ocupe todo el visor (CSS
  // .pz-lb-inner), al abrirlo se pide al navegador la pantalla completa REAL, sin barras.
  // Tiene que pedirse dentro del clic que abre el visor (el navegador solo lo concede con
  // un gesto del usuario), por eso va aquí y no en un efecto. En el iPhone Safari no deja
  // poner en pantalla completa una página: allí el visor llena la pantalla visible y basta.
  // Solo se sale de la pantalla completa si la pidió el visor; y si el usuario sale de ella
  // (Esc en el ordenador, gesto de volver en el móvil), se cierra también el visor, para
  // que una sola pulsación lo cierre todo.
  let lbFsByUs = false;
  const fsElement = () => (typeof document !== 'undefined' ? document.fullscreenElement || document.webkitFullscreenElement : null);
  function enterFullscreen() {
    if (typeof document === 'undefined' || fsElement()) return;
    const el = document.documentElement;
    const req = el.requestFullscreen || el.webkitRequestFullscreen;
    if (!req) return;
    try {
      const p = req.call(el, { navigationUI: 'hide' });
      lbFsByUs = true;
      if (p && typeof p.catch === 'function') p.catch(() => { lbFsByUs = false; });
    } catch (e) { lbFsByUs = false; }
  }
  function exitFullscreen() {
    if (!lbFsByUs) return;
    lbFsByUs = false;
    if (!fsElement()) return;
    const ex = document.exitFullscreen || document.webkitExitFullscreen;
    try { const p = ex && ex.call(document); if (p && typeof p.catch === 'function') p.catch(() => {}); } catch (e) {}
  }
  function onFullscreenChange() {
    if (!fsElement() && lbFsByUs) { lbFsByUs = false; lightbox = null; }
  }
  // Clic en la zona oscura: cierra. Con el medio a pantalla completa la figura ocupa todo el
  // visor y la imagen es una caja del tamaño de la pantalla con bandas vacías (object-fit:
  // contain), así que el clic ya no llegaba al fondo (on:click|self) y el visor no se
  // cerraba. Cierra si se pulsa la propia figura o una banda de la imagen fuera de lo pintado.
  function lbFigureClick(e) {
    const t = e.target;
    if (t === e.currentTarget) { closeLightbox(); return; }
    if (t && t.tagName === 'IMG' && t.naturalWidth && t.naturalHeight) {
      const r = t.getBoundingClientRect();
      const s = Math.min(r.width / t.naturalWidth, r.height / t.naturalHeight);
      const w = t.naturalWidth * s, h = t.naturalHeight * s;
      const x0 = r.left + (r.width - w) / 2, y0 = r.top + (r.height - h) / 2;
      if (e.clientX < x0 || e.clientX > x0 + w || e.clientY < y0 || e.clientY > y0 + h) closeLightbox();
    }
  }
  function openLightbox(m) { if (!admin && isLbItem(m)) { lbPlaying = false; lightbox = m; enterFullscreen(); } }
  function closeLightbox() { lightbox = null; exitFullscreen(); }
  function lbGo(dir) {
    if (!lightbox || lbList.length < 2) return;
    const i = lbList.indexOf(lightbox);
    lbPlaying = false;
    lightbox = lbList[(i + dir + lbList.length) % lbList.length];
  }
  function onKeydownLight(e) {
    if (!lightbox) return;
    if (e.key === 'Escape') closeLightbox();
    else if (e.key === 'ArrowRight') { e.preventDefault(); lbGo(1); }
    else if (e.key === 'ArrowLeft') { e.preventDefault(); lbGo(-1); }
  }

  // ── Cliente: aprobar ──
  let approving = false;
  let testimonial = ''; // C1: cita de cierre de expediente (opcional).
  async function approve() {
    if (demo) return;
    approving = true;
    try {
      await approveProject(token, discValid, lang);   // el idioma decide el del contrato
      // Vía aditiva: solo tras aprobar, y sin bloquear la aprobación si falla.
      if (testimonial.trim()) { try { await saveTestimonial(token, testimonial.trim()); } catch (e) {} }
      // Aviso interno con los conceptos y el total aprobados (el PHP lo compone
      // leyendo la BD; si el email falla, la aprobación no se ve afectada).
      try { notifySend(token, 'approved'); } catch (e) {}
      await reload();
    } catch (e) {} finally { approving = false; }
  }

  // ── Cliente: datos de facturación ──
  let bb = {};
  $: bb = {
    company: data?.billing?.company || '', cif: data?.billing?.cif || '', address: data?.billing?.address || '',
    postal: data?.billing?.postal_code || '', city: data?.billing?.city || '', country: data?.billing?.country || ''
  };
  let savingBilling = false, billingMsg = '';
  async function doSaveBilling() {
    savingBilling = true; billingMsg = '';
    try { await saveBilling(token, bb); await reload(); billingMsg = L.billingSaved; }
    catch (e) { billingMsg = L.errGeneric; } finally { savingBilling = false; }
  }

  // ── Cliente: acceso al panel de expositor de la feria ──
  // Opcional (no todas las ferias trabajan con panel), pero el bloque se queda
  // resaltado mientras falte alguno de los tres datos, para que no se olvide.
  // El cliente lo escribe y no lo vuelve a ver: get_client_project solo devuelve si hay
  // dato en cada campo, nunca el valor. Un campo en blanco no borra lo guardado, así que
  // se puede cambiar solo la contraseña sin tener que reescribir la URL y el usuario.
  let fp = { url: '', user: '', password: '' };
  $: fpSaved = {
    url: !!data?.fair_panel?.has_url,
    user: !!data?.fair_panel?.has_user,
    password: !!data?.fair_panel?.has_password
  };
  $: fairPanelDone = fpSaved.url && fpSaved.user && fpSaved.password;
  let savingPanel = false, panelMsg = '', showPanelPass = false;
  async function doSaveFairPanel() {
    savingPanel = true; panelMsg = '';
    try {
      await saveFairPanel(token, fp);
      fp = { url: '', user: '', password: '' };   // no se queda escrito en pantalla
      showPanelPass = false;
      await reload();
      panelMsg = L.panelSaved;
    } catch (e) { panelMsg = L.errGeneric; } finally { savingPanel = false; }
  }

  // ── Equipo: emitir el contrato ──
  // El botón aparece cuando el cliente ha dejado sus datos de facturación: razón social,
  // CIF y dirección son lo que el contrato necesita para identificar a la otra parte.
  $: billingDone = !!(data?.billing?.company && data?.billing?.cif && data?.billing?.address);
  let issuingContract = false, contractMsg = '', contractErr = false;
  // Con un contrato ya emitido o cursado, el botón REGENERA: mismo motor, con las imágenes y
  // los datos que el proyecto tiene ahora; el nuevo sustituye al anterior (17/11/2026).
  $: contractIssued = !!(data?.states?.contrato && data.states.contrato !== 'pendiente');
  async function doIssueContract() {
    issuingContract = true; contractMsg = ''; contractErr = false;
    try {
      // 1) Vista previa: la cláusula de pago que llevará el contrato y a quién se envía. La
      //    redacta el servidor con el mismo código que imprime el PDF; si la rechaza (el
      //    texto de forma de pago contradice al reparto, reparto no válido…), no se emite.
      //    El 13/11/2026 un contrato salió con 80/20 teniendo un pago único del 100 %, y la
      //    confirmación de entonces no enseñaba qué se iba a enviar.
      const pv = await adminAction(token, 'contract_preview');
      if (!pv || !pv.ok || !pv.clause) {
        contractErr = true;
        contractMsg = `${L.genContractFail} ${(pv && pv.detail) || (pv && pv.error) || L.errGeneric}`;
        return;
      }
      const lines = [L.genContractConfirm, '', L.genContractPay, `«${pv.clause}»`];
      for (const w of (pv.warnings || [])) lines.push('', `${L.genContractWarn} ${w}.`);
      const sust = (pv.replaces_all && pv.replaces_all.length) ? pv.replaces_all.join(', ') : ((pv.replaces && pv.replaces.code) || '');
      if (sust) {
        lines.push('', `${L.genContractReplaces} ${sust}` + (pv.replaces && pv.replaces.state === 'cursado' ? ` ${L.genContractSigned}` : '') + `: ${L.genContractReplacesTail}.`);
      }
      if (pv.annex) lines.push('', `${L.genContractAnnex} ${pv.annex}.`);
      lines.push('', `${L.genContractTo} ${pv.email}`, '', L.genContractAsk);
      if (!confirm(lines.join('\n'))) return;
      // 2) Emisión.
      const r = await adminAction(token, 'issue_contract');
      if (r && r.ok) {
        contractMsg = `${L.genContractOk} ${r.code}` + (r.sent && r.email ? ` ${L.genContractSent} ${r.email}` : '')
          + (r.summary ? ` · ${L.genContractPayOk} ${r.summary}` : '')
          + (r.replaced ? ` · ${L.genContractReplaced} ${r.replaced}` : '')
          + (r.warnings && r.warnings.length ? ` — ${r.warnings.join('; ')}` : '');
        await reload();
      } else {
        contractErr = true;
        contractMsg = `${L.genContractFail} ${(r && r.detail) || (r && r.error) || L.errGeneric}`;
      }
    } catch (e) { contractErr = true; contractMsg = `${L.genContractFail} ${L.errGeneric}`; }
    finally { issuingContract = false; }
  }

  // ── Equipo: emitir facturas ──
  // El reparto manda cuántas hay: «100» es una sola factura; dos tramos, dos. El número lo
  // escribe el gestor para que encaje en su serie global (la UNIQUE impide repetirlo).
  $: splitPct = (() => {
    const raw = String(data?.payment_split || '').trim();
    if (!raw) return [80, 20];
    const n = raw.split(/[^0-9.,]+/).filter(Boolean).map((x) => parseFloat(x.replace(',', '.')));
    if (n.length === 1 && Math.abs(n[0] - 100) < 0.01) return [100];
    if (n.length === 2 && Math.abs(n[0] + n[1] - 100) < 0.01 && n[0] > 0 && n[1] > 0) return n;
    return [80, 20];
  })();
  $: invoiceOnePaid = data?.states?.factura_anticipo === 'cursado';
  let invNumber = { 1: '', 2: '' };
  let issuingInvoice = 0, invoiceMsg = '', invoiceErr = false;
  async function doIssueInvoice(which) {
    const num = (invNumber[which] || '').trim();
    if (!num) { invoiceErr = true; invoiceMsg = L.genInvoiceNeedNumber; return; }
    if (!confirm(`${L.genInvoiceConfirm} ${num}${L.genInvoiceConfirm2}`)) return;
    issuingInvoice = which; invoiceMsg = ''; invoiceErr = false;
    try {
      const r = await adminAction(token, 'issue_invoice', { which: String(which), number: num });
      if (r && r.ok) {
        invoiceMsg = `${L.genInvoiceOk} ${r.number}` + (r.sent && r.email ? ` ${L.genContractSent} ${r.email}` : '')
          + (r.warnings && r.warnings.length ? ` — ${r.warnings.join('; ')}` : '');
        invNumber[which] = '';
        await reload();
      } else {
        invoiceErr = true;
        invoiceMsg = `${L.genInvoiceFail} ${(r && r.detail) || (r && r.error) || L.errGeneric}`;
      }
    } catch (e) { invoiceErr = true; invoiceMsg = `${L.genInvoiceFail} ${L.errGeneric}`; }
    finally { issuingInvoice = 0; }
  }

  // ── Equipo: factura EXTRA (05/11/2026) ──
  // Un cargo no previsto en el reparto (caso real: SHINING 3D pagó la factura única del
  // 100 % y pidió después un extra de 900 €). Número, concepto e importe SIN impuestos;
  // el PHP aplica el IVA/IRPF del proyecto, guarda el PDF en la Documentación con su propio
  // estado (emitido/cursado, puede haber varias) y lo envía al cliente. «Probar» manda el
  // PDF solo a Javier sin guardar nada.
  let ex = { number: '', concept: '', amount: '' };
  let issuingExtra = false, extraMsg = '', extraErr = false;
  // Importe tecleado → número, o null. Misma regla que cpx_parse_amount() en el PHP: un
  // parseFloat a secas convertía «1.200» en 1,20 € (lo cazó la revisión del 05/11). Se
  // admiten 900 · 900,50 · 900.50 · 1.200,50 · 1,200.50; lo demás se rechaza.
  function parseAmount(raw) {
    const s = String(raw || '').replace(/[\s  €]+/g, '');
    const r2 = (n) => Math.round(n * 100) / 100;
    if (!s) return null;
    if (/^\d+$/.test(s)) return r2(parseFloat(s));
    if (/^\d+[.,]\d{1,2}$/.test(s)) return r2(parseFloat(s.replace(',', '.')));
    if (/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/.test(s)) return r2(parseFloat(s.replace(/\./g, '').replace(',', '.')));
    if (/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/.test(s)) return r2(parseFloat(s.replace(/,/g, '')));
    return null;
  }
  // Impuestos de la extra: los de la ÚLTIMA factura emitida del proyecto, no los del
  // proyecto (decisión del usuario, 05/11/2026). El PHP los decide (cpx_invoice_tax_basis);
  // aquí se piden para decirlo ANTES de emitir y para enseñar el total en la confirmación.
  let taxBasis = null, taxBasisAsked = false;
  async function loadTaxBasis() {
    try { const r = await adminAction(token, 'extra_tax_basis'); taxBasis = r && r.ok ? r : null; } catch (e) { taxBasis = null; }
  }
  $: if (admin && approved && !taxBasisAsked) { taxBasisAsked = true; loadTaxBasis(); }
  const pctTxt = (r) => String(Math.round(Number(r || 0) * 10000) / 100).replace('.', lang === 'es' ? ',' : '.');
  $: taxLine = (() => {
    if (!taxBasis) return '';
    const iva = Number(taxBasis.iva_rate) > 0, irpf = Number(taxBasis.irpf_rate) > 0;
    const t = (iva && irpf ? L.taxBoth : iva ? L.taxIvaOnly : irpf ? L.taxIrpfOnly : L.taxNone)
      .replace('{iva}', pctTxt(taxBasis.iva_rate)).replace('{irpf}', pctTxt(taxBasis.irpf_rate));
    return taxBasis.source === 'invoice' ? L.taxFromInvoice.replace('{t}', t).replace('{n}', taxBasis.number) : L.taxFromProject.replace('{t}', t);
  })();
  async function doIssueExtra(dry) {
    const number = (ex.number || '').trim(), concept = (ex.concept || '').trim();
    if ((!dry && !number) || !concept || !String(ex.amount || '').trim()) { extraErr = true; extraMsg = L.invExtraNeed; return; }
    const n = parseAmount(ex.amount);
    if (n === null || !(n > 0)) { extraErr = true; extraMsg = L.invExtraBadAmount; return; }
    // El confirm enseña el importe YA interpretado, no lo tecleado, y el total con los
    // impuestos que se van a aplicar: es lo que se factura.
    const conTotal = taxBasis ? `, ${L.invExtraTotal} ${fmt(Math.round(n * (1 + Number(taxBasis.iva_rate) - Number(taxBasis.irpf_rate)) * 100) / 100)}` : '';
    if (!dry && !confirm(`${L.invExtraConfirm} ${number} (${concept}, ${fmt(n)}${conTotal})${L.invExtraConfirm2}`)) return;
    issuingExtra = true; extraMsg = ''; extraErr = false;
    try {
      const r = await adminAction(token, 'issue_invoice_extra', { number, concept, amount: n.toFixed(2), dry_run: dry ? '1' : '0' });
      if (r && r.ok) {
        const warn = r.warnings && r.warnings.length ? ` — ${r.warnings.join('; ')}` : '';
        if (dry && !r.sent) { extraErr = true; extraMsg = `${L.genInvoiceFail}${warn}`; return; }
        extraMsg = dry
          ? `${L.invExtraTestOk} ${r.email}${warn}`
          : `${L.genInvoiceOk} ${r.number}` + (r.sent && r.email ? ` ${L.genContractSent} ${r.email}` : '') + warn;
        if (!dry) { ex = { number: '', concept: '', amount: '' }; await reload(); }
      } else if (r && r.error === 'unauthorized') { extraErr = true; extraMsg = L.sessionExpired; }
      else { extraErr = true; extraMsg = `${L.genInvoiceFail} ${(r && r.detail) || (r && r.error) || L.errGeneric}`; }
    } catch (e) { extraErr = true; extraMsg = `${L.genInvoiceFail} ${L.errGeneric}`; }
    finally { issuingExtra = false; }
  }
  async function setExtraState(inv) {
    const state = inv.state === 'cursado' ? 'emitido' : 'cursado';
    extraMsg = ''; extraErr = false;
    try {
      const r = await adminAction(token, 'extra_invoice_state', { invoice_id: inv.id, state });
      if (!r || !r.ok) { extraErr = true; extraMsg = r && r.error === 'unauthorized' ? L.sessionExpired : L.errGeneric; }
      await reload();
    } catch (e) { extraErr = true; extraMsg = L.errGeneric; }
  }

  // El equipo sí ve las credenciales: se piden al endpoint de edición, que las lee con la
  // service key y exige la sesión interna. Una sola vez por carga.
  let teamPanel = null, teamPanelAsked = false;
  async function loadTeamPanel() {
    try { const r = await adminAction(token, 'fair_panel'); if (r && r.ok) teamPanel = r.panel; } catch (e) {}
  }
  $: if (admin && approved && !teamPanelAsked) { teamPanelAsked = true; loadTeamPanel(); }

  // ── Cliente: comentar / enviar ──
  function submitComment(mid) {
    if (demo) return;
    const text = (drafts[mid] || '').trim();
    if (!text) return;
    drafts = { ...drafts, [mid]: '' };
    if (admin) { doReply(mid, text); } else { dispatch('comment', { mediaId: mid, text }); }
  }

  // ── Admin: acciones ──
  async function doReply(mid, body) {
    await adminAction(token, 'reply', { media_id: mid || '', body });
    await reload();
  }
  // Todo guardado admin pasa por aquí: si la sesión PHP caducó, deja de fallar en
  // silencio — se avisa en la barra y se notifica a la página para reabrir el login.
  function saveResult(r) {
    // El servidor marca offer_notified / valid_until_notified cuando el guardado cambió
    // una fecha que compromete al cliente y por eso salió un correo: quien edita tiene
    // que verlo, y saber CUÁL de las dos se ha comunicado.
    if (r && r.ok) {
      adminMsg = (r.offer_notified && r.valid_until_notified) ? L.datesNotified
        : r.offer_notified ? L.offerNotified
        : r.valid_until_notified ? L.validNotified
        : L.saved;
      // El texto de forma de pago de algún idioma contradice al reparto (o el contrato ya
      // emitido dice otro reparto): se guarda, pero hay que saberlo ahora y no el día de emitir.
      if (r.pay_warnings && r.pay_warnings.length) adminMsg += ` — ${L.genContractWarn} ${r.pay_warnings.join(' · ')}`;
      return true;
    }
    // Reparto de pago que no se entiende: el servidor no guarda NADA de este guardado y dice por qué.
    if (r && r.error === 'bad_split') { adminMsg = `${L.badSplit} ${r.detail || ''}`; return false; }
    adminMsg = r && r.error === 'unauthorized' ? L.sessionExpired : L.errGeneric;
    if (r && r.error === 'unauthorized') dispatch('expired');
    return false;
  }
  async function saveFields() {
    saving = true; adminMsg = '';
    const f = {};
    // Los campos por idioma viajan para TODOS los idiomas que se han abierto en esta
    // sesión de edición, no solo para el que está a la vista: quien escribe la sinopsis
    // en español, cambia a inglés, la escribe también y pulsa "Guardar cambios" espera
    // que se guarden las dos. Antes solo viajaba la visible y la otra se perdía.
    const buffers = { ...ebAll, [lang]: eb };
    for (const lg of Object.keys(buffers)) {
      const b = buffers[lg];
      for (const fl of ['title', 'memoria', 'synopsis', 'includes', 'excludes']) f[fl + '_' + lg] = langOut(lg, fl, b[fl], b);
      f['discount_label_' + lg] = langOut(lg, 'discLabel', b.discLabel, b);
      f['payment_terms_' + lg] = langOut(lg, 'payTerms', b.payTerms, b);
    }
    // Los campos comunes (cuenta, impuestos, fechas, estado) salen solo del buffer a la
    // vista: son los mismos en los dos idiomas y el del otro puede ser más antiguo.
    f.income_account = eb.income; f.bic_code = eb.bic; f.paid = eb.paid ? '1' : '0';
    f.client_email = eb.clientEmail;
    f.discount_amount = eb.discAmount || '0'; f.discount_deadline = eb.discDeadline || '';
    f.paused = eb.pausedOn ? '1' : '0'; f.paused_reason = eb.pausedReason || '';
    f.proposal_valid_until = eb.validUntil || '';
    f.payment_split = eb.paySplit || '';
    f.iva_rate = eb.ivaOn ? String(amt(eb.ivaPct) / 100) : '0';
    f.irpf_rate = eb.irpfOn ? String(amt(eb.irpfPct) / 100) : '0';
    const r = await adminAction(token, 'save', f);
    if (saveResult(r)) {
      const sentSnap = {};
      for (const lg of Object.keys(buffers)) sentSnap[lg] = textKey(buffers[lg]);
      snap = { ...snap, ...sentSnap };
      await reload();
    }
    saving = false;
  }
  // El descuento se persiste al salir de cualquiera de sus tres campos, como las celdas
  // del presupuesto: así no depende de que se pulse "Guardar cambios" al final, que es
  // donde se perdía si por medio hubo cualquier otro guardado parcial.
  // Serializado: los tres campos autoguardan al perder el foco y dos peticiones en
  // vuelo podían llegar desordenadas al servidor (la lenta, con datos viejos, pisaba
  // a la rápida y la oferta "volvía" a su primer valor). Con el candado, si llega un
  // guardado mientras otro está en vuelo, se anota y se relanza al terminar con el
  // buffer ya al día.
  let discSaving = false, discQueued = false;
  async function saveDiscount() {
    if (discSaving) { discQueued = true; return; }
    discSaving = true;
    try {
      const f = { discount_amount: eb.discAmount || '0', discount_deadline: eb.discDeadline || '' };
      f['discount_label_' + lang] = langOut(lang, 'discLabel', eb.discLabel, eb);
      const r = await adminAction(token, 'save', f);
      if (saveResult(r)) await reload();
    } finally {
      discSaving = false;
      if (discQueued) { discQueued = false; saveDiscount(); }
    }
  }
  /* Toda acción de edición pasa por aquí. Si el servidor la rechaza —lo normal es la
   * sesión caducada— hay que DECIRLO y volver a pedir la contraseña: hasta ahora,
   * añadir un concepto o enlazar un vídeo con la sesión vencida no hacía nada y no
   * explicaba nada, así que parecía que el botón estaba roto. */
  function adminOk(r, errMsg) {
    if (r && r.ok) return true;
    if (r && r.error === 'unauthorized') { adminMsg = L.sessionExpired; dispatch('expired'); }
    else adminMsg = errMsg || L.errGeneric;
    return false;
  }
  async function saveMediaDesc(m) {
    const f = { media_id: m.id };
    f['description_' + lang] = (m.description && m.description[lang]) || '';
    adminOk(await adminAction(token, 'edit_media', f));
  }
  // El servidor marca price_notified cuando el cambio ha bajado el subtotal y por eso
  // ha salido el correo de «mejor precio» al cliente: quien edita tiene que saberlo.
  function budgetOk(r) {
    if (!adminOk(r)) return false;
    adminMsg = r.price_notified ? L.priceNotified : '';
    return true;
  }
  async function editBudget(item) {
    const f = { item_id: item.id, amount: item.amount, is_optional: item.optional ? '1' : '0', is_active: item.active ? '1' : '0' };
    // El concepto en inglés que coincide con el español (o que no se ha tocado) se guarda
    // vacío: hereda el español y sigue al día cuando el español cambie.
    const cv = (item.concept && item.concept[lang]) ?? '';
    f['concept_' + lang] = lang === 'es' ? cv : (plainTxt(cv) === plainTxt(item.concept?.es) ? '' : cv);
    budgetOk(await adminAction(token, 'edit_budget', f));
    await reload();
  }
  // Activar/desactivar una opción (lo hace el equipo cuando el cliente confirma). La fila
  // se muta antes de guardar para que el total responda al instante; reload() fija lo
  // persistido.
  async function toggleOptional(item) {
    item.active = !item.active; data = data;
    budgetOk(await adminAction(token, 'edit_budget', { item_id: item.id, is_active: item.active ? '1' : '0' }));
    await reload();
  }
  // El CLIENTE conmuta una opción desde su página: se guarda por RPC (token), se avisa
  // al interlocutor y se recarga. Bloqueado si el proyecto está aprobado o paralizado
  // (la RPC lo rechaza también; aquí solo se evita el clic inútil).
  let optMsg = '';
  let optBusy = null;   // id de la partida cuya RPC está en vuelo: bloquea la casilla mientras
  async function clientToggle(item, e) {
    const box = e && e.currentTarget;
    // El estado que se pide es el que el cliente VE en la casilla, no el del modelo: si
    // hace dos clics seguidos, el segundo no vuelve a mandar el mismo estado.
    const want = box ? !!box.checked : !item.active;
    // Proyecto de DEMOSTRACIÓN (su enlace es público: lo publica la página «Proyecto
    // Auditado» en 11 idiomas): la casilla funciona en la propia pantalla, para que el
    // visitante vea cómo cambia el total, pero no se guarda ni se avisa a nadie —cada
    // clic de cada visitante sería un correo al interlocutor—. Igual que los comentarios
    // y la aprobación, que en la demo tampoco salen de la pantalla. La RPC y el PHP lo
    // rechazan también por su cuenta (is_demo), por si llega sin pasar por aquí.
    if (demo) { item.active = want; data = data; return; }
    if (approved || isPaused || optBusy) { if (box) box.checked = !!item.active; return; }
    optMsg = ''; optBusy = item.id;
    try {
      const r = await toggleClientOption(token, item.id, want);
      if (!r || !r.ok) {
        optMsg = r && r.error === 'locked' ? L.optLocked : L.errGeneric;
        // Sin éxito, la casilla vuelve a lo GUARDADO: el navegador ya la había conmutado al
        // hacer clic y el modelo no ha cambiado, así que Svelte no la corrige por sí solo
        // (la revisión del 04/11 lo cazó: casilla marcada, importe gris, «no incluido»).
        if (box) box.checked = !!item.active;
        return;
      }
      // Sin correo al equipo (decisión del usuario, 04/11/2026): los avisos por cambios
      // generaban ruido hasta molestar. El estado queda guardado y en el histórico de
      // precios; el único correo con la contabilidad es el de la APROBACIÓN. El PHP
      // (role=option) está apagado también, por CPX_CHANGE_NOTICES.
      await reload();
    } catch (err) {
      // rpc() lanza si Supabase no responde 2xx (red caída, 5xx): mismo tratamiento.
      optMsg = L.errGeneric;
      if (box) box.checked = !!item.active;
    } finally {
      optBusy = null;
    }
  }
  let nb = { concept: '', amount: '', optional: false };
  async function addBudget() {
    if (!nb.concept && !nb.amount) return;
    adminMsg = '';
    // El concepto nuevo se escribe en ESPAÑOL, que es el de los dos idiomas: en la vista
    // inglesa también, para que no nazca vacío en la española.
    const f = { amount: nb.amount || '0', is_optional: nb.optional ? '1' : '0', is_active: '0', concept_es: nb.concept };
    // Lo tecleado solo se borra si el concepto ha entrado de verdad: si falla, sigue
    // ahí para reintentarlo sin volver a escribirlo.
    if (budgetOk(await adminAction(token, 'add_budget', f))) nb = { concept: '', amount: '', optional: false };
    await reload();
  }
  async function delBudget(id) { budgetOk(await adminAction(token, 'del_budget', { item_id: id })); await reload(); }
  async function delMedia(id) { adminOk(await adminAction(token, 'del_media', { media_id: id })); await reload(); }

  // Reordenar archivos con las flechas ↑/↓. Se intercambia en local al instante
  // (respuesta inmediata) y se manda al servidor la lista COMPLETA de ids en su
  // nuevo orden; el PHP numera sort_order 1..N, así que el resultado es estable
  // aunque los archivos hubieran entrado todos con el 999 por defecto.
  let reordering = false;
  async function moveMedia(m, dir) {
    if (reordering || !data?.media) return;
    const list = [...data.media];
    const i = list.findIndex((x) => x.id === m.id);
    const j = i + dir;
    if (i < 0 || j < 0 || j >= list.length) return;
    [list[i], list[j]] = [list[j], list[i]];
    data = { ...data, media: list };
    reordering = true;
    const r = await adminAction(token, 'reorder_media', { order: list.map((x) => x.id).join(',') });
    if (!r || !r.ok) adminMsg = L.errOrder;
    await reload();
    reordering = false;
  }
  async function editMediaTitle(m) { await adminAction(token, 'save_media_placeholder', {}); }

  $: uploadErrMsg = {
    unauthorized: L.upErrUnauthorized,
    file_too_big: L.upErrServerLimit,
    too_big: L.upErrTooBig,
    too_big_post: L.upErrTooBigPost,
    bad_mime: L.upErrBadMime,
    partial: L.upErrPartial,
    storage: L.upErrStorage
  };
  async function uploadFiles(fileList) {
    const files = Array.from(fileList || []);
    if (!files.length) return;
    uploading = true; adminMsg = '';
    for (const file of files) {
      const r = await adminUpload(token, file);
      if (!r || !r.ok) {
        const code = r && r.error ? r.error : 'network';
        adminMsg = (uploadErrMsg[code] || (L.errUploading + ' ' + file.name)) + (code === 'unauthorized' ? '' : ' [' + file.name + ']');
        if (code === 'unauthorized') break;
      }
    }
    await reload();
    uploading = false;
  }
  function onDrop(e) { e.preventDefault(); dragOver = false; if (e.dataTransfer?.files) uploadFiles(e.dataTransfer.files); }
  let fileInput;

  // Enlazar media desde Google Drive (no ocupa Storage).
  let nl = { url: '', type: 'image', title: '' };
  async function addMediaLink() {
    if (!nl.url.trim()) return;
    uploading = true; adminMsg = '';
    const r = await adminAction(token, 'add_media_link', { url: nl.url.trim(), type: nl.type, title: nl.title.trim() });
    if (adminOk(r, r && r.error === 'bad_drive_url' ? L.errDriveUrl : L.errDriveLink)) {
      nl = { url: '', type: 'image', title: '' };
      await reload();
    }
    uploading = false;
  }
  async function notifyClient() {
    saving = true;
    const r = await notifySend(token, 'internal');
    saving = false; adminMsg = r && r.ok ? L.sentInternal : L.errNotify;
    // La miniatura con la que el cliente distingue este proyecto entre los suyos es su
    // primera imagen: si no hay ninguna, que quien avisa se entere ahora, no el cliente.
    if (r && r.ok && !(data?.media || []).some((m) => m && m.type === 'image' && m.src)) adminMsg += ' ' + L.notifyNoImage;
  }
</script>

<svelte:window on:keydown={onKeydownLight} on:beforeunload={onBeforeUnload} />
<svelte:document on:fullscreenchange={onFullscreenChange} on:webkitfullscreenchange={onFullscreenChange} />

<main class="pz" class:pz-admin={admin}>
  {#if admin}
    <div class="pz-adminbar">
      <span class="pz-adminbadge">✎ {L.edit}</span>
      <button class="pz-abtn" on:click={saveFields} disabled={saving}>{saving ? '…' : L.save}</button>
      <button class="pz-abtn ghost" on:click={notifyClient} disabled={saving}>{L.notify}</button>
      {#if textDirty}<span class="pz-dirtymsg">● {L.unsaved}</span>{/if}
      {#if adminMsg}<span class="pz-adminmsg">{adminMsg}</span>{/if}
    </div>
    {#if lang !== 'es'}
      <div class="pz-langnote">
        <span>{L.enHint}</span>
        {#if enOverrides.length || enConceptOverrides.length}
          <span class="pz-langnote-own">{L.enOwn}: {[...enOverrides.map((f) => L.fieldNames[f]), ...(enConceptOverrides.length ? [L.enConcepts(enConceptOverrides.length)] : [])].join(' · ')}</span>
          <button type="button" class="pz-abtn ghost pz-langnote-btn" on:click={useSpanishEverywhere} disabled={saving}>{L.useEs}</button>
        {/if}
      </div>
    {/if}
  {/if}

  {#if isPaused}
    <div class="pz-paused-banner" role="status">
      <strong>⏸ {L.pausedTitle}</strong>{#if pausedReasonText} · {L.pausedReasonLabel}: {pausedReasonText}{/if}
      <span class="pz-paused-note">{L.pausedClientNote}</span>
    </div>
  {/if}
  <header class="pz-top">
    <div class="pz-id">
      <span class="pz-client" class:pz-blur={demo}>{data.client_name}</span>
      <span class="pz-ref">{L.ref}: <span class:pz-blur={demo}>{data.ref}</span></span>
    </div>
    <div class="pz-toggle" role="group" aria-label={L.langAria}>
      <button class:on={lang === 'es'} on:click={() => lang = 'es'}>ES</button>
      <button class:on={lang === 'en'} on:click={() => lang = 'en'}>EN</button>
    </div>
  </header>

  {#if admin}
    <input class="pz-edit pz-edit-title" bind:value={eb.title} on:blur={saveText} placeholder={L.titlePh} />
    <!-- Evento relacionado: predictor igual que el buscador de la portada. Se guarda
         al elegir (no espera a "Guardar cambios"), como los campos del descuento. -->
    <div class="pz-event-edit">
      <label class="pz-elabel" for="pz-event">{L.event}</label>
      {#if fairInfo}
        <p class="pz-event pz-event-current">
          <a href={fairHref(fairInfo.slug, lang)} target="_blank" rel="noopener">{fairInfo.name}</a>{#if fairInfo.city} · {fairInfo.city}{/if}{#if fairInfo.dates} · <strong>{fairInfo.dates}</strong>{/if}
          <button type="button" class="pz-event-clear" on:click={() => pickFair('')}>{L.eventClear}</button>
        </p>
      {/if}
      <input id="pz-event" class="pz-edit" autocomplete="off" bind:value={fairQuery}
        placeholder={L.eventPh} on:focus={() => fairFocus = true}
        on:blur={() => setTimeout(() => fairFocus = false, 120)} on:keydown={fairKeydown} />
      {#if fairFocus && fairMatches.length}
        <ul class="pz-event-list">
          {#each fairMatches as m, i}
            <li class:on={i === fairIdx}>
              <button type="button" on:mousedown|preventDefault={() => pickFair(m.slug)}>
                <strong>{m.name}</strong>{#if m.city} <span class="pz-event-city">· {m.city}</span>{/if}{#if m.dates} <span class="pz-event-date">· {m.dates}</span>{/if}
              </button>
            </li>
          {/each}
        </ul>
      {/if}
    </div>
  {:else}
    <h1 class="pz-title" class:pz-blur={demo}>{tx(data.title)}</h1>
    {#if fairInfo}
      <p class="pz-event">{L.event}: <a href={fairHref(fairInfo.slug, lang)}>{fairInfo.name}</a>{#if fairInfo.city} · {fairInfo.city}{/if}{#if fairInfo.dates} · <strong>{fairInfo.dates}</strong>{/if}</p>
    {/if}
  {/if}
  <p class="pz-inter">
    {L.interlocutor}: <strong>{data.interlocutor.name}</strong> · {tx(data.interlocutor.role)} ·
    <a href="mailto:{data.interlocutor.email}">{data.interlocutor.email}</a>
  </p>

  {#if admin}
    <div class="pz-admin-field">
      <label class="pz-elabel" for="pz-client-email">{L.clientEmail}</label>
      <input id="pz-client-email" class="pz-edit" type="email" multiple bind:value={eb.clientEmail} placeholder={L.clientEmailPh} />
    </div>
  {/if}

  <!-- Sinopsis (18/09/2026): texto enriquecido (estilos y listas) entre el interlocutor y
       la propuesta gráfica. Editable en ES y EN desde el modo edición; el servidor limpia
       el HTML con una lista blanca (cpx_clean_html). -->
  {#if admin}
    <section class="pz-block pz-synopsis-block">
      <h2 class="pz-h2">{L.synopsis}</h2>
      <div on:focusout={saveTextSoon}><RichEditor bind:value={eb.synopsis} placeholder={L.synopsisPh} {lang} /></div>
    </section>
  {:else if hasTxt(tx(data.synopsis))}
    <section class="pz-block pz-synopsis-block">
      <h2 class="pz-h2">{L.synopsis}</h2>
      <div class="pz-synopsis" class:pz-blur={demo}>{@html tx(data.synopsis)}</div>
    </section>
  {/if}

  <!-- Cronograma de hitos (30/11/2026): se activa al aprobar el proyecto. El cliente lo
       ve en cuanto hay hitos; el equipo lo prepara aquí mismo en modo edición. -->
  {#if approved && (admin || (data.milestones && data.milestones.length))}
    <section class="pz-block pz-timeline-block">
      <ProjectTimeline milestones={data.milestones || []} {lang} {admin} {token} {reload}
        projectTitle={tx(data.title)} projectRef={data.ref || ''} approvedAt={data.approved_at || ''}
        fairName={fairInfo ? fairInfo.name : ''} fairStart={fairInfo ? fairInfo.start : ''} fairEnd={fairInfo ? fairInfo.end : ''} />
    </section>
  {:else if admin}
    <p class="pz-drive-hint pz-timeline-off">{lang === 'en' ? 'The project schedule becomes available once the client approves the quote.' : 'El cronograma del proyecto se activa cuando el cliente aprueba el presupuesto.'}</p>
  {/if}

  <section class="pz-block pz-media-block">
    {#if !BRAND.leadGen}
      <a class="pz-guarantee-stamp" href="https://standarte.es/proyecto-auditado" aria-label={L.guaranteeAria} target="_blank" rel="noopener">
        <img src="/img/100x100-guaranted.png" alt="" loading="lazy" width="400" height="400" />
      </a>
    {/if}
    <h2 class="pz-h2">{L.media}</h2>
    {#each data.media as m, mi (m.id)}
      <article class="pz-media">
        <!-- svelte-ignore a11y-no-static-element-interactions a11y-click-events-have-key-events -->
        <div
          class="pz-visual pz-visual-{m.type}"
          class:pz-zoomable={!admin && isLbItem(m)}
          role={!admin && isLbItem(m) ? 'button' : undefined}
          tabindex={!admin && isLbItem(m) ? 0 : undefined}
          on:click={() => openLightbox(m)}
          on:keydown={(e) => { if ((e.key === 'Enter' || e.key === ' ') && !admin && isLbItem(m)) { e.preventDefault(); openLightbox(m); } }}
        >
          {#if m.type === 'model'}
            <div class="pz-3d">◈ {L.model}</div>
            {#if m.src && !admin}<span class="pz-3d-hint">{L.viewModel} ⤢</span>{/if}
            {#if admin && m.src}<a class="pz-3d-btn" href={isDriveUrl(m.src) ? m.src : m.src} target="_blank" rel="noopener">{L.viewModel}</a>{/if}
          {:else if m.src}
            {#if m.type === 'image'}
              <img class="pz-thumb" src={m.src} alt={tx(m.title)} loading="lazy" />
            {:else if isDriveEmbed(m.src)}
              {#if driveThumb(m.src)}<img class="pz-thumb" src={driveThumb(m.src)} alt={tx(m.title)} loading="lazy" />{/if}
              <span class="pz-play" aria-hidden="true">▶</span>
            {:else}
              <video class="pz-thumb" src={m.src} poster={m.poster} preload="metadata" muted></video>
              <span class="pz-play" aria-hidden="true">▶</span>
            {/if}
            {#if !admin && isLbItem(m)}
              <span class="pz-hints">
                <!-- La descarga es un enlace de verdad, así que hay que impedir que el
                     clic (o el Enter) llegue a la tarjeta y abra además la ampliación. -->
                {#if m.type === 'image'}
                  <a class="pz-dl-hint" href={downloadUrl(m.src)} target="_blank" rel="noopener" download
                     title={L.dlImage} aria-label={L.dlImage}
                     on:click|stopPropagation={() => {}} on:keydown|stopPropagation={() => {}}>⤓</a>
                {/if}
                <span class="pz-zoom-hint" aria-hidden="true">⤢</span>
              </span>
            {/if}
          {:else}
            <span class="pz-visual-tag">{m.type === 'image' ? L.image : L.video} {m.type === 'image' ? imageIndex(m) : videoIndex(m)}</span>
            {#if m.type === 'video'}<span class="pz-play" aria-hidden="true">▶</span>{/if}
            <span class="pz-visual-title">{tx(m.title)}</span>
          {/if}
          {#if admin}
            <button class="pz-del-media" title={L.del} on:click|stopPropagation={() => delMedia(m.id)}>×</button>
            <div class="pz-order">
              <button class="pz-ord-btn" title={L.moveUp} disabled={mi === 0 || reordering} on:click|stopPropagation={() => moveMedia(m, -1)}>↑</button>
              <span class="pz-ord-n">{mi + 1}</span>
              <button class="pz-ord-btn" title={L.moveDown} disabled={mi === data.media.length - 1 || reordering} on:click|stopPropagation={() => moveMedia(m, 1)}>↓</button>
            </div>
          {/if}
        </div>

        <div class="pz-chat">
          <div class="pz-thread">
            {#if !mediaComments(m.id).length}
              <p class="pz-empty">{L.noComments}</p>
            {:else}
              {#each mediaComments(m.id) as c (c.id)}
                <div class="pz-msg" class:internal={c.author === 'internal'}>
                  <span class="pz-msg-who">{c.author === 'client' ? (data.client_name || L.client) : L.team}</span>
                  <span class="pz-msg-text">{c.body}</span>
                  <span class="pz-msg-time">{fmtTime(c.created_at)}</span>
                </div>
              {/each}
            {/if}
          </div>
          <div class="pz-compose">
            <input type="text" placeholder={admin ? L.replyPh : L.commentPh} bind:value={drafts[m.id]} disabled={demo} on:keydown={(e) => { if (e.key === 'Enter') submitComment(m.id); }} />
            <button type="button" on:click={() => submitComment(m.id)} disabled={demo}>{admin ? L.reply : L.comment}</button>
          </div>
        </div>

        {#if admin}
          <div class="pz-mediadesc">
            <label class="pz-elabel" for="desc-{m.id}">{L.mediaDescLabel}</label>
            <input id="desc-{m.id}" class="pz-edit" bind:value={m.description[lang]} on:blur={() => saveMediaDesc(m)} placeholder={L.mediaDescPh} />
          </div>
        {/if}
      </article>
    {/each}

    {#if admin}
      <!-- svelte-ignore a11y-no-static-element-interactions a11y-click-events-have-key-events -->
      <div class="pz-drop" class:over={dragOver}
        on:dragover|preventDefault={() => dragOver = true}
        on:dragleave={() => dragOver = false}
        on:drop={onDrop}
        on:click={() => fileInput.click()}>
        {uploading ? '⏳ Subiendo…' : '⤓ ' + L.drop}
        <input bind:this={fileInput} type="file" accept="image/*,video/*,.glb" multiple hidden on:change={(e) => uploadFiles(e.target.files)} />
      </div>

      <div class="pz-drive">
        <div class="pz-drive-head">🔗 {L.driveTitle}</div>
        <div class="pz-drive-row">
          <select bind:value={nl.type} class="pz-drive-type">
            <option value="image">{L.image}</option>
            <option value="video">{L.video}</option>
            <option value="model">{L.model}</option>
          </select>
          <input class="pz-drive-url" type="url" bind:value={nl.url} placeholder={L.driveUrlPh} />
          <input class="pz-drive-t" type="text" bind:value={nl.title} placeholder={L.driveTitlePh} />
          <button class="pz-drive-add" type="button" on:click={addMediaLink} disabled={uploading}>{L.driveAdd}</button>
        </div>
        <p class="pz-drive-hint">{L.driveHint}</p>
      </div>
    {/if}
  </section>

  <section class="pz-block">
    <h2 class="pz-h2">{L.memoria}</h2>
    {#if admin}
      <textarea class="pz-edit" rows="3" bind:value={eb.memoria} on:blur={saveText} placeholder={L.memoriaPh}></textarea>
      <div class="pz-inex">
        <div><label class="pz-elabel">{L.includes} {L.linesHint}</label><textarea class="pz-edit" rows="3" bind:value={eb.includes} on:blur={saveText}></textarea></div>
        <div><label class="pz-elabel">{L.excludes} {L.linesHint}</label><textarea class="pz-edit" rows="3" bind:value={eb.excludes} on:blur={saveText}></textarea></div>
      </div>
    {:else}
      <p class="pz-memoria">{tx(data.memoria)}</p>
      <div class="pz-inex">
        <div><h3 class="pz-h3">{L.includes}</h3><ul>{#each (tx(data.includes) || []) as it}<li>{it}</li>{/each}</ul></div>
        <div><h3 class="pz-h3">{L.excludes}</h3><ul class="pz-ex">{#each (tx(data.excludes) || []) as it}<li>{it}</li>{/each}</ul></div>
      </div>
    {/if}
  </section>

  <section class="pz-block">
    <div class="pz-budget-head">
      <h2 class="pz-h2">{L.budget}</h2>
      <!-- Presupuesto formal en PDF (01/12/2026): lo genera admin/presupuesto_pdf.php con el
           membrete de Standarte y las MISMAS cifras que esta tabla. En modo edición sale de
           lo GUARDADO: hay que guardar antes los cambios para verlos en el PDF. -->
      <a class="pz-pdf-btn" href={quotePdfUrl} target="_blank" rel="noopener" title={L.quotePdfTitle}>⤓ {L.quotePdf}</a>
    </div>
    <div class="pz-sheet-wrap">
      {#if data.paid}<div class="pz-stamp">{L.paid}</div>{/if}
      {#if approved}<div class="pz-stamp pz-stamp-approved">{L.approved}</div>{/if}
      <table class="pz-sheet">
        <thead><tr><th>{L.concept}</th><th class="num">{L.amount}</th>{#if admin}<th></th>{/if}</tr></thead>
        <tbody>
          {#each data.budget as it (it.id || tx(it.concept))}
            <!-- Fila opcional: fondo verde suave y casilla a la izquierda. Activada suma;
                 desactivada se ve con su importe pero no participa en el total. En
                 edición la casilla conmuta; al cliente se le muestra el estado. -->
            <tr class:pz-opt={it.optional} class:pz-opt-off={it.optional && !it.active}>
              {#if admin}
                <td class="pz-concept-cell">
                  {#if it.optional}<input type="checkbox" class="pz-optchk" checked={!!it.active} title={L.optionalToggle} aria-label={L.optionalToggle} on:change={() => toggleOptional(it)} />{/if}
                  <input class="pz-cell" value={tx(it.concept)} on:input={(e) => { it.concept = { ...it.concept, [lang]: e.currentTarget.value }; }} on:blur={() => editBudget(it)} />
                  {#if it.optional}<span class="pz-opt-tag">{L.optional}</span>{/if}
                </td>
                <!-- La autoasignación de `data` fuerza el recálculo de los totales en cada
                     pulsación: al teclear se muta la fila dentro de data.budget y los `$:`
                     que dependen de `data` no se re-ejecutan solos. Al salir del campo
                     (blur) se persiste y reload() deja fijado lo guardado. -->
                <td class="num"><input class="pz-cell pz-cell-num" inputmode="decimal" bind:value={it.amount} on:input={() => { data = data; }} on:blur={() => editBudget(it)} /></td>
                <td><button class="pz-del" on:click={() => delBudget(it.id)}>×</button></td>
              {:else}
                <td class="pz-concept-cell">
                  {#if it.optional}<input type="checkbox" class="pz-optchk" checked={!!it.active} disabled={approved || isPaused || optBusy !== null} title={L.optionalClient} aria-label={L.optionalClient} on:change={(e) => clientToggle(it, e)} />{/if}
                  {tx(it.concept)}
                  <!-- El espacio va como expresión: Svelte recorta el blanco inicial del bloque y
                       la etiqueta salía «OPTIONAL· NOT INCLUDED» (visto en la prueba en vivo del 04/11). -->
                  {#if it.optional}<span class="pz-opt-tag">{L.optional}{#if !it.active}{' · '}{L.optInactive}{/if}</span>{/if}
                </td>
                <td class="num" class:pz-amt-off={it.optional && !it.active}>{fmt(Number(it.amount))}</td>
              {/if}
            </tr>
          {/each}
          {#if admin}
            <tr class="pz-addrow" class:pz-opt={nb.optional}>
              <td class="pz-concept-cell">
                <label class="pz-optnew" title={L.optionalHint}><input type="checkbox" bind:checked={nb.optional} /> {L.optional}</label>
                <input class="pz-cell" bind:value={nb.concept} placeholder="+ {L.concept}" />
              </td>
              <td class="num"><input class="pz-cell pz-cell-num" bind:value={nb.amount} placeholder="€" /></td>
              <td><button class="pz-add" on:click={addBudget}>+</button></td>
            </tr>
          {/if}
        </tbody>
        <tfoot>
          {#if optMsg}<tr><td colspan={admin ? 3 : 2} class="pz-opt-msg">{optMsg}</td></tr>{/if}
          {#if discAmount > 0}
            <tr><td>{L.subtotal}</td><td class="num">{fmt(subtotal)}{#if usdRate}<span class="pz-usd">{fmtUsd(subtotal)}</span>{/if}</td>{#if admin}<td></td>{/if}</tr>
            <tr class="pz-disc" class:expired={discApplied === 0}>
              <td>{tx(data.discount?.label) || L.promptDiscount}{#if discShownDeadline} · {L.until} <strong>{fmtDate(discShownDeadline)}</strong> {L.inclusive}{/if}{#if discApplied === 0} ({L.expired}){/if}</td>
              <td class="num">{discApplied > 0 ? '− ' + fmt(discApplied) : '—'}{#if usdRate && discApplied > 0}<span class="pz-usd">− {fmtUsd(discApplied)}</span>{/if}</td>{#if admin}<td></td>{/if}
            </tr>
          {/if}
          <tr class="sum"><td>{L.base}</td><td class="num">{fmt(base)}{#if usdRate}<span class="pz-usd">{fmtUsd(base)}</span>{/if}</td>{#if admin}<td></td>{/if}</tr>
          {#if ivaRate > 0}<tr><td>{ivaLabel}</td><td class="num">+ {fmt(iva)}{#if usdRate}<span class="pz-usd">+ {fmtUsd(iva)}</span>{/if}</td>{#if admin}<td></td>{/if}</tr>{/if}
          {#if irpfRate > 0}<tr><td>{irpfLabel}</td><td class="num">− {fmt(irpf)}{#if usdRate}<span class="pz-usd">− {fmtUsd(irpf)}</span>{/if}</td>{#if admin}<td></td>{/if}</tr>{/if}
          <tr class="grand"><td>{L.total}</td><td class="num"><span class:pz-blur={demo}>{fmt(total)}</span></td>{#if admin}<td></td>{/if}</tr>
          {#if usdRate}
            <tr class="pz-usd-row"><td>{L.totalUsd}</td><td class="num"><span class:pz-blur={demo}>{fmtUsd(total)}</span></td>{#if admin}<td></td>{/if}</tr>
          {/if}
        </tfoot>
      </table>
      {#if proposalValidUntil || payTermsText}
        <dl class="pz-budget-meta">
          {#if proposalValidUntil}
            <div class:pz-meta-expired={proposalExpired}>
              <dt>{L.validUntilLabel}</dt>
              <dd>{fmtDate(new Date(proposalValidUntil + 'T12:00:00'))}{#if proposalExpired} · <strong>{L.proposalExpired}</strong>{/if}</dd>
            </div>
          {/if}
          {#if payTermsText}
            <div><dt>{L.payTerms}</dt><dd>{payTermsText}</dd></div>
          {/if}
        </dl>
      {/if}
      {#if rateNote}<p class="pz-rate-note">{rateNote}</p>{/if}
    </div>
    {#if admin}
      <div class="pz-disc-edit">
        <label class="pz-elabel">{L.promptDiscount}</label>
        <div class="pz-disc-edit-row">
          <input class="pz-edit pz-disc-amount" inputmode="decimal" bind:value={eb.discAmount} on:blur={saveDiscount} placeholder={L.discAmountPh} />
          <input class="pz-edit pz-disc-date" type="date" bind:value={eb.discDeadline} on:change={saveDiscount} />
          <input class="pz-edit pz-disc-label" bind:value={eb.discLabel} on:blur={saveDiscount} placeholder={L.discLabelPh} />
        </div>
        <p class="pz-drive-hint">{L.discHint}</p>
      </div>
      <label class="pz-elabel" style="margin-top:12px;display:block">{L.validUntilLabel}</label>
      <input class="pz-edit pz-disc-date" type="date" bind:value={eb.validUntil} />
      <label class="pz-elabel" style="margin-top:12px;display:block">{L.payTerms}</label>
      <input class="pz-edit" bind:value={eb.payTerms} placeholder={L.payTermsPh} />
      <label class="pz-elabel" style="margin-top:10px;display:block">{L.paySplit}</label>
      <input class="pz-edit" bind:value={eb.paySplit} placeholder={L.paySplitPh} />
      <p class="pz-drive-hint">{L.paySplitHint}</p>
      <label class="pz-elabel" style="margin-top:12px;display:block" for="pz-account">{L.account}</label>
      <select id="pz-account" class="pz-edit" value={eb.accountId || (legacyAccount ? '__legacy' : '')}
        on:change={(e) => pickAccount(e.currentTarget.value)}>
        {#if legacyAccount}<option value="__legacy">{legacyAccount.iban}{#if legacyAccount.bic} · BIC {legacyAccount.bic}{/if}</option>{/if}
        {#each paymentAccounts as a}
          <option value={a.id}>{a.bank} — {a.iban} · BIC {a.bic}</option>
        {/each}
      </select>
      <label class="pz-elabel" style="margin-top:12px;display:block">{L.taxesTitle}</label>
      <div class="pz-tax-row">
        <label class="pz-paidtoggle pz-taxtoggle"><input type="checkbox" bind:checked={eb.ivaOn} /> {L.applyIva}</label>
        {#if eb.ivaOn}<input class="pz-edit pz-tax-pct" inputmode="decimal" bind:value={eb.ivaPct} /><span class="pz-tax-sign">%</span>{/if}
      </div>
      <div class="pz-tax-row">
        <label class="pz-paidtoggle pz-taxtoggle"><input type="checkbox" bind:checked={eb.irpfOn} /> {L.applyIrpf}</label>
        {#if eb.irpfOn}<input class="pz-edit pz-tax-pct" inputmode="decimal" bind:value={eb.irpfPct} /><span class="pz-tax-sign">%</span>{/if}
      </div>
      <p class="pz-drive-hint">{L.taxHint}</p>
      <label class="pz-paidtoggle"><input type="checkbox" bind:checked={eb.paid} /> {L.paid}</label>
      <div class="pz-pause-edit">
        <label class="pz-paidtoggle pz-pausetoggle"><input type="checkbox" bind:checked={eb.pausedOn} /> {L.pausedLabel}</label>
        {#if eb.pausedOn}<input class="pz-edit" bind:value={eb.pausedReason} placeholder={L.pausedReasonPh} />{/if}
      </div>
      {#if approved}
        <div class="pz-admin-bill">
          <p class="pz-approved-note">✓ {L.approved} · {L.approvedOn} {data.approved_at ? fmtDate(new Date(data.approved_at)) : ''}{data.approved_with_offer ? ' · ' + L.approveWithOffer : ''}</p>
          {#if data.billing && (data.billing.company || data.billing.cif || data.billing.address)}
            <dl class="pz-paylist pz-bill-ro">
              <div><dt>{L.razon}</dt><dd>{data.billing.company || '—'}</dd></div>
              <div><dt>{L.cif}</dt><dd>{data.billing.cif || '—'}</dd></div>
              <div><dt>{L.address}</dt><dd>{[data.billing.address, data.billing.postal_code, data.billing.city, data.billing.country].filter(Boolean).join(' · ') || '—'}</dd></div>
            </dl>
          {/if}
          <!-- El acceso al panel de la feria, para que el equipo pueda contratar servicios. -->
          <dl class="pz-paylist pz-bill-ro pz-panel-ro" class:pz-panel-ro-empty={!fairPanelDone}>
            <div><dt>{L.panelUrl}</dt><dd>{teamPanel?.url || '—'}</dd></div>
            <div><dt>{L.panelUser}</dt><dd>{teamPanel?.user || '—'}</dd></div>
            <div><dt>{L.panelPass}</dt><dd>{teamPanel?.password || '—'}</dd></div>
          </dl>
          <!-- Emitir el contrato: solo en modo edición y solo cuando el cliente ya dejó
               razón social, CIF y dirección, que es lo que el contrato necesita. -->
          {#if billingDone}
            <div class="pz-contract-gen">
              <p class="pz-contract-hint">{L.genContractHint}</p>
              <div class="pz-billing-actions">
                <button class="pz-abtn" type="button" on:click={doIssueContract} disabled={issuingContract}>{issuingContract ? '…' : (contractIssued ? L.regenContract : L.genContract)}</button>
                {#if contractMsg}<span class="pz-billing-msg" class:pz-contract-err={contractErr}>{contractMsg}</span>{/if}
              </div>

              <!-- Facturas: una o dos según el reparto. El número lo escribe el gestor. -->
              <h3 class="pz-h3 pz-inv-h3">{L.invTitle} <span class="pz-inv-split">{L.invSplitIs} {splitPct.map((x) => x + ' %').join(' / ')}</span></h3>
              {#each splitPct as pct, k}
                {@const which = k + 1}
                {@const bloqueada = which === 2 && !invoiceOnePaid}
                <div class="pz-inv-row" class:pz-inv-locked={bloqueada}>
                  <span class="pz-inv-label">{splitPct.length === 1 ? L.invSingle : (which === 1 ? L.invOne : L.invTwo)} · {pct} %</span>
                  <input class="pz-edit pz-inv-num" bind:value={invNumber[which]} placeholder={L.invNumberPh} disabled={bloqueada || issuingInvoice === which} />
                  <button class="pz-abtn" type="button" on:click={() => doIssueInvoice(which)} disabled={bloqueada || issuingInvoice === which}>{issuingInvoice === which ? '…' : L.genInvoice}</button>
                </div>
                {#if bloqueada}<p class="pz-inv-hint">{L.invTwoLocked}</p>{/if}
              {/each}
              {#if invoiceMsg}<p class="pz-billing-msg" class:pz-contract-err={invoiceErr}>{invoiceMsg}</p>{/if}

              <!-- Factura EXTRA: un cargo fuera del reparto. Número, concepto e importe sin
                   impuestos; con «Probar» el PDF va solo a Javier. -->
              <div class="pz-inv-extra">
                <h4 class="pz-inv-h4">{L.invExtraTitle}</h4>
                <p class="pz-inv-hint">{L.invExtraHint}</p>
                {#if taxLine}<p class="pz-inv-tax">{taxLine}</p>{/if}
                <div class="pz-inv-row">
                  <input class="pz-edit pz-inv-num" bind:value={ex.number} placeholder={L.invNumberPh} disabled={issuingExtra} />
                  <input class="pz-edit pz-inv-concept" bind:value={ex.concept} placeholder={L.invConceptPh} maxlength="160" disabled={issuingExtra} />
                  <input class="pz-edit pz-inv-amt" inputmode="decimal" bind:value={ex.amount} placeholder={L.invAmountPh} disabled={issuingExtra} />
                </div>
                <div class="pz-inv-row">
                  <button class="pz-abtn" type="button" on:click={() => doIssueExtra(false)} disabled={issuingExtra}>{issuingExtra ? '…' : L.genInvoiceExtra}</button>
                  <button class="pz-abtn pz-abtn-test" type="button" on:click={() => doIssueExtra(true)} disabled={issuingExtra}>{L.testInvoiceExtra}</button>
                </div>
                {#if extraMsg}<p class="pz-billing-msg" class:pz-contract-err={extraErr}>{extraMsg}</p>{/if}
                {#if (data.extra_invoices || []).length}
                  <p class="pz-inv-exlist-h">{L.invExtraList}</p>
                  <ul class="pz-inv-exlist">
                    {#each data.extra_invoices as inv (inv.id)}
                      <li>
                        <span class="pz-inv-exnum">{inv.number}</span>
                        <span class="pz-inv-exconcept">{inv.concept}</span>
                        <span class="pz-inv-examt">{fmt(Number(inv.amount))}</span>
                        <span class="pz-inv-tag" class:pz-inv-tag-done={inv.state === 'cursado'}>{inv.state === 'cursado' ? L.extraPaid : L.extraPending}</span>
                        <button type="button" class="pz-inv-state" on:click={() => setExtraState(inv)}>{inv.state === 'cursado' ? L.markUnpaid : L.markPaid}</button>
                      </li>
                    {/each}
                  </ul>
                {/if}
              </div>
            </div>
          {/if}
          <!-- Aquí es donde el equipo sube el contrato y las facturas: esta rama es la
               única que se pinta en modo edición. -->
          <ProjectDocs {docs} {states} extras={data.extra_invoices || []} paid={!!data.paid} {admin} {token} {L} {reload} />
        </div>
      {/if}
    {:else if approved}
      <div class="pz-payinfo">
        <h3 class="pz-h3">{L.payTitle}</h3>
        <dl class="pz-paylist">
          {#if data.income_account}<div><dt>{L.account}</dt><dd>{data.income_account}</dd></div>{/if}
          {#if data.bic_code}<div><dt>BIC</dt><dd>{data.bic_code}</dd></div>{/if}
          <div><dt>{L.subject}</dt><dd>{tx(data.title)}</dd></div>
          <div><dt>{L.beneficiary}</dt><dd>Francisco Javier García Márquez · DNI 34779359R <span class="pz-owner">({L.owner})</span></dd></div>
        </dl>
        {#if data.approved_at}<p class="pz-approved-note">✓ {L.approvedOn} {fmtDate(new Date(data.approved_at))}</p>{/if}

        <h3 class="pz-h3 pz-billing-h3">{L.billingTitle}</h3>
        <!-- 01/12/2026, decisión del usuario: aprobado con oferta y sin datos de facturación,
             el descuento no tiene efecto hasta completarlos. Lo mismo que dice el recordatorio
             diario (admin/cron_facturacion.php); sin contrato emitido todavía. -->
        {#if !billingDone && data.approved_with_offer && discApplied > 0 && (!states.contrato || states.contrato === 'pendiente')}
          <p class="pz-billing-warn" role="alert">{L.billingWarn}</p>
        {/if}
        <div class="pz-billing">
          <label><span class="pz-elabel">{L.razon}</span><input class="pz-edit" bind:value={bb.company} /></label>
          <label><span class="pz-elabel">{L.cif}</span><input class="pz-edit" bind:value={bb.cif} /></label>
          <label class="pz-billing-wide"><span class="pz-elabel">{L.address}</span><input class="pz-edit" bind:value={bb.address} /></label>
          <label><span class="pz-elabel">{L.postal}</span><input class="pz-edit" bind:value={bb.postal} /></label>
          <label><span class="pz-elabel">{L.city}</span><input class="pz-edit" bind:value={bb.city} /></label>
          <label><span class="pz-elabel">{L.country}</span><input class="pz-edit" bind:value={bb.country} /></label>
        </div>
        <div class="pz-billing-actions">
          <button class="pz-abtn" type="button" on:click={doSaveBilling} disabled={savingBilling}>{savingBilling ? '…' : L.saveBilling}</button>
          {#if billingMsg}<span class="pz-billing-msg">{billingMsg}</span>{/if}
        </div>

        <!-- Bloque aparte, con fondo propio: el acceso al panel de expositor de la feria.
             Se queda resaltado mientras falte alguno de los tres datos. -->
        <div class="pz-panelbox" class:pz-panelbox-pending={!fairPanelDone}>
          <h3 class="pz-h3 pz-panel-h3">{L.panelTitle}</h3>
          <p class="pz-panel-intro">{L.panelIntro}</p>
          {#if !fairPanelDone}<p class="pz-panel-pending">{L.panelPending}</p>{/if}
          <div class="pz-billing">
            <label class="pz-billing-wide">
              <span class="pz-elabel">{L.panelUrl}{#if fpSaved.url} · <span class="pz-panel-ok">{L.panelStored}</span>{/if}</span>
              <input class="pz-edit" type="url" inputmode="url" placeholder={fpSaved.url ? L.panelKeepPh : 'https://…'} bind:value={fp.url} />
            </label>
            <label>
              <span class="pz-elabel">{L.panelUser}{#if fpSaved.user} · <span class="pz-panel-ok">{L.panelStored}</span>{/if}</span>
              <input class="pz-edit" autocomplete="off" placeholder={fpSaved.user ? L.panelKeepPh : ''} bind:value={fp.user} />
            </label>
            <label>
              <span class="pz-elabel">{L.panelPass}{#if fpSaved.password} · <span class="pz-panel-ok">{L.panelStored}</span>{/if}</span>
              <span class="pz-pass-wrap">
                {#if showPanelPass}
                  <input class="pz-edit" type="text" autocomplete="off" placeholder={fpSaved.password ? L.panelKeepPh : ''} bind:value={fp.password} />
                {:else}
                  <input class="pz-edit" type="password" autocomplete="new-password" placeholder={fpSaved.password ? L.panelKeepPh : ''} bind:value={fp.password} />
                {/if}
                <button class="pz-pass-toggle" type="button" on:click={() => (showPanelPass = !showPanelPass)}>{showPanelPass ? L.panelHide : L.panelShow}</button>
              </span>
            </label>
          </div>
          <p class="pz-panel-privacy">{L.panelPrivacy}</p>
          <div class="pz-billing-actions">
            <button class="pz-abtn" type="button" on:click={doSaveFairPanel} disabled={savingPanel}>{savingPanel ? '…' : L.savePanel}</button>
            {#if panelMsg}<span class="pz-billing-msg">{panelMsg}</span>{/if}
          </div>
        </div>

        <ProjectDocs {docs} {states} extras={data.extra_invoices || []} paid={!!data.paid} {admin} {token} {L} {reload} />

        <p class="pz-thanks">{L.thanks}</p>
      </div>
    {:else}
      <div class="pz-approve-wrap">
        <!-- C1: cita de cierre de expediente (opcional), atada a la aprobación. -->
        <textarea class="pz-testimonial" bind:value={testimonial} rows="2" placeholder={L.testimonialPh} disabled={approving || demo}></textarea>
        <button class="pz-approve" class:pz-approve-offer={discValid && !proposalExpired && !isPaused} type="button" on:click={approve} disabled={approving || demo || proposalExpired || isPaused}>
          {approving ? '…' : (discValid && !proposalExpired ? L.approveWithOffer : L.approve)}
        </button>
        {#if proposalExpired}<p class="pz-proposal-expired">{L.proposalExpiredNote}</p>{/if}
      </div>
    {/if}
  </section>

  {#if lightbox}
    <!-- svelte-ignore a11y-click-events-have-key-events a11y-no-static-element-interactions -->
    <div class="pz-lightbox" role="dialog" aria-modal="true" aria-label={tx(lightbox.title)} on:click|self={closeLightbox}>
      <button class="pz-lb-close" type="button" on:click={closeLightbox} aria-label="×">×</button>
      {#if lbList.length > 1}
        <button class="pz-lb-nav prev" type="button" on:click|stopPropagation={() => lbGo(-1)} aria-label="Anterior">‹</button>
        <button class="pz-lb-nav next" type="button" on:click|stopPropagation={() => lbGo(1)} aria-label="Siguiente">›</button>
      {/if}
      {#key lightbox.id}
        <!-- svelte-ignore a11y-click-events-have-key-events a11y-no-noninteractive-element-interactions -->
        <figure class="pz-lb-inner" on:click={lbFigureClick}>
          {#if lightbox.src}
            {#if lightbox.type === 'image'}<img src={lightbox.src} alt={tx(lightbox.title)} />
            {:else if lightbox.type === 'model'}
              {#if isDriveUrl(lightbox.src)}
                <iframe class="pz-lb-iframe" src={drivePreview(lightbox.src)} title={tx(lightbox.title)} allow="autoplay; fullscreen" allowfullscreen></iframe>
              {:else}
                <!-- svelte-ignore a11y-unknown-role -->
                <!-- max-camera-orbit phi=90deg: la órbita vertical no pasa de la horizontal,
                     así el modelo NO se puede ver por debajo de la línea de suelo.
                     auto-rotate + rotation-per-second lento: al terminar de cargar, gira solo despacio.
                     slot="poster": mientras el modelo carga se muestra "Loading…". -->
                <model-viewer
                  class="pz-lb-model"
                  src={lightbox.src}
                  camera-controls
                  auto-rotate
                  auto-rotate-delay="0"
                  rotation-per-second="12deg"
                  max-camera-orbit="Infinity 90deg auto"
                  touch-action="pan-y"
                  ar
                  shadow-intensity="1"
                >
                  <div class="pz-lb-model-loading" slot="poster">Loading…</div>
                </model-viewer>
              {/if}
            {:else if isDriveEmbed(lightbox.src)}<iframe class="pz-lb-iframe" src={lightbox.src} title={tx(lightbox.title)} allow="autoplay; fullscreen" allowfullscreen></iframe>
            {:else}
              <!-- svelte-ignore a11y-media-has-caption -->
              <div class="pz-lb-video">
                <!-- `autoplay` cubre la primera apertura; el play en `loadeddata` cubre
                     el paso de un vídeo a otro con las flechas, donde se reutiliza el
                     mismo <video> y solo cambia el src. -->
                <video src={lightbox.src} poster={lightbox.poster} autoplay loop muted playsinline
                  bind:this={lbVideoEl}
                  on:loadeddata={playLbVideo}
                  on:playing={() => (lbPlaying = true)}
                  on:pause={() => (lbPlaying = false)}
                  on:click={playLbVideo}></video>
                {#if !lbPlaying}
                  <button type="button" class="pz-lb-video-play" on:click={playLbVideo} aria-label={L.playVideo}><span aria-hidden="true">▶</span></button>
                {/if}
              </div>
            {/if}
          {:else}
            <div class="pz-lb-ph pz-visual-{lightbox.type}">{#if lightbox.type === 'video'}<span class="pz-play" aria-hidden="true">▶</span>{/if}</div>
          {/if}
          <figcaption>
            <span class="pz-lb-caption">
              {tx(lightbox.title)}
              {#if lbList.length > 1}<span class="pz-lb-count">{lbIndex + 1} / {lbList.length}</span>{/if}
            </span>
            {#if hasTxt(tx(lightbox.description))}
              <span class="pz-lb-desc">{tx(lightbox.description)}</span>
            {/if}
          </figcaption>
        </figure>
      {/key}
    </div>
  {/if}

  {#if !admin}
    <footer class="pz-foot">
      {#if sent}<p class="pz-sent">✓ {role === 'client' ? L.sentClient : L.sentInternal}</p>{/if}
      <button class="pz-send" type="button" disabled={busy || demo} on:click={() => dispatch('send')}>
        {busy ? '…' : L.send} →
      </button>
    </footer>
  {/if}

  <!-- También en modo edición: el equipo tiene ya todos los tokens, y así ve lo mismo
       que verá el cliente sin salir de la sesión. -->
  {#if related.length}
    <section class="pz-block pz-related" aria-labelledby="pz-related-h">
      <h2 class="pz-h2" id="pz-related-h">{L.relatedTitle}</h2>
      <p class="pz-related-intro">{L.relatedIntro}</p>
      <div class="pz-related-grid">
        {#each related as r (r.token)}
          <!-- data-sveltekit-reload: es la MISMA ruta (/proyecto) y solo cambia ?t=, así que
               sin él el router reutiliza la página y el token se lee una sola vez al montar:
               la URL cambiaba al otro proyecto pero se seguía viendo este. Reproducido en
               Chromium por el crítico de revisión; con el atributo, carga completa. -->
          <a class="pz-related-card" href={'/proyecto?t=' + encodeURIComponent(r.token)} data-sveltekit-reload>
            <span class="pz-related-visual">
              {#if relatedThumb(r)}<img src={relatedThumb(r)} alt="" loading="lazy" />{:else}<span class="pz-related-ph" aria-hidden="true">◈</span>{/if}
            </span>
            <span class="pz-related-body">
              <!-- Título en el idioma de la página; si falta (ROCACORBA y MEERMEAT no tienen
                   EN), el español antes que la ref. -->
              <span class="pz-related-title">{(r.title && (r.title[lang] || r.title.es)) || r.ref}</span>
              <!-- Los separadores van como expresiones: Svelte recorta el espacio inicial de
                   un bloque {#if} y salía «REF-A· on hold». -->
              <span class="pz-related-ref">{L.ref} {r.ref}{#if r.paused}{' · '}{L.relatedPaused}{/if}{#if relatedExpired(r)}{' · '}{L.proposalExpired}{/if}</span>
              <!-- Diseño y precio juntos al pie de la miniatura: son las dos cosas que el
                   cliente compara entre propuestas (decisión del usuario, 02/11/2026). El
                   importe lo calcula la BD con la misma fórmula que el TOTAL de la página
                   (cpx_project_total), así que coincide al céntimo con lo que verá al abrir. -->
              {#if r.total != null}<span class="pz-related-price">{fmt(Number(r.total))}</span>{/if}
              <span class="pz-related-cta">{L.relatedOpen} →</span>
            </span>
          </a>
        {/each}
      </div>
    </section>
  {/if}
</main>

<style>
  :global(html:has(.pz)), :global(html:has(.pz) body) { background: #f4f3ee; }
  .pz { position: relative; max-width: 920px; margin: 0 auto; padding: 28px 18px 80px; font-family: 'Inconsolata', ui-monospace, 'SF Mono', 'JetBrains Mono', monospace; color: #1b1b1a; font-size: 15px; line-height: 1.5; }

  /* Sello de garantía: mismo tamaño que en la ficha pública de proyecto
     (src/routes/proyectos/[id]/+page.svelte), pero aquí a la altura de la
     cabecera "PROPUESTA GRÁFICA" en lugar de arriba del todo de la página. */
  .pz-media-block {
    position: relative;
  }
  .pz-guarantee-stamp {
    display: block;
    position: absolute;
    top: -18px;
    right: 6px;
    width: 150px;
    height: 150px;
    z-index: 5;
    filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.25));
    transition: transform 0.2s ease;
  }
  .pz-guarantee-stamp:hover {
    transform: scale(1.05);
  }
  .pz-guarantee-stamp img {
    display: block;
    width: 100%;
    height: 100%;
  }
  @media (max-width: 768px) {
    .pz-guarantee-stamp {
      width: 100px;
      height: 100px;
      top: -10px;
      right: 4px;
    }
  }
  .pz-admin { padding-top: 68px; }

  .pz-adminbar { position: fixed; top: 0; left: 0; right: 0; z-index: 900; display: flex; align-items: center; gap: 12px; padding: 10px 18px; background: #1b1b1a; color: #fff; }
  .pz-adminbadge { font-size: 12px; letter-spacing: .1em; text-transform: uppercase; color: #ffc800; font-weight: 700; }
  .pz-abtn { background: #ffc800; color: #111; border: none; padding: 7px 16px; font-family: inherit; font-weight: 700; border-radius: 4px; cursor: pointer; }
  .pz-abtn.ghost { background: transparent; color: #ffc800; border: 1px solid #ffc800; }
  .pz-abtn:disabled { opacity: .5; }
  .pz-adminmsg { font-size: 13px; color: #a5d6a7; }
  .pz-langnote { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 14px; margin: 0 0 16px; padding: 10px 14px; background: #eef4fb; border-left: 4px solid #2f6fb3; border-radius: 4px; font-size: 13px; color: #1f3a5a; }
  .pz-langnote-own { font-weight: 700; }
  .pz-langnote-btn { color: #1f3a5a !important; border-color: #2f6fb3 !important; }
  .pz-dirtymsg { font-size: 13px; font-weight: 700; color: #ffb74d; }

  .pz-edit { width: 100%; box-sizing: border-box; background: #fff; border: 1px solid #cfcdc4; border-radius: 6px; padding: 10px 12px; font-family: inherit; font-size: 15px; color: #1b1b1a; margin-bottom: 10px; }
  .pz-edit-title { font-size: 22px; font-weight: 700; margin: 18px 0 6px; }
  .pz-event { font-size: 14px; color: #555; margin: 0 0 10px; }
  .pz-event a { color: #1b1b1a; text-decoration: underline; text-underline-offset: 2px; }
  .pz-event strong { color: #1b1b1a; }
  .pz-event-edit { position: relative; margin-bottom: 6px; }
  .pz-event-current { margin: 2px 0 6px; }
  .pz-event-clear { background: transparent; border: none; color: #c62828; cursor: pointer; font: inherit; font-size: 12px; padding: 0 0 0 8px; }
  .pz-event-list { position: absolute; z-index: 30; left: 0; right: 0; top: 100%; margin: -6px 0 0; padding: 0; list-style: none; max-height: 260px; overflow-y: auto; background: #fff; border: 1px solid #cfcdc4; border-radius: 6px; box-shadow: 0 8px 24px rgba(0,0,0,.12); }
  .pz-event-list li { border-bottom: 1px solid #eee; }
  .pz-event-list li:last-child { border-bottom: none; }
  .pz-event-list li.on, .pz-event-list li:hover { background: #f6f6f2; }
  .pz-event-list button { display: block; width: 100%; text-align: left; background: transparent; border: none; padding: 8px 10px; font: inherit; font-size: 14px; color: #1b1b1a; cursor: pointer; }
  .pz-event-city { color: #888; }
  .pz-event-date { color: #8a6d00; }
  .pz-elabel { font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: #888; }

  .pz-top { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; border-bottom: 2px solid #1b1b1a; padding-bottom: 12px; }
  .pz-id { display: flex; flex-direction: column; }
  .pz-client { font-size: 22px; font-weight: 700; letter-spacing: 0.02em; }
  .pz-ref { font-size: 13px; color: #666; }
  .pz-toggle { display: inline-flex; border: 1px solid #1b1b1a; border-radius: 4px; overflow: hidden; }
  .pz-toggle button { background: #fff; border: none; padding: 6px 12px; font-family: inherit; font-size: 13px; cursor: pointer; color: #1b1b1a; }
  .pz-toggle button.on { background: #1b1b1a; color: #fff; }
  .pz-title { font-size: 26px; font-weight: 700; margin: 22px 0 6px; letter-spacing: -0.01em; }
  /* Piloto público: emborrona (redacta visualmente) el nombre del proyecto y el
     total del presupuesto para no exponer cliente/importes reales. */
  .pz-blur { filter: blur(6px); -webkit-user-select: none; user-select: none; }
  .pz-inter { margin: 0 0 6px; font-size: 14px; color: #444; }
  .pz-inter a { color: #1b1b1a; }
  .pz-block { margin-top: 40px; }
  .pz-h2 { font-size: 13px; text-transform: uppercase; letter-spacing: 0.18em; color: #1b1b1a; border-bottom: 1px solid #cfcdc4; padding-bottom: 8px; margin: 0 0 18px; }
  .pz-h3 { font-size: 13px; text-transform: uppercase; letter-spacing: 0.1em; margin: 0 0 8px; color: #444; }
  /* Foto 3/4, comentarios 1/4 (decisión del usuario, 23/10/2026): las cajas de comentario
     apenas se usan y se estaban comiendo la mitad del espacio de la propuesta gráfica.
     Con los 884 px útiles de .pz la imagen pasa de 433 a ~650 px de ancho y el hilo se
     queda en ~216 px. El alto no cambia: lo mantiene el aspect-ratio de .pz-visual. */
  .pz-media { display: grid; grid-template-columns: 3fr 1fr; gap: 18px; margin-bottom: 22px; align-items: start; }
  /* La ampliación es SOLO horizontal (decisión del usuario, 23/10/2026): las imágenes ya
     vienen con su proporción, así que la caja gana ancho y no gana alto. Con el reparto
     3fr/1fr, el 2/1 deja el alto EXACTAMENTE igual que el 4/3 al 50 %, y no por
     aproximación: antes era (ancho − 18) × 0,375 y ahora (ancho − 18) × 0,75 / 2, que es el
     mismo número a cualquier ancho de pantalla. En móvil, con una sola columna, la caja
     sigue siendo 4/3: allí no había nada que ensanchar (ver el bloque de 700 px). */
  .pz-visual { position: relative; aspect-ratio: 2 / 1; border: 1px solid #cfcdc4; background: repeating-linear-gradient(135deg, #eceae2 0 12px, #e6e4da 12px 24px); display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; overflow: hidden; }
  .pz-visual-video { background: repeating-linear-gradient(135deg, #e4e6ec 0 12px, #dde0e8 12px 24px); }
  .pz-visual-model { background: #1b1b1a; color: #f4f3ee; }
  .pz-thumb { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
  .pz-visual-tag { position: absolute; top: 8px; left: 8px; font-size: 11px; letter-spacing: 0.1em; text-transform: uppercase; color: #8a8779; }
  .pz-visual-title { padding: 0 12px; text-align: center; font-size: 14px; color: #5a584d; }
  .pz-visual-model .pz-visual-title { color: #cfcdc4; }
  .pz-play { font-size: 34px; color: #fff; text-shadow: 0 1px 6px rgba(0,0,0,0.5); z-index: 1; }
  .pz-3d { font-size: 20px; letter-spacing: 0.1em; }
  .pz-3d-btn { background: none; border: 1px solid #f4f3ee; color: #f4f3ee; padding: 6px 14px; border-radius: 4px; font-family: inherit; font-size: 12px; cursor: pointer; text-decoration: none; }
  .pz-del-media { position: absolute; top: 6px; right: 6px; width: 26px; height: 26px; border: none; border-radius: 50%; background: rgba(192,57,43,.9); color: #fff; font-size: 16px; cursor: pointer; z-index: 3; }
  /* Controles de orden (solo en modo edición): esquina superior izquierda, el borrar queda a la derecha. */
  .pz-order { position: absolute; top: 6px; left: 6px; display: flex; align-items: center; gap: 4px; z-index: 3; background: rgba(0,0,0,.55); border-radius: 14px; padding: 2px 6px; }
  .pz-ord-btn { width: 24px; height: 24px; border: none; border-radius: 50%; background: rgba(255,255,255,.15); color: #fff; font-size: 14px; line-height: 1; cursor: pointer; }
  .pz-ord-btn:hover:not(:disabled) { background: #ffc800; color: #111; }
  .pz-ord-btn:disabled { opacity: .35; cursor: default; }
  .pz-ord-n { color: #fff; font-size: 12px; font-weight: 700; min-width: 14px; text-align: center; }
  .pz-chat { display: flex; flex-direction: column; border: 1px solid #cfcdc4; background: #fff; min-height: 100%; }
  .pz-thread { flex: 1; min-height: 0; padding: 12px; display: flex; flex-direction: column; gap: 8px; max-height: 240px; overflow-y: auto; }
  .pz-empty { color: #999; font-size: 13px; margin: 0; }
  .pz-msg { display: flex; flex-direction: column; padding: 7px 10px; border-radius: 4px; background: #f4f3ee; max-width: 92%; }
  .pz-msg.internal { background: #e9efe9; align-self: flex-end; }
  .pz-msg-who { font-size: 10px; text-transform: uppercase; letter-spacing: 0.08em; color: #888; }
  /* A 216 px de ancho una referencia larga sin espacios (un código de proyecto, una URL)
     se salía de la burbuja; que parta por donde haga falta. */
  .pz-msg-text { font-size: 14px; overflow-wrap: anywhere; }
  .pz-msg-time { font-size: 10px; color: #aaa; align-self: flex-end; }
  /* Campo + botón en una línea mientras quepan, y si no, el botón baja a la suya a lo
     ancho. Antes era una fila rígida: en la columna estrecha el campo se quedaba en nada. */
  .pz-compose { display: flex; flex-wrap: wrap; border-top: 1px solid #e2e0d7; }
  .pz-compose input { flex: 1 1 110px; min-width: 0; border: none; padding: 10px; font-family: inherit; font-size: 14px; background: #fff; }
  .pz-compose input:focus { outline: none; background: #fbfbf7; }
  .pz-compose button { flex: 1 1 auto; border: none; background: #1b1b1a; color: #fff; padding: 10px 14px; font-family: inherit; font-size: 13px; cursor: pointer; }
  .pz-compose input:disabled, .pz-compose button:disabled { opacity: .5; cursor: not-allowed; }
  .pz-drop { border: 2px dashed #b9b6a8; border-radius: 10px; padding: 26px; text-align: center; color: #7a776b; cursor: pointer; background: #faf9f4; transition: all .15s; }
  .pz-drop.over { border-color: #1b1b1a; background: #f0eee5; color: #1b1b1a; }
  /* Visor a pantalla completa (10/11/2026): el iframe (vídeo de Drive) y el modelo 3D
     ocupan todo el alto que deja el pie, sin el tope de 1100 px ni el 16/9 fijo; el
     reproductor de Drive encuadra el vídeo dentro y sus barras caen sobre las bandas negras
     (la misma lógica que ya se aplicaba en el móvil, ver más abajo). */
  .pz-lb-iframe { flex: 1 1 0; min-height: 0; width: 100%; height: auto; border: 0; background: #000; }
  .pz-lb-model { flex: 1 1 0; min-height: 0; width: 100%; height: auto; background: #111; --poster-color: transparent; }
  /* "Loading…" mientras el modelo 3D carga (slot="poster" de model-viewer). */
  .pz-lb-model-loading {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #111;
    color: rgba(255, 255, 255, 0.7);
    font-family: 'Inconsolata', monospace;
    font-size: 15px;
    letter-spacing: 0.08em;
    text-transform: none;
    animation: pzModelLoadingPulse 1.4s ease-in-out infinite;
  }
  @keyframes pzModelLoadingPulse {
    0%, 100% { opacity: 0.45; }
    50% { opacity: 1; }
  }
  .pz-3d-hint { font-size: 12px; color: #cfcdc4; border: 1px solid rgba(244,243,238,0.5); border-radius: 4px; padding: 5px 12px; }
  .pz-drive { margin-top: 12px; border: 1px solid #cfcdc4; border-radius: 10px; padding: 14px; background: #fbfbf7; }
  .pz-drive-head { font-size: 13px; font-weight: 700; color: #1b1b1a; margin-bottom: 10px; }
  .pz-drive-row { display: flex; gap: 8px; flex-wrap: wrap; }
  .pz-drive-type { border: 1px solid #cfcdc4; border-radius: 6px; padding: 8px; font-family: inherit; font-size: 14px; background: #fff; }
  .pz-drive-url { flex: 2 1 240px; border: 1px solid #cfcdc4; border-radius: 6px; padding: 8px 10px; font-family: inherit; font-size: 14px; }
  .pz-drive-t { flex: 1 1 140px; border: 1px solid #cfcdc4; border-radius: 6px; padding: 8px 10px; font-family: inherit; font-size: 14px; }
  .pz-drive-add { background: #1b1b1a; color: #fff; border: none; border-radius: 6px; padding: 8px 18px; font-family: inherit; font-weight: 700; cursor: pointer; }
  .pz-drive-add:disabled { opacity: .5; }
  .pz-drive-hint { font-size: 12px; color: #8a8779; margin: 8px 0 0; }
  .pz-memoria { margin: 0 0 18px; }
  .pz-synopsis { font-size: 16px; line-height: 1.6; color: #2a2a28; }
  .pz-synopsis :global(p) { margin: 0 0 10px; }
  .pz-synopsis :global(h3) { font-size: 18px; margin: 16px 0 6px; }
  .pz-synopsis :global(ul), .pz-synopsis :global(ol) { margin: 0 0 10px; padding-left: 24px; }
  .pz-synopsis :global(li) { margin: 0 0 4px; }
  .pz-inex { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
  .pz-inex ul { margin: 0; padding-left: 18px; }
  .pz-inex li { margin-bottom: 4px; }
  .pz-ex li::marker { content: '✕  '; }
  .pz-sheet-wrap { position: relative; border: 1px solid #1b1b1a; background: #fff; overflow: hidden; }
  .pz-sheet { width: 100%; border-collapse: collapse; font-size: 14px; }
  .pz-sheet th, .pz-sheet td { padding: 10px 14px; border-bottom: 1px solid #e2e0d7; text-align: left; }
  .pz-sheet thead th { background: #1b1b1a; color: #fff; font-size: 12px; text-transform: uppercase; letter-spacing: 0.1em; }
  .pz-sheet .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
  .pz-sheet tfoot .sum td { border-top: 2px solid #1b1b1a; font-weight: 700; }
  .pz-sheet tfoot .grand td { background: #1b1b1a; color: #fff; font-weight: 700; font-size: 16px; }
  .pz-cell { width: 100%; box-sizing: border-box; border: 1px solid #e2e0d7; border-radius: 4px; padding: 6px 8px; font-family: inherit; font-size: 14px; background: #fbfbf7; }
  .pz-cell-num { text-align: right; }
  /* Partidas opcionales: verde suave; desactivada, el importe se atenúa (se ve, no suma). */
  .pz-sheet tbody tr.pz-opt td { background: #eef6e8; }
  .pz-sheet tbody tr.pz-opt-off td { background: #f3f7f0; }
  .pz-concept-cell { display: flex; align-items: center; gap: 8px; }
  .pz-concept-cell .pz-cell { flex: 1 1 auto; }
  .pz-optchk { width: 16px; height: 16px; flex: 0 0 auto; cursor: pointer; accent-color: #2e7d32; }
  .pz-optchk-ro { width: auto; cursor: default; font-size: 15px; line-height: 1; color: #2e7d32; }
  .pz-opt-tag { flex: 0 0 auto; font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: #2e7d32; border: 1px solid #a5d6a7; border-radius: 10px; padding: 1px 7px; white-space: nowrap; }
  .pz-amt-off { color: #a3a39b; }
  .pz-optchk:disabled { cursor: not-allowed; opacity: .55; }
  .pz-opt-msg { color: #a33; font-size: 13px; }
  .pz-optnew { display: inline-flex; align-items: center; gap: 4px; font-size: 12px; white-space: nowrap; color: #2e7d32; cursor: pointer; }
  .pz-del, .pz-add { border: none; width: 26px; height: 26px; border-radius: 4px; cursor: pointer; font-weight: 700; }
  .pz-del { background: #c0392b; color: #fff; }
  .pz-add { background: #2e7d32; color: #fff; }
  .pz-addrow td { background: #faf9f4; }
  .pz-paidtoggle { display: inline-flex; align-items: center; gap: 8px; margin-top: 12px; font-size: 14px; }
  .pz-paidtoggle input { width: 16px; height: 16px; accent-color: #c0392b; }
  .pz-billing-warn { margin: 0 0 14px; padding: 12px 14px; background: #fdecea; border-left: 4px solid #c62828; color: #8a1c1c; font-weight: 700; font-size: 14px; border-radius: 4px; }
  .pz-budget-head { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px 16px; margin-bottom: 18px; }
  .pz-budget-head .pz-h2 { flex: 1 1 220px; margin-bottom: 0; }
  .pz-pdf-btn { display: inline-flex; align-items: center; gap: 6px; border: 1px solid #1b1b1a; border-radius: 999px; padding: 8px 16px; font-size: 13px; font-weight: 700; color: #1b1b1a; background: #ffc400; text-decoration: none; }
  .pz-pdf-btn:hover { background: #ffd23f; }
  .pz-stamp { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-16deg); border: 4px solid #c0392b; color: #c0392b; font-size: 40px; font-weight: 700; letter-spacing: 0.1em; padding: 6px 26px; border-radius: 8px; opacity: 0.85; pointer-events: none; z-index: 2; }
  .pz-account { font-size: 14px; margin: 14px 0 0; }
  .pz-stamp-approved { top: 30%; border-color: #c0392b; color: #c0392b; transform: translate(-50%, -50%) rotate(-10deg); }
  .pz-approve-wrap { margin-top: 18px; text-align: center; }
  .pz-testimonial { display: block; width: 100%; max-width: 520px; margin: 0 auto 12px; box-sizing: border-box; background: #fff; border: 1px solid #cfcdc4; border-radius: 6px; padding: 10px 12px; font-family: inherit; font-size: 14px; color: #1b1b1a; resize: vertical; }
  .pz-testimonial::placeholder { color: #999; }
  .pz-approve { background: #1b1b1a; color: #fff; border: none; padding: 15px 36px; font-family: inherit; font-size: 16px; font-weight: 700; letter-spacing: 0.02em; border-radius: 6px; cursor: pointer; transition: background 0.2s; }
  .pz-approve:hover:not(:disabled) { background: #c0392b; }
  .pz-approve-offer { background: #c0392b; }
  .pz-approve-offer:hover:not(:disabled) { background: #a5281b; }
  .pz-approve:disabled { opacity: 0.5; cursor: default; }
  .pz-payinfo { margin-top: 18px; border: 1px solid #1b1b1a; border-radius: 8px; padding: 16px 18px; background: #fff; }
  .pz-payinfo .pz-h3 { margin-top: 0; }
  .pz-paylist { margin: 0; display: grid; gap: 8px; }
  .pz-paylist > div { display: flex; gap: 12px; flex-wrap: wrap; border-bottom: 1px dashed #e2e0d7; padding-bottom: 8px; }
  .pz-paylist > div:last-child { border-bottom: none; padding-bottom: 0; }
  .pz-paylist dt { flex: 0 0 130px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.06em; color: #888; margin: 0; }
  .pz-paylist dd { flex: 1 1 200px; margin: 0; font-weight: 700; }
  .pz-owner { font-weight: 400; color: #888; font-size: 12px; }
  .pz-approved-note { margin: 12px 0 0; font-size: 13px; color: #2e7d32; }
  .pz-billing-h3 { margin-top: 22px; border-top: 1px dashed #e2e0d7; padding-top: 16px; }
  .pz-billing { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 14px; }
  .pz-billing label { display: flex; flex-direction: column; gap: 4px; }
  .pz-billing label .pz-edit { margin-bottom: 0; }
  .pz-billing-wide { grid-column: 1 / -1; }
  .pz-billing-actions { margin-top: 12px; display: flex; align-items: center; gap: 12px; }
  .pz-billing-actions .pz-abtn { background: #1b1b1a; color: #fff; }
  .pz-billing-msg { font-size: 13px; color: #2e7d32; }
  /* Acceso al panel de la feria: apartado propio, con su línea y su fondo. Mientras
     falte algún dato se queda en ámbar para que no pase desapercibido. */
  .pz-panelbox { margin-top: 22px; border-top: 1px dashed #e2e0d7; padding: 16px 16px 18px; border-radius: 10px; background: #f6f4ed; }
  .pz-panelbox-pending { background: #fff8e3; box-shadow: inset 3px 0 0 #ffc800; }
  .pz-panel-h3 { margin-top: 0; }
  .pz-panel-intro { margin: 0 0 10px; font-size: 13px; line-height: 1.5; color: #555; }
  .pz-panel-pending { margin: 0 0 12px; font-size: 13px; line-height: 1.5; color: #8a6d00; font-weight: 700; }
  .pz-pass-wrap { display: flex; align-items: center; gap: 8px; }
  .pz-pass-wrap .pz-edit { flex: 1 1 auto; margin-bottom: 0; }
  .pz-pass-toggle { background: none; border: none; padding: 0; font: inherit; font-size: 12px; color: #8a6d00; text-decoration: underline; cursor: pointer; white-space: nowrap; }
  .pz-panel-ok { color: #2e7d32; font-weight: 700; }
  .pz-panel-privacy { margin: 12px 0 0; font-size: 12px; line-height: 1.5; color: #777; }
  .pz-contract-gen { margin-top: 18px; border-top: 1px dashed #e2e0d7; padding-top: 14px; }
  .pz-contract-hint { margin: 0 0 10px; font-size: 13px; line-height: 1.5; color: #555; }
  .pz-contract-err { color: #c62828; }
  .pz-inv-h3 { margin: 20px 0 10px; }
  .pz-inv-split { font-weight: 400; font-size: 13px; color: #888; }
  .pz-inv-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 8px; }
  .pz-inv-label { flex: 0 0 auto; font-size: 13px; color: #555; min-width: 150px; }
  .pz-inv-num { flex: 1 1 180px; margin-bottom: 0 !important; }
  .pz-inv-locked { opacity: .5; }
  .pz-inv-hint { margin: 0 0 10px; font-size: 12px; color: #888; }
  /* Factura EXTRA */
  .pz-inv-extra { margin-top: 18px; padding-top: 12px; border-top: 1px dashed #d9d8d0; }
  .pz-inv-h4 { font-size: 14px; font-weight: 700; margin: 0 0 4px; }
  .pz-inv-tax { margin: 0 0 10px; font-size: 13px; font-weight: 700; color: #1b1b1a; }
  .pz-inv-concept { flex: 2 1 240px; margin-bottom: 0 !important; }
  .pz-inv-amt { flex: 0 1 190px; margin-bottom: 0 !important; }
  .pz-abtn-test { background: transparent !important; color: #1b1b1a !important; border: 1px solid #1b1b1a !important; }
  .pz-inv-exlist-h { margin: 12px 0 4px; font-size: 12px; color: #888; }
  .pz-inv-exlist { list-style: none; margin: 0; padding: 0; }
  .pz-inv-exlist li { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 6px 0; border-bottom: 1px solid #ecebe4; font-size: 14px; }
  .pz-inv-exnum { font-weight: 700; }
  .pz-inv-exconcept { flex: 1 1 200px; min-width: 0; overflow-wrap: anywhere; }
  .pz-inv-examt { font-variant-numeric: tabular-nums; }
  .pz-inv-tag { display: inline-block; font-size: 11px; font-weight: 700; letter-spacing: .03em; padding: 3px 9px; border-radius: 12px; background: #e6f4ea; color: #1e7e34; border: 1px solid #b7dfc0; }
  .pz-inv-tag-done { background: #efefec; color: #6b6b66; border-color: #d9d8d0; }
  .pz-inv-state { background: transparent; border: 1px solid #1b1b1a; color: #1b1b1a; border-radius: 12px; padding: 3px 9px; font: inherit; font-size: 11px; font-weight: 700; cursor: pointer; }
  .pz-panel-ro { margin-top: 14px; }
  .pz-panel-ro-empty dd { font-weight: 400; color: #999; }
  .pz-thanks { margin: 20px 0 0; padding-top: 14px; border-top: 1px solid #e2e0d7; font-size: 14px; line-height: 1.6; color: #444; }
  .pz-admin-bill { margin-top: 14px; border: 1px solid #cfcdc4; border-radius: 8px; padding: 12px 14px; background: #fbfbf7; }
  .pz-bill-ro { margin-top: 8px; }
  @media (max-width: 700px) { .pz-billing { grid-template-columns: 1fr; } }
  .pz-zoomable { cursor: zoom-in; }
  .pz-hints { position: absolute; top: 8px; right: 8px; display: flex; align-items: center; gap: 10px; z-index: 2; }
  .pz-zoom-hint { font-size: 18px; color: #fff; text-shadow: 0 1px 4px rgba(0,0,0,0.5); opacity: 0.85; }
  .pz-dl-hint { font-size: 18px; line-height: 1; color: #fff; text-shadow: 0 1px 4px rgba(0,0,0,0.5); opacity: 0.85; text-decoration: none; cursor: pointer; }
  .pz-dl-hint:hover, .pz-dl-hint:focus-visible { opacity: 1; color: #ffc800; }
  /* El velo NO es el fondo de este contenedor, sino una capa hermana (::before) con orden
     explícito por DEBAJO del contenido. El fondo de un ancestro se pinta siempre bajo sus
     descendientes, pero cuando Android Chrome promueve a su propia capa de hardware el
     vídeo de un iframe de OTRO ORIGEN —y los 10 vídeos de proyecto son iframes /preview de
     Drive—, ese orden lo resuelve el compositor y el velo puede acabar encima: es la única
     capa negra translúcida a pantalla completa que hay en el visor, así que si el cliente
     ve el vídeo «detrás de una capa negra», es esta. Con dos hermanos y z-index declarado
     el orden deja de negociarse. Un ::before no recibe eventos, así que el cierre al
     pulsar el fondo (on:click|self) sigue funcionando igual.
     ✅ CONFIRMADO POR EL USUARIO (30/10/2026): tras desplegar esto, el vídeo se ve en
     Android. Era el orden de composición, no el reproductor de Drive. NO devolver el velo
     al fondo del contenedor ni quitarle la opacidad total que tiene en móvil. */
  /* Sin margen interior (10/11/2026): el visor es la pantalla entera. Solo se respetan las
     zonas seguras de los móviles con muesca (env(safe-area-inset-*), 0 donde no existen). */
  .pz-lightbox { position: fixed; inset: 0; z-index: 1000; display: flex; align-items: center; justify-content: center; padding: env(safe-area-inset-top, 0) env(safe-area-inset-right, 0) env(safe-area-inset-bottom, 0) env(safe-area-inset-left, 0); background: transparent; }
  /* 0.96 (antes 0.88) desde el visor a pantalla completa (10/11/2026): con el medio
     ocupando toda la pantalla, la página de detrás se colaba junto al pie y ensuciaba el
     encuadre. Sigue siendo el ::before del arreglo de Android, que no se toca. */
  .pz-lightbox::before { content: ''; position: absolute; inset: 0; z-index: 0; background: rgba(20, 20, 18, 0.96); }
  /* z-index 2 (antes auto): al dar contexto de apilamiento a .pz-lb-inner, sin esto el
     botón de cerrar se quedaría DEBAJO del contenido, y en un móvil en vertical el vídeo
     llega a la esquina superior derecha. Las flechas ya tenían su z-index 2. */
  /* Fondo propio (antes transparente): con el medio a pantalla completa, el botón queda
     ENCIMA de la imagen, y una × blanca sobre una foto clara no se veía. */
  .pz-lb-close { position: absolute; top: 16px; right: 20px; width: 44px; height: 44px; border: 1px solid rgba(255,255,255,0.4); background: rgba(20,20,18,0.55); color: #fff; font-size: 26px; line-height: 1; border-radius: 50%; cursor: pointer; z-index: 2; }
  .pz-lb-close:hover { background: rgba(60,60,56,0.75); }
  /* position+z-index en la figura: le da CONTEXTO DE APILAMIENTO propio, por encima del
     fondo rgba(20,20,18,0.88) del contenedor. Antes era estática, y un iframe de otro
     origen con vídeo se compone en Android Chrome en su propia capa de hardware: si esa
     capa se ordena mal, nuestro fondo translúcido acaba pintado SOBRE el vídeo y se ve
     exactamente como lo describió el usuario. Confirmado el 30/10/2026: con el velo en su
     propia capa ordenada (ver .pz-lightbox::before) el vídeo se ve en Android. Esta regla
     es parte del mismo arreglo: sin contexto de apilamiento propio en la figura, declarar
     el orden del velo no basta. */
  /* PANTALLA COMPLETA (10/11/2026). Antes la figura tenía un tope de 1100 px y 88vh, y el
     medio de 1100 px y 80vh: en un monitor de 1920×1080 una foto horizontal ocupaba el 36 %
     de la pantalla, y en uno de 2560×1440, el 21 %. Ahora la figura ES el visor entero y el
     medio se lleva todo el alto que deja el pie (flex: 1 1 0 + min-height: 0), escalado con
     object-fit: contain para que se vea entero en cualquier pantalla y orientación. Las
     medidas salen del propio contenedor fixed, no de vh: así no hay que pelearse con la
     barra de direcciones del móvil (ver la nota de dvh más abajo). */
  .pz-lb-inner { position: relative; z-index: 1; margin: 0; width: 100%; height: 100%; min-width: 0; min-height: 0; display: flex; flex-direction: column; gap: 6px; padding-bottom: 10px; box-sizing: border-box; }
  .pz-lb-inner > img { flex: 1 1 0; min-height: 0; width: 100%; height: auto; object-fit: contain; display: block; }
  .pz-lb-inner video { width: 100%; height: 100%; object-fit: contain; display: block; background: #000; }
  /* Vídeo del lightbox: contenedor para el botón de "play" (toca para reproducir en móvil). */
  .pz-lb-video { position: relative; display: flex; justify-content: center; align-items: center; flex: 1 1 0; min-height: 0; width: 100%; min-width: 0; }
  .pz-lb-video video { cursor: pointer; }
  .pz-lb-video-play {
    position: absolute; inset: 0; margin: auto;
    width: 76px; height: 76px; border-radius: 50%;
    border: 2px solid rgba(255,255,255,0.85);
    background: rgba(0,0,0,0.45);
    color: #fff; font-size: 26px; line-height: 1; padding-left: 5px;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer;
    transition: background 0.2s ease, transform 0.2s ease;
  }
  .pz-lb-video-play:hover { background: rgba(0,0,0,0.65); transform: scale(1.06); }
  .pz-lb-ph { flex: 1 1 0; min-height: 0; width: 100%; display: flex; align-items: center; justify-content: center; }
  .pz-lb-inner figcaption { flex: 0 0 auto; color: #eceae2; font-family: 'Inconsolata', monospace; font-size: 15px; text-align: center; padding: 0 16px; }
  .pz-lb-count { display: inline-block; margin-left: 10px; color: #b9b6a8; font-variant-numeric: tabular-nums; }
  .pz-lb-caption { display: block; }
  .pz-lb-desc { display: block; margin-top: 6px; color: #cfcdc4; font-size: 13px; line-height: 1.4; max-width: 640px; margin-left: auto; margin-right: auto; }
  .pz-admin-field { margin: 6px 0 0; }
  .pz-mediadesc { grid-column: 1 / -1; margin-top: 4px; }
  .pz-mediadesc .pz-edit { margin-bottom: 0; }
  .pz-disc { color: #c0392b; }
  .pz-disc.expired { color: #aaa; text-decoration: line-through; }
  .pz-disc-edit { margin-top: 16px; border: 1px dashed #cfcdc4; border-radius: 8px; padding: 12px; background: #fbfbf7; }
  .pz-disc-edit-row { display: flex; gap: 8px; flex-wrap: wrap; }
  .pz-disc-edit-row .pz-edit { margin-bottom: 0; }
  .pz-disc-amount { flex: 1 1 160px; }
  .pz-disc-date { flex: 0 0 auto; }
  .pz-disc-label { flex: 2 1 200px; }
  .pz-lb-nav { position: absolute; top: 50%; transform: translateY(-50%); width: 52px; height: 52px; border: 1px solid rgba(255,255,255,0.35); background: rgba(20,20,18,0.45); color: #fff; font-size: 34px; line-height: 1; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; padding-bottom: 4px; transition: background 0.15s; z-index: 2; }
  .pz-lb-nav:hover { background: rgba(255,255,255,0.16); }
  .pz-lb-nav.prev { left: 20px; }
  .pz-lb-nav.next { right: 20px; }
  /* EL VISOR EN MÓVIL (28/10/2026). Hasta hoy no existía NI UNA regla móvil para
     .pz-lightbox, .pz-lb-inner ni .pz-lb-iframe: el visor se servía al teléfono con las
     medidas pensadas para un monitor. Medido en pantallas reales, lo que salía:
       · 360x800 → el vídeo en 338x190 px. El 27 % de la pantalla, y el 73 % restante
         cubierto por nuestro propio negro al 88 %. En un 412x915 sobraban 500 px sin usar.
       · El iframe pedía width:94vw dentro de un .pz-lightbox con padding:24px, o sea un
         contenedor de 100vw-48px. 94vw solo cabe ahí a partir de 800 px de ancho: en TODOS
         los teléfonos se salía y se cortaba, y no encogía porque en un flex en columna la
         anchura es el eje transversal, que el flex no reduce.
       · En horizontal, max-height:80vh ganaba al aspect-ratio (el ratio solo transfiere
         medidas cuando una dimensión es auto), la caja se deformaba a ~2,6:1 y la figura
         desbordaba la pantalla SIN scroll posible, porque el contenedor es position:fixed.
     Y el motivo por el que esto podía producir el velo: el cromo del reproductor de Drive
     —barra de título y barra de controles, cada una con su degradado— mide un número FIJO
     de píxeles (~120 px entre las dos) que no se reduce con la caja. Sobre 190 px de alto
     tapa ~65 % y los dos degradados se juntan en el centro; sobre los 619 px del escritorio
     tapa ~20 % y solo en los bordes (y allí se oculta al retirar el ratón, gesto que en
     táctil no existe). Dándole al iframe casi todo el alto, el vídeo 16:9 se centra y esas
     barras caen sobre las bandas negras del encuadre en lugar de sobre la imagen.
     dvh y no vh: en Chrome de Android vh se mide contra el viewport GRANDE (con la barra de
     direcciones retraída) mientras el elemento fixed llena solo el visible, así que 80vh se
     salía de la pantalla. Donde dvh no exista, la declaración se descarta y queda el
     comportamiento anterior. */
  @media (max-width: 700px) {
    .pz-lb-nav { width: 42px; height: 42px; font-size: 26px; }
    .pz-lb-nav.prev { left: 8px; }
    .pz-lb-nav.next { right: 8px; }
    /* En el móvil el velo es OPACO. Su translucidez solo sirve para intuir la página de
       detrás, que en un teléfono queda tapada de todos modos; siendo opaco, el fallo de
       orden de capas sobre el vídeo de Drive no puede ni plantearse. */
    .pz-lightbox::before { background: #141412; }
    .pz-lb-close { top: 8px; right: 8px; }
    /* Las medidas del medio ya no van aquí (10/11/2026): las reglas generales de
       .pz-lb-inner llenan la pantalla en cualquier tamaño, móvil incluido. */
  }
  .pz-foot { margin-top: 44px; text-align: center; border-top: 2px solid #1b1b1a; padding-top: 24px; }
  /* Otros proyectos del mismo cliente: tarjetas con miniatura, al final de la página. */
  .pz-related { margin-top: 36px; }
  .pz-related-intro { margin: 0 0 16px; color: #5a584f; font-size: 15px; line-height: 1.5; }
  .pz-related-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 16px; }
  .pz-related-card { display: flex; flex-direction: column; text-decoration: none; color: inherit; background: #fff; border: 1px solid #cfcdc4; border-radius: 10px; overflow: hidden; transition: border-color .15s, box-shadow .15s; }
  .pz-related-card:hover, .pz-related-card:focus-visible { border-color: #1b1b1a; box-shadow: 0 6px 18px rgba(0,0,0,.08); outline: none; }
  .pz-related-visual { display: block; aspect-ratio: 4 / 3; background: #1b1b1a; overflow: hidden; }
  .pz-related-visual img { display: block; width: 100%; height: 100%; object-fit: cover; }
  .pz-related-ph { display: flex; width: 100%; height: 100%; align-items: center; justify-content: center; color: #ffc800; font-size: 40px; }
  .pz-related-body { display: flex; flex-direction: column; gap: 4px; padding: 12px 14px 14px; }
  .pz-related-title { font-weight: 700; font-size: 16px; line-height: 1.3; color: #1b1b1a; }
  .pz-related-ref { font-family: 'Inconsolata', monospace; font-size: 12px; color: #8a8779; }
  /* El precio, con el peso visual que merece: es lo segundo que mira el cliente. */
  .pz-related-price { margin-top: 4px; font-size: 20px; font-weight: 700; color: #1b1b1a; font-variant-numeric: tabular-nums; }
  .pz-related-cta { margin-top: 6px; font-size: 14px; font-weight: 700; color: #1b1b1a; }
  .pz-related-card:hover .pz-related-cta { color: #b58900; }
  .pz-sent { color: #2e7d32; margin: 0 0 14px; font-size: 15px; }
  .pz-send { background: #1b1b1a; color: #fff; border: none; padding: 14px 40px; font-family: inherit; font-size: 16px; font-weight: 700; letter-spacing: 0.04em; cursor: pointer; border-radius: 4px; transition: background 0.2s ease; }
  .pz-send:hover:not(:disabled) { background: #000; }
  .pz-send:disabled { opacity: 0.5; cursor: default; }
  /* Apiladas: la foto a todo el ancho con su 4/3 de siempre —aquí no había mitad que
     recuperar— y el hilo debajo. */
  @media (max-width: 700px) { .pz-media { grid-template-columns: 1fr; } .pz-inex { grid-template-columns: 1fr; } .pz-visual { aspect-ratio: 4 / 3; } }
  /* Contravalor en dolares bajo cada cifra en euros del resumen. */
  .pz-paused-banner {
    margin: 0 0 16px; padding: 12px 16px; border-radius: 8px;
    background: #fff4e5; border: 1px solid #f0c36d; color: #7a4d00;
  }
  .pz-paused-banner .pz-paused-note { display: block; margin-top: 4px; font-size: 0.92em; }
  .pz-pause-edit { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
  .pz-budget-meta { margin: 10px 0 0; display: flex; flex-direction: column; gap: 4px; }
  .pz-budget-meta div { display: flex; gap: 8px; align-items: baseline; }
  .pz-budget-meta dt { font-weight: 700; }
  .pz-budget-meta dt::after { content: ':'; }
  .pz-budget-meta dd { margin: 0; }
  .pz-meta-expired dd { color: #c0392b; }
  .pz-proposal-expired { margin: 8px 0 0; color: #c0392b; font-weight: 600; }
  .pz-usd-row td { color: #6b6f75; font-weight: 600; font-size: 0.92em; }
  .pz-tax-row { display: flex; align-items: center; gap: 8px; }
  .pz-taxtoggle { margin: 4px 0; }
  .pz-tax-pct { width: 72px; text-align: right; }
  .pz-tax-sign { color: #6b6f75; font-weight: 600; }
  .pz-usd { display: block; font-size: 0.82em; font-weight: 400; color: #8a8f97; margin-top: 2px; }
  .pz-rate-note { margin: 8px 0 0; font-size: 0.78rem; color: #8a8f97; text-align: right; }
</style>
