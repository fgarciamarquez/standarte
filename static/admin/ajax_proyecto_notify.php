<?php
/*
 * Aviso por email de la zona privada de proyecto (Standarte).
 * Al pulsar "Enviar":
 *   - role=client   -> avisa al interlocutor interno de que el cliente comentó.
 *   - role=internal -> avisa al cliente (con enlace) de que hay respuestas.
 *   - role=visit    -> lo dispara la propia página al abrirla el CLIENTE: registra la
 *                      visita y, como mucho una vez cada 6 h por proyecto (lo decide la
 *                      BD de forma atómica), avisa al interlocutor de que la ha visto.
 * Lee el proyecto vía la RPC get_client_project (SECURITY DEFINER): el token es
 * la autorización, así que basta la clave publishable (SUPABASE_KEY) y no se
 * necesita la service key. Reutiliza el mailer SMTP de campañas.
 */
/* La sesión de edición dura una jornada. Hay que declararlo en TODAS las páginas que
 * comparten la sesión: el recolector de PHP borra las sesiones más viejas que el
 * gc_maxlifetime del script que lo dispara, y con el valor por defecto (~24 min) una
 * de estas páginas podía barrer la sesión con la que se estaba editando un proyecto
 * —y entonces guardar, añadir un concepto o enlazar un vídeo dejaba de funcionar—. */
ini_set('session.gc_maxlifetime', '43200');
session_set_cookie_params(43200);
session_start();
header('Content-Type: application/json; charset=utf-8');

function pn_post($k) { return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : ''; }
function pn_admin_authed() { return isset($_SESSION['standarte_email_campaing_auth']) && $_SESSION['standarte_email_campaing_auth'] === true; }

$token = pn_post('token');
$role  = pn_post('role');
/* role=option (04/11/2026): el CLIENTE ha activado o desactivado una partida opcional
 * desde su página; se avisa al interlocutor con el concepto, el estado y el nuevo
 * subtotal. Lo dispara el propio visitante, como role=client. */
if ($token === '' || !preg_match('/^[a-f0-9]{20,64}$/', $token) || !in_array($role, array('client', 'internal', 'visit', 'approved', 'option'), true)) {
	echo json_encode(array('ok' => false, 'error' => 'bad_request'));
	exit;
}
/* Si quien abre la página es el propio equipo (sesión de admin), no es una visita
 * del cliente: ni se registra ni se avisa. */
if ($role === 'visit' && pn_admin_authed()) {
	echo json_encode(array('ok' => true, 'skipped' => 'admin'));
	exit;
}
/* El aviso "hemos respondido" solo lo puede disparar el equipo autenticado
 * (ahora que la propia página es editable en modo admin), no cualquiera con
 * el enlace. El aviso "el cliente comentó" (role=client) sigue abierto: lo
 * dispara el propio visitante desde su comentario. */
if ($role === 'internal' && !pn_admin_authed()) {
	echo json_encode(array('ok' => false, 'error' => 'unauthorized'));
	exit;
}

require_once __DIR__ . '/../supabase-config.php';
require_once __DIR__ . '/client_projects_lib.php';   // cpx_emails / cpx_send_each
require_once __DIR__ . '/email_campaing/mailer.php';

/* Visita del cliente: touch_client_visit registra la visita y devuelve true SOLO si
 * toca avisar (nunca en el piloto público, y máximo una vez cada 6 h por proyecto).
 * La decisión vive en la BD para que dos pestañas abiertas a la vez no dupliquen. */
if ($role === 'visit') {
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, SUPABASE_URL . '/rest/v1/rpc/touch_client_visit');
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_POST, true);
	curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array('p_token' => $token)));
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
	curl_setopt($ch, CURLOPT_TIMEOUT, 10);
	curl_setopt($ch, CURLOPT_HTTPHEADER, array(
		'apikey: ' . SUPABASE_KEY,
		'Authorization: Bearer ' . SUPABASE_KEY,
		'Content-Type: application/json'
	));
	$vr = curl_exec($ch);
	curl_close($ch);
	if (trim((string) $vr) !== 'true') {
		echo json_encode(array('ok' => true, 'notified' => false));
		exit;
	}
}

/* Proyecto por token vía RPC (la función valida el token; devuelve null si no existe). */
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, SUPABASE_URL . '/rest/v1/rpc/get_client_project');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array('p_token' => $token)));
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
	'apikey: ' . SUPABASE_KEY,
	'Authorization: Bearer ' . SUPABASE_KEY,
	'Content-Type: application/json'
));
$raw = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$p = ($code === 200 && $raw !== false) ? json_decode($raw, true) : null;
if (!is_array($p) || empty($p['ref'])) {
	echo json_encode(array('ok' => false, 'error' => 'not_found'));
	exit;
}
/* Proyecto de DEMOSTRACIÓN (04/11/2026): su enlace es público (lo publica la página
 * «Proyecto Auditado» en 11 idiomas), así que ningún aviso que pueda disparar un visitante
 * sin sesión —client, approved, option— sale de aquí: si no, cualquiera con ese enlace
 * podría mandar correos sin límite al interlocutor. La página ya no llama en la demo
 * (comentar, aprobar y la casilla de opción se quedan en pantalla); esto es por si alguien
 * llama directamente. El equipo autenticado (role=internal) sí puede avisar al cliente de
 * la demo. role=visit no llega aquí: touch_client_visit nunca avisa en la demo. */
if (!empty($p['is_demo']) && !pn_admin_authed()) {
	echo json_encode(array('ok' => false, 'error' => 'demo'));
	exit;
}

$clientName  = isset($p['client_name']) ? $p['client_name'] : '';
$titleEs     = isset($p['title']['es']) ? $p['title']['es'] : $p['ref'];
$titleEn     = !empty($p['title']['en']) ? $p['title']['en'] : $titleEs;
$interEmail  = isset($p['interlocutor']['email']) ? $p['interlocutor']['email'] : '';
$projectUrl  = 'https://standarte.es/proyecto?t=' . $token;

/* Primera imagen del proyecto, servida optimizada por la transformación de imagen de
 * Supabase Storage (redimensiona/comprime en el CDN a ~640px): el correo NO embebe la
 * imagen (solo la referencia), así que pesa muy poco. */
$firstImgUrl = '';
if (!empty($p['media']) && is_array($p['media'])) {
	foreach ($p['media'] as $m) {
		if (isset($m['type']) && $m['type'] === 'image' && !empty($m['src'])) { $firstImgUrl = $m['src']; break; }
	}
}
$firstImgOpt = '';
if ($firstImgUrl !== '') {
	$firstImgOpt = (strpos($firstImgUrl, '/storage/v1/object/public/') !== false)
		? str_replace('/storage/v1/object/public/', '/storage/v1/render/image/public/', $firstImgUrl) . (strpos($firstImgUrl, '?') === false ? '?' : '&') . 'width=640&quality=62&resize=contain'
		: $firstImgUrl;
}

/* Últimos comentarios para incrustar en el aviso. */
$commentsHtml = '';
if (!empty($p['comments']) && is_array($p['comments'])) {
	$recent = array_slice($p['comments'], -25);
	foreach ($recent as $c) {
		$who = ($c['author'] === 'client') ? htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8') : 'Standarte';
		$commentsHtml .= "<p style='margin:0 0 8px;'><strong>" . $who . ":</strong> " . htmlspecialchars($c['body'], ENT_QUOTES, 'UTF-8') . "</p>";
	}
}


/* Aprobación del presupuesto: la dispara la propia página del CLIENTE justo después
 * de aprobar. Todo el contenido (conceptos, oferta congelada, impuestos, total) se lee
 * de la BD vía get_client_project, nunca del POST: con el token no se puede inyectar
 * ni un céntimo. Solo avisa si el proyecto ESTÁ aprobado de verdad. */
if ($role === 'approved') {
	if (empty($p['approved'])) {
		echo json_encode(array('ok' => false, 'error' => 'not_approved'));
		exit;
	}
	$subtotal = 0.0; $rowsHtml = '';
	$cell = "padding:6px 8px;border-bottom:1px solid #e6e6e0;";
	if (!empty($p['budget']) && is_array($p['budget'])) {
		foreach ($p['budget'] as $b) {
			/* Opcionales no confirmadas: no están contratadas, así que ni se listan ni suman. */
			if (!empty($b['optional']) && empty($b['active'])) continue;
			$a = (float) str_replace(',', '.', (string) (isset($b['amount']) ? $b['amount'] : 0));
			$subtotal += $a;
			$c = isset($b['concept']['es']) ? $b['concept']['es'] : (isset($b['concept']['en']) ? $b['concept']['en'] : '');
			$rowsHtml .= "<tr><td style='" . $cell . "'>" . htmlspecialchars($c, ENT_QUOTES, 'UTF-8') . "</td>"
				. "<td style='" . $cell . "text-align:right;white-space:nowrap;'>" . number_format($a, 2, ',', '.') . "&nbsp;€</td></tr>";
		}
	}
	/* Oferta congelada al aprobar: entera hasta la fecha límite y −1.000 €/semana
	 * después (misma regla que la página y que cron_oferta.php). */
	$disc = 0.0;
	if (!empty($p['approved_with_offer']) && !empty($p['discount']['amount'])) {
		$dAmount = (float) str_replace(',', '.', (string) $p['discount']['amount']);
		$dDeadline = !empty($p['discount']['deadline']) ? strtotime($p['discount']['deadline'] . ' 23:59:59') : null;
		$ts = !empty($p['approved_at']) ? strtotime($p['approved_at']) : time();
		if ($dAmount > 0) {
			$disc = (!$dDeadline || $ts <= $dDeadline) ? $dAmount : max(0.0, $dAmount - 1000.0 * ceil(($ts - $dDeadline) / 604800.0));
		}
	}
	$ivaRate  = isset($p['iva_rate'])  ? (float) $p['iva_rate']  : 0.21;
	$irpfRate = isset($p['irpf_rate']) ? (float) $p['irpf_rate'] : 0.15;
	$baseImp = $subtotal - $disc;
	$iva  = $baseImp * $ivaRate;
	$irpf = $baseImp * $irpfRate;
	$totalAp = $baseImp + $iva - $irpf;
	$fmtE = function ($n) { return number_format($n, 2, ',', '.') . '&nbsp;€'; };
	$sumRow = function ($label, $val, $bold = false) use ($cell) {
		$w = $bold ? 'font-weight:bold;font-size:16px;' : '';
		return "<tr><td style='" . $cell . $w . "'>" . $label . "</td><td style='" . $cell . $w . "text-align:right;white-space:nowrap;'>" . $val . "</td></tr>";
	};
	$tabla = "<table style='width:100%;border-collapse:collapse;font-size:14px;'>"
		. "<tr><th style='" . $cell . "text-align:left;'>Concepto</th><th style='" . $cell . "text-align:right;'>Importe</th></tr>"
		. $rowsHtml;
	if ($disc > 0) {
		$tabla .= $sumRow('Subtotal', $fmtE($subtotal));
		$tabla .= $sumRow('Descuento por pronta decisión (congelado al aprobar)', '− ' . $fmtE($disc));
	}
	$tabla .= $sumRow('Base imponible', $fmtE($baseImp));
	if ($ivaRate > 0)  { $tabla .= $sumRow('IVA (' . rtrim(rtrim(number_format($ivaRate * 100, 2, ',', ''), '0'), ',') . '%)', '+ ' . $fmtE($iva)); }
	if ($irpfRate > 0) { $tabla .= $sumRow('IRPF (−' . rtrim(rtrim(number_format($irpfRate * 100, 2, ',', ''), '0'), ',') . '%)', '− ' . $fmtE($irpf)); }
	$tabla .= $sumRow('TOTAL APROBADO', $fmtE($totalAp), true);
	$tabla .= '</table>';
	$when = !empty($p['approved_at']) ? date('d/m/Y H:i', strtotime($p['approved_at'])) : date('d/m/Y H:i');
	$conOferta = !empty($p['approved_with_offer']) ? ' (con oferta por pronta decisión)' : '';

	$to = cpx_internal_recipient($interEmail);   // aviso interno: nunca a un cliente (12/11/2026)
	$subject = 'Presupuesto APROBADO — ' . $p['ref'] . ' · ' . $clientName . ' · ' . number_format($totalAp, 2, ',', '.') . ' €';
	$intro = '<strong>' . htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8') . '</strong> ha APROBADO el presupuesto del proyecto <strong>'
		. htmlspecialchars($p['ref'], ENT_QUOTES, 'UTF-8') . '</strong>' . $conOferta . ' el ' . $when . '.';
	/* La tabla viaja en el mismo hueco (caja gris) que el hilo de comentarios. */
	$commentsHtml = $tabla;
	$firstImgOpt = '';
} elseif ($role === 'option') {
	/* APAGADO (04/11/2026, decisión del usuario): los avisos por cambios molestaban. La
	 * página ya no llama; esto responde a quien llame directamente. Interruptor único en
	 * client_projects_lib.php (CPX_CHANGE_NOTICES), junto a «mejor precio» y «fechas». */
	if (!CPX_CHANGE_NOTICES) { echo json_encode(array('ok' => false, 'error' => 'disabled')); exit; }
	$to = cpx_internal_recipient($interEmail);   // aviso interno: nunca a un cliente (12/11/2026)
	$optId = pn_post('item_id');
	$opt = null;
	if (!empty($p['budget']) && is_array($p['budget'])) {
		foreach ($p['budget'] as $b) { if (isset($b['id']) && (string) $b['id'] === $optId && !empty($b['optional'])) { $opt = $b; break; } }
	}
	if (!$opt) { echo json_encode(array('ok' => false, 'error' => 'bad_request')); exit; }
	/* El estado que se avisa es el que está GUARDADO (la RPC ya ha escrito), no el que
	 * diga el POST: así el correo no puede contradecir a la página. El subtotal se
	 * calcula con la misma regla que todo lo demás: cuenta <=> (!opcional) || activa. */
	$optOn = !empty($opt['active']);
	$sub = 0.0;
	foreach ($p['budget'] as $b) { if (empty($b['optional']) || !empty($b['active'])) $sub += (float) str_replace(',', '.', (string) (isset($b['amount']) ? $b['amount'] : 0)); }
	$optName = isset($opt['concept']['es']) && $opt['concept']['es'] !== '' ? $opt['concept']['es'] : (isset($opt['concept']['en']) ? $opt['concept']['en'] : '');
	$optAmt = number_format((float) str_replace(',', '.', (string) (isset($opt['amount']) ? $opt['amount'] : 0)), 2, ',', '.');
	$subject = ($optOn ? 'Opción activada' : 'Opción desactivada') . ' por ' . $clientName . ' — ' . $p['ref'] . ' · ' . $optName;
	$intro = '<strong>' . htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8') . '</strong> ha '
		. ($optOn ? '<strong>activado</strong>' : '<strong>desactivado</strong>') . ' la opción <strong>'
		. htmlspecialchars($optName, ENT_QUOTES, 'UTF-8') . '</strong> (' . $optAmt . '&nbsp;€) en el proyecto <strong>'
		. htmlspecialchars($p['ref'], ENT_QUOTES, 'UTF-8') . '</strong>. Subtotal actual del presupuesto, antes de descuento e impuestos: <strong>'
		. number_format($sub, 2, ',', '.') . '&nbsp;€</strong>.';
	$commentsHtml = '';
	$firstImgOpt = '';
} elseif ($role === 'client') {
	$to = cpx_internal_recipient($interEmail);   // aviso interno: nunca a un cliente (12/11/2026)
	$subject = 'Nuevos comentarios de ' . $clientName . ' — ' . $p['ref'];
	$intro = '<strong>' . htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8') . '</strong> ha enviado comentarios sobre el proyecto <strong>' . htmlspecialchars($p['ref'], ENT_QUOTES, 'UTF-8') . '</strong>.';
} elseif ($role === 'visit') {
	/* Aviso interno de "visto": sin hilo de comentarios ni imagen, solo el hecho. Va
	 * SIEMPRE al equipo (CPX_TEAM_MAIL), nunca al interlocutor guardado ni a un cliente:
	 * decisión del usuario del 12/11/2026, tras saber que un cliente lo recibía. */
	$to = CPX_TEAM_MAIL;
	$subject = ($clientName !== '' ? $clientName . ' ha abierto el proyecto' : 'El cliente ha abierto el proyecto') . ' — ' . $p['ref'];
	$intro = '<strong>' . htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8') . '</strong> acaba de abrir la presentación del proyecto <strong>' . htmlspecialchars($p['ref'], ENT_QUOTES, 'UTF-8') . '</strong>.';
	$commentsHtml = '';
	$firstImgOpt = '';
} else {
	$to = isset($p['client_email']) ? $p['client_email'] : '';
	/* Estos dos van al CLIENTE, que puede no hablar español: se escriben en los dos
	 * idiomas en el mismo mensaje —español primero, inglés debajo en gris—, igual que
	 * el aviso de fechas. Los avisos internos de arriba se quedan en español. */
	$bilingue = true;
	/* Primera presentación (sin conversación todavía) vs. actualización con respuestas:
	 * el texto de "hemos respondido a los comentarios" no encaja cuando aún no hay hilo. */
	if ($commentsHtml === '') {
		$subject = 'Su proyecto está listo para consultar / Your project is ready to view — ' . $p['ref'];
		$intro   = 'Hemos preparado la presentación de su proyecto y ya puede consultarla.';
		$introEn = 'We have prepared the presentation of your project and it is now ready for you to review.';
	} else {
		$subject = 'Standarte ha actualizado el proyecto / Standarte has updated the project — ' . $p['ref'];
		$intro   = 'Standarte ha respondido a sus últimos comentarios y el proyecto se ha actualizado.';
		$introEn = 'Standarte has replied to your latest comments and the project has been updated.';
	}
	/* Nota destacada: el cliente suele dudar antes de aprobar porque cree que aprobar
	 * congela el diseño. No es así —la aprobación reserva fechas de producción y
	 * montaje—, y decirlo aquí quita el freno principal a la decisión. */
	$noteEs = '<strong>Aprobar el proyecto no cierra el diseño.</strong> La aprobación sirve para reservar sus fechas '
		. 'en nuestro calendario de producción y montaje. A partir de ahí seguimos admitiendo cambios y ajustes en el diseño: '
		. 'coménteselos a su interlocutor y los incorporamos.';
	$noteEn = '<strong>Approving the project does not close the design.</strong> Approval is what books your dates '
		. 'in our production and installation calendar. From then on we still welcome changes and adjustments to the design: '
		. 'just tell your contact and we will incorporate them.';
}
/* El email del cliente admite varias direcciones separadas por comas: se manda una
 * copia a cada una (cpx_send_each). Los avisos internos siguen yendo a una sola. */
$dest = cpx_emails($to);
if (!$dest) {
	echo json_encode(array('ok' => false, 'error' => 'no_recipient'));
	exit;
}

/* Piezas que cambian según a quién va: al cliente, en los dos idiomas; al equipo,
 * en español a secas. */
$bilingue = !empty($bilingue);
$h = function ($x) { return htmlspecialchars((string) $x, ENT_QUOTES, 'UTF-8'); };
/* Ficha del cliente en el aviso de visita: quien ha entrado y como responderle sin
 * tener que abrir el panel. client_email admite varias direcciones separadas por comas. */
$fichaHtml = '';
if ($role === 'visit') {
	$dirsFicha = cpx_emails(isset($p['client_email']) ? $p['client_email'] : '');
	$mailsFicha = array();
	foreach ($dirsFicha as $d) { $mailsFicha[] = "<a href='mailto:" . $h($d) . "' style='color:#1b1b1a;'>" . $h($d) . "</a>"; }
	$fichaHtml = "<div style='margin:16px auto;padding:12px 16px;background:#f6f6f2;border-radius:8px;text-align:left;max-width:560px;font-size:14px;line-height:1.6;'>"
		. "<p style='margin:0;'><span style='color:#888;'>Cliente:</span> <strong>" . ($clientName !== '' ? $h($clientName) : '—') . "</strong></p>"
		. "<p style='margin:4px 0 0;'><span style='color:#888;'>Contacto:</span> " . ($mailsFicha ? implode(' &middot; ', $mailsFicha) : '—') . "</p>"
		. "</div>";
}
$tituloHtml = "<p style='text-align:center;margin:0 0 16px;font-weight:bold;font-size:17px;'>" . $h($titleEs) . "</p>";
if ($bilingue && $titleEn !== $titleEs) {
	$tituloHtml = "<p style='text-align:center;margin:0 0 2px;font-weight:bold;font-size:17px;'>" . $h($titleEs) . "</p>"
		. "<p style='text-align:center;margin:0 0 16px;font-weight:bold;font-size:15px;color:#555;'>" . $h($titleEn) . "</p>";
}
$introHtml = "<p style='text-align:center;margin:0 0 6px;'>" . $intro . "</p>"
	. ($bilingue ? "<p style='text-align:center;margin:0 0 6px;color:#555;'>" . $introEn . "</p>" : "");
/* Nota destacada (solo en los avisos al cliente): recuadro, no un párrafo más, para
 * que se lea aunque el correo se ojee por encima. */
$notaHtml = $bilingue
	? "<div style='margin:18px auto 0;padding:14px 16px;background:#fff8e1;border:1px solid #ffc800;border-radius:8px;text-align:left;max-width:560px;font-size:14px;line-height:1.55;'>"
		. "<p style='margin:0 0 8px;'>" . $noteEs . "</p>"
		. "<p style='margin:0;color:#555;'>" . $noteEn . "</p>"
		. "</div>"
	: "";
$btnLabel = $bilingue ? 'Abrir el proyecto / Open the project' : 'Abrir el proyecto';

/* Otros proyectos del MISMO cliente —mismo nombre y TODAS las direcciones de este
 * proyecto presentes en el otro, para que nadie reciba un token que no le iba a llegar—,
 * que la RPC devuelve en related_projects ya filtrados: ni el propio, ni demos, ni los
 * que aún no se le han comunicado. Solo en los avisos AL CLIENTE: si tiene varias propuestas, que las vea
 * todas desde el mismo correo y pueda quedarse con la que mejor le encaje (decisión del
 * usuario, 02/11/2026). Cada una con miniatura —la primera imagen del proyecto, por el
 * mismo CDN de Storage que la imagen principal— para que las distinga de un vistazo. */
function pn_img_opt($url) {
	$url = (string) $url;
	if ($url === '') return '';
	if (strpos($url, '/storage/v1/object/public/') !== false) {
		return str_replace('/storage/v1/object/public/', '/storage/v1/render/image/public/', $url)
			. (strpos($url, '?') === false ? '?' : '&') . 'width=320&quality=62&resize=contain';
	}
	/* Drive, en sus dos formas: /file/d/ID (vídeos /preview) y ?id=ID (las imágenes se
	 * guardan como thumbnail?id=ID&sz=w2000, cpx_drive_src). En ambos casos se pide el
	 * thumbnail a 320 px: sin esto el correo metía una imagen de 2000 px en 112 px. */
	if (strpos($url, 'drive.google.com') !== false
		&& (preg_match('~/file/d/([a-zA-Z0-9_-]+)~', $url, $mm) || preg_match('~[?&]id=([a-zA-Z0-9_-]+)~', $url, $mm))) {
		return 'https://drive.google.com/thumbnail?id=' . $mm[1] . '&sz=w320';
	}
	return $url;
}
function pn_related_html($related, $h, $bilingue) {
	if (!is_array($related) || !$related) return '';
	$hoy  = date('Y-m-d');
	$rows = '';
	foreach ($related as $r) {
		if (!is_array($r) || empty($r['token']) || !preg_match('/^[a-f0-9]{20,64}$/', $r['token'])) continue;
		$url   = 'https://standarte.es/proyecto?t=' . $r['token'];
		$ref   = isset($r['ref']) ? (string) $r['ref'] : '';
		$tEs   = isset($r['title']['es']) && $r['title']['es'] !== '' ? $r['title']['es'] : $ref;
		$tEn   = isset($r['title']['en']) && $r['title']['en'] !== '' ? $r['title']['en'] : $tEs;
		$thumb = pn_img_opt(isset($r['thumb']) ? $r['thumb'] : '');
		/* Estado del hermano, para que el cliente no abra «otra propuesta» y se encuentre
		 * con que está paralizada o caducada sin aviso (LONTEX caducó el 31/10/2026). */
		$etq = array();
		if (!empty($r['paused'])) $etq[] = $bilingue ? 'paralizado / on hold' : 'paralizado';
		if (!empty($r['proposal_valid_until']) && (string) $r['proposal_valid_until'] < $hoy) $etq[] = $bilingue ? 'propuesta caducada / proposal expired' : 'propuesta caducada';
		/* Sin título el nombre ya es la ref: no se repite debajo. */
		$refLine = ($ref !== '' && $ref !== $tEs) ? $h($ref) : '';
		$meta = trim($refLine . ($etq ? ($refLine !== '' ? ' &middot; ' : '') . $h(implode(' · ', $etq)) : ''));
		/* El precio, junto a la miniatura: diseño y precio son lo que el cliente compara.
		 * Viene calculado de la BD (cpx_project_total) con la MISMA fórmula que el TOTAL
		 * de la página, así que no se recalcula aquí ni puede divergir. Formato español
		 * porque el importe es el mismo en los dos idiomas del correo. */
		$precio = (isset($r['total']) && $r['total'] !== null && $r['total'] !== '')
			? number_format((float) $r['total'], 2, ',', '.') . '&nbsp;€' : '';
		/* Sin alto fijo ni object-fit: Outlook los ignora y deformaba la miniatura. */
		$rows .= "<tr>"
			. "<td style='width:112px;padding:8px 10px 8px 0;vertical-align:top;'>"
			. ($thumb !== ''
				? "<a href='" . $h($url) . "'><img src='" . $h($thumb) . "' width='112' alt='' style='display:block;width:112px;height:auto;border-radius:6px;border:1px solid #e6e6e0;background:#1b1b1a;' /></a>"
				: "<a href='" . $h($url) . "' style='display:block;width:112px;height:84px;border-radius:6px;background:#1b1b1a;color:#ffc800;text-align:center;line-height:84px;font-size:28px;text-decoration:none;'>&#9672;</a>")
			. "</td>"
			. "<td style='padding:8px 0;vertical-align:top;text-align:left;'>"
			. "<p style='margin:0;font-weight:bold;'>" . $h($tEs) . "</p>"
			. ($bilingue && $tEn !== $tEs ? "<p style='margin:0;color:#555;font-size:14px;'>" . $h($tEn) . "</p>" : "")
			. ($meta !== '' ? "<p style='margin:2px 0 4px;font-family:monospace;font-size:12px;color:#888;'>" . $meta . "</p>" : "")
			. ($precio !== '' ? "<p style='margin:2px 0 6px;font-size:18px;font-weight:bold;color:#1b1b1a;'>" . $precio . "</p>" : "<p style='margin:0 0 6px;'></p>")
			. "<a href='" . $h($url) . "' style='color:#1b1b1a;font-weight:bold;text-decoration:underline;'>" . ($bilingue ? 'Abrir el proyecto / Open the project' : 'Abrir el proyecto') . " &rarr;</a>"
			. "</td></tr>";
	}
	if ($rows === '') return '';
	return "<div style='margin:24px auto 0;padding:14px 16px;background:#f6f6f2;border-radius:8px;text-align:left;max-width:560px;font-size:14px;line-height:1.5;'>"
		. "<p style='margin:0 0 4px;font-weight:bold;'>También tiene a su disposición estos proyectos:</p>"
		. ($bilingue ? "<p style='margin:0 0 10px;color:#555;'>You also have these projects available:</p>" : "")
		. "<p style='margin:0 0 10px;color:#555;'>Si alguno encaja mejor con lo que busca, coménteselo a su interlocutor."
		. ($bilingue ? " <span style='color:#777;'>If one of them is a better fit for what you are looking for, let your contact know.</span>" : "") . "</p>"
		. "<table role='presentation' cellspacing='0' cellpadding='0' style='border-collapse:collapse;width:100%;'>" . $rows . "</table>"
		. "</div>";
}
$relatedHtml = $bilingue ? pn_related_html(isset($p['related_projects']) ? $p['related_projects'] : array(), $h, true) : '';
$pieHtml = $bilingue
	? "Sistema de seguimiento de proyectos 100&nbsp;% Asegurado.<br>Fully guaranteed project tracking system.<br>"
	: "Sistema de seguimiento de proyectos 100&nbsp;% Asegurado.<br>";

$html = "<!DOCTYPE html><html><head><meta charset='utf-8'></head>"
	. "<body style='font-family:Arial,sans-serif;font-size:15px;color:#222;line-height:1.6;max-width:600px;margin:0 auto;padding:20px;text-align:center;'>"
	. $introHtml
	. $tituloHtml
	. $fichaHtml
	. ($commentsHtml !== '' ? "<div style='margin:16px auto;padding:14px;background:#f6f6f2;border-radius:8px;text-align:left;max-width:560px;'>" . $commentsHtml . "</div>" : "")
	. "<p style='text-align:center;margin:20px 0 0;'><a href='" . $h($projectUrl) . "' style='display:inline-block;background:#1b1b1a;color:#fff;padding:12px 24px;border-radius:6px;text-decoration:none;font-family:monospace;'>" . $btnLabel . "</a></p>"
	. $notaHtml
	. ($firstImgOpt !== '' ? "<p style='text-align:center;margin:24px 0 0;'><a href='" . $h($projectUrl) . "'><img src='" . $h($firstImgOpt) . "' width='600' alt='Vista del proyecto' style='display:block;width:100%;max-width:600px;height:auto;margin:0 auto;border-radius:8px;border:1px solid #e6e6e0;' /></a></p>" : "")
	. $relatedHtml
	. "<p style='text-align:center;font-size:12px;color:#888;margin-top:20px;'>" . $pieHtml . "<a href='https://standarte.es' style='color:#888;text-decoration:none;'>https://standarte.es</a></p>"
	. "</body></html>";

$sent = false;
try {
	$cfg = require __DIR__ . '/email_campaing/config.php';
	$sent = cpx_send_each($cfg, $dest, $subject, $html);
} catch (Exception $e) {
	$sent = false;
}
if (!$sent) {
	@mail(implode(', ', $dest), $subject, chunk_split(base64_encode($html)), "MIME-Version: 1.0\r\nContent-type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\nFrom: Standarte <info@standarte.es>\r\n");
}

/* Primer aviso al cliente de que el proyecto está disponible: a partir de aquí salen
 * los recordatorios semanales (cron_recordatorio.php). Solo se anota la primera vez. */
if ($role === 'internal') {
	$pid = cpx_project_id_by_token($token);
	if ($pid) cpx_sb('PATCH', 'client_projects?id=eq.' . urlencode($pid) . '&client_notified_at=is.null', array('client_notified_at' => gmdate('c')));
}

echo json_encode(array('ok' => true));
