<?php
/*
 * PRESUPUESTO FORMAL EN PDF de un proyecto de cliente (01/12/2026).
 *
 * Motivo: un cliente (Fincantieri) pidió «con urgencia el presupuesto con filas detalladas
 * individuales». La página del proyecto sigue siendo la vista principal; esto añade un
 * documento con el membrete de Standarte que el cliente puede descargar, guardar o
 * reenviar a su departamento de compras.
 *
 * Acceso: GET ?t=<token>&lang=es|en. El token es el mismo secreto que abre la página del
 * proyecto, así que quien puede ver el presupuesto puede descargarlo; sin token válido no
 * hay documento. No guarda nada, no envía nada y no cuenta como visita.
 *
 * Cifras: MISMA regla que la página (ProjectPresentation.svelte) y que el contrato:
 *  - cuentan las partidas fijas y las opcionales ACTIVADAS (cpx_item_counts); las
 *    opcionales desactivadas se listan aparte, «no incluidas», con su importe;
 *  - descuento por pronta decisión: entero hasta la fecha límite y después 1.000 € menos
 *    por semana empezada; con el proyecto aprobado, el que quedó congelado al aprobar;
 *  - base = subtotal − descuento; IVA e IRPF con los tipos del proyecto (0 = no se pintan).
 */
require_once __DIR__ . '/../supabase-config.php';
require_once __DIR__ . '/client_projects_lib.php';
require_once __DIR__ . '/invoice_lib.php';    // FPDF, StandarteInvoicePdf (t, Fit, Line1), cpx_money, payment_lib

function pq_fail($code, $msg) { http_response_code($code); header('Content-Type: text/plain; charset=utf-8'); die($msg . "\n"); }

$token = isset($_GET['t']) && is_string($_GET['t']) ? trim($_GET['t']) : '';
if (!preg_match('/^[a-f0-9]{20,64}$/', $token)) pq_fail(400, 'solicitud incorrecta');
$rows = cpx_rows('client_projects?access_token=eq.' . urlencode($token) . '&select=*&limit=1');
if (empty($rows[0]['id'])) pq_fail(404, 'no encontrado');
$p = $rows[0];
$L = (isset($_GET['lang']) && $_GET['lang'] === 'en') ? 'en' : ((isset($_GET['lang']) && $_GET['lang'] === 'es') ? 'es' : (!empty($p['approved']) && $p['approved_lang'] === 'en' ? 'en' : 'es'));

$items = cpx_rows('client_project_budget_items?project_id=eq.' . urlencode($p['id']) . '&select=concept_es,concept_en,amount,is_optional,is_active,sort_order&order=sort_order.asc,id.asc');

/* ---------- Textos ---------- */
$T = $L === 'en' ? array(
	'doc' => 'QUOTATION', 'number' => 'Quotation no.: %s', 'date' => 'Date of issue: %s', 'valid' => 'Valid until: %s',
	'client' => 'Client', 'project' => 'Project', 'th_n' => '#', 'th_concept' => 'Description', 'th_amount' => 'Amount',
	'included' => 'Included', 'subtotal' => 'Subtotal', 'disc_default' => 'Early-decision discount', 'disc_until' => 'until %s',
	'base' => 'Taxable base', 'iva' => 'VAT (%s%%)', 'irpf' => 'Personal income tax withholding (−%s%%)', 'total' => 'TOTAL',
	'opt_on' => '(optional, included)', 'options' => 'Optional items (not included in the total)', 'opt_note' => 'They can be added when approving the quote.',
	'desc' => 'Description', 'inc' => 'Included', 'exc' => 'Not included', 'pay' => 'Payment terms',
	'pay_single' => 'Single payment of 100% in advance, by bank transfer.', 'pay_two' => '%s%% advance payment and %s%% on delivery of the project, by bank transfer.',
	'accept' => 'This quotation must be accepted through the Standarte online platform, from your private project area, before its expiry date', 'accept_until' => ' (%s)',
	'approved' => 'Quote approved on %s.', 'online' => 'This quotation reflects the project as of its date of issue. The current version is always available in your private project area at standarte.es.',
	'issuer_id' => 'Tax ID: 34779359R', 'page' => 'Page %d of %s', 'ref_none' => '—',
	'fname' => 'Quotation'
) : array(
	'doc' => 'PRESUPUESTO', 'number' => 'Presupuesto n.º: %s', 'date' => 'Fecha de emisión: %s', 'valid' => 'Válido hasta: %s',
	'client' => 'Cliente', 'project' => 'Proyecto', 'th_n' => 'N.º', 'th_concept' => 'Concepto', 'th_amount' => 'Importe',
	'included' => 'Incluido', 'subtotal' => 'Subtotal', 'disc_default' => 'Descuento por pronta decisión', 'disc_until' => 'hasta el %s',
	'base' => 'Base imponible', 'iva' => 'IVA (%s %%)', 'irpf' => 'Retención IRPF (−%s %%)', 'total' => 'TOTAL',
	'opt_on' => '(opcional, incluida)', 'options' => 'Partidas opcionales (no incluidas en el total)', 'opt_note' => 'Se pueden añadir al aprobar el presupuesto.',
	'desc' => 'Descripción', 'inc' => 'Incluye', 'exc' => 'No incluye', 'pay' => 'Forma de pago',
	'pay_single' => 'Pago único del 100 % por adelantado, mediante transferencia bancaria.', 'pay_two' => '%s %% de anticipo y %s %% a la entrega del proyecto, mediante transferencia bancaria.',
	'accept' => 'La aceptación de este presupuesto debe hacerse a través de la plataforma electrónica de Standarte, desde su zona privada de proyecto, dentro de la fecha de vencimiento', 'accept_until' => ' (%s)',
	'approved' => 'Presupuesto aprobado el %s.', 'online' => 'Este presupuesto refleja el proyecto en su fecha de emisión. La versión vigente está siempre en su zona privada de proyecto en standarte.es.',
	'issuer_id' => 'CIF: 34779359R', 'page' => 'Página %d de %s', 'ref_none' => '—',
	'fname' => 'Presupuesto'
);
$fmtDate = function ($ts) use ($L) { return $L === 'en' ? date('j F Y', $ts) : date('d/m/Y', $ts); };
$eur = function ($n) use ($L) { return cpx_money($n, $L, 'EUR'); };
$pick = function ($es, $en) use ($L) { $a = $L === 'en' ? $en : $es; $b = $L === 'en' ? $es : $en; $a = trim((string) $a); return $a !== '' ? $a : trim((string) $b); };
$list = function ($v) { if (is_array($v)) return $v; $v = trim((string) $v); if ($v === '' ) return array(); if ($v[0] === '{') { $v = trim($v, '{}'); return array_map(function ($s) { return stripcslashes(trim($s, '"')); }, str_getcsv($v, ',', '"', '\\')); } $j = json_decode($v, true); return is_array($j) ? $j : array($v); };

/* ---------- Cifras (regla de la página) ---------- */
$counted = array(); $optOff = array();
foreach ($items as $it) {
	$row = array('label' => $pick($it['concept_es'], $it['concept_en']), 'amount' => round((float) $it['amount'], 2));
	$isOpt = !empty($it['is_optional']) && $it['is_optional'] !== 'false';
	if ($isOpt && cpx_item_counts($it) && !preg_match('/\b(opcional|optional)\b/iu', $row['label'])) $row['label'] .= ' ' . $T['opt_on'];
	if (cpx_item_counts($it)) $counted[] = $row; else $optOff[] = $row;
}
$subtotal = 0.0; foreach ($counted as $r) $subtotal += $r['amount'];
$dAmount = (float) (isset($p['discount_amount']) ? $p['discount_amount'] : 0);
$dDeadline = !empty($p['discount_deadline']) ? strtotime($p['discount_deadline'] . ' 23:59:59') : null;
$discAt = function ($ts) use ($dAmount, $dDeadline) {
	if ($dAmount <= 0) return 0.0;
	if (!$dDeadline || $ts <= $dDeadline) return $dAmount;
	return max(0.0, $dAmount - 1000.0 * ceil(($ts - $dDeadline) / 604800.0));
};
$approved = !empty($p['approved']);
$disc = $approved ? (!empty($p['approved_with_offer']) ? $discAt(!empty($p['approved_at']) ? strtotime($p['approved_at']) : time()) : 0.0) : $discAt(time());
$disc = round(min($disc, $subtotal), 2);
$ivaRate = isset($p['iva_rate']) ? (float) $p['iva_rate'] : 0.21;
$irpfRate = isset($p['irpf_rate']) ? (float) $p['irpf_rate'] : 0.15;
$base = round($subtotal - $disc, 2);
$iva = round($base * $ivaRate, 2); $irpf = round($base * $irpfRate, 2);
$total = round($base + $iva - $irpf, 2);
/* Fecha que se enseña para el descuento: avanza una semana por cada tramo de decaimiento,
 * como en la página (la guardada no cambia). */
$discShown = null;
if (!$approved && $disc > 0 && $dDeadline) {
	$past = time() - $dDeadline;
	$discShown = $past <= 0 ? $dDeadline : $dDeadline + (int) ceil($past / 604800.0) * 604800;
}
$pct = function ($r) use ($L) { $s = number_format($r * 100, 2, $L === 'en' ? '.' : ',', ''); return rtrim(rtrim($s, '0'), $L === 'en' ? '.' : ','); };

/* ---------- PDF ---------- */
class StandarteQuotePdf extends StandarteInvoicePdf {
	public $pageLabel = 'Página %d de %s';
	public $footRef = '';
	public $logo = null;
	public function Header() {
		$this->SetDrawColor(27, 27, 26); $this->SetLineWidth(0.9);
		$this->Line(18, 14, 192, 14);
		$this->SetLineWidth(0.2);
		if ($this->PageNo() > 1 && $this->logo) { try { $this->Image($this->logo, 168, 17, 24); } catch (Exception $e) {} }
	}
	public function Footer() {
		$this->SetDrawColor(27, 27, 26); $this->SetLineWidth(0.9);
		$this->Line(18, 281, 192, 281);
		$this->SetLineWidth(0.2);
		$this->SetFont('Helvetica', '', 7.5); $this->SetTextColor(110, 110, 110);
		$this->SetXY(18, 283); $this->Cell(120, 4, $this->t('Standarte · standarte.es · ' . $this->footRef), 0, 0, 'L');
		$this->SetXY(132, 283); $this->Cell(60, 4, $this->t(sprintf($this->pageLabel, $this->PageNo(), '{nb}')), 0, 0, 'R');
		$this->SetTextColor(0, 0, 0);
	}
	/* Parte un texto en líneas que caben en $w mm con la fuente actual. */
	public function wrap($txt, $w) {
		$out = array();
		foreach (preg_split("/\r?\n/", (string) $txt) as $para) {
			$line = '';
			foreach (preg_split('/\s+/u', trim($para)) as $word) {
				if ($word === '') continue;
				$try = $line === '' ? $word : $line . ' ' . $word;
				if ($this->GetStringWidth($this->t($try)) <= $w) { $line = $try; continue; }
				if ($line !== '') $out[] = $line;
				$line = $word;
				while ($this->GetStringWidth($this->t($line)) > $w && mb_strlen($line, 'UTF-8') > 1) {   // palabra más ancha que la columna
					$cut = mb_strlen($line, 'UTF-8') - 1;
					while ($cut > 1 && $this->GetStringWidth($this->t(mb_substr($line, 0, $cut, 'UTF-8'))) > $w) $cut--;
					$out[] = mb_substr($line, 0, $cut, 'UTF-8'); $line = mb_substr($line, $cut, null, 'UTF-8');
				}
			}
			$out[] = $line;
		}
		return $out;
	}
}

$ref = trim((string) $p['ref']) !== '' ? $p['ref'] : $T['ref_none'];
$pdf = new StandarteQuotePdf('P', 'mm', 'A4');
$pdf->AliasNbPages();
$pdf->SetMargins(18, 20, 18);
$pdf->SetAutoPageBreak(false);
$pdf->pageLabel = $T['page'];
$pdf->footRef = $T['fname'] . ' ' . $ref;
$logo = __DIR__ . '/lib/logo-sello.png';
$pdf->logo = is_readable($logo) ? $logo : null;
$pdf->SetTitle($pdf->t($T['fname'] . ' ' . $ref), false);
$pdf->SetAuthor('Standarte', false);
$pdf->AddPage();
$BOTTOM = 275;

/* Cabecera: emisor a la izquierda, logotipo a la derecha. */
if ($pdf->logo) { try { $pdf->Image($pdf->logo, 150, 22, 42); } catch (Exception $e) {} }
$pdf->Line1(18, 24, $T['doc'], 'B', 18, array(27, 27, 26));
$pdf->Line1(18, 34, 'Standarte · Fco. Javier García Márquez', '', 9);
$pdf->Line1(18, 38.6, $T['issuer_id'], '', 9);
$pdf->Line1(18, 43.2, 'C/ Los Sauces 24 · 10004 Cáceres (SPAIN)', '', 9);
$pdf->Line1(18, 47.8, 'javier@standarte.es · standarte.es', '', 9);

/* Datos del documento y del cliente. */
$y = 56;
$pdf->SetFillColor(244, 241, 232);
$pdf->Rect(18, $y, 174, 30, 'F');
$pdf->Line1(22, $y + 4, $T['client'], 'B', 8, array(110, 110, 110));
$clientLines = array_filter(array(
	trim((string) $p['client_name']),
	trim((string) (isset($p['billing_company']) ? $p['billing_company'] : '')),
	trim((string) (isset($p['billing_cif']) ? $p['billing_cif'] : '')),
));
$yy = $y + 9;
foreach (array_values(array_unique($clientLines)) as $i => $ln) { $pdf->Fit(22, $yy, 82, $ln, $i === 0 ? 'B' : '', $i === 0 ? 10 : 9); $yy += 4.8; if ($yy > $y + 26) break; }
$pdf->Line1(110, $y + 4, $T['project'], 'B', 8, array(110, 110, 110));
$pdf->Fit(110, $y + 9, 80, sprintf($T['number'], $ref), 'B', 9);
$pdf->Fit(110, $y + 13.8, 80, sprintf($T['date'], $fmtDate(time())), '', 9);
$valid = !empty($p['proposal_valid_until']) ? strtotime($p['proposal_valid_until'] . ' 12:00:00') : null;
$yv = $y + 18.6;
if ($approved && !empty($p['approved_at'])) { $pdf->Fit(110, $yv, 80, sprintf($T['approved'], $fmtDate(strtotime($p['approved_at']))), 'B', 9, array(46, 125, 50)); $yv += 4.8; }
elseif ($valid) { $pdf->Fit(110, $yv, 80, sprintf($T['valid'], $fmtDate($valid)), '', 9); $yv += 4.8; }

/* Título del proyecto. */
$title = $pick(isset($p['title_es']) ? $p['title_es'] : '', isset($p['title_en']) ? $p['title_en'] : '');
$y = 93;
$pdf->SetFont('Helvetica', 'B', 13);
foreach ($pdf->wrap($title, 174) as $ln) { $pdf->Line1(18, $y, $ln, 'B', 13); $y += 6; }
$y += 3;

/* ---------- Tabla de partidas ---------- */
$cx = array(18, 28, 156, 192);   // n.º | concepto | importe
$lineH = 4.4;
$tableHead = function () use ($pdf, &$y, $cx, $T) {
	$pdf->SetFillColor(27, 27, 26);
	$pdf->Rect($cx[0], $y, $cx[3] - $cx[0], 7, 'F');
	$pdf->SetFont('Helvetica', 'B', 8.5); $pdf->SetTextColor(255, 255, 255);
	$pdf->SetXY($cx[0] + 1, $y + 1.5); $pdf->Cell($cx[1] - $cx[0] - 2, 4, $pdf->t($T['th_n']), 0, 0, 'L');
	$pdf->SetXY($cx[1] + 1, $y + 1.5); $pdf->Cell($cx[2] - $cx[1] - 2, 4, $pdf->t($T['th_concept']), 0, 0, 'L');
	$pdf->SetXY($cx[2] + 1, $y + 1.5); $pdf->Cell($cx[3] - $cx[2] - 3, 4, $pdf->t($T['th_amount']), 0, 0, 'R');
	$pdf->SetTextColor(0, 0, 0);
	$y += 7;
};
$newPageIfNeeded = function ($h, $withHead = true) use ($pdf, &$y, $BOTTOM, $tableHead) {
	if ($y + $h <= $BOTTOM) return;
	$pdf->AddPage(); $y = 36;
	if ($withHead) $tableHead();
};
$itemRow = function ($n, $label, $amountTxt, $grey = false) use ($pdf, &$y, $cx, $lineH, $newPageIfNeeded) {
	$pdf->SetFont('Helvetica', '', 9);
	$lines = $pdf->wrap($label, $cx[2] - $cx[1] - 3);
	$h = max(6.6, count($lines) * $lineH + 2.4);
	$newPageIfNeeded($h);
	$pdf->SetFont('Helvetica', '', 9);   // la cabecera de una página nueva deja la negrita puesta
	$rgb = $grey ? array(110, 110, 110) : array(30, 30, 30);
	$pdf->SetTextColor($rgb[0], $rgb[1], $rgb[2]);
	$pdf->SetXY($cx[0] + 1, $y + 1.3); $pdf->Cell($cx[1] - $cx[0] - 2, $lineH, $pdf->t((string) $n), 0, 0, 'L');
	$yy = $y + 1.3;
	foreach ($lines as $ln) { $pdf->SetXY($cx[1] + 1, $yy); $pdf->Cell($cx[2] - $cx[1] - 2, $lineH, $pdf->t($ln), 0, 0, 'L'); $yy += $lineH; }
	$pdf->SetXY($cx[2] + 1, $y + 1.3); $pdf->Cell($cx[3] - $cx[2] - 3, $lineH, $pdf->t($amountTxt), 0, 0, 'R');
	$pdf->SetTextColor(0, 0, 0);
	$y += $h;
	$pdf->SetDrawColor(210, 205, 195); $pdf->Line($cx[0], $y, $cx[3], $y);
};
$tableHead();
$n = 0;
foreach ($counted as $r) { $n++; $itemRow($n, $r['label'], $r['amount'] > 0 ? $eur($r['amount']) : $T['included']); }

/* Totales, alineados a la derecha. */
$totRow = function ($label, $value, $bold = false, $big = false, $red = '') use ($pdf, &$y, $newPageIfNeeded) {
	$h = $big ? 9 : 5.8;
	$newPageIfNeeded($h, false);
	if ($big) { $pdf->SetFillColor(255, 196, 0); $pdf->Rect(104, $y, 88, $h, 'F'); }
	$pdf->SetFont('Helvetica', $bold ? 'B' : '', $big ? 11 : 9);
	$pdf->SetXY(106, $y + ($big ? 2.2 : 1)); $pdf->Cell(52, 4.6, $pdf->t($label), 0, 0, 'L');
	/* Coletilla en rojo detrás de la etiqueta (la fecha de vencimiento de la oferta). Si no
	 * cabe en la misma línea, baja a una segunda línea dentro de la fila. */
	if ($red !== '') {
		$lw = $pdf->GetStringWidth($pdf->t($label));
		$pdf->SetFont('Helvetica', 'B', 8.5); $pdf->SetTextColor(198, 40, 40);
		$rw = $pdf->GetStringWidth($pdf->t($red));
		if ($lw + 1.5 + $rw <= 44) { $pdf->SetXY(106 + $lw + 1.2, $y + 1); $pdf->Cell($rw + 1, 4.6, $pdf->t($red), 0, 0, 'L'); }
		else { $pdf->SetXY(106, $y + 5); $pdf->Cell(52, 4.2, $pdf->t($red), 0, 0, 'L'); $h += 4.2; }
		$pdf->SetTextColor(0, 0, 0); $pdf->SetFont('Helvetica', $bold ? 'B' : '', 9);
	}
	$pdf->SetXY(150, $y + ($big ? 2.2 : 1)); $pdf->Cell(39, 4.6, $pdf->t($value), 0, 0, 'R');
	$y += $h;
};
$y += 2;
$yTot = $y; $pTot = $pdf->PageNo();   // las notas van a la izquierda de los totales, a esta altura
$totRow($T['subtotal'], $eur($subtotal), true);
if ($disc > 0) {
	$dl = $pick(isset($p['discount_label_es']) ? $p['discount_label_es'] : '', isset($p['discount_label_en']) ? $p['discount_label_en'] : '');
	if ($dl === '') $dl = $T['disc_default'];
	$totRow($dl, '− ' . $eur($disc), false, false, $discShown ? sprintf($T['disc_until'], $fmtDate($discShown)) : '');
	$totRow($T['base'], $eur($base), true);
}
if ($ivaRate > 0) $totRow(sprintf($T['iva'], $pct($ivaRate)), '+ ' . $eur($iva));
if ($irpfRate > 0) $totRow(sprintf($T['irpf'], $pct($irpfRate)), '− ' . $eur($irpf));
$y += 1;
$totRow($T['total'], $eur($total), true, true);

/* Notas a la IZQUIERDA de los totales (ese hueco estaba vacío): fecha del documento y
 * dónde está la versión vigente, y cómo se acepta. Si los totales saltaron de página, van
 * debajo de ellos. */
$yEndTot = $y;
$sameP = ($pdf->PageNo() === $pTot);
$nx = $sameP ? 18 : 104; $nw = $sameP ? 80 : 88;
$y = $sameP ? $yTot + 1 : $y + 1.5;
$pdf->SetFont('Helvetica', '', 7.5); $pdf->SetTextColor(110, 110, 110);
$pdf->SetXY($nx, $y); $pdf->MultiCell($nw, 3.4, $pdf->t($T['online']), 0, 'L');
$y = $pdf->GetY();
/* Cómo se acepta (01/12/2026, petición del usuario): solo desde la plataforma y dentro del
 * vencimiento. La fecha que se cita es la de validez de la propuesta; si no la hay, la de la
 * oferta. Un presupuesto ya aprobado no lleva la nota. */
if (!$approved) {
	$until = $valid ? $valid : ($discShown ? $discShown : null);
	$accept = $T['accept'] . ($until ? sprintf($T['accept_until'], $fmtDate($until)) : '') . '.';
	$pdf->SetFont('Helvetica', 'B', 7.5); $pdf->SetTextColor(60, 60, 60);
	$pdf->SetXY($nx, $y + 1.5); $pdf->MultiCell($nw, 3.4, $pdf->t($accept), 0, 'L');
	$y = $pdf->GetY();
}
$y = $sameP ? max($y, $yEndTot) : $y;
$pdf->SetTextColor(0, 0, 0);

/* Opcionales no incluidas: se ven con su importe, como en la página. */
if ($optOff) {
	$y += 7;
	$newPageIfNeeded(20, false);
	$pdf->Line1(18, $y, $T['options'], 'B', 10); $y += 5.5;
	$pdf->Line1(18, $y, $T['opt_note'], '', 8, array(110, 110, 110)); $y += 6;
	$tableHead();
	$k = 0;
	foreach ($optOff as $r) { $k++; $itemRow('+' . $k, $r['label'], $eur($r['amount']), true); }
}

/* Bloques de texto: descripción, incluye / no incluye, forma de pago. */
$section = function ($head, $paras, $bullets = false) use ($pdf, &$y, $newPageIfNeeded) {
	$paras = array_values(array_filter(array_map('trim', $paras), 'strlen'));
	if (!$paras) return;
	$y += 4.5;
	$newPageIfNeeded(14, false);
	$pdf->Line1(18, $y, $head, 'B', 10); $y += 5.2;
	$pdf->SetFont('Helvetica', '', 9);
	foreach ($paras as $para) {
		$lines = $pdf->wrap($para, $bullets ? 168 : 174);
		foreach ($lines as $i => $ln) {
			$newPageIfNeeded(4.6, false);
			if ($bullets && $i === 0) $pdf->Line1(18, $y, '•', '', 9);
			$pdf->Line1($bullets ? 23 : 18, $y, $ln, '', 9);
			$y += 4.2;
		}
		$y += $bullets ? 0.6 : 1.6;
	}
};
/* Forma de pago: el texto acordado si lo hay (en el idioma del documento o, si falta, en
 * el otro); si no, la que se deduce del reparto, con la misma regla que el contrato. */
$payTxt = $pick(isset($p['payment_terms_es']) ? $p['payment_terms_es'] : '', isset($p['payment_terms_en']) ? $p['payment_terms_en'] : '');
$split = cpx_payment_split($p);
$splitTxt = (count($split['pct']) === 1) ? $T['pay_single'] : sprintf($T['pay_two'], cpx_split_pct($split['pct'][0], $L), cpx_split_pct($split['pct'][1], $L));
/* Con forma de pago acordada por escrito, manda ese texto (como en el contrato desde el
 * 19/11/2026: la frase genérica «a la entrega» lo contradecía cuando lo pactado era otro
 * momento). Un texto que solo repite el reparto («100», «80/20») no cuenta como acordado. */
$payParas = ($payTxt !== '' && !preg_match('/^[0-9.,%\s\/\-]+$/u', $payTxt)) ? array($payTxt) : array($splitTxt);
$section($T['pay'], $payParas);

$section($T['desc'], array($pick(isset($p['memoria_es']) ? $p['memoria_es'] : '', isset($p['memoria_en']) ? $p['memoria_en'] : '')));
$inc = $L === 'en' ? $list(isset($p['includes_en']) ? $p['includes_en'] : '') : $list(isset($p['includes_es']) ? $p['includes_es'] : '');
if (!$inc) $inc = $L === 'en' ? $list(isset($p['includes_es']) ? $p['includes_es'] : '') : $list(isset($p['includes_en']) ? $p['includes_en'] : '');
$exc = $L === 'en' ? $list(isset($p['excludes_en']) ? $p['excludes_en'] : '') : $list(isset($p['excludes_es']) ? $p['excludes_es'] : '');
if (!$exc) $exc = $L === 'en' ? $list(isset($p['excludes_es']) ? $p['excludes_es'] : '') : $list(isset($p['excludes_en']) ? $p['excludes_en'] : '');
$section($T['inc'], $inc, true);
$section($T['exc'], $exc, true);
/* Sin enlace a la página del proyecto A PROPÓSITO: la URL lleva el token, que es la llave
 * de la zona privada del cliente (aprobar, datos de facturación). Este PDF está pensado
 * para reenviarse —a compras, a un socio— y no debe abrir esa puerta a quien lo reciba. */
if (getenv('PQ_DEBUG')) fwrite(STDERR, 'y_final=' . $y . ' pages=' . $pdf->PageNo() . "\n");
$bytes = $pdf->Output('S');
$fname = preg_replace('/[^A-Za-z0-9._-]+/', '-', $T['fname'] . '-' . $ref . '-' . date('Y-m-d')) . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $fname . '"');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Content-Length: ' . strlen($bytes));
echo $bytes;
