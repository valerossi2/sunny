<?php
require_once __DIR__ . '/includes/auth.php';
$codigo = strtoupper(trim($_GET['codigo'] ?? ''));
$c = null;
if ($codigo !== '') { $c = obtener_certificado($codigo); }
$titulo = 'Verificar certificado';
include __DIR__ . '/includes/header.php';
?>
<main class="contenedor" style="max-width:720px">
  <h1>Verificar certificado</h1>
  <form method="get" class="card"><label for="codigo">Código del certificado</label>
    <input id="codigo" name="codigo" value="<?= e($codigo) ?>" placeholder="XXXX-XXXX-XXXX-XXXX" required maxlength="40">
    <p><button class="btn btn-azul" type="submit">Verificar</button></p></form>
  <?php if ($codigo !== ''): ?>
    <?php if ($c): ?>
      <div class="card" style="margin-top:20px;border-color:var(--ok)"><p><span class="badge badge-ok" style="font-size:15px">✓ Certificado válido</span></p>
        <table><tr><th>Titular</th><td><?= e($c['nombre_estudiante']) ?></td></tr><tr><th>Curso</th><td><?= e($c['nombre_curso']) ?></td></tr>
        <tr><th>Duración</th><td><?= (int) $c['horas'] ?> horas</td></tr><tr><th>Emitido el</th><td><?= e(fecha_es($c['emitido_en'])) ?></td></tr>
        <tr><th>Emitido por</th><td><?= e(config_valor('institucion', APP_NAME)) ?></td></tr><tr><th>Código</th><td><?= e($c['codigo']) ?></td></tr></table></div>
    <?php else: ?>
      <div class="alert alert-error" style="margin-top:20px">No encontramos ningún certificado con ese código. Revisa que esté bien escrito.</div>
    <?php endif; ?>
  <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
