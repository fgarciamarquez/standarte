<?php
/*
 * Recordatorio DIARIO de datos de facturación tras aprobar con oferta (01/12/2026).
 *
 * Decisión del usuario: cuando un cliente acepta el presupuesto y no deja sus datos para
 * las facturas y el contrato, el sistema le recuerda cada día que el acuerdo de descuento
 * por pronta decisión no tendrá efecto hasta que complete los datos que faltan.
 *
 * A quién: proyectos APROBADOS CON OFERTA (approved_with_offer, descuento > 0), sin
 * contrato emitido (contract_code vacío: si el contrato ya salió, ya se firmó con lo que
 * había —caso 31C— y el aviso no tiene sentido), no paralizados, no pagados, no demo, con
 * email de cliente y con los datos de facturación INCOMPLETOS. Completos = la regla de la
 * página (ProjectPresentation.svelte, billingDone): razón social, CIF y dirección.
 *
 * Cuándo: lo dispara billing_reminder.yml a las 07:13 y 08:13 UTC; actúa desde las 09:00
 * de Madrid. Uno al día como mucho (billing_reminder_sent_at, en fecha de Madrid) y nunca
 * el mismo día de la aprobación. Para en cuanto los datos están completos o se emite el
 * contrato. ?force=1 salta la ventana horaria; ?dry=1 lista sin enviar ni anotar nada.
 */
header('Content-Type: text/plain; charset=utf-8');
if (!isset($_GET['token']) || $_GET['token'] !== 'TKN-factura-7c3e91d24a') { http_response_code(403); die('forbidden'); }

date_default_timezone_set('Europe/Madrid');
$force = isset($_GET['force']) && $_GET['force'] === '1';
$dry = isset($_GET['dry']) && $_GET['dry'] === '1';
/* Ventana 09:00-21:00 de Madrid: GitHub lanza los crones con horas de retraso y a veces
 * de madrugada; fuera de la ventana no se manda nada (02/12/2026). */
if (!$force && !$dry && ((int) date('G') < 9 || (int) date('G') >= 21)) { die('fuera de ventana (Madrid ' . date('H:i') . "), nada que hacer\n"); }

require_once __DIR__ . '/../supabase-config.php';
require_once __DIR__ . '/client_projects_lib.php';
require_once __DIR__ . '/email_campaing/mailer.php';

$today = date('Y-m-d');
$rows = cpx_rows('client_projects?select=id,ref,title_es,title_en,client_name,client_email,access_token,approved_at,approved_lang,discount_amount,discount_deadline,'
	. 'billing_company,billing_cif,billing_address,billing_reminder_sent_at,billing_reminder_count'
	. '&approved=is.true&approved_with_offer=is.true&discount_amount=gt.0&is_demo=not.is.true&paused=not.is.true&paid=not.is.true&contract_code=is.null');

$madridDay = function ($ts) { return $ts ? date('Y-m-d', strtotime($ts)) : ''; };
$h = function ($x) { return htmlspecialchars((string) $x, ENT_QUOTES, 'UTF-8'); };
function cf_eur_es($n) { return number_format((float) $n, ((float) $n == round($n) ? 0 : 2), ',', '.') . ' €'; }
function cf_eur_en($n) { return '€' . number_format((float) $n, ((float) $n == round($n) ? 0 : 2), '.', ','); }
/* Lo que se le descontó al aprobar: la misma regla que la página y el contrato (entero hasta
 * la fecha límite, 1.000 € menos por semana empezada después; congelado al aprobar). */
function cf_discount($p) {
	$a = (float) $p['discount_amount'];
	$dl = !empty($p['discount_deadline']) ? strtotime($p['discount_deadline'] . ' 23:59:59') : null;
	$ts = !empty($p['approved_at']) ? strtotime($p['approved_at']) : time();
	return (!$dl || $ts <= $dl) ? $a : max(0.0, $a - 1000.0 * ceil(($ts - $dl) / 604800.0));
}

$sentCount = 0; $seen = 0;
foreach ($rows as $p) {
	$missEs = array(); $missEn = array();
	if (trim((string) $p['billing_company']) === '') { $missEs[] = 'razón social'; $missEn[] = 'company name'; }
	if (trim((string) $p['billing_cif']) === '') { $missEs[] = 'CIF / NIF'; $missEn[] = 'tax ID (VAT number)'; }
	if (trim((string) $p['billing_address']) === '') { $missEs[] = 'dirección'; $missEn[] = 'address'; }
	if (!$missEs) continue;                                                     // datos completos: nada que recordar
	$seen++;
	$ref = $p['ref'];
	if ($madridDay($p['approved_at']) === $today) { echo "$ref: aprobado hoy, el primer aviso sale mañana\n"; continue; }
	if ($madridDay($p['billing_reminder_sent_at']) === $today) { echo "$ref: ya avisado hoy\n"; continue; }
	$to = cpx_emails(isset($p['client_email']) ? $p['client_email'] : '');
	if (!$to) { echo "$ref: sin email de cliente, omitido\n"; continue; }
	$disc = cf_discount($p);
	if ($disc <= 0) { echo "$ref: la oferta no llegó a aplicarse al aprobar, omitido\n"; continue; }

	$titleEs = !empty($p['title_es']) ? $p['title_es'] : $ref;
	$titleEn = !empty($p['title_en']) ? $p['title_en'] : $titleEs;
	$url = 'https://standarte.es/proyecto?t=' . $p['access_token'];
	$apEs = date('d/m/Y', strtotime($p['approved_at']));
	$apEn = date('F j, Y', strtotime($p['approved_at']));
	$listEs = implode(', ', $missEs); $listEn = implode(', ', $missEn);
	$subject = 'Faltan sus datos de facturación / Your billing details are missing — ' . $ref;

	$es = "<p style='margin:0 0 14px;text-align:left;'>Gracias por aprobar su proyecto <strong>" . $h($titleEs) . "</strong> (" . $h($ref) . ") el $apEs con la oferta por pronta decisión, que le supone un ahorro de <strong>" . cf_eur_es($disc) . "</strong>.</p>"
		. "<p style='margin:0 0 14px;text-align:left;'>Para emitir el contrato y las facturas necesitamos sus datos de facturación, y todavía faltan: <strong>" . $h($listEs) . "</strong>.</p>"
		. "<p style='margin:0 0 14px;text-align:left;padding:12px 14px;background:#fdecea;border-left:4px solid #c62828;color:#8a1c1c;'><strong>Le recordamos que el acuerdo de descuento por pronta decisión no tendrá efecto hasta que complete los datos que faltan.</strong></p>"
		. "<p style='margin:0 0 18px;text-align:left;'>Puede completarlos en un minuto en su zona privada del proyecto, en el apartado «Datos para la factura». Le enviaremos este recordatorio cada día hasta que estén completos.</p>";
	$en = "<p style='margin:0 0 14px;text-align:left;color:#555;'>Thank you for approving your project <strong>" . $h($titleEn) . "</strong> (" . $h($ref) . ") on $apEn with the early-decision offer, which saves you <strong>" . cf_eur_en($disc) . "</strong>.</p>"
		. "<p style='margin:0 0 14px;text-align:left;color:#555;'>To issue the contract and the invoices we need your billing details, and the following are still missing: <strong>" . $h($listEn) . "</strong>.</p>"
		. "<p style='margin:0 0 14px;text-align:left;padding:12px 14px;background:#fdecea;border-left:4px solid #c62828;color:#8a1c1c;'><strong>Please note that the early-decision discount agreement will not take effect until the missing details are completed.</strong></p>"
		. "<p style='margin:0 0 18px;text-align:left;color:#555;'>You can complete them in a minute in your private project area, under “Billing details”. We will send you this reminder every day until they are complete.</p>";
	/* Primero el idioma en que aprobó (el del contrato), después el otro. */
	$body = (isset($p['approved_lang']) && $p['approved_lang'] === 'en') ? $en . "<hr style='border:0;border-top:1px solid #ddd;margin:18px 0;'>" . $es : $es . "<hr style='border:0;border-top:1px solid #ddd;margin:18px 0;'>" . $en;
	$html = "<!DOCTYPE html><html><head><meta charset='utf-8'></head>"
		. "<body style='font-family:Arial,sans-serif;font-size:15px;color:#222;line-height:1.6;max-width:600px;margin:0 auto;padding:20px;'>"
		. $body
		. "<p style='text-align:center;margin:20px 0 0;'><a href='" . $h($url) . "' style='display:inline-block;background:#1b1b1a;color:#fff;padding:12px 24px;border-radius:6px;text-decoration:none;font-family:monospace;'>Completar mis datos / Complete my details</a></p>"
		. "<p style='margin:28px 0 0;text-align:left;'>Un cordial saludo,<br>Best regards,<br><strong>Equipo de Standarte / The Standarte team</strong></p>"
		. "<p style='text-align:center;font-size:12px;color:#888;margin-top:24px;'>Mensaje automatizado del sistema de gestión de proyectos de Standarte.<br>Automated message from Standarte's project management system.<br><a href='https://standarte.es' style='color:#888;text-decoration:none;'>https://standarte.es</a></p>"
		. "</body></html>";

	/* La salida acaba en el registro de GitHub Actions, que es PÚBLICO (repo público): nunca
	 * se imprimen direcciones de correo, solo la referencia y cuántos destinatarios. */
	if ($dry) { echo "$ref: SE AVISARÍA a " . count($to) . " destinatario(s) (faltan: $listEs; avisos previos: " . (int) $p['billing_reminder_count'] . ")\n"; continue; }

	$sent = false;
	try {
		$cfg = require __DIR__ . '/email_campaing/config.php';
		$sent = cpx_send_each($cfg, $to, $subject, $html);
	} catch (Exception $e) { $sent = false; }
	if (!$sent) {
		$sent = @mail(implode(', ', $to), $subject, chunk_split(base64_encode($html)), "MIME-Version: 1.0\r\nContent-type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\nFrom: Standarte <info@standarte.es>\r\n");
	}
	if ($sent) {
		cpx_sb('PATCH', 'client_projects?id=eq.' . urlencode($p['id']), array('billing_reminder_sent_at' => date('c'), 'billing_reminder_count' => (int) $p['billing_reminder_count'] + 1));
		$sentCount++;
		echo "$ref: aviso enviado a " . count($to) . " destinatario(s) (faltan: $listEs)\n";
	} else {
		echo "$ref: ERROR al enviar (" . count($to) . " destinatario(s))\n";
	}
}
echo "hecho: $sentCount aviso(s) de $seen proyecto(s) con datos incompletos\n";
