<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/pdf.php';
$u = requerir_login();
$c = obtener_certificado($_GET['codigo'] ?? '', $u);
if (!$c) { http_response_code(404); exit('Certificado no encontrado.'); }
$inst = config_valor('institucion', APP_NAME);
$firmante = config_valor('firmante', 'Responsable Académico');
$cargo = config_valor('cargo', 'Dirección Académica');

$p = new MiniPDF();
$cx = $p->w / 2;
// Marcos
$p->hex('#1B1F4B', true); $p->rect(20, 20, $p->w - 40, $p->h - 40, 6);
$p->hex('#C9962B', true); $p->rect(32, 32, $p->w - 64, $p->h - 64, 1.5);
foreach ([[44, 44], [$p->w - 44, 44], [44, $p->h - 44], [$p->w - 44, $p->h - 44]] as [$x, $y]) { $p->hex('#C9962B'); $p->circulo($x, $y, 5, 1, true); }
// Encabezado
$p->hex('#1B1F4B'); $p->texto($cx, 505, mb_strtoupper($inst), 18, 2, 'C');
$p->hex('#3B4BB8'); $p->texto($cx, 455, 'CERTIFICADO DE FINALIZACIÓN', 36, 2, 'C');
$p->hex('#555B7E'); $p->texto($cx, 418, 'Se otorga el presente certificado a', 15, 3, 'C');
// Nombre
$tam = 36; while ($p->ancho($c['nombre_estudiante'], $tam, 2) > 640 && $tam > 18) { $tam -= 2; }
$p->hex('#1B1F4B'); $p->texto($cx, 372, $c['nombre_estudiante'], $tam, 2, 'C');
$aw = max($p->ancho($c['nombre_estudiante'], $tam, 2) + 60, 300);
$p->hex('#C9962B', true); $p->linea($cx - $aw / 2, 360, $cx + $aw / 2, 360, 1.5);
$p->hex('#555B7E'); $p->texto($cx, 332, 'por haber completado satisfactoriamente todas las sesiones y aprobado las evaluaciones del curso', 13, 1, 'C');
$p->hex('#1B1F4B'); $y = $p->parrafo($cx, 298, $c['nombre_curso'], 24, 2, 620, 30);
$p->hex('#555B7E'); $p->texto($cx, $y - 6, 'con una duración de ' . (int) $c['horas'] . ' horas  ·  Finalizado el ' . fecha_es($c['emitido_en']), 14, 1, 'C');
// Firma institucional (izquierda)
$p->hex('#3B4BB8'); $p->texto(200, 128, 'Firmado digitalmente', 20, 3, 'C');
$p->hex('#1B1F4B', true); $p->linea(100, 116, 300, 116, 1.5);
$p->hex('#1B1F4B'); $p->texto(200, 100, $firmante, 13, 2, 'C');
$p->hex('#555B7E'); $p->texto(200, 85, $cargo, 12, 1, 'C');
// Sello institucional (centro-derecha)
$sx = 630; $sy = 112;
$p->hex('#C9962B', true); $p->circulo($sx, $sy, 50, 3); $p->circulo($sx, $sy, 44, 1);
$p->hex('#FFC53D'); $p->circulo($sx, $sy + 4, 14, 1, true);
$p->hex('#3B4BB8'); $p->texto($sx, $sy - 22, 'SELLO', 9, 2, 'C'); $p->texto($sx, $sy - 33, 'INSTITUCIONAL', 7, 2, 'C');
$p->texto($sx, $sy + 24, mb_strtoupper(mb_substr($inst, 0, 22)), 8, 2, 'C');
// Código y verificación
$p->hex('#555B7E'); $p->texto($cx, 54, 'Código de verificación: ' . $c['codigo'], 11, 2, 'C');
$p->texto($cx, 42, 'Verifica este certificado en: ' . url_verificacion($c['codigo']), 8, 1, 'C');

$pdf = $p->salida('Certificado - ' . $c['nombre_curso']);
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="certificado-' . preg_replace('/[^A-Z0-9]/', '', $c['codigo']) . '.pdf"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
