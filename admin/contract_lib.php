<?php
/*
 * Emisión automática del CONTRATO de un proyecto de cliente (Standarte).
 *
 * Se dispara desde el panel al pasar «Contrato» a «Emitido». Convierte en plantilla
 * el contrato-tipo que se venía haciendo a mano y lo rellena con lo que el proyecto ya
 * sabe: los datos de facturación que el cliente dejó al aprobar, el evento vinculado,
 * el total aprobado y la cuenta de ingreso elegida. Genera el PDF (FPDF, sin
 * dependencias), lo guarda en la Documentación privada del proyecto, se lo envía al
 * cliente y anota el código del sello para poder verificarlo después.
 *
 * Decisiones que conviene conocer:
 *  - Idioma: el que el cliente tenía puesto al APROBAR (approved_lang). Es su idioma
 *    de trabajo demostrado, no una suposición.
 *  - Firma: en lugar de la rúbrica a mano va un SELLO con código único (SC-AAAA-XXXXXXXX)
 *    sobre el bloque de firma y sobre el render del anexo. Es firma electrónica simple:
 *    identifica y deja rastro verificable (verificar.php), no equivale a una manuscrita.
 *  - Sin imagen del DNI: solo nombre y NIF. El documento de identidad no se guarda ni
 *    viaja en ningún PDF.
 *  - Monedas: el importe contractual es el de EUROS; el dólar y la libra son
 *    conversiones indicativas al cambio del BCE del día de emisión, y una cláusula deja
 *    la conversión a otras monedas a cargo del cliente. Si el tipo de cambio no se
 *    puede obtener, el contrato sale solo en euros y el panel lo avisa.
 *  - Forma de pago (cláusula D): SIEMPRE la del reparto del proyecto (payment_split), la
 *    misma regla con la que se emiten las facturas (payment_lib.php): «100» es un pago
 *    único por adelantado, dos tramos son anticipo y resto a la entrega, y vacío es el
 *    80/20 por defecto. Hasta el 13/11/2026 el contrato NO leía el reparto: si el proyecto
 *    no tenía texto libre de forma de pago imprimía un 80/20 fijo, y el contrato de 31C
 *    (reparto «100») salió así y se envió. La cláusula lleva SIEMPRE la redacción completa
 *    del reparto (quién paga, cuánto, a quién, en qué cuenta y cuándo); si el proyecto tiene
 *    además texto libre de forma de pago, se añade detrás, y si ese texto contradice al
 *    reparto el contrato no se emite. Tampoco se emite si ya hay una Factura 1 emitida por
 *    otro importe. Un contrato reemitido dice en su propio texto a cuál sustituye.
 *    Prueba local: php scripts/probar_contrato.php
 *
 * Requiere supabase-config.php y client_projects_lib.php ya incluidos.
 */
require_once __DIR__ . '/lib/fpdf.php';
require_once __DIR__ . '/payment_lib.php';   // reparto del pago: la MISMA regla que usan las facturas

/* ---------- Textos del contrato (es / en) ---------- */
/* ---------- Póliza de responsabilidad civil ----------
 * Respalda la cláusula de seguridad del contrato. Está aquí y solo aquí: el PDF la
 * imprime desde estas constantes y cron_seguro.php avisa de su vencimiento leyendo las
 * mismas, para que no puedan descuadrarse. AL RENOVAR: cambiar el número y la fecha.
 * (La póliza es de ámbito nacional; el contrato no lo menciona por decisión del usuario,
 * 22/10/2026.) */
if (!defined('CPX_RC_INSURER')) define('CPX_RC_INSURER', 'Helvetia (Caja de Seguros Reunidos, Compañía de Seguros y Reaseguros, S.A.)');
if (!defined('CPX_RC_NUMBER'))  define('CPX_RC_NUMBER', 'K1 R18 0003792');
if (!defined('CPX_RC_LIMIT'))   define('CPX_RC_LIMIT', 300000);
if (!defined('CPX_RC_EXPIRY'))  define('CPX_RC_EXPIRY', '2027-09-29');

/* La frase del seguro, ya rellena, en el idioma del contrato. */
function cpx_rc_sentence($T, $lang) {
	$limite = ($lang === 'en')
		? '€' . number_format(CPX_RC_LIMIT, 0, '.', ',')
		: number_format(CPX_RC_LIMIT, 0, ',', '.') . ' €';
	/* Fecha sin dia de la semana: en una poliza, «hasta el miercoles 29…» chirria. */
	$mEs = array('enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre');
	$ts = strtotime(CPX_RC_EXPIRY);
	$vence = ($lang === 'en')
		? date('j F Y', $ts)
		: date('j', $ts) . ' de ' . $mEs[(int) date('n', $ts) - 1] . ' de ' . date('Y', $ts);
	return sprintf($T['Hsec_ins'], CPX_RC_INSURER, CPX_RC_NUMBER, $limite, $vence);
}

function cpx_contract_texts($lang) {
	$T = array(
		'es' => array(
			'title' => 'CONTRATO DE PRESTACIÓN DE SERVICIOS',
			'place' => 'Cáceres, %s (España).',
			'party1' => 'De una parte, Fco. Javier García Márquez (titular y representante de STANDARTE), con NIF 34779359R y domicilio en C/ Los Sauces 24, Cáceres (España).',
			'party2' => 'De otra parte, %s, con domicilio en %s%s.',
			'party2_id' => ', y número de identificación %s',
			'declare' => 'LAS PARTES DECLARAN:',
			'first' => 'PRIMERO. STANDARTE es una empresa de servicios especializada en el desarrollo de proyectos de diseño, construcción y montaje de stands en ferias nacionales e internacionales.',
			'second' => 'SEGUNDO. Ambas partes acuerdan formalizar el presente CONTRATO DE PRESTACIÓN DE SERVICIOS con arreglo a las siguientes CLÁUSULAS:',
			'A' => 'A. STANDARTE creará el stand para la participación de %s en %s.',
			'A_where' => ', que se celebra en %s',
			'B' => 'B. Los servicios prestados por STANDARTE comprenden el diseño, la construcción, el montaje y el desmontaje del stand.',
			'B_ready' => 'El stand quedará terminado y listo para su uso el %s, víspera del comienzo del evento. El cumplimiento de esa fecha es responsabilidad de STANDARTE.',
			'B_ready_nodate' => 'El stand quedará terminado y listo para su uso el día anterior al comienzo del evento. El cumplimiento de esa fecha es responsabilidad de STANDARTE.',
			/* Cláusula de seguridad en obra, con la póliza de RC como respaldo. La póliza es
			 * de ámbito nacional, pero el contrato no lo menciona (decisión del usuario,
			 * 22/10/2026). Al renovar, actualizar aquí el número y la fecha de vencimiento. */
			'Hsec' => 'H. STANDARTE, como Proveedor de servicios, deberá cumplir estrictamente con las normativas de seguridad pertinentes durante el proceso de construcción para garantizar la seguridad de la misma. Si ocurriera algún accidente de seguridad debido a la construcción por parte del Proveedor de servicios, causando daños a cualquier propiedad o a la seguridad personal, el Proveedor de servicios asumirá toda la responsabilidad.',
			'Hsec_ins' => 'A tal efecto, STANDARTE tiene suscrita una póliza de seguro de responsabilidad civil general con %1$s, número %2$s, con un límite de %3$s por siniestro y por anualidad de seguro, en vigor hasta el %4$s.',
			'C' => 'C. El coste total del servicio es de %s%s. En caso de modificación del plan de servicios, ambas partes acuerdan enmendar el contrato para sustituir o complementar el presente acuerdo.',
			/* Cláusula D: sale del reparto del proyecto (ver cpx_contract_payment_clause).
			 * D_single = pago único («100»); D_two = anticipo + resto a la entrega, con los
			 * porcentajes del reparto (con 80/20 es, palabra por palabra, la de siempre). */
			'D_single' => 'D. %1$s abonará por adelantado el 100 %% del importe (%2$s) mediante transferencia bancaria a Francisco Javier García Márquez (titular de Standarte)%3$s.',
			'D_two' => 'D. %1$s abonará por adelantado el %2$s %% del importe (%3$s) mediante transferencia bancaria a Francisco Javier García Márquez (titular de Standarte)%4$s. El pago final del %5$s %% restante (%6$s) se realizará una vez entregado el proyecto en %7$s.',
			'D_account' => ', en la cuenta %s (BIC %s)',
			'D_where_fallback' => 'el recinto de la feria',
			/* Cuando el proyecto tiene además forma de pago escrita, va DETRÁS de la cláusula
			 * anterior, tal cual. (Hasta el 13/11/2026 la sustituía: «D_custom», que no decía
			 * importes, ni a quién se paga, ni cuándo vence el segundo tramo.) */
			'D_terms' => 'Forma de pago acordada entre las partes: %s.',
			/* Dos tramos CON forma de pago escrita: la cláusula da importes, beneficiario y
			 * cuenta, y el momento de cada pago lo pone el texto acordado (19/11/2026, caso
			 * 31C: «50 % por adelantado / 50 % tras la demostración de producción, antes del
			 * evento»). Con D_two + D_terms el contrato decía a la vez «una vez entregado el
			 * proyecto» y lo pactado, que es otra fecha. */
			'D_two_terms' => 'D. %1$s abonará el importe en dos pagos mediante transferencia bancaria a Francisco Javier García Márquez (titular de Standarte)%2$s: un primer pago del %3$s %% (%4$s) y un segundo pago del %5$s %% restante (%6$s), conforme a la forma de pago acordada entre las partes: %7$s.',
			/* Solo en un contrato REEMITIDO: deja escrito en el propio documento a cuál
			 * sustituye, para que dos PDF sellados no digan cosas distintas sin aclarar cuál vale. */
			'replaces' => 'QUINTO. El presente contrato sustituye y deja sin efecto %s.',
			'replaces_one' => 'el emitido el %s con el código %s', 'replaces_one_nodate' => 'el emitido con el código %s',
			'replaces_many' => 'los emitidos con los códigos %s', 'replaces_and' => ' y ',
			'E' => 'E. Los importes en dólares estadounidenses y libras esterlinas son conversiones orientativas al tipo de cambio del %s (fuente: Banco Central Europeo). El importe contractual es el expresado en euros. Si el cliente opera en una moneda distinta de las indicadas —por ejemplo, el peso mexicano—, será responsable de realizar la conversión a su moneda y de que los ingresos en euros sean correctos, asumiendo las diferencias de cambio y las comisiones bancarias.',
			'E_norates' => 'E. El importe contractual es el expresado en euros. Si el cliente opera en otra moneda —por ejemplo, el dólar estadounidense, la libra esterlina o el peso mexicano—, será responsable de realizar la conversión a su moneda y de que los ingresos en euros sean correctos, asumiendo las diferencias de cambio y las comisiones bancarias.',
			'F' => 'F. Ambas partes se comprometen a reunirse y a facilitarse mutuamente —o a las entidades colaboradoras externas— toda la información necesaria para la ejecución de los trabajos.',
			'G' => 'G. El presente contrato y toda la información técnica, comercial, jurídica o de otra índole intercambiada entre las partes antes o durante su vigencia tendrá carácter estrictamente confidencial. En consecuencia, ambas partes se comprometen a no divulgarla durante la vigencia del contrato, salvo en lo estrictamente necesario para el cumplimiento del objeto contractual.',
			'H' => 'I. Las partes acuerdan que toda controversia, desavenencia, cuestión o reclamación derivada de la ejecución o interpretación del presente contrato se resolverá definitivamente mediante arbitraje administrado por el Servicio de Arbitraje de la Cámara Oficial de Comercio, Industria y Navegación de Cáceres, a la que se encomienda la administración del arbitraje y la designación de los árbitros de acuerdo con su Reglamento. Las partes declaran asimismo su compromiso de cumplir el laudo que se dicte. En prueba de conformidad y promesa de fiel cumplimiento, las partes firman el presente contrato por duplicado y a un solo efecto, en el lugar y fecha indicados.',
			'third' => 'TERCERO. Si alguna de las partes se viera impedida de cumplir cualquiera de sus obligaciones conforme a este contrato por cierre patronal, paro u otro conflicto laboral, guerra, actos de terrorismo, disturbios, conmoción civil, caso fortuito, epidemia, pandemia, incendio, inundación u otra causa meteorológica, actuación o directriz gubernamental, o cualquier otra causa similar ajena a su control razonable (un «Supuesto de Fuerza Mayor»), o por cualquier otro hecho natural que impida a %s asistir presencialmente al evento en la fecha contratada, el proveedor se compromete a colaborar con %s para reprogramar los servicios acordados en una fecha disponible dentro de los seis (6) meses naturales siguientes. Si las partes no pudieran (i) reanudar el cumplimiento tras dicho cese y (ii) reprogramar el evento pese a emplear sus mejores esfuerzos, cualquiera de ellas podrá resolver el presente contrato sin responsabilidad mediante notificación escrita a la otra, con devolución a %s de las cantidades abonadas en virtud del mismo.',
			'fourth' => 'CUARTO. A la finalización se realizará una inspección de entrega conjunta. Todos los defectos se recogerán por escrito y STANDARTE hará cuanto esté en su mano para subsanarlos. En su defecto, los trabajos se entenderán plenamente conformes con los requisitos del cliente.',
			'sig_client' => 'Nombre y firma del representante de %s',
			'sig_std' => 'Nombre y firma del representante de Standarte.',
			'sig_std_name' => 'FRANCISCO JAVIER GARCÍA MÁRQUEZ. NIF 34779359R',
			'annex' => 'ANEXO: diseño aprobado de mutuo acuerdo',
			'annex_n' => 'ANEXO %d de %d: diseño aprobado de mutuo acuerdo',
			'stamp_signed' => 'Firmado electrónicamente por',
			'stamp_code' => 'Código',
			'stamp_verify' => 'Verificable en:',
			'doc_title' => 'Contrato de prestación de servicios · %s',
			'mail_subject' => 'Contrato de su proyecto %s — Standarte',
			'mail_body' => 'Le adjuntamos el contrato de prestación de servicios de su proyecto <strong>%s</strong> (%s), redactado con los datos que nos facilitó al aprobar la propuesta. Va sellado electrónicamente por Standarte con el código <strong>%s</strong>. Para formalizarlo, le rogamos que lo firme y nos lo devuelva por este mismo correo. Lo tiene también disponible en la Documentación de su proyecto.',
			'mail_replaces' => 'Este contrato <strong>sustituye y deja sin efecto</strong> %s: le rogamos que descarte %s y tenga en cuenta únicamente este.',
			'mail_that_one' => 'aquel', 'mail_those' => 'aquellos',
			/* Asunto de una reemisión: que no se confunda en la bandeja con el correo del contrato anterior. */
			'mail_subject_new' => 'Nuevo contrato de su proyecto %s (sustituye al anterior) — Standarte',
			'mail_button' => 'Abrir el proyecto',
			'usd_fmt' => '%s US$', 'gbp_fmt' => '%s £'
		),
		'en' => array(
			'title' => 'SERVICE AGREEMENT',
			'place' => 'Cáceres, %s (Spain).',
			'party1' => 'On the one hand, Fco. Javier García Márquez (Owner and representative of STANDARTE), holder of Tax ID (NIF) 34779359R, with an address at C/ Los Sauces 24, Cáceres (Spain).',
			'party2' => 'On the other hand, %s, with an address at %s%s.',
			'party2_id' => ', and Identification No. %s',
			'declare' => 'THE PARTIES DECLARE:',
			'first' => 'FIRST. STANDARTE is a service company specializing in the development of projects for the design, construction, and assembly of stands at national and international trade fairs.',
			'second' => 'SECOND. Both parties have agreed to enter into this SERVICE AGREEMENT under the following CLAUSES:',
			'A' => 'A. STANDARTE will create the stand for %s\'s participation in %s.',
			'A_where' => ', to be held in %s',
			'B' => 'B. The services provided by STANDARTE include the design, construction, assembly, and dismantling of the stand.',
			'B_ready' => 'The stand shall be finished and ready for use on %s, the day before the event opens. Meeting that date is STANDARTE\'s responsibility.',
			'B_ready_nodate' => 'The stand shall be finished and ready for use on the day before the event opens. Meeting that date is STANDARTE\'s responsibility.',
			'Hsec' => 'H. STANDARTE, as the Service Provider, shall strictly comply with the relevant safety regulations during the construction process in order to guarantee its safety. Should any safety accident occur as a result of the construction carried out by the Service Provider, causing damage to any property or to personal safety, the Service Provider shall assume full responsibility.',
			'Hsec_ins' => 'To this end, STANDARTE holds a general civil liability insurance policy with %1$s, number %2$s, with a limit of %3$s per claim and per insurance year, in force until %4$s.',
			'C' => 'C. The total cost of the service is %s%s. In the event of a modification to the service plan, both parties agree to amend the contract to replace or supplement this agreement.',
			'D_single' => 'D. %1$s shall pay 100%% of the amount (%2$s) in advance to Francisco Javier García Márquez (Owner of Standarte) via bank transfer%3$s.',
			'D_two' => 'D. %1$s shall pay %2$s%% of the amount (%3$s) in advance to Francisco Javier García Márquez (Owner of Standarte) via bank transfer%4$s. The final payment of the remaining %5$s%% (%6$s) will be made after the project is delivered in %7$s.',
			'D_account' => ', to account %s (BIC %s)',
			'D_where_fallback' => 'the fair venue',
			'D_terms' => 'Payment terms agreed between the parties: %s.',
			'D_two_terms' => 'D. %1$s shall pay the amount in two payments to Francisco Javier García Márquez (Owner of Standarte) via bank transfer%2$s: a first payment of %3$s%% (%4$s) and a second payment of the remaining %5$s%% (%6$s), according to the payment terms agreed between the parties: %7$s.',
			'replaces' => 'FIFTH. This agreement replaces and supersedes %s.',
			'replaces_one' => 'the one issued on %s under code %s', 'replaces_one_nodate' => 'the one issued under code %s',
			'replaces_many' => 'those issued under codes %s', 'replaces_and' => ' and ',
			'E' => 'E. The amounts in US dollars and pounds sterling are indicative conversions at the exchange rate of %s (source: European Central Bank). The contractual amount is the amount expressed in euros. If the client operates in a currency other than those indicated —for example, the Mexican peso—, the client is responsible for converting to its own currency and for ensuring that the amounts credited in euros are correct, bearing any exchange differences and bank charges.',
			'E_norates' => 'E. The contractual amount is the amount expressed in euros. If the client operates in another currency —for example, the US dollar, the pound sterling or the Mexican peso—, the client is responsible for converting to its own currency and for ensuring that the amounts credited in euros are correct, bearing any exchange differences and bank charges.',
			'F' => 'F. Both parties agree to meet and provide each other—or external collaborating entities—with all information necessary for the execution of the work.',
			'G' => 'G. This contract and all technical, commercial, legal, or other information exchanged between the parties prior to or during its term shall be considered strictly confidential. Consequently, both parties commit not to disclose such information during the term of the contract, except where strictly necessary for the fulfillment of the contractual purpose.',
			'H' => 'I. The parties agree that any dispute, disagreement, issue, or claim arising from the execution or interpretation of this contract shall be finally resolved through arbitration administered by the Arbitration Service of the Chamber of Commerce, Industry, and Navigation of Cáceres, which is responsible for administering the arbitration and appointing arbitrators in accordance with its Rules. The parties also expressly declare their commitment to comply with the issued arbitral award. In witness of their agreement and promise of faithful performance, the parties sign this contract in duplicate, for a single purpose, at the place and date indicated above.',
			'third' => 'THIRD. In the event that either party is prevented from fulfilling any of its obligations under this Agreement because of lockout, work stoppage or other labor dispute, war, acts of terrorism, riot, civil commotion, acts of God, epidemic, pandemic, fire, flood or other weather-related reason, governmental action or directive, or other similar reason beyond its reasonable control (a "Force Majeure Event") or any other acts of nature that may inhibit %s\'s ability to attend the Event onsite on the contracted date, Supplier agrees it will work with %s to reschedule its agreed upon services for an available date within the next six (6) calendar months. If the parties are unable (i) to resume performance following such cessation and (ii) to reschedule the event despite using best efforts, either party may terminate this Contract without liability upon written notice to the other party with any amounts paid under this Contract refunded to %s.',
			'fourth' => 'FOURTH. There shall be a joint handover inspection upon completion. All defects shall be recorded in writing, and STANDARTE shall use best endeavors to rectify them. Otherwise, the works shall be deemed to be in full compliance with the Client\'s requirements.',
			'sig_client' => 'Name and signature of the %s representative',
			'sig_std' => 'Name & signature of the Standarte representative.',
			'sig_std_name' => 'FRANCISCO JAVIER GARCÍA MÁRQUEZ. Tax ID (NIF) 34779359R',
			'annex' => 'ANNEX: design approved by mutual agreement',
			'annex_n' => 'ANNEX %d of %d: design approved by mutual agreement',
			'stamp_signed' => 'Electronically signed by',
			'stamp_code' => 'Code',
			'stamp_verify' => 'Verify at:',
			'doc_title' => 'Service agreement · %s',
			'mail_subject' => 'Service agreement for your project %s — Standarte',
			'mail_body' => 'Please find attached the service agreement for your project <strong>%s</strong> (%s), drawn up with the details you provided when approving the proposal. It is electronically sealed by Standarte under code <strong>%s</strong>. To formalise it, please sign it and return it to us by replying to this email. It is also available in the Documents section of your project.',
			'mail_replaces' => 'This agreement <strong>replaces and supersedes</strong> %s: please disregard %s and refer only to this one.',
			'mail_that_one' => 'that one', 'mail_those' => 'those',
			'mail_subject_new' => 'New service agreement for your project %s (replaces the previous one) — Standarte',
			'mail_button' => 'Open the project',
			'usd_fmt' => 'US$ %s', 'gbp_fmt' => '£ %s'
		)
	);
	return isset($T[$lang]) ? $T[$lang] : $T['es'];
}

/* ---------- Formato ---------- */
function cpx_contract_date($ts, $lang) {
	$dEs = array('domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado');
	$mEs = array('enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre');
	if ($lang === 'en') return date('l, F j, Y', $ts);
	return $dEs[(int) date('w', $ts)] . ' ' . date('j', $ts) . ' de ' . $mEs[(int) date('n', $ts) - 1] . ' de ' . date('Y', $ts);
}
function cpx_money($n, $lang, $cur = 'EUR') {
	$s = ($lang === 'en') ? number_format((float) $n, 2, '.', ',') : number_format((float) $n, 2, ',', '.');
	if ($cur === 'EUR') return ($lang === 'en') ? '€' . $s : $s . ' €';
	if ($cur === 'USD') return ($lang === 'en') ? 'US$ ' . $s : $s . ' US$';
	if ($cur === 'GBP') return ($lang === 'en') ? '£ ' . $s : $s . ' £';
	return $s . ' ' . $cur;
}
/* Importe en euros con sus conversiones entre paréntesis, si hay tipos de cambio. */
function cpx_money_all($eur, $rates, $lang) {
	$out = cpx_money($eur, $lang, 'EUR');
	if ($rates && !empty($rates['USD']) && !empty($rates['GBP'])) {
		$out .= ' (' . cpx_money($eur * $rates['USD'], $lang, 'USD') . ' / ' . cpx_money($eur * $rates['GBP'], $lang, 'GBP') . ')';
	}
	return $out;
}

/* ---------- Tipos de cambio (BCE vía frankfurter.app; sin clave) ---------- */
if (!function_exists('cpx_fetch_rates')) {   // la prueba local (scripts/probar_contrato.php) define un doble sin red
function cpx_fetch_rates() {
	$ch = curl_init('https://api.frankfurter.app/latest?from=EUR&to=USD,GBP');
	curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_FOLLOWLOCATION => true));
	$raw = curl_exec($ch);
	$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);
	if ((int) $code !== 200 || !$raw) return null;
	$j = json_decode($raw, true);
	if (!isset($j['rates']['USD']) || !isset($j['rates']['GBP'])) return null;
	return array('USD' => (float) $j['rates']['USD'], 'GBP' => (float) $j['rates']['GBP'], 'date' => isset($j['date']) ? $j['date'] : date('Y-m-d'), 'source' => 'ECB via frankfurter.app');
}
}

/* ---------- Totales aprobados (misma regla que el aviso de aprobación) ---------- */
function cpx_contract_totals($p, $budget) {
	$subtotal = 0.0;
	foreach ($budget as $b) $subtotal += (float) str_replace(',', '.', (string) (isset($b['amount']) ? $b['amount'] : 0));
	$disc = 0.0;
	if (!empty($p['approved_with_offer']) && (float) $p['discount_amount'] > 0) {
		$dAmount = (float) $p['discount_amount'];
		$dDeadline = !empty($p['discount_deadline']) ? strtotime($p['discount_deadline'] . ' 23:59:59') : null;
		$ts = !empty($p['approved_at']) ? strtotime($p['approved_at']) : time();
		$disc = (!$dDeadline || $ts <= $dDeadline) ? $dAmount : max(0.0, $dAmount - 1000.0 * ceil(($ts - $dDeadline) / 604800.0));
	}
	$ivaRate = isset($p['iva_rate']) ? (float) $p['iva_rate'] : 0.21;
	$irpfRate = isset($p['irpf_rate']) ? (float) $p['irpf_rate'] : 0.15;
	$base = $subtotal - $disc;
	$total = $base + $base * $ivaRate - $base * $irpfRate;
	return array('subtotal' => $subtotal, 'discount' => $disc, 'base' => $base, 'iva' => $base * $ivaRate, 'irpf' => $base * $irpfRate, 'total' => round($total, 2));
}

/* ---------- Imagen del anexo: descarga y, si hace falta, conversión a JPEG ---------- */
function cpx_contract_fetch_image($url) {
	if (!$url) return null;
	$ch = curl_init($url);
	curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_FOLLOWLOCATION => true, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_USERAGENT => 'Standarte-contract/1.0'));
	$data = curl_exec($ch);
	$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);
	if ((int) $code >= 300 || !$data || strlen($data) < 200) return null;
	$tmp = tempnam(sys_get_temp_dir(), 'std-annex-');
	file_put_contents($tmp, $data);
	$info = @getimagesize($tmp);
	if (!$info) { @unlink($tmp); return null; }
	$mime = $info['mime'];
	if ($mime === 'image/jpeg' || $mime === 'image/png') return array('file' => $tmp, 'type' => $mime === 'image/png' ? 'PNG' : 'JPG', 'w' => $info[0], 'h' => $info[1]);
	// WebP/AVIF: FPDF no los lee; se pasan por GD a JPEG.
	if (!extension_loaded('gd')) { @unlink($tmp); return null; }
	$im = null;
	if ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) $im = @imagecreatefromwebp($tmp);
	elseif ($mime === 'image/avif' && function_exists('imagecreatefromavif')) $im = @imagecreatefromavif($tmp);
	if (!$im) { @unlink($tmp); return null; }
	$jpg = $tmp . '.jpg';
	imagejpeg($im, $jpg, 88);
	imagedestroy($im);
	@unlink($tmp);
	$info2 = @getimagesize($jpg);
	return $info2 ? array('file' => $jpg, 'type' => 'JPG', 'w' => $info2[0], 'h' => $info2[1]) : null;
}

/* ---------- El PDF ---------- */
class StandarteContractPdf extends FPDF {
	public $lang = 'es';
	public $logo = null;   // PNG monocromo de Standarte para la cabecera (lib/logo-sello.png)
	public $watermark = null;   // el mismo logotipo al 35 % de alfa sobre blanco (lib/logo-marca-agua.png)
	/* Cabecera corporativa: el logotipo monocromo arriba a la derecha en TODAS las
	 * páginas (cuerpo, firmas y anexo). FPDF la llama en cada AddPage; si el PNG no
	 * se pudiera leer, la página sale sin logo antes que abortar la emisión. */
	public function Header() {
		/* Marca de agua: el logotipo muy claro, centrado y a 120 mm. Se dibuja aqui, que es
		 * lo primero de cada pagina, para que el texto y el anexo caigan encima. */
		if ($this->watermark && is_readable($this->watermark)) {
			try { $this->Image($this->watermark, ($this->w - 120) / 2, ($this->h - 64) / 2, 120); } catch (Exception $e) {}
		}
		if ($this->logo && is_readable($this->logo)) {
			try { $this->Image($this->logo, $this->w - $this->rMargin - 24, 9, 24); } catch (Exception $e) {}
		}
	}
	// FPDF trabaja en cp1252: cubre español, inglés y el símbolo del euro. Lo que no
	// exista en esa página (un nombre en otro alfabeto) se translitera en vez de romper.
	/* UTF-8 -> cp1252, que es la codificación de las fuentes base de FPDF.
	 * Se construye byte a byte en vez de delegar en iconv: el iconv de OVH no translitera
	 * igual que el de desarrollo y el símbolo del euro salía como interrogantes en las
	 * facturas (22/10/2026). ASCII y latin-1 pasan tal cual, el bloque 0x80-0x9F de cp1252
	 * (euro, comillas tipográficas, rayas, puntos suspensivos) se mapea aquí, y lo que no
	 * cabe en cp1252 —el signo menos U+2212 del descuento, los espacios finos— se cambia
	 * por su pariente de toda la vida. Solo lo exótico llega a iconv. */
	public function t($s) {
		static $cp = null, $sin = null;
		if ($cp === null) {
			$cp = array(
				0x20AC => 0x80, 0x201A => 0x82, 0x0192 => 0x83, 0x201E => 0x84, 0x2026 => 0x85,
				0x2020 => 0x86, 0x2021 => 0x87, 0x02C6 => 0x88, 0x2030 => 0x89, 0x0160 => 0x8A,
				0x2039 => 0x8B, 0x0152 => 0x8C, 0x017D => 0x8E, 0x2018 => 0x91, 0x2019 => 0x92,
				0x201C => 0x93, 0x201D => 0x94, 0x2022 => 0x95, 0x2013 => 0x96, 0x2014 => 0x97,
				0x02DC => 0x98, 0x2122 => 0x99, 0x0161 => 0x9A, 0x203A => 0x9B, 0x0153 => 0x9C,
				0x017E => 0x9E, 0x0178 => 0x9F
			);
			$sin = array(0x2212 => '-', 0x2011 => '-', 0x2212 => '-', 0x00A0 => ' ', 0x202F => ' ', 0x2009 => ' ');
		}
		$s = (string) $s;
		$chars = preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY);
		if ($chars === false) return preg_replace('/[^\x20-\x7E]/', '?', $s);   // no era UTF-8
		$out = '';
		foreach ($chars as $ch) {
			$o = function_exists('mb_ord') ? @mb_ord($ch, 'UTF-8') : false;
			if ($o === false || $o === null) { $out .= '?'; continue; }
			if ($o < 0x80) { $out .= chr($o); continue; }
			if (isset($sin[$o])) { $out .= $sin[$o]; continue; }
			if ($o <= 0xFF) { $out .= chr($o); continue; }          // latin-1: mismo byte
			if (isset($cp[$o])) { $out .= chr($cp[$o]); continue; }  // bloque propio de cp1252
			$c = @iconv('UTF-8', 'windows-1252//TRANSLIT', $ch);
			$out .= ($c === false || $c === '') ? '?' : $c;
		}
		return $out;
	}
	public function Footer() {
		$this->SetY(-14);
		$this->SetFont('Courier', '', 8);
		$this->SetTextColor(120, 120, 120);
		$this->Cell(0, 6, $this->t('STANDARTE · ' . ($this->lang === 'en' ? 'Page ' : 'Página ') . $this->PageNo() . '/{nb}'), 0, 0, 'C');
		$this->SetTextColor(0, 0, 0);
	}
	public function Para($txt, $bold = false, $after = 3) {
		$this->SetFont('Courier', $bold ? 'B' : '', 10);
		$this->MultiCell(0, 5, $this->t($txt), 0, 'J');
		$this->Ln($after);
	}
	public function RoundedRect($x, $y, $w, $h, $r, $style = '') {
		$k = $this->k; $hp = $this->h;
		$op = ($style === 'F') ? 'f' : (($style === 'FD' || $style === 'DF') ? 'B' : 'S');
		$MyArc = 4 / 3 * (sqrt(2) - 1);
		$this->_out(sprintf('%.2F %.2F m', ($x + $r) * $k, ($hp - $y) * $k));
		$xc = $x + $w - $r; $yc = $y + $r;
		$this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - $y) * $k));
		$this->_Arc($xc + $r * $MyArc, $yc - $r, $xc + $r, $yc - $r * $MyArc, $xc + $r, $yc);
		$xc = $x + $w - $r; $yc = $y + $h - $r;
		$this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - $yc) * $k));
		$this->_Arc($xc + $r, $yc + $r * $MyArc, $xc + $r * $MyArc, $yc + $r, $xc, $yc + $r);
		$xc = $x + $r; $yc = $y + $h - $r;
		$this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - ($y + $h)) * $k));
		$this->_Arc($xc - $r * $MyArc, $yc + $r, $xc - $r, $yc + $r * $MyArc, $xc - $r, $yc);
		$xc = $x + $r; $yc = $y + $r;
		$this->_out(sprintf('%.2F %.2F l', $x * $k, ($hp - $yc) * $k));
		$this->_Arc($xc - $r, $yc - $r * $MyArc, $xc - $r * $MyArc, $yc - $r, $xc, $yc - $r);
		$this->_out($op);
	}
	private function _Arc($x1, $y1, $x2, $y2, $x3, $y3) {
		$h = $this->h; $k = $this->k;
		$this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', $x1 * $k, ($h - $y1) * $k, $x2 * $k, ($h - $y2) * $k, $x3 * $k, ($h - $y3) * $k));
	}
	/* El sello de Standarte con el código: sustituye a la rúbrica a mano. */
	public function Stamp($x, $y, $code, $issued, $T, $logo = null) {
		$w = 92; $h = 34;
		$this->SetDrawColor(27, 27, 26); $this->SetFillColor(255, 255, 255); $this->SetLineWidth(0.5);
		$this->RoundedRect($x, $y, $w, $h, 2.5, 'DF');
		$this->SetLineWidth(0.2);
		/* El logo es un adorno: si el PNG no gustara a FPDF, el sello sale sin él antes
		 * que abortar la emisión del contrato. */
		$conLogo = false;
		if ($logo && is_readable($logo)) {
			try { $this->Image($logo, $x + 3, $y + 3.2, 20); $conLogo = true; } catch (Exception $e) { $conLogo = false; }
		}
		$tx = $x + ($conLogo ? 26 : 4);
		$this->SetXY($tx, $y + 3);   $this->SetFont('Helvetica', 'B', 11); $this->Cell($w - 30, 5, 'STANDARTE', 0, 2);
		$this->SetXY($tx, $y + 8.5); $this->SetFont('Helvetica', '', 7);  $this->Cell($w - 30, 3.6, $this->t($T['stamp_signed']), 0, 2);
		$this->SetXY($tx, $y + 12);  $this->SetFont('Helvetica', 'B', 7.5); $this->Cell($w - 30, 3.8, $this->t('Francisco Javier García Márquez · NIF 34779359R'), 0, 2);
		$this->SetXY($tx, $y + 16);  $this->SetFont('Courier', 'B', 9);  $this->Cell($w - 30, 4.5, $this->t($T['stamp_code'] . ' ' . $code), 0, 2);
		$this->SetXY($tx, $y + 20.5); $this->SetFont('Helvetica', '', 6.5); $this->Cell($w - 30, 3.4, $this->t(date('d/m/Y H:i', $issued) . ' UTC · ' . $T['stamp_verify']), 0, 2);
		// La URL de verificación va sola en su línea: con el texto delante se salía de la caja.
		$this->SetXY($tx, $y + 24.2); $this->SetFont('Helvetica', '', 6.3); $this->Cell($w - 30, 3.4, $this->t('standarte.es/admin/verificar.php?c=' . $code), 0, 2);
		$this->SetFont('Courier', '', 10);
	}
}

/* ---------- Cláusula D: la forma de pago ----------
 * Sale SIEMPRE del reparto del proyecto ($d['plan'], de cpx_payment_plan), con la redacción
 * completa: un pago único por adelantado («100») o anticipo y resto a la entrega con los
 * porcentajes escritos. Si el proyecto tiene además forma de pago en texto libre, se añade
 * detrás tal cual; que ese texto no contradiga al reparto lo comprueba cpx_contract_issue
 * antes de llegar aquí. Devuelve el párrafo, para que la emisión, la vista previa y la
 * prueba local lean exactamente lo mismo que se imprime. */
function cpx_contract_payment_clause($d, $T) {
	$lang = $d['lang'];
	$plan = $d['plan'];
	$acc = ($d['iban'] !== '') ? sprintf($T['D_account'], $d['iban'], $d['bic']) : '';
	$first = cpx_money_all($plan['amounts'][0], $d['rates'], $lang);
	$terms = isset($d['pay_terms']) ? rtrim(trim((string) $d['pay_terms']), " \t\n\r.;") : '';
	if (!$plan['single'] && $terms !== '') {
		return sprintf($T['D_two_terms'], $d['client'], $acc, cpx_split_pct($plan['pct'][0], $lang), $first,
			cpx_split_pct($plan['pct'][1], $lang), cpx_money($plan['amounts'][1], $lang, 'EUR'), $terms);
	}
	$out = $plan['single']
		? sprintf($T['D_single'], $d['client'], $first, $acc)
		: sprintf($T['D_two'], $d['client'], cpx_split_pct($plan['pct'][0], $lang), $first, $acc,
			cpx_split_pct($plan['pct'][1], $lang), cpx_money($plan['amounts'][1], $lang, 'EUR'),
			$d['fair_city'] !== '' ? $d['fair_city'] : $T['D_where_fallback']);
	if ($terms !== '') $out .= ' ' . sprintf($T['D_terms'], $terms);
	return $out;
}

/* La misma forma de pago en una línea y en español, para el gestor: el mensaje del panel,
 * la confirmación antes de emitir y el correo de prueba. */
function cpx_contract_payment_summary($plan, $payTerms) {
	$m = function ($n) { return number_format((float) $n, 2, ',', '.') . ' €'; };
	$s = $plan['single']
		? 'pago único del 100 % por adelantado (' . $m($plan['amounts'][0]) . ')'
		: cpx_split_pct($plan['pct'][0]) . ' % por adelantado (' . $m($plan['amounts'][0]) . ') y ' . cpx_split_pct($plan['pct'][1]) . ' % a la entrega (' . $m($plan['amounts'][1]) . ')';
	if ($payTerms !== '' && !$plan['single']) {
		return 'dos pagos, ' . cpx_split_pct($plan['pct'][0]) . ' % (' . $m($plan['amounts'][0]) . ') y ' . cpx_split_pct($plan['pct'][1]) . ' % (' . $m($plan['amounts'][1]) . '), con los plazos de la forma de pago escrita («' . $payTerms . '»)';
	}
	return ($payTerms !== '') ? $s . ', más el texto del proyecto («' . $payTerms . '»)' : $s;
}

/* Fecha de emisión de un contrato anterior, en hora de Madrid (la BD la guarda en UTC y un
 * contrato emitido a las 00:30 de Madrid saldría con la fecha de la víspera). $long: como la
 * del encabezado del contrato; si no, corta, para el correo. '' si no hay fecha. */
function cpx_contract_when($iso, $lang, $long = false) {
	if (empty($iso)) return '';
	try { $dt = new DateTime((string) $iso); $dt->setTimezone(new DateTimeZone('Europe/Madrid')); } catch (Exception $e) { return ''; }
	if (!$long) return ($lang === 'en') ? $dt->format('F j, Y') : $dt->format('d/m/Y');
	if ($lang === 'en') return $dt->format('l, F j, Y');
	$dEs = array('domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado');
	$mEs = array('enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre');
	return $dEs[(int) $dt->format('w')] . ' ' . $dt->format('j') . ' de ' . $mEs[(int) $dt->format('n') - 1] . ' de ' . $dt->format('Y');
}

/* «el emitido el … con el código …» / «los emitidos con los códigos A (fecha) y B (fecha)»:
 * a qué contratos sustituye uno reemitido. $replaces: lista de array('code', 'issued_at').
 * Se nombran TODOS, no solo el último: si el correo de una reemisión intermedia no llegó a
 * salir, el cliente sigue teniendo el anterior y hay que nombrárselo. */
function cpx_contract_replaces_list($replaces, $T, $lang, $long, $bold = false) {
	$c = function ($x) use ($bold) { return $bold ? '<strong>' . htmlspecialchars((string) $x, ENT_QUOTES, 'UTF-8') . '</strong>' : (string) $x; };
	if (count($replaces) === 1) {
		$when = cpx_contract_when(isset($replaces[0]['issued_at']) ? $replaces[0]['issued_at'] : null, $lang, $long);
		return ($when !== '') ? sprintf($T['replaces_one'], $when, $c($replaces[0]['code'])) : sprintf($T['replaces_one_nodate'], $c($replaces[0]['code']));
	}
	$items = array();
	foreach ($replaces as $r) {
		$when = cpx_contract_when(isset($r['issued_at']) ? $r['issued_at'] : null, $lang, false);
		$items[] = $c($r['code']) . ($when !== '' ? ' (' . $when . ')' : '');
	}
	$last = array_pop($items);
	return sprintf($T['replaces_many'], implode(', ', $items) . $T['replaces_and'] . $last);
}

/* Cláusula QUINTA de un contrato reemitido. $d['replaces'] es la lista de sustituidos. */
function cpx_contract_replaces_clause($d, $T) {
	return sprintf($T['replaces'], cpx_contract_replaces_list($d['replaces'], $T, $d['lang'], true));
}

/* El párrafo del correo que dice al cliente qué contrato deja de valer (HTML). Lo usan la
 * emisión y el reenvío del contrato vigente (cpx_doc_resend). */
function cpx_contract_replaces_mail($replaces, $lang) {
	if (!$replaces) return '';
	$T = cpx_contract_texts($lang);
	return sprintf($T['mail_replaces'], cpx_contract_replaces_list($replaces, $T, $lang, false, true), count($replaces) > 1 ? $T['mail_those'] : $T['mail_that_one']);
}

/* Lista limpia de contratos sustituidos a partir de lo guardado en contract_meta.replaces. */
function cpx_contract_replaces_from_meta($meta) {
	$out = array();
	if (is_array($meta) && !empty($meta['replaces']) && is_array($meta['replaces'])) {
		foreach ($meta['replaces'] as $x) {
			if (is_array($x) && !empty($x['code'])) $out[] = array('code' => (string) $x['code'], 'issued_at' => isset($x['issued_at']) ? $x['issued_at'] : null, 'path' => isset($x['path']) ? $x['path'] : null);
		}
	}
	return $out;
}

/* Compone el PDF y devuelve sus bytes. $d es el array de datos ya resuelto. */
function cpx_contract_pdf($d) {
	$T = cpx_contract_texts($d['lang']);
	$pdf = new StandarteContractPdf('P', 'mm', 'A4');
	$pdf->lang = $d['lang'];
	$pdf->AliasNbPages();
	$pdf->logo = !empty($d['logo']) ? $d['logo'] : null;
	$pdf->watermark = !empty($d['watermark']) ? $d['watermark'] : null;
	// Margen superior mayor que el lateral: deja sitio al logotipo de la cabecera.
	$pdf->SetMargins(22, 28, 22);
	$pdf->SetAutoPageBreak(true, 22);
	$pdf->SetTitle($pdf->t(sprintf($T['doc_title'], $d['ref'])), false);
	$pdf->SetAuthor('Standarte', false);
	$pdf->AddPage();

	$pdf->SetFont('Courier', 'B', 14);
	$pdf->Cell(0, 8, $pdf->t($T['title']), 0, 1, 'L');
	$pdf->Ln(2);
	$pdf->Para(sprintf($T['place'], cpx_contract_date($d['issued'], $d['lang'])));
	$pdf->Para($T['party1']);
	$idTxt = $d['client_id'] !== '' ? sprintf($T['party2_id'], $d['client_id']) : '';
	$pdf->Para(sprintf($T['party2'], $d['client'], $d['address'], $idTxt));
	$pdf->Para($T['declare'], true, 2);
	$pdf->Para($T['first']);
	$pdf->Para($T['second']);

	$where = $d['fair_city'] !== '' ? sprintf($T['A_where'], $d['fair_city']) : '';
	$pdf->Para(sprintf($T['A'], $d['client'], $d['fair'] . $where));
	$pdf->Para($T['B'] . ' ' . (($d['ready'] !== '') ? sprintf($T['B_ready'], $d['ready']) : $T['B_ready_nodate']));
	$pdf->Para(sprintf($T['C'], cpx_money_all($d['total'], $d['rates'], $d['lang']), ''));
	$pdf->Para(cpx_contract_payment_clause($d, $T));
	$pdf->Para($d['rates'] ? sprintf($T['E'], date($d['lang'] === 'en' ? 'F j, Y' : 'd/m/Y', strtotime($d['rates']['date']))) : $T['E_norates']);
	$pdf->Para($T['F']);
	$pdf->Para($T['G']);
	$pdf->Para($T['Hsec'] . ' ' . cpx_rc_sentence($T, $d['lang']));
	$pdf->Para($T['H']);
	$pdf->Para(sprintf($T['third'], $d['client'], $d['client'], $d['client']));
	$pdf->Para($T['fourth']);
	if (!empty($d['replaces'])) $pdf->Para(cpx_contract_replaces_clause($d, $T));   // solo en un contrato reemitido

	/* Página de firmas: el cliente firma a mano; Standarte, con el sello. */
	$pdf->AddPage();
	$pdf->SetFont('Courier', '', 10);
	$pdf->Ln(6);
	$pdf->Cell(0, 6, $pdf->t(sprintf($T['sig_client'], $d['client'])), 0, 1);
	$pdf->Ln(36);
	$pdf->Cell(0, 6, $pdf->t($T['sig_std']), 0, 1);
	$pdf->Cell(0, 6, $pdf->t($T['sig_std_name']), 0, 1);
	$pdf->Ln(4);
	$pdf->Stamp(22, $pdf->GetY(), $d['code'], $d['issued'], $T, $d['logo']);

	/* Anexo: las imagenes aprobadas del proyecto. La primera va grande y con el sello
	 * encima; las demas, dos por pagina. Cada una rotulada «ANEXO n de N». */
	$imgs = !empty($d['images']) ? $d['images'] : (!empty($d['image']) ? array($d['image']) : array());
	$nImgs = count($imgs);
	if ($nImgs) {
		$pdf->AddPage();
		$img = $imgs[0];
		$maxW = 166; $maxH = 150;
		$ratio = min($maxW / $img['w'], $maxH / $img['h']);
		$w = $img['w'] * $ratio; $h = $img['h'] * $ratio;
		$x = 22 + ($maxW - $w) / 2; $y = 30;
		$pdf->Image($img['file'], $x, $y, $w, $h, $img['type']);
		$pdf->Stamp($x + $w - 92 - 4, $y + $h - 34 - 4, $d['code'], $d['issued'], $T, $d['logo']);
		$pdf->SetXY(22, $y + $h + 6);
		$pdf->SetFont('Courier', '', 10);
		$pdf->Cell(0, 6, $pdf->t($nImgs > 1 ? sprintf($T['annex_n'], 1, $nImgs) : $T['annex']), 0, 1);

		/* El resto, de dos en dos: caben holgadas y evitan un contrato de seis paginas. */
		for ($i = 1; $i < $nImgs; $i++) {
			if (($i - 1) % 2 === 0) { $pdf->AddPage(); $slot = 0; } else { $slot = 1; }
			$im = $imgs[$i];
			$mW = 166; $mH = 98;
			$r = min($mW / $im['w'], $mH / $im['h']);
			$iw = $im['w'] * $r; $ih = $im['h'] * $r;
			$iy = 30 + $slot * 120;
			$ix = 22 + ($mW - $iw) / 2;
			$pdf->Image($im['file'], $ix, $iy, $iw, $ih, $im['type']);
			$pdf->SetXY(22, $iy + $ih + 4);
			$pdf->SetFont('Courier', '', 10);
			$pdf->Cell(0, 6, $pdf->t(sprintf($T['annex_n'], $i + 1, $nImgs)), 0, 1);
		}
	}
	return $pdf->Output('S');
}

/* ---------- Modo prueba: enviar un documento SOLO a Javier, sin tocar el proyecto ---------- */
define('CPX_ADMIN_MAIL', 'javier@standarte.es');

/* Correo de prueba con el PDF adjunto. El asunto va marcado con [PRUEBA] y el cuerpo
 * explica que nada se ha guardado ni enviado al cliente, y qué habría recibido éste. */
function cpx_test_mail($subject, $p, $clientEmail, $clientHtml, $attachment, $warnings) {
	$h = function ($x) { return htmlspecialchars((string) $x, ENT_QUOTES, 'UTF-8'); };
	$html = "<!DOCTYPE html><html><head><meta charset='utf-8'></head>"
		. "<body style='font-family:Arial,sans-serif;font-size:15px;color:#222;line-height:1.6;max-width:640px;margin:0 auto;padding:20px;'>"
		. "<div style='background:#fff3cd;border:1px solid #e0b400;border-radius:8px;padding:12px 16px;margin:0 0 18px;font-size:14px;'>"
		. "<strong>PRUEBA</strong> · Proyecto " . $h($p['ref']) . " · Este documento se ha generado con los datos reales del proyecto pero "
		. "<strong>no se ha guardado</strong> en su Documentación, no ha cambiado ningún estado y <strong>no se ha enviado al cliente</strong>"
		. ($clientEmail !== '' ? " (" . $h($clientEmail) . ")" : "") . "."
		. (!empty($warnings) ? "<br>Avisos: " . $h(implode('; ', $warnings)) . "." : "")
		. "<br>Debajo, el correo tal y como lo recibiría el cliente.</div>"
		. "<div style='border-top:1px dashed #bbb;padding-top:16px;'>" . $clientHtml . "</div>"
		. "</body></html>";
	try {
		require_once __DIR__ . '/email_campaing/mailer.php';
		$cfg = require __DIR__ . '/email_campaing/config.php';
		return (bool) campaign_send_smtp($cfg, CPX_ADMIN_MAIL, '[PRUEBA] ' . $subject, $html, array($attachment));
	} catch (Exception $e) { return false; }
}

/* ---------- Orquestación: emitir el contrato de un proyecto ---------- */
function cpx_contract_issue($projectId, $opts = array()) {
	$errors = array(); $warnings = array();
	if (!preg_match('/^[0-9a-f-]{36}$/', (string) $projectId)) return array('ok' => false, 'errors' => array('id inválido'));
	$rows = cpx_rows('client_projects?id=eq.' . urlencode($projectId) . '&select=*&limit=1');
	if (empty($rows[0])) return array('ok' => false, 'errors' => array('proyecto no encontrado'));
	$p = $rows[0];

	/* Requisitos: sin ellos el contrato saldría incompleto o no podría enviarse. */
	if (empty($p['approved'])) $errors[] = 'el proyecto no está aprobado por el cliente';
	$emails = cpx_emails(isset($p['client_email']) ? $p['client_email'] : '');
	$email = $emails ? implode(', ', $emails) : '';
	if (!$emails) $errors[] = 'falta un email de cliente válido';
	$client = trim((string) (!empty($p['billing_company']) ? $p['billing_company'] : $p['client_name']));
	if ($client === '') $errors[] = 'falta la razón social (o el nombre del cliente)';
	$fair = !empty($p['fair_slug']) ? cpx_fair_info($p['fair_slug']) : null;
	if (!$fair) $errors[] = 'el proyecto no tiene evento vinculado (la cláusula A lo nombra)';
	$budget = cpx_budget_rows($projectId, 'amount', 'sort_order.asc');  // sin las opcionales no confirmadas
	$tot = cpx_contract_totals($p, $budget);
	if ($tot['total'] <= 0) $errors[] = 'el presupuesto aprobado es 0';

	/* Forma de pago: la del REPARTO del proyecto, que es con lo que se emiten las facturas.
	 * Dos cosas impiden emitir, porque un contrato enviado con la condición equivocada ya no
	 * se recoge: un reparto que no se entiende (no se adivina un 80/20) y un texto libre de
	 * forma de pago cuyos porcentajes no son los del reparto. */
	$lang = (isset($p['approved_lang']) && $p['approved_lang'] === 'en') ? 'en' : 'es';
	$split = cpx_payment_split($p);
	$payTerms = trim((string) (isset($p['payment_terms_' . $lang]) ? $p['payment_terms_' . $lang] : ''));
	/* Si la forma de pago solo está escrita en el OTRO idioma, el contrato la usa igual
	 * (19/11/2026, caso 31C: la escribieron con la página en español —el texto, además, en
	 * inglés— y el contrato sale en inglés porque el cliente aprobó en inglés; el campo
	 * inglés estaba vacío y la cláusula salía con «tras la entrega», ignorando lo pactado,
	 * dos veces seguidas). Quien edita no piensa en «el idioma del contrato»: escribe la
	 * forma de pago una vez, en la pestaña que tiene abierta. Se avisa en la confirmación. */
	$payTermsFrom = $lang;
	if ($payTerms === '') {
		$otro = ($lang === 'en') ? 'es' : 'en';
		$alt = trim((string) (isset($p['payment_terms_' . $otro]) ? $p['payment_terms_' . $otro] : ''));
		if ($alt !== '') { $payTerms = $alt; $payTermsFrom = $otro; }
	}
	if ($split['error'] !== '') {
		$errors[] = $split['error'] . ': corrígelo en la forma de pago del proyecto antes de emitir el contrato';
	} else {
		$conflict = cpx_payment_terms_conflict($payTerms, $split);
		if ($conflict !== '') $errors[] = $conflict;
	}
	$plan = cpx_payment_plan($split, $tot['total']);
	/* Si la Factura 1 ya está emitida, el contrato no puede decir otro importe: lo facturado
	 * no se cambia cambiando el reparto. (Tolerancia de 2 céntimos: cada factura redondea sus
	 * propios impuestos.) */
	if ($split['error'] === '' && $tot['total'] > 0) {
		foreach (cpx_rows('client_project_invoices?project_id=eq.' . urlencode($projectId) . '&which=eq.1&state=neq.anulada&select=number,amount_eur&order=issued_at.desc&limit=1') as $f1) {   // una factura anulada (su PDF borrado) ya no cuenta
			if (isset($f1['amount_eur']) && abs((float) $f1['amount_eur'] - $plan['amounts'][0]) > 0.02) {
				$errors[] = 'ya hay una Factura 1 emitida (nº ' . (isset($f1['number']) ? $f1['number'] : '?') . ', ' . number_format((float) $f1['amount_eur'], 2, ',', '.') . ' €) y con el reparto «'
					. cpx_split_label($split) . '» el contrato diría ' . number_format($plan['amounts'][0], 2, ',', '.') . ' €: el contrato no puede contradecir lo ya facturado; revisa el reparto de pago';
			}
		}
	}
	if ($errors) return array('ok' => false, 'errors' => $errors);

	$summary = cpx_contract_payment_summary($plan, $payTerms);
	if (!empty($split['default'])) $warnings[] = 'el proyecto no tiene reparto de pago escrito: el contrato sale con el 80/20 por defecto';
	if ($payTermsFrom !== $lang) $warnings[] = 'la forma de pago solo está escrita en el campo en ' . ($payTermsFrom === 'es' ? 'español' : 'inglés') . ' y el contrato sale en ' . ($lang === 'en' ? 'inglés' : 'español') . ' (el idioma en que aprobó el cliente): se usa ese texto tal cual («' . $payTerms . '»); si quiere otra redacción, escríbala en el campo en ' . ($lang === 'en' ? 'inglés' : 'español');
	if ($payTerms !== '' && !cpx_payment_terms_pcts($payTerms)) $warnings[] = 'la forma de pago escrita («' . $payTerms . '») no lleva porcentajes y no se ha podido cotejar con el reparto: léela en la cláusula antes de aceptar';
	$iban = trim((string) (isset($p['income_account']) ? $p['income_account'] : ''));
	$bic = trim((string) (isset($p['bic_code']) ? $p['bic_code'] : ''));
	$fairCity = isset($fair['city']) ? $fair['city'] : '';
	/* ¿Hay ya un contrato emitido? Entonces este lo sustituye. Se reúnen TODOS los códigos que
	 * deja sin efecto: los que ya había sustituido el anterior, el anterior y —por si una
	 * emisión se quedó a medias— los de los contratos generados que sigan en la Documentación. */
	$prev = !empty($p['contract_code'])
		? array('code' => $p['contract_code'], 'issued_at' => isset($p['contract_issued_at']) ? $p['contract_issued_at'] : null, 'state' => isset($p['contract_state']) ? $p['contract_state'] : '')
		: null;
	$pm = (isset($p['contract_meta']) && is_array($p['contract_meta'])) ? $p['contract_meta'] : array();
	$replaces = cpx_contract_replaces_from_meta($pm);
	if ($prev) $replaces[] = array('code' => $prev['code'], 'issued_at' => $prev['issued_at'], 'path' => isset($pm['path']) ? $pm['path'] : null);
	/* La Documentación se lee ahora, y si no se puede leer NO se emite: hay que saber qué
	 * contratos hay antes de añadir otro (cpx_rows no distingue «no hay» de «ha fallado»). */
	$lst = cpx_sb('GET', 'client_project_docs?project_id=eq.' . urlencode($projectId) . '&kind=eq.contrato&select=id,path,title');
	if ((int) $lst['code'] !== 200 || !is_array($lst['body'])) {
		return array('ok' => false, 'errors' => array('no se pudo leer la Documentación del proyecto (código ' . (int) $lst['code'] . '): no se ha emitido ni enviado nada; vuelve a intentarlo'));
	}
	$genDocs = array(); $manualDocs = array();
	foreach ($lst['body'] as $o) {
		if (!is_array($o) || empty($o['id']) || empty($o['path'])) continue;
		/* Generado por el sistema: <id>/docs/contrato-sc-AAAA-xxxxxxxx.pdf. Los subidos a mano
		 * (p. ej. el firmado que devuelve el cliente) llevan una ruta aleatoria. */
		if (preg_match('#^' . preg_quote($projectId, '#') . '/docs/contrato-sc-(\d{4})-([0-9a-f]{8})\.pdf$#', $o['path'], $mm)) {
			$genDocs[] = $o;
			$c = 'SC-' . $mm[1] . '-' . strtoupper($mm[2]);
			$known = false;
			foreach ($replaces as $k => $x) { if ($x['code'] === $c) { $known = true; if (empty($x['path'])) $replaces[$k]['path'] = $o['path']; } }
			if (!$known) $replaces[] = array('code' => $c, 'issued_at' => null, 'path' => $o['path']);
		} else {
			$manualDocs[] = $o;
		}
	}
	if ($replaces && $manualDocs) {
		$tit = array();
		foreach ($manualDocs as $o) $tit[] = '«' . (isset($o['title']) ? $o['title'] : '?') . '»';
		$warnings[] = 'en la Documentación hay ' . (count($tit) > 1 ? 'otros documentos' : 'otro documento') . ' de tipo «contrato» subido a mano (' . implode(', ', $tit) . ') que NO se retira: si es el contrato anterior firmado, bórralo o cámbialo de tipo para que el cliente no vea dos contratos';
	}

	/* Vista previa: qué dirá la cláusula de pago y a quién se enviará, sin generar ni
	 * guardar ni mandar nada. Es lo que el gestor confirma ANTES de emitir (los importes
	 * salen solo en euros: los tipos de cambio se piden al emitir). */
	if (!empty($opts['preview'])) {
		$Tp = cpx_contract_texts($lang);
		/* Qué imágenes irán en el anexo: las seis primeras del proyecto, en el orden en que
		 * el cliente las ve AHORA (así se sabe, antes de regenerar, que salen las nuevas). */
		$nImg = count(cpx_rows('client_project_media?project_id=eq.' . urlencode($projectId) . '&type=eq.image&select=id'));
		$annex = $nImg ? 'las ' . min(6, $nImg) . ' primeras imágenes del proyecto, en su orden actual' . ($nImg > 6 ? ' (hay ' . $nImg . '; para que entre otra, súbela de posición)' : '') : 'el proyecto no tiene imágenes: el contrato saldría sin anexo';
		return array('ok' => true, 'preview' => true, 'lang' => $lang, 'total' => $tot['total'], 'email' => $email,
			'clause' => cpx_contract_payment_clause(array('lang' => $lang, 'client' => $client, 'plan' => $plan, 'rates' => null, 'iban' => $iban, 'bic' => $bic, 'fair_city' => $fairCity, 'pay_terms' => $payTerms), $Tp),
			'summary' => $summary, 'split' => cpx_split_label($split), 'split_default' => !empty($split['default']),
			'replaces' => $prev ? $prev : ($replaces ? array('code' => $replaces[count($replaces) - 1]['code'], 'issued_at' => null, 'state' => '') : null),
			'replaces_all' => array_map(function ($x) { return $x['code']; }, $replaces), 'annex' => $annex, 'warnings' => $warnings);
	}

	$issued = time();
	$rates = cpx_fetch_rates();
	if (!$rates) $warnings[] = 'no se pudo obtener el tipo de cambio: el contrato sale solo en euros';

	/* Código único del sello; el índice único de la BD garantiza que no se repita. */
	$code = 'SC-' . date('Y', $issued) . '-' . strtoupper(substr(hash('sha256', $projectId . '|' . $issued . '|' . bin2hex(random_bytes(6))), 0, 8));

	$addrParts = array_filter(array(
		trim((string) (isset($p['billing_address']) ? $p['billing_address'] : '')),
		trim(trim((string) (isset($p['billing_postal_code']) ? $p['billing_postal_code'] : '')) . ' ' . trim((string) (isset($p['billing_city']) ? $p['billing_city'] : ''))),
		trim((string) (isset($p['billing_country']) ? $p['billing_country'] : ''))
	), function ($x) { return $x !== ''; });
	$address = implode(', ', $addrParts);
	if ($address === '') $warnings[] = 'el cliente no dejó dirección de facturación';

	// Las fechas de la feria, en el idioma del contrato (fairs.json las trae en es y en).
	$fairDates = ($lang === 'en' && !empty($fair['dates_en'])) ? $fair['dates_en'] : (isset($fair['dates']) ? $fair['dates'] : '');
	$fairName = $fair['name'] . ($fairDates !== '' ? ' (' . $fairDates . ')' : '');
	/* Fecha de entrega del stand: la víspera del primer día de la feria. El catálogo trae
	 * el inicio en ISO; si esa feria no lo tuviera, la cláusula sale sin fecha concreta. */
	$readyDate = '';
	if (!empty($fair['start']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fair['start'])) {
		$ts = strtotime($fair['start'] . ' -1 day');
		if ($ts) $readyDate = cpx_contract_date($ts, $lang);
	}
	if ($readyDate === '') $warnings[] = 'la feria no tiene fecha de inicio en el catálogo: la cláusula de entrega sale sin fecha';
	/* Anexo: hasta seis imagenes del proyecto, en el orden en que el cliente las ve.
	 * El contrato deberia llevar al menos tres; si no las hay, se avisa y sale con las
	 * que haya antes que no salir. */
	$media = cpx_rows('client_project_media?project_id=eq.' . urlencode($projectId) . '&type=eq.image&select=src&order=sort_order.asc,created_at.asc&limit=6');
	$images = array();
	foreach ($media as $m) {
		if (empty($m['src'])) continue;
		$one = cpx_contract_fetch_image($m['src']);
		if ($one) $images[] = $one;
	}
	$image = $images ? $images[0] : null;
	if (!$images) $warnings[] = 'sin imagenes para el anexo (no hay renders descargables)';
	elseif (count($images) < 3) $warnings[] = 'el anexo sale con ' . count($images) . ' imagen(es): el proyecto no tiene tres descargables';

	// PNG de 8 bits preparado para FPDF (el de la web es de 16 bits y no lo admite).
	$logo = __DIR__ . '/lib/logo-sello.png';
	$d = array(
		'lang' => $lang, 'ref' => $p['ref'], 'issued' => $issued, 'code' => $code,
		'client' => $client, 'client_id' => trim((string) (isset($p['billing_cif']) ? $p['billing_cif'] : '')), 'address' => $address !== '' ? $address : '—',
		'fair' => $fairName, 'fair_city' => $fairCity,
		'ready' => $readyDate,
		'total' => $tot['total'], 'plan' => $plan,
		'rates' => $rates, 'iban' => $iban, 'bic' => $bic,
		'image' => $image, 'images' => $images, 'logo' => is_readable($logo) ? $logo : null,
		'pay_terms' => $payTerms,
		'replaces' => $replaces,
		'watermark' => is_readable(__DIR__ . '/lib/logo-marca-agua.png') ? __DIR__ . '/lib/logo-marca-agua.png' : null
	);
	$pdfBytes = cpx_contract_pdf($d);
	foreach ($images as $im) @unlink($im['file']);   // antes solo se borraba la primera y el resto se quedaba en /tmp

	/* Correo al cliente: adjunto + enlace a su proyecto (se compone ya para poder mandarlo
	 * tal cual a Javier en modo prueba). */
	$T = cpx_contract_texts($lang);
	$url = 'https://standarte.es/proyecto?t=' . $p['access_token'];
	$h = function ($x) { return htmlspecialchars((string) $x, ENT_QUOTES, 'UTF-8'); };
	$html = "<!DOCTYPE html><html><head><meta charset='utf-8'></head>"
		. "<body style='font-family:Arial,sans-serif;font-size:15px;color:#222;line-height:1.6;max-width:600px;margin:0 auto;padding:20px;'>"
		. "<p style='margin:0 0 16px;'>" . sprintf($T['mail_body'], $h(!empty($p['title_' . $lang]) ? $p['title_' . $lang] : (!empty($p['title_es']) ? $p['title_es'] : $p['ref'])), $h($p['ref']), $h($code)) . "</p>"
		/* Reemisión: el cliente ya tiene otro contrato en su correo; hay que decirle cuál vale. */
		. ($replaces ? "<p style='margin:0 0 16px;'>" . cpx_contract_replaces_mail($replaces, $lang) . "</p>" : '')
		. "<p style='text-align:center;margin:20px 0 0;'><a href='" . $h($url) . "' style='display:inline-block;background:#1b1b1a;color:#fff;padding:12px 24px;border-radius:6px;text-decoration:none;font-family:monospace;'>" . $h($T['mail_button']) . "</a></p>"
		. "<p style='margin:28px 0 0;'>" . ($lang === 'en' ? 'Best regards,<br><strong>The Standarte team</strong>' : 'Un cordial saludo,<br><strong>Equipo de Standarte</strong>') . "</p>"
		. "</body></html>";
	/* En una reemisión el asunto lo dice, y el adjunto lleva SIEMPRE el código del sello:
	 * con el mismo asunto y el mismo nombre de fichero que el contrato anterior, el cliente
	 * podía firmar y devolver el que ya tenía descargado. */
	$subject = sprintf($replaces ? $T['mail_subject_new'] : $T['mail_subject'], $p['ref']);
	$att = array(array('name' => 'contrato-' . preg_replace('/[^A-Za-z0-9_-]+/', '_', $p['ref']) . '-' . $code . '.pdf', 'type' => 'application/pdf', 'data' => $pdfBytes));

	/* Modo prueba: mismo PDF, pero no se guarda nada (ni Documentación ni sello en el
	 * proyecto) y el correo va SOLO a Javier. El código del sello no queda registrado, así
	 * que verificar.php dirá «no encontrado» para él: es lo esperado en una prueba. */
	if (!empty($opts['dry_run'])) {
		$warnings[] = 'el código ' . $code . ' es de prueba y no se verifica en verificar.php';
		$att[0]['name'] = 'PRUEBA-' . $att[0]['name'];
		$sent = cpx_test_mail($subject, $p, $email, $html, $att[0], array_merge(array('forma de pago del contrato: ' . $summary), $warnings));
		return array('ok' => true, 'dry_run' => true, 'code' => $code, 'lang' => $lang, 'total' => $tot['total'], 'email' => CPX_ADMIN_MAIL, 'sent' => $sent, 'warnings' => $warnings,
			'summary' => $summary, 'clause' => cpx_contract_payment_clause($d, $T));
	}

	/* Guardar en la Documentación privada del proyecto. Un único criterio de éxito en cada
	 * paso: respuesta 2xx. (Un 0 —el servidor no contesta— pasaba antes por bueno.) */
	$es2xx = function ($code) { return (int) $code >= 200 && (int) $code < 300; };
	$tmpPdf = tempnam(sys_get_temp_dir(), 'std-contract-');
	file_put_contents($tmpPdf, $pdfBytes);
	$path = $projectId . '/docs/contrato-' . strtolower($code) . '.pdf';
	$up = cpx_storage_upload($path, $tmpPdf, 'application/pdf', 'client-docs');
	@unlink($tmpPdf);
	if (!$es2xx($up)) return array('ok' => false, 'errors' => array('no se pudo guardar el PDF en Storage (código ' . (int) $up . '): no se ha emitido ni enviado nada; vuelve a intentarlo'));
	$title = sprintf($T['doc_title'], $p['ref']);
	$ins = cpx_sb('POST', 'client_project_docs', array('project_id' => $projectId, 'kind' => 'contrato', 'title' => $title, 'path' => $path, 'size_bytes' => strlen($pdfBytes)));
	$newDocId = (is_array($ins['body']) && isset($ins['body'][0]['id'])) ? $ins['body'][0]['id'] : null;
	if (!$es2xx($ins['code']) || !$newDocId) {
		cpx_storage_delete_object($path, 'client-docs');
		return array('ok' => false, 'errors' => array('no se pudo registrar el documento (código ' . (int) $ins['code'] . '): no se ha emitido ni enviado nada; vuelve a intentarlo'));
	}

	/* Anotar el sello en el proyecto: es lo que verifica verificar.php. Si no se puede
	 * anotar, el contrato NO se da por emitido: se deshace el documento recién guardado y no
	 * se envía ni se retira nada (un PDF en la Documentación cuyo código no verifica, con el
	 * antiguo retirado y el cliente avisado de la sustitución, sería peor que no emitir). El
	 * estado «emitido» va en la MISMA escritura: si el anterior estaba «cursado» (firmado),
	 * el nuevo no puede quedarse heredando ese estado. */
	$pat = cpx_sb('PATCH', 'client_projects?id=eq.' . urlencode($projectId), array(
		'contract_code' => $code, 'contract_issued_at' => gmdate('c', $issued),
		'contract_state' => 'emitido', 'contract_done' => false,
		'contract_meta' => array('lang' => $lang, 'total_eur' => $tot['total'],
			/* La forma de pago que lleva ESTE contrato: es lo que después impide emitir una
			 * factura con otro reparto (cpx_contract_split_mismatch). */
			'split' => cpx_split_label($split), 'split_default' => !empty($split['default']), 'pay_terms' => $payTerms,
			'advance_eur' => $plan['amounts'][0], 'rest_eur' => $plan['single'] ? 0 : $plan['amounts'][1],
			'rates' => $rates, 'client' => $client, 'fair' => $fairName, 'path' => $path, 'replaces' => $replaces)
	));
	$anotado = $es2xx($pat['code']) && is_array($pat['body']) && isset($pat['body'][0]['contract_code']) && $pat['body'][0]['contract_code'] === $code;
	if (!$anotado) {
		cpx_sb('DELETE', 'client_project_docs?id=eq.' . urlencode($newDocId) . '&project_id=eq.' . urlencode($projectId));
		cpx_storage_delete_object($path, 'client-docs');
		return array('ok' => false, 'errors' => array('no se pudo anotar el sello del contrato en el proyecto (código ' . (int) $pat['code'] . '): no se ha emitido ni enviado nada' . ($prev ? '; el contrato anterior sigue vigente' : '') . '; vuelve a intentarlo'));
	}

	/* Reemisión: los contratos anteriores GENERADOS por el sistema salen de la Documentación,
	 * para que el cliente no tenga dos contratos distintos a la vista (su código deja de
	 * verificarse como vigente: verificar.php lo da por sustituido). Solo se quita la FILA: el
	 * PDF se queda en Storage (su ruta va en contract_meta.replaces), porque es la única
	 * copia de lo que se le envió al cliente y borrarla no tiene vuelta atrás. Los PDF subidos
	 * a mano —p. ej. el contrato firmado que devuelve el cliente— no se tocan (se avisa). */
	$retired = 0;
	foreach ($genDocs as $o) {
		$del = cpx_sb('DELETE', 'client_project_docs?id=eq.' . urlencode($o['id']) . '&project_id=eq.' . urlencode($projectId));
		if ($es2xx($del['code'])) $retired++;
		else $warnings[] = 'no se pudo retirar de la Documentación el contrato anterior (' . basename($o['path']) . '): el cliente sigue viéndolo; bórralo a mano';
	}

	/* Enviar al cliente y, en copia, a Javier: así el emisor conserva lo que ha mandado
	 * sin tener que entrar al proyecto. */
	$sent = false;
	try {
		require_once __DIR__ . '/email_campaing/mailer.php';
		$cfg = require __DIR__ . '/email_campaing/config.php';
		// Un envío por destinatario (el cliente puede tener varias direcciones anotadas).
		$sent = cpx_send_each($cfg, $emails, $subject, $html, $att);
		$yaVa = false;
		foreach ($emails as $e) { if (strcasecmp(CPX_ADMIN_MAIL, $e) === 0) $yaVa = true; }
		if (!$yaVa) {
			try { campaign_send_smtp($cfg, CPX_ADMIN_MAIL, '[Copia] ' . $subject, $html, $att); } catch (Exception $e) {}
		}
	} catch (Exception $e) { $sent = false; }
	if (!$sent) $warnings[] = 'el contrato se ha generado y guardado, pero el correo al cliente NO ha salido (revisa SMTP)';

	return array('ok' => true, 'code' => $code, 'lang' => $lang, 'email' => $email, 'sent' => $sent, 'total' => $tot['total'], 'warnings' => $warnings,
		'summary' => $summary, 'clause' => cpx_contract_payment_clause($d, $T),
		'replaced' => $replaces ? implode(', ', array_map(function ($x) { return $x['code']; }, $replaces)) : '', 'retired' => $retired);
}
