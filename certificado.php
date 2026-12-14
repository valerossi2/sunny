<?php
require_once __DIR__ . '/includes/auth.php';
$u = requerir_login();
$c = obtener_certificado($_GET['codigo'] ?? '', $u);
if (!$c) { http_response_code(404); exit('Certificado no encontrado.'); }
$inst = config_valor('institucion', APP_NAME);
$firmante = config_valor('firmante', 'Responsable Académico');
$cargo = config_valor('cargo', 'Dirección Académica');
$firmaImg = config_valor('firma_imagen'); $selloImg = config_valor('sello_imagen');
$titulo = 'Certificado';
?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Certificado · <?= e($c['nombre_curso']) ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;800&display=swap">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>"></head>
<body class="cert-pagina">
<div class="cert-barra no-imprimir">
  <a class="btn btn-ghost" href="<?= url('certificados.php') ?>">← Mis certificados</a>
  <button class="btn btn-azul" type="button" onclick="window.print()">🖨 Imprimir</button>
  <a class="btn btn-primary" href="<?= url('certificado_pdf.php?codigo=' . urlencode($c['codigo'])) ?>">⬇ Descargar PDF</a>
</div>
<div class="certificado">
  <div class="inst"><img src="<?= url('assets/img/logo.svg') ?>" alt="" width="52"> <?= e($inst) ?></div>
  <h1>CERTIFICADO DE FINALIZACIÓN</h1>
  <div class="otorga">Se otorga el presente certificado a</div>
  <div class="nombre"><?= e($c['nombre_estudiante']) ?></div>
  <div class="texto">por haber completado satisfactoriamente todas las sesiones y aprobado las evaluaciones del curso</div>
  <div class="curso"><?= e($c['nombre_curso']) ?></div>
  <div class="texto">con una duración de <strong><?= (int) $c['horas'] ?> horas</strong> · Finalizado el <?= e(fecha_es($c['emitido_en'])) ?></div>
  <div class="cert-pie">
    <div class="firma">
      <?php if ($firmaImg): ?><img src="<?= e(url('assets/uploads/' . $firmaImg)) ?>" alt="Firma institucional"><?php else: ?><div class="garabato">Firmado digitalmente</div><?php endif; ?>
      <div class="linea"><strong><?= e($firmante) ?></strong><br><?= e($cargo) ?></div>
    </div>
    <div>
      <?php if ($selloImg): ?><img class="sello" src="<?= e(url('assets/uploads/' . $selloImg)) ?>" alt="Sello institucional">
      <?php else: ?>
      <svg class="sello" viewBox="0 0 120 120" role="img" aria-label="Sello institucional de <?= e($inst) ?>"><defs><path id="arco" d="M60 60m-42 0a42 42 0 1 1 84 0a42 42 0 1 1 -84 0"/></defs>
        <circle cx="60" cy="60" r="56" fill="none" stroke="#C9962B" stroke-width="4"/><circle cx="60" cy="60" r="50" fill="none" stroke="#C9962B" stroke-width="1.5"/>
        <text font-family="Outfit,Arial" font-weight="800" font-size="11" fill="#3B4BB8" letter-spacing="2"><textPath href="#arco" startOffset="0"><?= e(mb_strtoupper($inst)) ?> · CERTIFICADO ·</textPath></text>
        <path d="M44 66A16 16 0 0 1 76 66Z" fill="#FFC53D"/><path d="M30 72Q45 66 60 76Q75 66 90 72" fill="none" stroke="#3B4BB8" stroke-width="3" stroke-linecap="round"/></svg>
      <?php endif; ?>
    </div>
    <div class="firma"><div class="muted" style="font-size:13px">Código de verificación</div><strong style="font-family:'Courier New',monospace"><?= e($c['codigo']) ?></strong><div class="muted" style="font-size:11px;word-break:break-all"><?= e(url_verificacion($c['codigo'])) ?></div></div>
  </div>
</div>
</body></html>
