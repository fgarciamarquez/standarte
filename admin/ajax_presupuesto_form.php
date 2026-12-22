<?php
include("config.php");
?>

<?php
	// 1. Obtener datos de la tabla 'company' desde Supabase
	$supabase_url = 'https://mucfvcrwleapdeaxdlxe.supabase.co';
	$supabase_key = 'sb_publishable_nLI2IH870PkwiKDvqy6nBA_jfpXKuDW';

	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $supabase_url . '/rest/v1/company?select=*&limit=1');
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_HTTPHEADER, array(
		'apikey: ' . $supabase_key,
		'Authorization: Bearer ' . $supabase_key
	));
	$response = curl_exec($ch);
	curl_close($ch);

	$company_data = json_decode($response, true);
	
	if (!empty($company_data) && is_array($company_data)) {
		$pie_email = $company_data[0]['foot'] ?? 'Este correo es confidencial y para uso exclusivo de la persona a la que va dirigido.';
	} else {
		// Fallback
		$pie_email = 'Este correo es confidencial y para uso exclusivo de la persona a la que va dirigido.';
	}
?>


<?php  
	mb_internal_encoding('UTF-8');
	function post_value($key, $default = '') {
		$v = (string)($_POST[$key] ?? $default);
		// Blindaje de codificación: si el texto no es UTF-8 válido (algún cliente lo
		// manda en Latin-1/Windows-1252), lo convertimos. Evita el json_encode vacío
		// (lead perdido) y los acentos corruptos tipo "DÃ­a" en vez de "Día".
		if ($v !== '' && !mb_check_encoding($v, 'UTF-8')) {
			$v = mb_convert_encoding($v, 'UTF-8', 'Windows-1252');
		}
		return trim($v);
	}

	// Honeypot anti-spam: el campo form_web es invisible para humanos.
	// Si llega relleno es un bot: respondemos exito falso y no procesamos nada.
	if (post_value('form_web') !== '') {
		echo json_encode(array('error' => 'success', 'msg' => 'OK'));
		exit;
	}

	// Consentimiento de privacidad obligatorio (el checkbox envia form_privacidad=1)
	if (post_value('form_privacidad') !== '1') {
		echo json_encode(array('error' => 'error', 'msg' => 'Debe aceptar la política de privacidad. / You must accept the privacy policy.'));
		exit;
	}

	// --- ANTI-SPAM REFORZADO ---------------------------------------------------------
	// Rechazo SILENCIOSO (devolvemos "éxito" falso para que el bot no reintente ni adapte).
	$as_empresa = post_value('form_empresa');
	$as_tlf     = post_value('form_tlf');
	$as_nombre  = post_value('form_nombre');
	$as_feria   = post_value('form_feria');
	$is_bot = false;
	// (a) Honeypot reforzado: empresa y tlf están OCULTOS en el formulario (field-hidden),
	//     una persona no puede rellenarlos. Si llegan con contenido, es un bot.
	//     [Si algún día se reactivan como campos VISIBLES, eliminar esta regla.]
	if ($as_empresa !== '' || $as_tlf !== '') $is_bot = true;
	// (b) Time-trap: el formulario añade form_elapsed (ms desde que se cargó la página).
	//     Una persona tarda >2 s en rellenarlo; un envío casi instantáneo es un bot.
	//     Fail-open: si el campo no llega (0), no bloqueamos por aquí (lo cubren las demás).
	$as_elapsed = isset($_POST['form_elapsed']) ? intval($_POST['form_elapsed']) : 0;
	if ($as_elapsed > 0 && $as_elapsed < 1500) $is_bot = true;
	// (c) Nombre y feria no contienen URLs ni emails en envíos legítimos.
	if (preg_match('#https?://|www\.|[\w.+-]+@[\w-]+\.[a-z]#i', $as_nombre . ' ' . $as_feria)) $is_bot = true;
	// (d) Longitudes desorbitadas (inyección de texto basura).
	if (mb_strlen($as_nombre) > 100 || mb_strlen($as_feria) > 120) $is_bot = true;
	if ($is_bot) {
		echo json_encode(array('error' => 'success', 'msg' => 'OK'));
		exit;
	}
	// --------------------------------------------------------------------------------

	$form_nombre           = post_value('form_nombre');
	$form_empresa        = post_value('form_empresa');
	$form_tlf         = post_value('form_tlf');
	$form_email        	   = post_value('form_email');
	$form_feria          = post_value('form_feria');
	$form_localizacion          = post_value('form_localizacion');
	$form_feria_slug          = post_value('form_feria_slug');
	$form_metros          = post_value('form_metros');
	$form_presupuesto          = post_value('form_presupuesto');
	$form_descripcion          = post_value('form_descripcion');
	$form_sinergia          = post_value('form_sinergia');
	// Fecha límite que pone el cliente para recibir el presupuesto (22/12/2026, opcional).
	// Solo se acepta AAAA-MM-DD y real; cualquier otra cosa cuenta como no indicada.
	$form_fecha_limite   = trim(post_value('form_fecha_limite'));
	if (!preg_match('/^(20\d{2})-(\d{2})-(\d{2})$/D', $form_fecha_limite, $fl) || !checkdate((int)$fl[2], (int)$fl[3], (int)$fl[1])) {
		$form_fecha_limite = '';
	}
	$fecha_limite_txt = '';   // «viernes 15 de enero de 2027»
	$fecha_limite_dias = '';  // «dentro de 24 días», en fecha de Madrid
	if ($form_fecha_limite !== '') {
		$fl_tz  = new DateTimeZone('Europe/Madrid');
		$fl_d   = new DateTime($form_fecha_limite . ' 00:00:00', $fl_tz);
		$fl_dow = array('domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado');
		$fl_mes = array(1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre');
		$fecha_limite_txt = $fl_dow[(int)$fl_d->format('w')] . ' ' . (int)$fl_d->format('j') . ' de ' . $fl_mes[(int)$fl_d->format('n')] . ' de ' . $fl_d->format('Y');
		$fl_n = (int)(new DateTime('today', $fl_tz))->diff($fl_d)->format('%r%a');
		$fecha_limite_dias = $fl_n < 0 ? 'ya pasada' : ($fl_n === 0 ? 'hoy' : ($fl_n === 1 ? 'mañana' : 'dentro de ' . $fl_n . ' días'));
	}
	$form_lang          = post_value('form_lang', 'es');
	$allowed_form_langs = array('es', 'en', 'de', 'zh', 'hi', 'pt');
	if (!in_array($form_lang, $allowed_form_langs)) {
		$form_lang = 'es';
	}
	$form_respuesta          = "N";
	$email_texts = array(
		'es' => array(
			'subject' => 'Standarte. Solicitud de presupuesto recibida.',
			'title' => 'Standarte. Solicitud de presupuesto recibida',
			'heading' => 'Solicitud de presupuesto recibida',
			'event' => 'Evento',
			'location' => 'localizada en',
			'meters' => 'Metros cuadrados',
			'zones' => 'Zonas',
			'budget' => 'Presupuesto',
			'description' => 'Descripción',
			'closing' => 'Atentamente',
			'team' => 'Equipo de',
			'floor_type' => 'Tipo de suelo',
			'reception' => 'Zona de recepción',
			'bar' => 'Zona de bar',
			'storage' => 'Zona de almacenamiento',
			'exhibition' => 'Zona de exposición',
			'open_meeting' => 'Zona de reuniones abiertas',
			'closed_meeting' => 'Zona de reuniones cerradas',
			'av' => 'Medio audiovisual principal',
			'yes' => 'Sí',
			'no' => 'No',
			'not_selected' => 'No seleccionado',
			'invalid_email' => 'La dirección de email no es válida',
			'success' => 'Mensaje enviado correctamente.<br> En breve nos pondremos en contacto.<br> Gracias.',
			'floor_tarima_madera' => 'Tarima-madera',
			'floor_tarima_moqueta' => 'Tarima-moqueta',
			'floor_moqueta' => 'Moqueta',
			'av_video_wall' => 'Video wall',
			'av_pantalla_led' => 'Pantalla LED',
			'av_proyector' => 'Proyector',
		),
		'en' => array(
			'subject' => 'Standarte. Budget request received.',
			'title' => 'Standarte. Budget request received',
			'heading' => 'Budget request received',
			'event' => 'Event',
			'location' => 'located in',
			'meters' => 'Square meters',
			'zones' => 'Areas',
			'budget' => 'Budget',
			'description' => 'Description',
			'closing' => 'Best regards',
			'team' => 'Team at',
			'floor_type' => 'Floor type',
			'reception' => 'Reception area',
			'bar' => 'Bar area',
			'storage' => 'Storage area',
			'exhibition' => 'Product exhibition area',
			'open_meeting' => 'Open meeting area',
			'closed_meeting' => 'Closed meeting area',
			'av' => 'Main audiovisual medium',
			'yes' => 'Yes',
			'no' => 'No',
			'not_selected' => 'Not selected',
			'invalid_email' => 'The email address is not valid',
			'success' => 'Message sent successfully.<br> We will contact you shortly.<br> Thank you.',
			'floor_tarima_madera' => 'Raised wooden floor',
			'floor_tarima_moqueta' => 'Raised carpet floor',
			'floor_moqueta' => 'Carpet',
			'av_video_wall' => 'Video wall',
			'av_pantalla_led' => 'LED screen',
			'av_proyector' => 'Projector',
		),
		'de' => array(
			'subject' => 'Standarte. Budgetanfrage erhalten.',
			'title' => 'Standarte. Budgetanfrage erhalten',
			'heading' => 'Budgetanfrage erhalten',
			'event' => 'Veranstaltung',
			'location' => 'in',
			'meters' => 'Quadratmeter',
			'zones' => 'Bereiche',
			'budget' => 'Budget',
			'description' => 'Beschreibung',
			'closing' => 'Mit freundlichen Grüßen',
			'team' => 'Team von',
			'floor_type' => 'Bodenart',
			'reception' => 'Empfangsbereich',
			'bar' => 'Barbereich',
			'storage' => 'Lagerbereich',
			'exhibition' => 'Produktausstellung',
			'open_meeting' => 'Offener Besprechungsbereich',
			'closed_meeting' => 'Geschlossener Besprechungsbereich',
			'av' => 'Wichtigstes audiovisuelles Medium',
			'yes' => 'Ja',
			'no' => 'Nein',
			'not_selected' => 'Nicht ausgewählt',
			'invalid_email' => 'Die E-Mail-Adresse ist nicht gültig',
			'success' => 'Nachricht erfolgreich gesendet.<br> Wir werden uns in Kürze mit Ihnen in Verbindung setzen.<br> Vielen Dank.',
			'floor_tarima_madera' => 'Holzboden',
			'floor_tarima_moqueta' => 'Teppichboden auf Podest',
			'floor_moqueta' => 'Teppich',
			'av_video_wall' => 'Videowand',
			'av_pantalla_led' => 'LED-Bildschirm',
			'av_proyector' => 'Projektor',
		),
		'zh' => array(
			'subject' => 'Standarte。已收到预算申请。',
			'title' => 'Standarte。已收到预算申请',
			'heading' => '已收到预算申请',
			'event' => '活动',
			'location' => '地点',
			'meters' => '平方米',
			'zones' => '区域',
			'budget' => '预算',
			'description' => '描述',
			'closing' => '此致',
			'team' => '团队',
			'floor_type' => '地面类型',
			'reception' => '接待区',
			'bar' => '酒吧区',
			'storage' => '储藏区',
			'exhibition' => '产品展示区',
			'open_meeting' => '开放会议区',
			'closed_meeting' => '封闭会议区',
			'av' => '主要视听设备',
			'yes' => '是',
			'no' => '否',
			'not_selected' => '未选择',
			'invalid_email' => '电子邮件地址无效',
			'success' => '消息已成功发送。<br> 我们将尽快与您联系。<br> 谢谢。',
			'floor_tarima_madera' => '木地板',
			'floor_tarima_moqueta' => '架高地毯地板',
			'floor_moqueta' => '地毯',
			'av_video_wall' => '视频墙',
			'av_pantalla_led' => 'LED 屏幕',
			'av_proyector' => '投影仪',
		),
		'hi' => array(
			'subject' => 'Standarte. बजट अनुरोध प्राप्त हुआ।',
			'title' => 'Standarte. बजट अनुरोध प्राप्त हुआ',
			'heading' => 'बजट अनुरोध प्राप्त हुआ',
			'event' => 'कार्यक्रम',
			'location' => 'स्थान',
			'meters' => 'वर्ग मीटर',
			'zones' => 'क्षेत्र',
			'budget' => 'बजट',
			'description' => 'विवरण',
			'closing' => 'सादर',
			'team' => 'टीम',
			'floor_type' => 'फर्श का प्रकार',
			'reception' => 'स्वागत क्षेत्र',
			'bar' => 'बार क्षेत्र',
			'storage' => 'भंडारण क्षेत्र',
			'exhibition' => 'उत्पाद प्रदर्शनी क्षेत्र',
			'open_meeting' => 'खुला बैठक क्षेत्र',
			'closed_meeting' => 'बंद बैठक क्षेत्र',
			'av' => 'मुख्य ऑडियोविजुअल माध्यम',
			'yes' => 'हाँ',
			'no' => 'नहीं',
			'not_selected' => 'चयनित नहीं',
			'invalid_email' => 'ईमेल पता मान्य नहीं है',
			'success' => 'संदेश सफलतापूर्वक भेजा गया।<br> हम जल्द ही आपसे संपर्क करेंगे।<br> धन्यवाद।',
			'floor_tarima_madera' => 'लकड़ी का उठा हुआ फर्श',
			'floor_tarima_moqueta' => 'कालीन वाला उठा हुआ फर्श',
			'floor_moqueta' => 'कालीन',
			'av_video_wall' => 'वीडियो वॉल',
			'av_pantalla_led' => 'LED स्क्रीन',
			'av_proyector' => 'प्रोजेक्टर',
		),
		'pt' => array(
			'subject' => 'Standarte. Pedido de orçamento recebido.',
			'title' => 'Standarte. Pedido de orçamento recebido',
			'heading' => 'Pedido de orçamento recebido',
			'event' => 'Evento',
			'location' => 'localizado em',
			'meters' => 'Metros quadrados',
			'zones' => 'Áreas',
			'budget' => 'Orçamento',
			'description' => 'Descrição',
			'closing' => 'Atenciosamente',
			'team' => 'Equipa de',
			'floor_type' => 'Tipo de pavimento',
			'reception' => 'Área de recepção',
			'bar' => 'Área de bar',
			'storage' => 'Área de armazenamento',
			'exhibition' => 'Área de exposição de produto',
			'open_meeting' => 'Área de reuniões aberta',
			'closed_meeting' => 'Área de reuniões fechada',
			'av' => 'Meio audiovisual principal',
			'yes' => 'Sim',
			'no' => 'Não',
			'not_selected' => 'Não selecionado',
			'invalid_email' => 'O endereço de email não é válido',
			'success' => 'Mensagem enviada corretamente.<br> Entraremos em contacto em breve.<br> Obrigado.',
			'floor_tarima_madera' => 'Plataforma de madeira',
			'floor_tarima_moqueta' => 'Plataforma com carpete',
			'floor_moqueta' => 'Carpete',
			'av_video_wall' => 'Video wall',
			'av_pantalla_led' => 'Ecrã LED',
			'av_proyector' => 'Projetor',
		),
	);
	// Fallback a inglés para idiomas del sitio sin traducción propia (fr, it, ko)
	$mail_text = $email_texts[$form_lang] ?? $email_texts['en'];
	// «Opciones» (suelo, zonas, audiovisual) era de un formulario antiguo que ya no las
	// envía: salía siempre «No seleccionado / No». Retirada el 17/12/2026 (decisión del usuario).
?> 

<?php
        //  SQL cleaner
 	function eliminar_simbolos($string){

							        $string = trim($string);
							        $string = str_replace(
							            array("\\", "º",
							                 "#", "|", "!",
							                 "·", "$", "%", "&", "/",
							                 "(", ")", "?", "'", "¡",
							                 "¿", "[", "^", "<code>", "]",
							                 "}", "{", "¨",
							                 ">", "<", ";", ":"),
							            ' ',
							            $string
							        );
							    return $string;
							    }

    $form_nombre =  eliminar_simbolos($form_nombre);
	$form_empresa =  eliminar_simbolos($form_empresa);
	$form_tlf =  eliminar_simbolos($form_tlf);
	$form_feria =  eliminar_simbolos($form_feria);
	$form_localizacion =  eliminar_simbolos($form_localizacion);
	$form_metros =  eliminar_simbolos($form_metros);
	$form_presupuesto =  eliminar_simbolos($form_presupuesto);
	$form_descripcion =  eliminar_simbolos($form_descripcion);
	
?>

<?php 

// Validación de campos obligatorios EN SERVIDOR. El navegador ya los exige (required),
// pero los bots hacen POST directo al endpoint dejando feria/metros/etc. vacíos: ese es
// el origen de los "leads vacíos". Aquí se rechazan sin insertar ni enviar correo.
if ($form_nombre === '' || $form_email === '' || $form_feria === '' || $form_metros === '' || $form_descripcion === '') {
	$output['error'] = 'error';
	$output['msg']   = 'Faltan campos obligatorios. / Required fields are missing.';
	echo json_encode($output);
	exit;
}

if (!filter_var($form_email, FILTER_VALIDATE_EMAIL)) {
	$output['error'] = 'error';
	$output['msg']   = $mail_text['invalid_email'];


} else {

	// Clasificación de feria y cálculo del presupuesto estimado mínimo
	$feria_lower = mb_strtolower($form_feria, 'UTF-8');
	$multiplier = 400; // Por defecto peninsular
	$region = 'Peninsular';
	
	if (
		strpos($feria_lower, 'extremadura') !== false ||
		strpos($feria_lower, 'badajoz') !== false ||
		strpos($feria_lower, 'caceres') !== false ||
		strpos($feria_lower, 'merida') !== false ||
		strpos($feria_lower, 'fio') !== false ||
		strpos($feria_lower, 'alentejo') !== false ||
		strpos($feria_lower, 'evora') !== false ||
		strpos($feria_lower, 'elvas') !== false ||
		strpos($feria_lower, 'beja') !== false ||
		strpos($feria_lower, 'portalegre') !== false
	) {
		$multiplier = 250;
		$region = 'Extremadura / Alentejo';
	} elseif (
		strpos($feria_lower, 'madrid') !== false ||
		strpos($feria_lower, 'ifema') !== false ||
		strpos($feria_lower, 'fitur') !== false ||
		strpos($feria_lower, 'arco') !== false ||
		strpos($feria_lower, 'veteco') !== false ||
		strpos($feria_lower, 'smart doors') !== false ||
		strpos($feria_lower, 'fruit attraction') !== false ||
		strpos($feria_lower, 'generas') !== false
	) {
		$multiplier = 350;
		$region = 'Madrid';
	} elseif (
		strpos($feria_lower, 'canarias') !== false ||
		strpos($feria_lower, 'baleares') !== false ||
		strpos($feria_lower, 'tenerife') !== false ||
		strpos($feria_lower, 'palma') !== false ||
		strpos($feria_lower, 'mallorca') !== false ||
		strpos($feria_lower, 'ceuta') !== false ||
		strpos($feria_lower, 'melilla') !== false ||
		strpos($feria_lower, 'alemania') !== false || strpos($feria_lower, 'germany') !== false ||
		strpos($feria_lower, 'francia') !== false || strpos($feria_lower, 'france') !== false ||
		strpos($feria_lower, 'italia') !== false || strpos($feria_lower, 'italy') !== false ||
		strpos($feria_lower, 'inglaterra') !== false || strpos($feria_lower, 'england') !== false ||
		strpos($feria_lower, 'londres') !== false || strpos($feria_lower, 'london') !== false ||
		strpos($feria_lower, 'paris') !== false ||
		strpos($feria_lower, 'milan') !== false ||
		strpos($feria_lower, 'dusseldorf') !== false ||
		strpos($feria_lower, 'frankfurt') !== false ||
		strpos($feria_lower, 'munich') !== false ||
		strpos($feria_lower, 'belgica') !== false || strpos($feria_lower, 'belgium') !== false ||
		strpos($feria_lower, 'holanda') !== false || strpos($feria_lower, 'netherlands') !== false ||
		strpos($feria_lower, 'internacional') !== false || strpos($feria_lower, 'international') !== false ||
		strpos($feria_lower, 'extranjero') !== false || strpos($feria_lower, 'abroad') !== false
	) {
		$multiplier = 470;
		$region = 'Extrapeninsular';
	}

	$metros_val = intval($form_metros);
	if ($metros_val <= 0) {
		$metros_val = 1;
	}
	$threshold = $metros_val * $multiplier;
	$form_presupuesto = number_format($threshold, 0, '', '') . ' €';

	// Sinergia (paso 2 del formulario): ferias extra + ahorro. Se guarda como su propia
	// línea DENTRO de la descripción almacenada (sin cambiar el esquema de Supabase) para
	// que aparezca también en el correo del filtro; en el aviso al equipo va como fila aparte.
	$descripcion_store = $form_sinergia !== ''
		? $form_descripcion . "\n\nFerias de interés (sinergia): " . $form_sinergia
		: $form_descripcion;
	// La fecha límite, igual: línea propia dentro de la descripción guardada.
	if ($fecha_limite_txt !== '') {
		$descripcion_store .= "\n\nFecha límite para recibir el presupuesto: " . $fecha_limite_txt;
	}

$data_insert = json_encode(array(
	'nombre' => $form_nombre,
	'empresa' => $form_empresa,
	'tlf' => $form_tlf,
	'email' => $form_email,
	'feria' => $form_feria,
	'localizacion' => $form_localizacion,
	'metros' => $form_metros,
	'presupuesto' => $form_presupuesto,
	'descripcion' => $descripcion_store,
	'respuesta_enviada' => $form_respuesta
), JSON_UNESCAPED_UNICODE);

if ($data_insert === false) {
	$output['error'] = 'error';
	$output['msg']   = 'Error de codificación en los datos. / Data encoding error.';
	echo json_encode($output);
	exit;
}

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $supabase_url . '/rest/v1/presupuestos');
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, $data_insert);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
	'apikey: ' . $supabase_key,
	'Authorization: Bearer ' . $supabase_key,
	'Content-Type: application/json',
	'Prefer: return=representation'
));
$response = curl_exec($ch);
curl_close($ch);

	$inserted_id = 0;
	if ($response) {
		$response_data = json_decode($response, true);
		if (is_array($response_data) && !empty($response_data)) {
			$inserted_id = $response_data[0]['id'] ?? 0;
		}
	}

	if ($inserted_id <= 0) {
		$output['error'] = 'error';
		if (strpos($response, 'violates row-level security') !== false) {
			$output['msg'] = 'Error de seguridad en la base de datos (RLS). Asegúrese de haber configurado las políticas SQL en su panel de Supabase.';
		} else {
			$output['msg'] = 'Error al registrar la solicitud en la base de datos de Supabase. Respuesta: ' . htmlspecialchars($response);
		}
		echo json_encode($output);
		exit;
	}

	/*____________________SCRIPT MAIL (ACUSE DE RECIBO AL CLIENTE)________________________*/
	// 16/10/2026: acuse de recibo corto y bilingüe (español + inglés) para todo el mundo.
	// Antes había cinco versiones por idioma de cinco párrafos cada una (saludo, intro,
	// comentario de la feria, qué pasa ahora y firma). Como el formulario solo reconoce seis
	// idiomas, los visitantes de las versiones fr/it/nl/ko/ja lo recibían entero en español.
	// Ahora es un solo correo: dos frases en español, las mismas dos en inglés y una firma
	// común.
	$ack_subject = 'Solicitud recibida / Request received - Standarte';
	$ack_es = array(
		'greeting' => 'Hola <strong>{nombre}</strong>,',
		'body'     => 'Hemos recibido tu solicitud para <strong>{feria}</strong> y ya estamos con ella. Te escribimos en breve.',
		'brief'    => 'Si quieres adelantar trabajo, mándanos un brief o ejemplos de stands que te gusten a <a href="mailto:info@standarte.es" style="color:#1a73e8;text-decoration:underline;">info@standarte.es</a>.'
	);
	$ack_en = array(
		'greeting' => 'Hello <strong>{nombre}</strong>,',
		'body'     => 'We have received your request for <strong>{feria}</strong> and we are already on it. We will get back to you shortly.',
		'brief'    => 'To get ahead, send us a brief or examples of stands you like to <a href="mailto:info@standarte.es" style="color:#1a73e8;text-decoration:underline;">info@standarte.es</a>.'
	);
	// El nombre y la feria vienen del formulario: se escapan antes de entrar en el HTML.
	$ack_nombre = htmlspecialchars($form_nombre, ENT_QUOTES, 'UTF-8');
	$ack_feria  = htmlspecialchars($form_feria, ENT_QUOTES, 'UTF-8');
	// 04/12/2026 (petición del usuario): el acuse presenta el panel de proyecto —auditoría
	// exhaustiva, documentación unificada y línea de tiempo de hitos, con el premontaje en
	// taller— y enseña un cronograma de EJEMPLO como el del panel (ProjectTimeline.svelte).
	$ack_es['panel'] = array(
		'intro' => '<strong>Tu proyecto, bajo control en tu propio panel.</strong> Cuando trabajemos juntos tendrás un panel privado de proyecto con todo a la vista:',
		'items' => array(
			'<strong>Auditoría exhaustiva del proyecto.</strong> Cada partida del presupuesto, cada versión del diseño, cada aprobación y cada comentario quedan registrados y revisados, para que no se escape ningún detalle y se construya exactamente lo que apruebas.',
			'<strong>Documentación unificada.</strong> Contrato, facturas, certificados y demás documentos del proyecto en un solo sitio, siempre disponibles y a la vista, sin tener que buscarlos en el correo.',
			'<strong>Línea de tiempo de hitos.</strong> Verás cómo se van superando las etapas del proyecto —diseño, fabricación, <strong>premontaje en nuestro taller</strong>, montaje en la feria— y en qué fechas necesitamos tu revisión o aprobación. Debajo tienes un ejemplo tal como lo encontrarás en tu panel.'
		),
		'more' => '<a href="https://standarte.es/proyecto-auditado" style="color:#1a73e8;text-decoration:underline;">Más sobre el Proyecto Auditado</a>'
	);
	$ack_en['panel'] = array(
		'intro' => '<strong>Your project, under control in your own panel.</strong> When we work together you will have a private project panel with everything in view:',
		'items' => array(
			'<strong>Thorough project audit.</strong> Every budget line, every design version, every approval and every comment is recorded and checked, so no detail is overlooked and we build exactly what you approve.',
			'<strong>Unified documentation.</strong> Contract, invoices, certificates and all other project documents in one place, always available and in view, with no need to dig through your inbox.',
			'<strong>Milestone timeline.</strong> You will see each stage of the project being completed —design, manufacturing, <strong>pre-assembly in our workshop</strong>, build-up at the show— and the dates when we need your review or approval. Below is an example, just as you will find it in your panel.'
		),
		'more' => '<a href="https://standarte.es/en/audited-project" style="color:#1a73e8;text-decoration:underline;">More about the Audited Project</a>'
	);
	$ack_render = function ($txt) use ($ack_nombre, $ack_feria) {
		$li = '';
		foreach ($txt['panel']['items'] as $it) { $li .= "<li style='margin:0 0 8px;'>" . $it . "</li>"; }
		return "<p style='margin:0 0 14px;'>" . str_replace('{nombre}', $ack_nombre, $txt['greeting']) . "</p>"
			 . "<p style='margin:0 0 14px;'>" . str_replace('{feria}', $ack_feria, $txt['body']) . "</p>"
			 . "<p style='margin:0 0 8px;'>" . $txt['panel']['intro'] . "</p>"
			 . "<ul style='margin:0 0 8px;padding-left:20px;'>" . $li . "</ul>"
			 . "<p style='margin:0 0 14px;font-size:14px;'>" . $txt['panel']['more'] . "</p>"
			 . "<p style='margin:0;'>" . $txt['brief'] . "</p>";
	};

	/* Cronograma de EJEMPLO para el correo. Mismos carriles, colores y estados que el panel
	 * (ProjectTimeline.svelte: PHASE_COLOR, hecho/en curso/pendiente, ★ = necesita al
	 * cliente, línea roja de «Hoy»), pero hecho con tablas y estilos en línea, que es lo
	 * único que respetan Gmail y Outlook. Escala en semanas antes de la feria, no fechas,
	 * para que el ejemplo no caduque. Datos inventados a propósito: es una muestra. */
	$ack_timeline = function () {
		$mix = function ($hex, $p) { // $p = proporción del color sobre blanco (0..1)
			$c = array_map('hexdec', str_split(ltrim($hex, '#'), 2));
			return sprintf('#%02x%02x%02x', round($c[0] * $p + 255 * (1 - $p)), round($c[1] * $p + 255 * (1 - $p)), round($c[2] * $p + 255 * (1 - $p)));
		};
		$cols = array(-8, -7, -6, -5, -4, -3, -2, -1, 0);
		$todayCol = -4;
		$lanes = array(
			'general'   => array('#6b6b63', 'Hitos generales', 'Key milestones'),
			'diseno'    => array('#2f6fb3', 'Diseño y documentación', 'Design and documentation'),
			'taller'    => array('#b8860b', 'Producción en taller', 'Workshop production'),
			'contenido' => array('#8e44ad', 'Gráfica y contenidos', 'Graphics and content'),
			'in_situ'   => array('#2e7d32', 'Trabajo in situ', 'On-site work'),
		);
		// n, carril, desde, hasta, estado, necesita al cliente, título es, título en, detalle es, detalle en
		$ms = array(
			array(1, 'general', -8, -8, 'hecho', false, 'Aprobación del presupuesto', 'Quote approved', '', ''),
			array(2, 'diseno', -7, -7, 'hecho', true, 'Planos técnicos definitivos', 'Final technical drawings', '', ''),
			array(3, 'diseno', -6, -6, 'hecho', false, 'Documentación al recinto', 'Documents to the venue', '', ''),
			array(4, 'contenido', -5, -5, 'hecho', true, 'Artes finales de gráfica', 'Final graphic artwork', '', ''),
			array(5, 'taller', -5, -3, 'en_curso', false, 'Fabricación en taller', 'Workshop manufacturing', 'Con fotos o vídeos de cada etapa.', 'With photos or videos of each stage.'),
			array(6, 'taller', -2, -2, 'pendiente', true, 'Premontaje y pruebas en taller', 'Pre-assembly and tests in the workshop', 'Montamos el stand completo en nuestro taller y lo probamos contigo antes de llevarlo a la feria.', 'We assemble the complete stand in our workshop and test it with you before taking it to the show.'),
			array(7, 'taller', -1, -1, 'pendiente', false, 'Embalaje y carga', 'Packing and loading', '', ''),
			array(8, 'in_situ', -1, -1, 'pendiente', false, 'Montaje e instalación', 'Build-up and installation', '', ''),
			array(9, 'in_situ', 0, 0, 'pendiente', true, 'Recorrido final y entrega del stand', 'Final walkthrough and handover', '', ''),
		);
		$stTxt = array('hecho' => array('Hecho', 'Done', '#c8e6c9', '#1b5e20'), 'en_curso' => array('En curso', 'In progress', '#ffe082', '#6d4c00'), 'pendiente' => array('Pendiente', 'Upcoming', '#e0e0e0', '#333'));
		$circle = function ($m, $color, $size) {
			$done = $m[4] === 'hecho';
			$ring = $m[4] === 'en_curso' ? 'box-shadow:0 0 0 3px rgba(255,196,0,.75);' : ($m[5] ? 'box-shadow:0 0 0 2px #fff,0 0 0 4px #d97800;' : '');
			$inner = $size - 6;
			return "<div style='display:inline-block;width:{$inner}px;height:{$inner}px;line-height:{$inner}px;border:3px solid $color;border-radius:50%;background:" . ($done ? $color : '#fff') . ";color:" . ($done ? '#fff' : $color) . ";font:bold 11px Arial,sans-serif;text-align:center;$ring'>" . $m[0] . "</div>";
		};
		$wCol = 44; $wLab = 84;
		$todayBorder = 'border-left:2px dashed #e53935;';

		// Resumen, como las fichas de arriba del panel
		$chip = function ($k, $v, $warn = false) {
			return "<td style='padding:4px;' valign='top'><div style='background:" . ($warn ? '#fff3e0' : '#f4f1e8') . ";border-radius:10px;padding:8px 10px;font-size:12px;line-height:1.35;color:" . ($warn ? '#8a4b00' : '#333') . ";'>"
				. "<span style='display:block;font-size:10px;text-transform:uppercase;letter-spacing:.04em;color:#777;'>$k</span>$v</div></td>";
		};
		$h = "<div style='margin:26px 0 0;padding:18px 14px;border:1px solid #e6e1d4;border-radius:12px;background:#fffdf8;'>"
			. "<p style='margin:0 0 2px;font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:#b35c00;font-weight:bold;'>Ejemplo &middot; Example</p>"
			. "<p style='margin:0 0 4px;font-size:18px;font-weight:bold;color:#222;'>Cronograma del proyecto <span style='color:#888;font-weight:normal;font-size:15px;'>&middot; Project schedule</span></p>"
			. "<p style='margin:0 0 12px;font-size:12px;color:#777;'>Así verás el avance de tu proyecto en tu panel. &middot; This is how you will follow your project in your panel.</p>"
			. "<table role='presentation' cellpadding='0' cellspacing='0' border='0' width='100%' style='border-collapse:separate;margin:0 0 12px;'><tr>"
			. $chip('Próximo hito &middot; Next', '<strong>6</strong> Premontaje en taller<br><span style="color:#777;">Workshop pre-assembly</span>')
			. $chip('Tu aprobación &middot; Your approval', '<strong>2</strong> pendientes<br><span style="color:#a0661c;">2 pending</span>', true)
			. $chip('Feria &middot; Show', '<strong>28</strong> días para la feria<br><span style="color:#777;">28 days to the show</span>')
			. "</tr></table>";

		// Rejilla: carriles × semanas
		$g = "<table role='presentation' cellpadding='0' cellspacing='0' border='0' width='100%' style='min-width:" . ($wLab + $wCol * count($cols)) . "px;border-collapse:collapse;background:#fff;border:1px solid #e6e1d4;font-family:Arial,sans-serif;'>";
		$g .= "<tr><td width='$wLab' style='padding:6px 8px 0;font-size:10px;color:#888;line-height:1.2;' valign='bottom'>&nbsp;</td>";
		foreach ($cols as $c) {
			$g .= "<td width='$wCol' style='padding:6px 0 0 3px;font-size:10px;font-weight:bold;color:#e53935;" . ($c === $todayCol ? $todayBorder : '') . "' valign='bottom'>" . ($c === $todayCol ? 'HOY<br>TODAY' : '&nbsp;') . "</td>";
		}
		$g .= "</tr><tr><td style='padding:2px 8px 6px;font-size:10px;color:#888;line-height:1.2;border-bottom:1px solid #eee;'>Semanas antes de la feria<br>Weeks before the show</td>";
		foreach ($cols as $c) {
			$g .= "<td align='center' style='padding:2px 0 6px;font-size:11px;color:#888;border-bottom:1px solid #eee;" . ($c === $todayCol ? $todayBorder : 'border-left:1px solid #eee;') . "'>" . ($c === 0 ? '<strong style="color:#2e7d32;">Feria<br>Show</strong>' : '&minus;' . abs($c)) . "</td>";
		}
		$g .= "</tr>";
		foreach ($lanes as $lk => $ln) {
			$color = $ln[0]; $line = $mix($color, .25); $barSoft = $mix($color, .45);
			$g .= "<tr><td style='padding:6px 8px;border-bottom:1px solid #f0ede4;line-height:1.15;'><span style='font-size:10px;font-weight:bold;text-transform:uppercase;letter-spacing:.04em;color:$color;'>" . $ln[1] . "</span><br><span style='font-size:9px;color:#999;'>" . $ln[2] . "</span></td>";
			foreach ($cols as $c) {
				$cell = "<div style='height:2px;line-height:2px;font-size:0;background:$line;'>&nbsp;</div>";
				foreach ($ms as $m) {
					if ($m[1] !== $lk || $c < $m[2] || $c > $m[3]) continue;
					if ($m[2] === $m[3]) { // hito puntual: línea · círculo · línea
						$seg = "<div style='height:2px;line-height:2px;font-size:0;background:$line;'>&nbsp;</div>";
						$cell = "<table role='presentation' cellpadding='0' cellspacing='0' border='0' width='100%'><tr><td valign='middle'>$seg</td><td width='22' align='center' valign='middle'>" . $circle($m, $color, 22) . "</td><td valign='middle'>$seg</td></tr></table>";
					} else { // barra de varios días, un tramo por columna
						$first = $c === $m[2]; $last = $c === $m[3];
						$bg = $m[4] === 'hecho' ? $color : $barSoft;
						$rad = ($first ? '7px' : '0') . ' ' . ($last ? '7px' : '0') . ' ' . ($last ? '7px' : '0') . ' ' . ($first ? '7px' : '0');
						$mid = (int) floor(($m[2] + $m[3]) / 2) === $c;
						$cell = "<div style='height:14px;line-height:14px;background:$bg;border-radius:$rad;margin:0 " . ($last ? '3px' : '0') . " 0 " . ($first ? '3px' : '0') . ";text-align:center;font:bold 10px Arial,sans-serif;color:#5a4200;" . ($m[4] === 'en_curso' ? 'border-top:2px solid #ffc400;border-bottom:2px solid #ffc400;' . ($first ? 'border-left:2px solid #ffc400;' : '') . ($last ? 'border-right:2px solid #ffc400;' : '') : '') . "'>" . ($mid ? $m[0] : '&nbsp;') . "</div>";
					}
				}
				$g .= "<td height='34' valign='middle' style='padding:0;border-bottom:1px solid #f0ede4;" . ($c === $todayCol ? $todayBorder : '') . "'>$cell</td>";
			}
			$g .= "</tr>";
		}
		$g .= "</table>";
		// La rejilla ocupa todo el ancho de la caja (~530 px) con un mínimo de 480 px; en el móvil, el
		// cliente de correo la escala o la desplaza.
		$h .= "<div style='overflow-x:auto;'>" . $g . "</div>";

		// Leyenda de símbolos
		$h .= "<p style='margin:10px 0 6px;font-size:11px;color:#555;line-height:1.8;'>"
			. "<span style='display:inline-block;width:8px;height:8px;border:2px solid #555;background:#555;border-radius:50%;vertical-align:middle;'></span> Hecho &middot; Done &nbsp;&nbsp; "
			. "<span style='display:inline-block;width:8px;height:8px;border:2px solid #555;background:#fff;border-radius:50%;box-shadow:0 0 0 2px rgba(255,196,0,.75);vertical-align:middle;'></span> En curso &middot; In progress &nbsp;&nbsp; "
			. "<span style='display:inline-block;width:8px;height:8px;border:2px solid #555;background:#fff;border-radius:50%;vertical-align:middle;'></span> Pendiente &middot; Upcoming &nbsp;&nbsp; "
			. "<span style='color:#d97800;'>&#9733;</span> Tu revisión o aprobación &middot; Your review or approval</p>";

		// Lista de hitos (en el panel, el detalle sale en el tooltip)
		$h .= "<table role='presentation' cellpadding='0' cellspacing='0' border='0' width='100%' style='border-collapse:collapse;font-family:Arial,sans-serif;'>";
		foreach ($ms as $m) {
			$color = $lanes[$m[1]][0]; $st = $stTxt[$m[4]];
			$star = $m[5] ? " <span style='color:#d97800;' title='Tu aprobación'>&#9733;</span>" : '';
			$det = $m[8] !== '' ? "<br><span style='font-size:12px;color:#555;'>" . $m[8] . "</span><br><span style='font-size:12px;color:#999;'>" . $m[9] . "</span>" : '';
			$hl = $m[0] === 6 ? 'background:#fff8e1;' : '';
			$g2 = $m[2] === $m[3] ? ($m[2] === 0 ? 'Feria / Show' : '&minus;' . abs($m[2]) . ' sem.') : '&minus;' . abs($m[2]) . ' a &minus;' . abs($m[3]) . ' sem.';
			$h .= "<tr style='$hl'><td width='30' valign='top' style='padding:7px 4px;border-bottom:1px solid #eee;'>" . $circle($m, $color, 22) . "</td>"
				. "<td valign='top' style='padding:7px 6px;border-bottom:1px solid #eee;font-size:13px;line-height:1.35;'><strong style='color:#222;'>" . $m[6] . "</strong>$star<br><span style='color:#888;'>" . $m[7] . "</span>$det</td>"
				. "<td width='86' valign='top' align='right' style='padding:7px 4px;border-bottom:1px solid #eee;font-size:11px;color:#777;white-space:nowrap;'>$g2<br><span style='display:inline-block;margin-top:3px;padding:1px 7px;border-radius:999px;background:" . $st[2] . ";color:" . $st[3] . ";font-weight:bold;'>" . $st[0] . "</span><br><span style='color:#999;'>" . $st[1] . "</span></td></tr>";
		}
		$h .= "</table>"
			. "<p style='margin:10px 0 0;font-size:11px;color:#888;'>Datos de ejemplo. En tu panel, cada hito lleva sus fechas, su explicación y, cuando procede, fotos o vídeo; y puedes imprimirlo o añadirlo a tu calendario. &middot; Sample data. In your panel each milestone has its dates, an explanation and, where relevant, photos or video; you can print it or add it to your calendar.</p>"
			. "</div>";
		return $h;
	};
	$ack_signature = 'El equipo de Standarte &middot; The Standarte Team<br>info@standarte.es | +34 637 894 819';

	$email_html = "
	<!DOCTYPE html>
	<html>
	<head>
		<meta charset='utf-8'>
		<title>" . htmlspecialchars($ack_subject, ENT_QUOTES, 'UTF-8') . "</title>
	</head>
	<body style='font-family: Arial, sans-serif; font-size: 16px; color: #2b303a; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f8f9fa;'>
		<div style='background-color: #292f35; padding: 25px; text-align: center; border-radius: 8px 8px 0 0;'>
			<img src='https://standarte.es/img/logo_blnaco.png' width='180' height='28' alt='Standarte' style='width:180px;height:auto;border:0;display:inline-block;'>
		</div>
		<div style='padding: 30px 20px; background-color: #ffffff; border: 1px solid #e9ecef; border-top: none; border-radius: 0 0 8px 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.03);'>
			" . $ack_render($ack_es) . "
			<hr style='border:0;border-top:1px solid #e9ecef;margin:24px 0;'>
			" . $ack_render($ack_en) . "
			" . $ack_timeline() . "
			<p style='margin-top: 26px; border-top: 1px dotted #dee2e6; padding-top: 18px;'>" . $ack_signature . "</p>
		</div>
		<div style='margin-top: 20px; text-align: center; font-size: 12px; color: #6c757d;'>
			<p>" . $pie_email . "</p>
		</div>
	</body>
	</html>";

	// Enviar correo vía SMTP premium (con fallback a mail nativo si falla)
	$smtp_sent = false;
	try {
		require_once __DIR__ . '/email_campaing/mailer.php';
		$smtpConfig = require_once __DIR__ . '/email_campaing/config.php';
		$smtp_sent = campaign_send_mail($smtpConfig, $form_email, $ack_subject, $email_html);
	} catch (Exception $e) {
		$smtp_sent = false;
	}

	if (!$smtp_sent) {
		$headers = 'MIME-Version: 1.0' . "\r\n";
		$headers .= 'Content-type: text/html; charset=UTF-8' . "\r\n";
		$headers .= "From: Standarte <info@standarte.es>\r\n";
		$headers .= "Reply-To: info@standarte.es\r\n";
		@mail($form_email, $ack_subject, $email_html, $headers);
	}
	/*____________________FIN SCRIPT MAIL________________________*/

	/*____________________AVISO INMEDIATO AL EQUIPO (cada solicitud)________________________*/
	// Se envía SIEMPRE al recibir el formulario, sin depender de que el lead pulse
	// Sí/No en el email de filtro. Por SMTP firmado (DKIM); si fallara, mail() como
	// último recurso (el aviso va a info@standarte.es, buzón del propio OVH).
	/* ---------- Archivos adjuntos del paso 4 (planos, fotos, briefing) ----------
	 * Llegan como form_archivos[]. No se guardan en disco: se leen y se adjuntan al
	 * aviso interno, que es donde los necesita el equipo para presupuestar.
	 *
	 * Se valida en servidor aunque el navegador ya filtre: la extensión contra una
	 * lista blanca (nada de ejecutables ni scripts), el tamaño por fichero y el total,
	 * y el número de ficheros. El nombre se sanea porque viaja a una cabecera MIME.  */
	$attachments = array();
	$attach_names = array();
	$attach_skipped = array();
	$ATTACH_MAX_FILES = 5;
	$ATTACH_MAX_BYTES = 8 * 1024 * 1024;   // por fichero
	$ATTACH_MAX_TOTAL = 20 * 1024 * 1024;  // suma de todos
	$ATTACH_EXT = array('pdf','jpg','jpeg','png','webp','avif','gif','dwg','dxf','zip','doc','docx','xls','xlsx','ppt','pptx','ai','psd','svg','txt');
	if (!empty($_FILES['form_archivos']) && is_array($_FILES['form_archivos']['name'])) {
		$total = 0;
		$count = count($_FILES['form_archivos']['name']);
		for ($i = 0; $i < $count; $i++) {
			if (count($attachments) >= $ATTACH_MAX_FILES) { $attach_skipped[] = 'límite de ' . $ATTACH_MAX_FILES . ' archivos'; break; }
			if ((int) $_FILES['form_archivos']['error'][$i] !== UPLOAD_ERR_OK) { continue; }
			$tmp  = $_FILES['form_archivos']['tmp_name'][$i];
			$size = (int) $_FILES['form_archivos']['size'][$i];
			$raw  = (string) $_FILES['form_archivos']['name'][$i];
			if (!is_uploaded_file($tmp)) { continue; }
			$ext = strtolower(pathinfo($raw, PATHINFO_EXTENSION));
			if (!in_array($ext, $ATTACH_EXT, true)) { $attach_skipped[] = $raw . ' (tipo no admitido)'; continue; }
			if ($size <= 0 || $size > $ATTACH_MAX_BYTES) { $attach_skipped[] = $raw . ' (supera 8 MB)'; continue; }
			if ($total + $size > $ATTACH_MAX_TOTAL) { $attach_skipped[] = $raw . ' (se supera el total de 20 MB)'; continue; }
			$data = @file_get_contents($tmp);
			if ($data === false) { continue; }
			// Nombre saneado: sin rutas ni caracteres que rompan la cabecera MIME.
			$safe = preg_replace('/[^\w.\- ]+/u', '_', basename($raw));
			if ($safe === '' || $safe === null) { $safe = 'adjunto.' . $ext; }
			$attachments[] = array('name' => $safe, 'type' => 'application/octet-stream', 'data' => $data);
			$attach_names[] = $safe . ' (' . round($size / 1024) . ' KB)';
			$total += $size;
		}
	}
	$attach_row = '';
	if (!empty($attach_names) || !empty($attach_skipped)) {
		$txt = !empty($attach_names) ? htmlspecialchars(implode(', ', $attach_names), ENT_QUOTES, 'UTF-8') : '&mdash;';
		if (!empty($attach_skipped)) {
			$txt .= "<div style='color:#b3261e;font-size:13px;margin-top:4px;'>No adjuntados: " . htmlspecialchars(implode('; ', $attach_skipped), ENT_QUOTES, 'UTF-8') . '</div>';
		}
		$attach_row = "<tr><td style='padding:8px;border-bottom:1px solid #eee;font-weight:bold;'>Archivos:</td><td style='padding:8px;border-bottom:1px solid #eee;'>" . $txt . "</td></tr>";
	}

	// Fechas del evento elegido (17/12/2026, petición del usuario: sustituyen a la fila
	// «Localización», que el formulario no envía y llegaba siempre vacía). Salen del
	// catálogo que genera el build (data/fairs.json, la misma fuente que las fichas): por
	// el slug que reconoce el formulario o, si no llega, por el nombre exacto. Si el
	// nombre del catálogo no es lo que escribió el cliente, se dice cuál se ha tomado.
	$fechas_html = '&mdash; <span style="color:#888;">(feria no reconocida en el cat&aacute;logo)</span>';
	$fairs_catalog = array();
	$fairs_file = __DIR__ . '/data/fairs.json';
	if (is_readable($fairs_file)) {
		$fairs_raw = json_decode((string)file_get_contents($fairs_file), true);
		if (is_array($fairs_raw)) { $fairs_catalog = $fairs_raw; }
	}
	$fair_hit = null;
	if (preg_match('/^[a-z0-9-]{3,80}$/', $form_feria_slug)) {
		foreach ($fairs_catalog as $fc) { if (isset($fc['slug']) && $fc['slug'] === $form_feria_slug) { $fair_hit = $fc; break; } }
	}
	if ($fair_hit === null && $form_feria !== '') {
		$typed = mb_strtolower(trim($form_feria), 'UTF-8');
		foreach ($fairs_catalog as $fc) { if (isset($fc['name']) && mb_strtolower($fc['name'], 'UTF-8') === $typed) { $fair_hit = $fc; break; } }
	}
	if ($fair_hit !== null) {
		$fechas_html = !empty($fair_hit['dates'])
			? '<strong>' . htmlspecialchars($fair_hit['dates'], ENT_QUOTES, 'UTF-8') . '</strong>'
			: '&mdash; <span style="color:#888;">(sin fechas publicadas de la pr&oacute;xima edici&oacute;n)</span>';
		$hit_label = $fair_hit['name'] . (!empty($fair_hit['city']) ? ' (' . $fair_hit['city'] . ')' : '');
		if (mb_strtolower(trim($form_feria), 'UTF-8') !== mb_strtolower($fair_hit['name'], 'UTF-8')) {
			$fechas_html .= "<div style='color:#888;font-size:13px;'>Seg&uacute;n el cat&aacute;logo: " . htmlspecialchars($hit_label, ENT_QUOTES, 'UTF-8') . '</div>';
		}
	}

	$admin_notify_subject = 'NUEVA SOLICITUD WEB - ' . $form_feria . ' - ' . $form_empresa;
	$admin_notify_html = "<!DOCTYPE html><html><head><meta charset='utf-8'></head>"
		. "<body style='font-family:Arial,sans-serif;font-size:15px;color:#333;line-height:1.6;max-width:600px;margin:0 auto;padding:20px;'>"
		. "<div style='background:#292f35;color:#ffc800;padding:18px;text-align:center;font-weight:bold;border-radius:6px 6px 0 0;'>NUEVA SOLICITUD DESDE LA WEB</div>"
		. "<div style='padding:20px;border:1px solid #ddd;border-top:none;border-radius:0 0 6px 6px;'>"
		. "<table style='width:100%;border-collapse:collapse;'>"
		. "<tr><td style='padding:8px;border-bottom:1px solid #eee;font-weight:bold;width:35%;'>Nombre:</td><td style='padding:8px;border-bottom:1px solid #eee;'>" . htmlspecialchars($form_nombre) . "</td></tr>"
		. "<tr><td style='padding:8px;border-bottom:1px solid #eee;font-weight:bold;'>Empresa:</td><td style='padding:8px;border-bottom:1px solid #eee;'>" . htmlspecialchars($form_empresa) . "</td></tr>"
		. "<tr><td style='padding:8px;border-bottom:1px solid #eee;font-weight:bold;'>Email:</td><td style='padding:8px;border-bottom:1px solid #eee;'><a href='mailto:" . htmlspecialchars($form_email) . "'>" . htmlspecialchars($form_email) . "</a></td></tr>"
		. "<tr><td style='padding:8px;border-bottom:1px solid #eee;font-weight:bold;'>Tel&eacute;fono:</td><td style='padding:8px;border-bottom:1px solid #eee;'>" . htmlspecialchars($form_tlf) . "</td></tr>"
		. "<tr><td style='padding:8px;border-bottom:1px solid #eee;font-weight:bold;'>Feria:</td><td style='padding:8px;border-bottom:1px solid #eee;'>" . htmlspecialchars($form_feria) . "</td></tr>"
		. "<tr><td style='padding:8px;border-bottom:1px solid #eee;font-weight:bold;'>Fechas del evento:</td><td style='padding:8px;border-bottom:1px solid #eee;'>" . $fechas_html . "</td></tr>"
		. "<tr><td style='padding:8px;border-bottom:1px solid #eee;font-weight:bold;'>Fecha l&iacute;mite para el presupuesto:</td><td style='padding:8px;border-bottom:1px solid #eee;'>" . ($fecha_limite_txt !== '' ? "<strong style='color:#b3261e;'>" . htmlspecialchars($fecha_limite_txt, ENT_QUOTES, 'UTF-8') . '</strong> (' . htmlspecialchars($fecha_limite_dias, ENT_QUOTES, 'UTF-8') . ')' : "&mdash; <span style='color:#888;'>(no indicada)</span>") . "</td></tr>"
		. "<tr><td style='padding:8px;border-bottom:1px solid #eee;font-weight:bold;'>Metros:</td><td style='padding:8px;border-bottom:1px solid #eee;'>" . htmlspecialchars($form_metros) . " m&sup2;</td></tr>"
		. "<tr><td style='padding:8px;border-bottom:1px solid #eee;font-weight:bold;'>Descripci&oacute;n:</td><td style='padding:8px;border-bottom:1px solid #eee;'>" . nl2br(htmlspecialchars($form_descripcion)) . "</td></tr>"
		. "<tr><td style='padding:8px;border-bottom:1px solid #eee;font-weight:bold;'>Otras ferias (sinergia):</td><td style='padding:8px;border-bottom:1px solid #eee;'>" . ($form_sinergia !== '' ? htmlspecialchars($form_sinergia) : '&mdash;') . "</td></tr>"
		. $attach_row
		. "</table>"
		. "<p style='margin-top:18px;font-size:13px;color:#777;'>Aviso autom&aacute;tico al recibir el formulario. El lead tambi&eacute;n queda guardado en Supabase (id " . (int)$inserted_id . ").</p>"
		. "</div></body></html>";
	try {
		if (!function_exists('campaign_send_smtp')) { require_once __DIR__ . '/email_campaing/mailer.php'; }
		$notifyConfig = require __DIR__ . '/email_campaing/config.php';
		$notifyConfig['from_name'] = 'Standarte Leads';
		campaign_send_smtp($notifyConfig, 'info@standarte.es', $admin_notify_subject, $admin_notify_html, $attachments);
	} catch (Exception $e) {
		$notify_headers = "MIME-Version: 1.0\r\nContent-type: text/html; charset=UTF-8\r\nFrom: Standarte Leads <info@standarte.es>\r\nReply-To: " . $form_email . "\r\n";
		@mail('info@standarte.es', $admin_notify_subject, $admin_notify_html, $notify_headers);
	}
	/*____________________FIN AVISO EQUIPO________________________*/

	$output['error'] = 'success';
	$output['msg']   = $mail_text['success']; 

}
    echo json_encode($output);
