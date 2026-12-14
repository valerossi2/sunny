<?php
require_once __DIR__ . '/includes/auth.php';
$u = requerir_login();
if (es_admin($u)) { redirect('admin/index.php'); }
$st = db()->prepare('SELECT * FROM certificados WHERE usuario_id = ? ORDER BY emitido_en DESC');
$st->execute([$u['id']]);
$certs = $st->fetchAll();
$titulo = 'Mis certificados';
include __DIR__ . '/includes/header.php';
?>
<div class="app-layout"><?php include __DIR__ . '/includes/sidebar.php'; ?>
<main class="app-main"><?= flash_render() ?>
  <h1>Mis certificados</h1>
  <?php if (!$certs): ?><div class="card"><p>Aún no tienes certificados. Completa todas las sesiones de un curso y aprueba sus evaluaciones para obtener el tuyo.</p><a class="btn btn-azul" href="<?= url('mis_cursos.php') ?>">Ir a mis cursos</a></div>
  <?php else: ?><div class="grid g2"><?php foreach ($certs as $c): ?>
    <div class="card"><span class="badge badge-ok">Emitido</span><h3 style="margin-top:8px"><?= e($c['nombre_curso']) ?></h3>
      <p class="muted"><?= (int) $c['horas'] ?> horas · <?= e(fecha_es($c['emitido_en'])) ?><br>Código: <strong><?= e($c['codigo']) ?></strong></p>
      <div class="acciones-fila"><a class="btn btn-azul btn-sm" href="<?= url('certificado.php?codigo=' . urlencode($c['codigo'])) ?>">Ver</a>
        <a class="btn btn-primary btn-sm" href="<?= url('certificado_pdf.php?codigo=' . urlencode($c['codigo'])) ?>">Descargar PDF</a>
        <a class="btn btn-ghost btn-sm" target="_blank" href="<?= url('certificado.php?codigo=' . urlencode($c['codigo'])) ?>">Imprimir</a>
        <a class="btn btn-ghost btn-sm" href="<?= url('verificar_certificado.php?codigo=' . urlencode($c['codigo'])) ?>">Verificar</a></div></div>
  <?php endforeach; ?></div><?php endif; ?>
</main></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
