<?php
/*
 * API JSON de edición en línea para /proyecto?t=... (zona privada de proyectos).
 * En lugar de un panel aparte, la propia página del cliente se vuelve editable
 * cuando el interlocutor interno inicia sesión ahí (misma contraseña/sesión que
 * el admin de email). Las escrituras usan siempre la service key de Supabase en
 * servidor: el navegador nunca la ve, solo la cookie de sesión de PHP.
 */
/* La sesión de edición debe sobrevivir una jornada: con el gc por defecto (~24 min)
 * caducaba en mitad de la edición y el modo edición desaparecía al recargar
 * ("el botón de guardar no aparece"). 12 h de vida para cookie y datos. */
ini_set('session.gc_maxlifetime', '43200');
session_set_cookie_params(43200);
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../supabase-config.php';
require_once __DIR__ . '/client_projects_lib.php';
$config = require __DIR__ . '/email_campaing/config.php';

function pa_authed() { return isset($_SESSION['standarte_email_campaing_auth']) && $_SESSION['standarte_email_campaing_auth'] === true; }
function pa_post($k, $d = '') { return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : $d; }
function pa_out($arr) { echo json_encode($arr); exit; }

$action = pa_post('action');

/* ---------- Login / logout / whoami (sin requerir sesión previa) ---------- */
if ($action === 'login') {
	if (isset($config['login_password_hash']) && password_verify(pa_post('password'), $config['login_password_hash'])) {
		$_SESSION['standarte_email_campaing_auth'] = true;
		pa_out(array('ok' => true, 'authed' => true));
	}
	pa_out(array('ok' => false, 'error' => 'bad_password'));
}
if ($action === 'logout') {
	unset($_SESSION['standarte_email_campaing_auth']);
	pa_out(array('ok' => true, 'authed' => false));
}
if ($action === 'whoami') {
	pa_out(array('ok' => true, 'authed' => pa_authed()));
}

/* ---------- Todo lo demás requiere sesión + un token de proyecto válido ---------- */
if (!pa_authed()) {
	// Diagnóstico: distingue "no llegó la cookie" de "sesión caducada/vacía".
	pa_out(array('ok' => false, 'error' => 'unauthorized',
		'sess_cookie' => isset($_COOKIE[session_name()]),
		'sess_empty' => empty($_SESSION)));
}

$token = pa_post('token');
if ($token === '' || !preg_match('/^[a-f0-9]{20,64}$/', $token)) { pa_out(array('ok' => false, 'error' => 'bad_token')); }
$projectId = cpx_project_id_by_token($token);
if (!$projectId) { pa_out(array('ok' => false, 'error' => 'not_found')); }

/* ---------- Acceso al panel de expositor de la feria (solo el equipo) ----------
 * El cliente lo escribe desde su pagina, pero get_client_project ya no devuelve los
 * valores: solo dice si hay dato en cada campo. Las credenciales se leen aqui, con la
 * service key y la sesion de edicion, para que no viajen al navegador de nadie mas. */
if ($action === 'fair_panel') {
	if (!pa_authed()) pa_out(array('ok' => false, 'error' => 'unauthorized'));
	$pid = cpx_project_id_by_token(pa_post('token'));
	if (!$pid) pa_out(array('ok' => false, 'error' => 'not_found'));
	$rows = cpx_rows('client_projects?id=eq.' . urlencode($pid) . '&select=fair_panel_url,fair_panel_user,fair_panel_password&limit=1');
	$r = isset($rows[0]) && is_array($rows[0]) ? $rows[0] : array();
	pa_out(array('ok' => true, 'panel' => array(
		'url'      => isset($r['fair_panel_url']) ? $r['fair_panel_url'] : '',
		'user'     => isset($r['fair_panel_user']) ? $r['fair_panel_user'] : '',
		'password' => isset($r['fair_panel_password']) ? $r['fair_panel_password'] : ''
	)));
}

/* ---------- Vista previa del contrato: qué dirá la cláusula de pago y a quién se enviará ----------
 * No genera, no guarda y no envía nada. Es lo que la página y el panel enseñan en la
 * confirmación ANTES de emitir, para que un contrato con la forma de pago equivocada no
 * llegue a salir (13/11/2026: el de 31C salió con 80/20 teniendo un pago único del 100 %).
 * Es una acción aparte, y no un parámetro de issue_contract, A PROPÓSITO: si durante un
 * despliegue la página nueva hablara con un PHP antiguo, un parámetro desconocido se
 * ignoraría y el contrato se emitiría de verdad; una acción desconocida solo da error. */
if ($action === 'contract_preview') {
	if (!pa_authed()) pa_out(array('ok' => false, 'error' => 'unauthorized'));
	$pid = cpx_project_id_by_token(pa_post('token'));
	if (!$pid) pa_out(array('ok' => false, 'error' => 'not_found'));
	require_once __DIR__ . '/contract_lib.php';
	$res = cpx_contract_issue($pid, array('preview' => true));
	if (empty($res['ok'])) pa_out(array('ok' => false, 'error' => 'issue_failed', 'detail' => implode('; ', $res['errors'])));
	pa_out(array('ok' => true, 'preview' => true, 'lang' => $res['lang'], 'total' => $res['total'], 'email' => $res['email'],
		'clause' => $res['clause'], 'summary' => $res['summary'], 'split' => $res['split'], 'split_default' => $res['split_default'],
		'replaces' => $res['replaces'], 'replaces_all' => isset($res['replaces_all']) ? $res['replaces_all'] : array(),
		'annex' => isset($res['annex']) ? $res['annex'] : '', 'warnings' => $res['warnings']));
}

/* ---------- Emitir el contrato desde la propia pagina del proyecto ----------
 * Mismo motor que el panel (contract_lib.php): genera el PDF con los datos del
 * proyecto, lo guarda en su Documentacion, se lo envia al cliente y anota el sello.
 * El boton solo aparece en modo edicion y cuando el cliente ya dejo sus datos de
 * facturacion; aqui se vuelve a exigir la sesion, que es lo que de verdad protege. */
if ($action === 'issue_contract') {
	if (!pa_authed()) pa_out(array('ok' => false, 'error' => 'unauthorized'));
	$pid = cpx_project_id_by_token(pa_post('token'));
	if (!$pid) pa_out(array('ok' => false, 'error' => 'not_found'));
	require_once __DIR__ . '/contract_lib.php';
	$dry = pa_post('dry_run') === '1';
	$res = cpx_contract_issue($pid, $dry ? array('dry_run' => true) : array());
	if (empty($res['ok'])) {
		pa_out(array('ok' => false, 'error' => 'issue_failed', 'detail' => implode('; ', $res['errors'])));
	}
	if (!$dry) {
		cpx_sb('PATCH', 'client_projects?id=eq.' . urlencode($pid), array('contract_state' => 'emitido', 'contract_done' => false));
	}
	pa_out(array(
		'ok' => true, 'dry_run' => $dry,
		'code' => isset($res['code']) ? $res['code'] : '',
		'lang' => isset($res['lang']) ? $res['lang'] : '',
		'total' => isset($res['total']) ? $res['total'] : 0,
		'sent' => !empty($res['sent']),
		'email' => isset($res['email']) ? $res['email'] : '',
		'summary' => isset($res['summary']) ? $res['summary'] : '',
		'replaced' => isset($res['replaced']) ? $res['replaced'] : '',
		'retired' => isset($res['retired']) ? (int) $res['retired'] : 0,
		'warnings' => isset($res['warnings']) ? $res['warnings'] : array()
	));
}

/* ---------- Emitir una factura desde la pagina del proyecto ----------
 * Mismo motor que el panel (invoice_lib.php). El numero lo escribe el gestor para que
 * encaje en su serie global; la UNIQUE de client_project_invoices impide repetirlo. */
if ($action === 'issue_invoice') {
	if (!pa_authed()) pa_out(array('ok' => false, 'error' => 'unauthorized'));
	$pid = cpx_project_id_by_token(pa_post('token'));
	if (!$pid) pa_out(array('ok' => false, 'error' => 'not_found'));
	require_once __DIR__ . '/invoice_lib.php';
	$which = ((int) pa_post('which') === 2) ? 2 : 1;
	$res = cpx_invoice_issue($pid, $which, pa_post('number'));
	if (empty($res['ok'])) {
		pa_out(array('ok' => false, 'error' => 'issue_failed', 'detail' => implode('; ', $res['errors'])));
	}
	$field = ($which === 2) ? 'invoice2_state' : 'invoice_state';
	$done  = ($which === 2) ? 'invoice2_done' : 'invoice_done';
	cpx_sb('PATCH', 'client_projects?id=eq.' . urlencode($pid), array($field => 'emitido', $done => false));
	pa_out(array(
		'ok' => true, 'which' => $which,
		'number' => isset($res['number']) ? $res['number'] : '',
		'lang' => isset($res['lang']) ? $res['lang'] : '',
		'total' => isset($res['total']) ? $res['total'] : 0,
		'sent' => !empty($res['sent']),
		'email' => isset($res['email']) ? $res['email'] : '',
		'warnings' => isset($res['warnings']) ? $res['warnings'] : array()
	));
}

/* ---------- Factura EXTRA (05/11/2026): un cargo no previsto en el reparto ----------
 * Número, concepto e importe (base imponible) los escribe el gestor; lo demás sale del
 * proyecto (invoice_lib.php, cpx_invoice_issue_extra). dry_run=1 manda el PDF solo a
 * Javier sin guardar nada. No toca invoice_state/invoice2_state: la extra lleva su
 * propio estado en client_project_invoices. */
if ($action === 'issue_invoice_extra') {
	if (!pa_authed()) pa_out(array('ok' => false, 'error' => 'unauthorized'));
	$pid = cpx_project_id_by_token(pa_post('token'));
	if (!$pid) pa_out(array('ok' => false, 'error' => 'not_found'));
	require_once __DIR__ . '/invoice_lib.php';
	$dry = pa_post('dry_run') === '1';
	$res = cpx_invoice_issue_extra($pid, pa_post('number'), pa_post('concept'), pa_post('amount'), $dry ? array('dry_run' => true) : array());
	if (empty($res['ok'])) {
		pa_out(array('ok' => false, 'error' => 'issue_failed', 'detail' => implode('; ', $res['errors'])));
	}
	pa_out(array(
		'ok' => true, 'dry_run' => $dry, 'which' => 3,
		'number' => isset($res['number']) ? $res['number'] : '',
		'lang' => isset($res['lang']) ? $res['lang'] : '',
		'total' => isset($res['total']) ? $res['total'] : 0,
		'sent' => !empty($res['sent']),
		'email' => isset($res['email']) ? $res['email'] : '',
		'warnings' => isset($res['warnings']) ? $res['warnings'] : array()
	));
}
/* Qué impuestos llevará la próxima factura EXTRA (los de la última factura emitida del
 * proyecto), para que la página lo diga antes de emitir. */
if ($action === 'extra_tax_basis') {
	if (!pa_authed()) pa_out(array('ok' => false, 'error' => 'unauthorized'));
	$pid = cpx_project_id_by_token(pa_post('token'));
	if (!$pid) pa_out(array('ok' => false, 'error' => 'not_found'));
	require_once __DIR__ . '/invoice_lib.php';
	$pr = cpx_rows('client_projects?id=eq.' . urlencode($pid) . '&select=iva_rate,irpf_rate&limit=1');
	pa_out(array('ok' => true) + cpx_invoice_tax_basis($pid, isset($pr[0]) ? $pr[0] : array()));
}
/* Marcar una factura EXTRA como cobrada (cursado) o devolverla a emitido. */
if ($action === 'extra_invoice_state') {
	if (!pa_authed()) pa_out(array('ok' => false, 'error' => 'unauthorized'));
	$pid = cpx_project_id_by_token(pa_post('token'));
	if (!$pid) pa_out(array('ok' => false, 'error' => 'not_found'));
	require_once __DIR__ . '/invoice_lib.php';
	pa_out(cpx_invoice_extra_state($pid, pa_post('invoice_id'), pa_post('state')));
}

/* Numero sugerido para la siguiente factura de la serie. */
if ($action === 'next_invoice_number') {
	if (!pa_authed()) pa_out(array('ok' => false, 'error' => 'unauthorized'));
	require_once __DIR__ . '/invoice_lib.php';
	pa_out(array('ok' => true, 'number' => cpx_next_invoice_number()));
}

if ($action === 'save') {
	$fields = array();
	$plain = array('ref', 'client_name', 'client_email', 'title_es', 'title_en', 'memoria_es', 'memoria_en',
		'interlocutor_name', 'interlocutor_email', 'income_account', 'bic_code');
	foreach ($plain as $k) { if (isset($_POST[$k])) $fields[$k] = pa_post($k); }
	/* El interlocutor solo admite direcciones del equipo: es el destino de los avisos
	 * internos y el contacto que ve el cliente (12/11/2026, ver CPX_TEAM_MAIL). */
	if (isset($fields['interlocutor_email']) && !cpx_is_team_email($fields['interlocutor_email'])) unset($fields['interlocutor_email']);
	foreach (array('includes_es', 'includes_en', 'excludes_es', 'excludes_en') as $k) {
		if (isset($_POST[$k])) $fields[$k] = cpx_lines_to_array($_POST[$k]);
	}
	// Sinopsis (HTML enriquecido con estilos y listas): se limpia con lista blanca.
	foreach (array('synopsis_es', 'synopsis_en') as $k) { if (isset($_POST[$k])) $fields[$k] = cpx_clean_html($_POST[$k]); }
	if (isset($_POST['paid'])) $fields['paid'] = in_array(pa_post('paid'), array('1', 'true'), true);
	/* «Pagado» es el estado del PROYECTO, y el panel lleva aparte el de cada factura.
	 * Al marcarlo, las facturas ya EMITIDAS pasan a «Cursado»: si no, el panel seguía
	 * diciendo «Emitido» y el cliente veía «pendiente de la recepción de transferencia»
	 * en un proyecto cobrado. Lo que aún no se ha facturado sigue pendiente, y
	 * desmarcar «Pagado» no deshace un cobro ya anotado. */
	if (!empty($fields['paid'])) {
		$stRows = cpx_rows('client_projects?id=eq.' . urlencode($projectId) . '&select=invoice_state,invoice2_state&limit=1');
		if (!empty($stRows[0])) {
			if (isset($stRows[0]['invoice_state']) && $stRows[0]['invoice_state'] === 'emitido') { $fields['invoice_state'] = 'cursado'; $fields['invoice_done'] = true; }
			if (isset($stRows[0]['invoice2_state']) && $stRows[0]['invoice2_state'] === 'emitido') { $fields['invoice2_state'] = 'cursado'; $fields['invoice2_done'] = true; }
		}
	}
	// Paralización del proyecto con motivo en texto libre
	if (isset($_POST['paused'])) $fields['paused'] = in_array(pa_post('paused'), array('1', 'true'), true);
	if (isset($_POST['paused_reason'])) $fields['paused_reason'] = pa_post('paused_reason');
	// Descuento por pronta decisión
	foreach (array('discount_label_es', 'discount_label_en') as $k) { if (isset($_POST[$k])) $fields[$k] = pa_post($k); }
	if (isset($_POST['discount_amount'])) $fields['discount_amount'] = (float) str_replace(',', '.', pa_post('discount_amount', '0'));
	if (isset($_POST['discount_deadline'])) { $d = pa_post('discount_deadline'); $fields['discount_deadline'] = ($d === '' ? null : $d); }
	// Evento (feria o congreso) relacionado: solo se acepta un slug del catálogo, o
	// vacío para desvincularlo. Así la ficha del proyecto nunca apunta a una feria
	// inexistente (ver cpx_fair_exists).
	if (isset($_POST['fair_slug'])) {
		$fs = pa_post('fair_slug');
		if ($fs === '') $fields['fair_slug'] = null;
		elseif (cpx_fair_exists($fs)) $fields['fair_slug'] = $fs;
		else pa_out(array('ok' => false, 'error' => 'bad_fair'));
	}
	// Validez de la propuesta y forma de pago
	if (isset($_POST['proposal_valid_until'])) { $d = pa_post('proposal_valid_until'); $fields['proposal_valid_until'] = ($d === '' ? null : $d); }
	foreach (array('payment_terms_es', 'payment_terms_en') as $k) { if (isset($_POST[$k])) $fields[$k] = pa_post($k); }
	/* Reparto del pago: vacío, «100» o dos tramos que sumen 100 (cpx_payment_split, en
	 * payment_lib.php). Es lo que manda en la cláusula de pago del contrato y en las
	 * facturas, así que lo que no se entiende NO se guarda: antes entraba cualquier texto
	 * («100/0», «único») y la factura salía después al 80/20 (13/11/2026). */
	if (isset($_POST['payment_split'])) {
		require_once __DIR__ . '/payment_lib.php';
		$ps = pa_post('payment_split');
		$chk = cpx_payment_split(array('payment_split' => $ps));
		if ($chk['error'] !== '') pa_out(array('ok' => false, 'error' => 'bad_split', 'detail' => $chk['error']));
		$fields['payment_split'] = $ps;
	}
	// Impuestos activables y con porcentaje editable (0 = desactivado)
	foreach (array('iva_rate', 'irpf_rate') as $k) { if (isset($_POST[$k])) $fields[$k] = (float) str_replace(',', '.', pa_post($k, '0')); }
	if (empty($fields)) pa_out(array('ok' => false, 'error' => 'no_fields'));
	$fields['updated_at'] = gmdate('c');

	/* Fechas que comprometen al cliente (la de la OFERTA y la VALIDEZ de la propuesta):
	 * si en este guardado se ponen nuevas o cambian las que había, hay que avisarle. Se
	 * lee la fila ANTES de escribir para saber si de verdad cambian; sin ese cotejo,
	 * cada autoguardado de los campos del descuento (se guardan al perder el foco)
	 * mandaría un correo aunque no se hubiera tocado ninguna fecha. */
	$before = null;
	$watch = array_intersect(array('discount_deadline', 'proposal_valid_until'), array_keys($fields));
	if (!empty($watch)) {
		$rows = cpx_rows('client_projects?id=eq.' . urlencode($projectId)
			. '&select=id,ref,title_es,title_en,client_email,access_token,approved,is_demo,paused,'
			. 'discount_amount,discount_label_es,discount_label_en,discount_deadline,proposal_valid_until&limit=1');
		$before = isset($rows[0]) ? $rows[0] : null;
	}

	$r = cpx_sb('PATCH', 'client_projects?id=eq.' . urlencode($projectId), $fields);
	$ok = (int) $r['code'] < 300;

	$offerNotified = false;
	$validNotified = false;
	if ($ok && $before) {
		$after = array_merge($before, $fields);
		$newOffer = array_key_exists('discount_deadline', $fields) ? $fields['discount_deadline'] : null;
		$newValid = array_key_exists('proposal_valid_until', $fields) ? $fields['proposal_valid_until'] : null;
		$sendOffer = $newOffer !== null && cpx_should_notify_offer($after, isset($before['discount_deadline']) ? $before['discount_deadline'] : null, $newOffer);
		$sendValid = $newValid !== null && cpx_should_notify_valid_until($after, isset($before['proposal_valid_until']) ? $before['proposal_valid_until'] : null, $newValid);
		if ($sendOffer || $sendValid) {
			/* Un solo correo aunque cambien las dos fechas a la vez (guardado completo). */
			$sent = cpx_project_dates_email($after, $sendOffer ? $newOffer : null, $sendValid ? $newValid : null);
			$offerNotified = $sent && $sendOffer;
			$validNotified = $sent && $sendValid;
		}
		if ($sendOffer) {
			/* La fecha de la oferta ha cambiado: el aviso automático del día del
			 * vencimiento (cron_oferta.php) debe poder volver a salir para la fecha
			 * nueva; si no, el proyecto se quedaba con el aviso de la vieja ya consumido. */
			cpx_sb('PATCH', 'client_projects?id=eq.' . urlencode($projectId), array('offer_notice_sent_at' => null));
		}
	}
	/* Aviso temprano, al guardar: si el texto libre de forma de pago de algún idioma
	 * contradice al reparto, el contrato en ese idioma no se emitirá. Mejor saberlo ahora que
	 * el día de emitirlo. No impide guardar (los dos textos se escriben por separado). */
	$payWarnings = array();
	if ($ok && (isset($_POST['payment_split']) || isset($_POST['payment_terms_es']) || isset($_POST['payment_terms_en']))) {
		require_once __DIR__ . '/payment_lib.php';
		$now = cpx_rows('client_projects?id=eq.' . urlencode($projectId) . '&select=payment_split,payment_terms_es,payment_terms_en,contract_code,contract_meta&limit=1');
		if (!empty($now[0])) {
			$sp = cpx_payment_split($now[0]);
			if ($sp['error'] === '') {
				foreach (array('es' => 'español', 'en' => 'inglés') as $lg => $nombre) {
					$c = cpx_payment_terms_conflict(isset($now[0]['payment_terms_' . $lg]) ? $now[0]['payment_terms_' . $lg] : '', $sp);
					if ($c !== '') $payWarnings[] = 'contrato en ' . $nombre . ': ' . $c;
				}
				$mis = cpx_contract_split_mismatch($now[0]);
				if ($mis !== '') $payWarnings[] = $mis . ': hay que reemitir el contrato («Generar contrato») antes de facturar';
			}
		}
	}
	pa_out(array('ok' => $ok, 'offer_notified' => $offerNotified, 'valid_until_notified' => $validNotified, 'pay_warnings' => $payWarnings));
}

/* Hoja de presupuesto. Cada cambio se compara con el subtotal de ANTES: si el precio
 * baja, el cliente recibe un correo de «mejor precio» (cpx_price_drop_notify) y la
 * respuesta lo dice con price_notified para que quien edita lo vea.
 * APAGADO desde el 04/11/2026 (CPX_CHANGE_NOTICES en client_projects_lib.php, decisión
 * del usuario: los avisos por cambios molestaban): la función devuelve false sin enviar
 * y price_notified queda en false. El cálculo de $antes se conserva para reactivarlo. */
if ($action === 'add_budget') {
	$antes = cpx_budget_subtotal($projectId);
	/* Partida opcional: nace desactivada (no suma) hasta que el cliente la confirme. */
	$opt = pa_post('is_optional', '0') === '1';
	$r = cpx_sb('POST', 'client_project_budget_items', array(
		'project_id' => $projectId, 'concept_es' => pa_post('concept_es'), 'concept_en' => pa_post('concept_en'),
		'amount' => (float) str_replace(',', '.', pa_post('amount', '0')), 'sort_order' => (int) pa_post('sort_order', '999'),
		'is_optional' => $opt, 'is_active' => $opt ? (pa_post('is_active', '0') === '1') : true
	));
	$ok = (int) $r['code'] < 300;
	pa_out(array('ok' => $ok, 'price_notified' => $ok && cpx_price_drop_notify($projectId, $antes)));
}
if ($action === 'edit_budget') {
	$fields = array();
	foreach (array('concept_es', 'concept_en') as $k) { if (isset($_POST[$k])) $fields[$k] = pa_post($k); }
	if (isset($_POST['amount'])) $fields['amount'] = (float) str_replace(',', '.', pa_post('amount', '0'));
	/* Indicadores de partida opcional (solo si vienen; son booleanos '1'/'0'). Activar o
	 * desactivar una opción cambia el subtotal, así que pasa por la misma detección de
	 * «mejor precio» que un cambio de importe. */
	foreach (array('is_optional', 'is_active') as $k) { if (isset($_POST[$k])) $fields[$k] = (pa_post($k, '0') === '1'); }
	if (empty($fields)) pa_out(array('ok' => false, 'error' => 'no_fields'));
	$antes = (isset($fields['amount']) || isset($fields['is_active']) || isset($fields['is_optional'])) ? cpx_budget_subtotal($projectId) : null;
	$r = cpx_sb('PATCH', 'client_project_budget_items?id=eq.' . urlencode(pa_post('item_id')) . '&project_id=eq.' . urlencode($projectId), $fields);
	$ok = (int) $r['code'] < 300;
	pa_out(array('ok' => $ok, 'price_notified' => $ok && $antes !== null && cpx_price_drop_notify($projectId, $antes)));
}
if ($action === 'del_budget') {
	$antes = cpx_budget_subtotal($projectId);
	$r = cpx_sb('DELETE', 'client_project_budget_items?id=eq.' . urlencode(pa_post('item_id')) . '&project_id=eq.' . urlencode($projectId));
	$ok = (int) $r['code'] < 300;
	pa_out(array('ok' => $ok, 'price_notified' => $ok && cpx_price_drop_notify($projectId, $antes)));
}

/* ---------- Cronograma de hitos (30/11/2026) ----------
 * Lo pidió un cliente (31C): fechas previstas e hitos de cada etapa, lo que ya está en
 * curso y los días en que se necesita su opinión o aprobación, todo en un solo sitio.
 * Solo existe con el proyecto aprobado (get_client_project tampoco lo devuelve antes).
 * Se guarda la lista ENTERA de una vez: primero se insertan las filas nuevas y solo si
 * eso sale bien se borran las anteriores, así un fallo a medias no deja el cronograma
 * vacío. No avisa a nadie: los avisos por cambios están apagados (CPX_CHANGE_NOTICES). */
if ($action === 'save_milestones') {
	$p = cpx_rows('client_projects?id=eq.' . urlencode($projectId) . '&select=approved');
	if (empty($p) || empty($p[0]['approved'])) pa_out(array('ok' => false, 'error' => 'not_approved'));
	$in = json_decode(isset($_POST['milestones']) && is_string($_POST['milestones']) ? $_POST['milestones'] : '', true);
	if (!is_array($in)) pa_out(array('ok' => false, 'error' => 'bad_json'));
	if (count($in) > 80) pa_out(array('ok' => false, 'error' => 'too_many'));
	$phases = array('general', 'diseno', 'taller', 'contenido', 'in_situ');
	$statuses = array('pendiente', 'en_curso', 'hecho');
	$txt = function ($v, $max) { $v = is_string($v) ? trim(strip_tags($v)) : ''; return function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max); };
	$isDate = function ($v) { return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && checkdate((int) substr($v, 5, 2), (int) substr($v, 8, 2), (int) substr($v, 0, 4)); };
	$rows = array(); $n = 0;
	foreach ($in as $m) {
		if (!is_array($m)) pa_out(array('ok' => false, 'error' => 'bad_item'));
		$start = isset($m['start']) ? $m['start'] : '';
		$end = isset($m['end']) && $m['end'] !== '' && $m['end'] !== null ? $m['end'] : null;
		if (!$isDate($start)) pa_out(array('ok' => false, 'error' => 'bad_date', 'item' => $n + 1));
		if ($end !== null && (!$isDate($end) || $end < $start)) pa_out(array('ok' => false, 'error' => 'bad_end', 'item' => $n + 1));
		$tEs = $txt(isset($m['title_es']) ? $m['title_es'] : '', 120);
		$tEn = $txt(isset($m['title_en']) ? $m['title_en'] : '', 120);
		if ($tEs === '' && $tEn === '') pa_out(array('ok' => false, 'error' => 'no_title', 'item' => $n + 1));
		$url = $txt(isset($m['media_url']) ? $m['media_url'] : '', 500);
		if ($url !== '' && !preg_match('#^https?://#i', $url)) pa_out(array('ok' => false, 'error' => 'bad_url', 'item' => $n + 1));
		$rows[] = array(
			'project_id' => $projectId,
			'phase' => in_array(isset($m['phase']) ? $m['phase'] : '', $phases, true) ? $m['phase'] : 'general',
			'start_date' => $start, 'end_date' => $end,
			'title_es' => $tEs !== '' ? $tEs : $tEn, 'title_en' => $tEn !== '' ? $tEn : $tEs,
			'desc_es' => $txt(isset($m['desc_es']) ? $m['desc_es'] : '', 600),
			'desc_en' => $txt(isset($m['desc_en']) ? $m['desc_en'] : '', 600),
			'status' => in_array(isset($m['status']) ? $m['status'] : '', $statuses, true) ? $m['status'] : 'pendiente',
			'client_action' => !empty($m['client_action']),
			'media_url' => $url !== '' ? $url : null,
			'sort_order' => ++$n,
		);
	}
	$newIds = array();
	if (!empty($rows)) {
		$r = cpx_sb('POST', 'client_project_milestones', $rows);
		if ((int) $r['code'] < 200 || (int) $r['code'] >= 300 || !is_array($r['body'])) pa_out(array('ok' => false, 'error' => 'insert_failed'));
		foreach ($r['body'] as $row) { if (isset($row['id'])) $newIds[] = $row['id']; }
		if (count($newIds) !== count($rows)) pa_out(array('ok' => false, 'error' => 'insert_partial'));
	}
	$del = 'client_project_milestones?project_id=eq.' . urlencode($projectId);
	if (!empty($newIds)) $del .= '&id=not.in.(' . implode(',', $newIds) . ')';
	$d = cpx_sb('DELETE', $del);
	if ((int) $d['code'] < 200 || (int) $d['code'] >= 300) pa_out(array('ok' => false, 'error' => 'delete_failed', 'saved' => count($newIds)));
	pa_out(array('ok' => true, 'count' => count($newIds)));
}

if ($action === 'add_media') {
	$type = pa_post('type', 'image');
	if (!in_array($type, array('image', 'video', 'model'), true)) $type = 'image';
	$r = cpx_sb('POST', 'client_project_media', array(
		'project_id' => $projectId, 'type' => $type, 'src' => pa_post('src'), 'poster' => pa_post('poster'),
		'title_es' => pa_post('title_es'), 'title_en' => pa_post('title_en'), 'sort_order' => (int) pa_post('sort_order', '999')
	));
	pa_out(array('ok' => (int) $r['code'] < 300));
}
if ($action === 'del_media') {
	$r = cpx_sb('DELETE', 'client_project_media?id=eq.' . urlencode(pa_post('media_id')) . '&project_id=eq.' . urlencode($projectId));
	pa_out(array('ok' => (int) $r['code'] < 300));
}
/* Reordenar los archivos: recibe TODOS los ids del proyecto en el orden deseado
 * (separados por comas) y numera sort_order 1..N. Se exige la lista completa para
 * que el orden resultante sea exactamente el que se ve en pantalla al soltar. */
if ($action === 'reorder_media') {
	$ids = array_values(array_filter(array_map('trim', explode(',', pa_post('order')))));
	if (empty($ids)) pa_out(array('ok' => false, 'error' => 'no_order'));
	$ok = true; $n = 1;
	foreach ($ids as $mid) {
		if (!preg_match('/^[0-9a-f-]{36}$/', $mid)) { $ok = false; continue; }
		// El filtro por project_id impide renumerar media de otro proyecto aunque
		// llegue un id ajeno en la lista.
		$r = cpx_sb('PATCH', 'client_project_media?id=eq.' . urlencode($mid) . '&project_id=eq.' . urlencode($projectId), array('sort_order' => $n));
		if ((int) $r['code'] >= 300) $ok = false;
		$n++;
	}
	pa_out(array('ok' => $ok));
}

/* Editar título/descripción de un archivo (la descripción se muestra solo ampliada). */
if ($action === 'edit_media') {
	$fields = array();
	foreach (array('title_es', 'title_en', 'description_es', 'description_en') as $k) { if (isset($_POST[$k])) $fields[$k] = pa_post($k); }
	if (empty($fields)) pa_out(array('ok' => false, 'error' => 'no_fields'));
	$r = cpx_sb('PATCH', 'client_project_media?id=eq.' . urlencode(pa_post('media_id')) . '&project_id=eq.' . urlencode($projectId), $fields);
	pa_out(array('ok' => (int) $r['code'] < 300));
}

/* Enlazar media desde Google Drive (sin ocupar Storage): guarda la URL embebible. */
if ($action === 'add_media_link') {
	$type = pa_post('type', 'image');
	if (!in_array($type, array('image', 'video', 'model'), true)) $type = 'image';
	$id = cpx_drive_file_id(pa_post('url'));
	if ($id === null) pa_out(array('ok' => false, 'error' => 'bad_drive_url'));
	$src = cpx_drive_src($id, $type);
	$title = pa_post('title', 'Google Drive');
	$r = cpx_sb('POST', 'client_project_media', array(
		'project_id' => $projectId, 'type' => $type, 'src' => $src,
		'title_es' => $title, 'title_en' => $title, 'sort_order' => (int) pa_post('sort_order', '999')
	));
	$row = (is_array($r['body']) && isset($r['body'][0])) ? $r['body'][0] : null;
	pa_out(array('ok' => (int) $r['code'] < 300, 'id' => $row ? $row['id'] : null, 'src' => $src, 'type' => $type));
}

/* Subida por arrastrar y soltar: fichero -> Storage -> fila de media. */
if ($action === 'upload') {
	// Si el cuerpo supera post_max_size, PHP vacía $_POST/$_FILES: detéctalo aparte.
	if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) pa_out(array('ok' => false, 'error' => 'too_big_post'));
	if (!isset($_FILES['file'])) pa_out(array('ok' => false, 'error' => 'no_file'));
	$uerr = $_FILES['file']['error'];
	if ($uerr !== UPLOAD_ERR_OK) {
		$map = array(UPLOAD_ERR_INI_SIZE => 'file_too_big', UPLOAD_ERR_FORM_SIZE => 'file_too_big',
			UPLOAD_ERR_PARTIAL => 'partial', UPLOAD_ERR_NO_FILE => 'no_file',
			UPLOAD_ERR_NO_TMP_DIR => 'no_tmp', UPLOAD_ERR_CANT_WRITE => 'cant_write');
		pa_out(array('ok' => false, 'error' => isset($map[$uerr]) ? $map[$uerr] : 'upload_err', 'code' => $uerr));
	}
	$f = $_FILES['file'];
	if ($f['size'] > 104857600) pa_out(array('ok' => false, 'error' => 'too_big'));
	$mime = function_exists('mime_content_type') ? (mime_content_type($f['tmp_name']) ?: $f['type']) : $f['type'];
	$kind = cpx_media_kind($mime, $f['name']);
	if ($kind === null) pa_out(array('ok' => false, 'error' => 'bad_mime', 'mime' => $mime));
	list($ext, $type) = $kind;
	if ($ext === 'glb') $mime = 'model/gltf-binary';
	$path = $projectId . '/' . bin2hex(random_bytes(8)) . '.' . $ext;
	$code = cpx_storage_upload($path, $f['tmp_name'], $mime);
	if ((int) $code >= 300) pa_out(array('ok' => false, 'error' => 'storage', 'code' => $code));
	$src = cpx_storage_public_url($path);
	$title = pa_post('title', pathinfo($f['name'], PATHINFO_FILENAME));
	$r = cpx_sb('POST', 'client_project_media', array(
		'project_id' => $projectId, 'type' => $type, 'src' => $src,
		'title_es' => $title, 'title_en' => $title, 'sort_order' => (int) pa_post('sort_order', '999')
	));
	$row = (is_array($r['body']) && isset($r['body'][0])) ? $r['body'][0] : null;
	pa_out(array('ok' => (int) $r['code'] < 300, 'id' => $row ? $row['id'] : null, 'src' => $src, 'type' => $type, 'title' => $title));
}

/* ---------- Documentación del proyecto aprobado (PDF) ----------
 * Solo PDF y hasta 20 MB. El fichero va a <projectId>/docs/ del bucket y la fila
 * guarda la ruta, no una URL pública: son contrato y facturas del cliente. */
if ($action === 'upload_doc') {
	if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) pa_out(array('ok' => false, 'error' => 'too_big_post'));
	if (!isset($_FILES['file'])) pa_out(array('ok' => false, 'error' => 'no_file'));
	$f = $_FILES['file'];
	if ($f['error'] !== UPLOAD_ERR_OK) pa_out(array('ok' => false, 'error' => 'upload_err', 'code' => $f['error']));
	if ($f['size'] > 20971520) pa_out(array('ok' => false, 'error' => 'too_big'));
	$mime = function_exists('mime_content_type') ? (mime_content_type($f['tmp_name']) ?: $f['type']) : $f['type'];
	$ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
	if ($mime !== 'application/pdf' || $ext !== 'pdf') pa_out(array('ok' => false, 'error' => 'not_pdf', 'mime' => $mime));

	$kind = pa_post('kind', 'otro');
	/* factura_extra no se admite a mano: una extra sin fila en client_project_invoices no
	 * tendría número, concepto ni estado. Se emite desde el generador. */
	if (!in_array($kind, array('contrato', 'factura_anticipo', 'factura_final', 'otro'), true)) $kind = 'otro';
	// Bucket PRIVADO y solo-PDF: el público de la propuesta gráfica no admite
	// application/pdf en su lista blanca (ahí fallaba la subida) y además serviría los
	// contratos por URL pública.
	$path = $projectId . '/docs/' . bin2hex(random_bytes(8)) . '.pdf';
	$code = cpx_storage_upload($path, $f['tmp_name'], 'application/pdf', 'client-docs');
	if ((int) $code >= 300) pa_out(array('ok' => false, 'error' => 'storage', 'code' => $code));

	$title = pa_post('title');
	if ($title === '') $title = pathinfo($f['name'], PATHINFO_FILENAME);
	$r = cpx_sb('POST', 'client_project_docs', array(
		'project_id' => $projectId, 'kind' => $kind, 'title' => mb_substr($title, 0, 120),
		'path' => $path, 'size_bytes' => (int) $f['size']
	));
	if ((int) $r['code'] >= 300) { cpx_storage_delete_object($path); pa_out(array('ok' => false, 'error' => 'db', 'code' => $r['code'])); }
	$row = (is_array($r['body']) && isset($r['body'][0])) ? $r['body'][0] : null;
	pa_out(array('ok' => true, 'id' => $row ? $row['id'] : null));
}

if ($action === 'del_doc') {
	$id = pa_post('doc_id');
	if (!preg_match('/^[0-9a-f-]{36}$/', $id)) pa_out(array('ok' => false, 'error' => 'bad_id'));
	// El filtro por project_id impide borrar el documento de otro proyecto aunque
	// llegue un id ajeno.
	$rows = cpx_rows('client_project_docs?id=eq.' . urlencode($id) . '&project_id=eq.' . urlencode($projectId) . '&select=path&limit=1');
	if (empty($rows[0]['path'])) pa_out(array('ok' => false, 'error' => 'not_found'));
	/* El PDF de una factura EXTRA no se borra: la factura seguiría registrada (número
	 * consumido, estado, «Marcar cobrada») sin documento que enseñar ni reenviar. */
	if (cpx_rows('client_project_invoices?doc_id=eq.' . urlencode($id) . '&which=eq.3&select=id&limit=1')) pa_out(array('ok' => false, 'error' => 'has_invoice'));
	/* El PDF de una Factura 1 o 2: borrarlo ANULA la factura (19/11/2026). Antes solo
	 * desaparecía el documento y la factura seguía registrada como emitida: en 31C, tras
	 * borrar la 2026-38 para facturar con un reparto nuevo, el contrato no se dejaba
	 * regenerar porque «ya hay una Factura 1 emitida». Se anula ANTES de borrar el
	 * documento (la clave ajena pondría doc_id a NULL y ya no se sabría qué factura era); la
	 * fila se conserva con su número, que sigue consumido en la serie y no se reutiliza, y el
	 * estado de esa factura en el proyecto vuelve a «Pendiente» para poder emitir otra. */
	$annulled = '';
	$fi = cpx_rows('client_project_invoices?doc_id=eq.' . urlencode($id) . '&project_id=eq.' . urlencode($projectId) . '&which=in.(1,2)&select=id,which,number&limit=1');
	if (!empty($fi[0]['id'])) {
		$an = cpx_sb('PATCH', 'client_project_invoices?id=eq.' . urlencode($fi[0]['id']) . '&project_id=eq.' . urlencode($projectId), array('state' => 'anulada', 'annulled_at' => gmdate('c')));
		if ((int) $an['code'] < 200 || (int) $an['code'] >= 300) pa_out(array('ok' => false, 'error' => 'annul_failed', 'code' => $an['code']));
		$w2 = ((int) $fi[0]['which'] === 2);
		cpx_sb('PATCH', 'client_projects?id=eq.' . urlencode($projectId), $w2 ? array('invoice2_state' => 'pendiente', 'invoice2_done' => false) : array('invoice_state' => 'pendiente', 'invoice_done' => false));
		$annulled = (string) $fi[0]['number'];
	}
	$r = cpx_sb('DELETE', 'client_project_docs?id=eq.' . urlencode($id) . '&project_id=eq.' . urlencode($projectId));
	if ((int) $r['code'] < 300) cpx_storage_delete_object($rows[0]['path']);
	pa_out(array('ok' => (int) $r['code'] < 300, 'annulled' => $annulled));
}

/* Reenviar al cliente un documento de su Documentación (botón «Reenviar» junto a la
 * etiqueta de estado). Mismo PDF, sin regenerar ni tocar estados; copia a Javier. */
/* Marcar el contrato como FIRMADO (o deshacerlo) desde la página del proyecto (20/11/2026,
 * petición del usuario). Es el mismo paso que en el panel lleva «Emitido» a «Cursado»:
 * contract_state y el booleano antiguo contract_done, que se mantiene en sincronía. Solo
 * entre esos dos estados: no emite, no envía nada y no sirve para un contrato pendiente. */
if ($action === 'contract_signed') {
	$signed = pa_post('signed') === '1';
	$rows = cpx_rows('client_projects?id=eq.' . urlencode($projectId) . '&select=contract_state,contract_code&limit=1');
	$st = isset($rows[0]['contract_state']) ? $rows[0]['contract_state'] : '';
	if (empty($rows[0]['contract_code']) || !in_array($st, array('emitido', 'cursado'), true)) pa_out(array('ok' => false, 'error' => 'no_contract'));
	$r = cpx_sb('PATCH', 'client_projects?id=eq.' . urlencode($projectId), array('contract_state' => $signed ? 'cursado' : 'emitido', 'contract_done' => $signed));
	pa_out(array('ok' => (int) $r['code'] >= 200 && (int) $r['code'] < 300, 'state' => $signed ? 'cursado' : 'emitido'));
}

if ($action === 'resend_doc') {
	$id = pa_post('doc_id');
	if (!preg_match('/^[0-9a-f-]{36}$/', $id)) pa_out(array('ok' => false, 'error' => 'bad_id'));
	require_once __DIR__ . '/invoice_lib.php';
	pa_out(cpx_doc_resend($projectId, $id));
}

if ($action === 'reply') {
	$body = pa_post('body');
	if ($body === '') pa_out(array('ok' => false, 'error' => 'empty'));
	$mediaId = pa_post('media_id');
	$r = cpx_sb('POST', 'client_project_comments', array(
		'project_id' => $projectId, 'media_id' => ($mediaId !== '' ? $mediaId : null),
		'author' => 'internal', 'author_name' => 'Standarte', 'body' => $body
	));
	pa_out(array('ok' => (int) $r['code'] < 300));
}

pa_out(array('ok' => false, 'error' => 'unknown_action'));
