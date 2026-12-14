<?php
require_once __DIR__ . '/includes/auth.php';
$u = requerir_login();
if (es_admin($u)) { redirect('admin/index.php'); }
$uid = (int) $u['id'];
$insc = db()->prepare('SELECT i.*, c.nombre, c.horas, c.id AS cid FROM inscripciones i JOIN cursos c ON c.id = i.curso_id WHERE i.usuario_id = ? ORDER BY i.inscrito_en DESC');
$insc->execute([$uid]);
$insc = $insc->fetchAll();
$enProgreso = $completados = 0; $horas = 0.0;
foreach ($insc as &$i) {
    $i['prog'] = progreso_curso($uid, (int) $i['cid']);
    $horas += $i['horas'] * $i['prog']['porcentaje'] / 100;
    if ($i['prog']['porcentaje'] >= 100 && $i['completado_en']) { $completados++; } else { $enProgreso++; }
}
unset($i);
$notas = db()->prepare('SELECT ia.calificacion, ia.aprobado, ia.realizado_en, e.titulo, c.nombre AS curso FROM intentos_evaluacion ia
    JOIN evaluaciones e ON e.id = ia.evaluacion_id JOIN cursos c ON c.id = e.curso_id WHERE ia.usuario_id = ? ORDER BY ia.id DESC LIMIT 8');
$notas->execute([$uid]); $notas = $notas->fetchAll();
$certs = db()->prepare('SELECT * FROM certificados WHERE usuario_id = ? ORDER BY emitido_en DESC');
$certs->execute([$uid]); $certs = $certs->fetchAll();
$ultima = db()->prepare('SELECT s.id, s.titulo, c.id AS cid, c.nombre FROM inscripciones i JOIN sesiones s ON s.id = i.ultima_sesion_id JOIN modulos m ON m.id = s.modulo_id JOIN cursos c ON c.id = m.curso_id WHERE i.usuario_id = ? ORDER BY i.ultimo_acceso DESC LIMIT 1');
$ultima->execute([$uid]); $ultima = $ultima->fetch();
$titulo = 'Mi panel';
include __DIR__ . '/includes/header.php';
?>
<div class="app-layout"><?php include __DIR__ . '/includes/sidebar.php'; ?>
<main class="app-main">
  <?= flash_render() ?>
  <div style="display:flex;gap:16px;align-items:center;margin-bottom:20px">
    <?= $u['foto'] ? '<img class="avatar" style="width:64px;height:64px" src="' . e(url('assets/uploads/' . $u['foto'])) . '" alt="">' : '<span class="avatar" style="width:64px;height:64px;font-size:26px">' . e(mb_strtoupper(mb_substr($u['nombre'], 0, 1))) . '</span>' ?>
    <div><h1 style="margin:0">Hola, <?= e($u['nombre']) ?></h1><span class="muted"><?= e($u['email']) ?></span></div>
  </div>
  <div class="grid g4" style="margin-bottom:22px">
    <div class="card stat"><div class="num"><?= count($insc) ?></div><div class="muted">Cursos inscritos</div></div>
    <div class="card stat"><div class="num"><?= $enProgreso ?></div><div class="muted">En progreso</div></div>
    <div class="card stat"><div class="num"><?= $completados ?></div><div class="muted">Completados</div></div>
    <div class="card stat"><div class="num"><?= round($horas, 1) ?></div><div class="muted">Horas de aprendizaje</div></div>
  </div>
  <?php if ($ultima): ?><div class="card" style="margin-bottom:22px;display:flex;justify-content:space-between;gap:14px;flex-wrap:wrap;align-items:center"><div><span class="muted">Tu última sesión</span><h3 style="margin:0"><?= e($ultima['titulo']) ?></h3><span class="muted"><?= e($ultima['nombre']) ?></span></div><a class="btn btn-primary" href="<?= url('aprender.php?curso=' . (int) $ultima['cid'] . '&sesion=' . (int) $ultima['id']) ?>">Continuar donde lo dejé</a></div><?php endif; ?>
  <h2>Mis cursos</h2>
  <?php if (!$insc): ?><div class="card"><p>Todavía no te has inscrito en ningún curso.</p><a class="btn btn-azul" href="<?= url('cursos.php') ?>">Explorar cursos</a></div>
  <?php else: ?><div class="grid g2" style="margin-bottom:22px"><?php foreach ($insc as $i): ?>
    <div class="card"><h3><?= e($i['nombre']) ?></h3><div class="barra"><span style="width:<?= (int) $i['prog']['porcentaje'] ?>%"></span></div>
      <p class="muted"><?= (int) $i['prog']['porcentaje'] ?> % · <?= (int) $i['prog']['hechas'] ?>/<?= (int) $i['prog']['total'] ?> sesiones</p>
      <a class="btn btn-azul btn-sm" href="<?= url('aprender.php?curso=' . (int) $i['cid']) ?>">Continuar</a></div>
  <?php endforeach; ?></div><?php endif; ?>
  <div class="grid g2">
    <section><h2>Calificaciones recientes</h2><div class="card tabla-wrap"><?php if (!$notas): ?><p class="muted">Aún no has realizado evaluaciones.</p><?php else: ?>
      <table><thead><tr><th>Evaluación</th><th>Nota</th></tr></thead><tbody><?php foreach ($notas as $n): ?><tr><td><?= e($n['titulo']) ?><br><span class="muted"><?= e($n['curso']) ?></span></td><td><span class="badge <?= $n['aprobado'] ? 'badge-ok' : 'badge-err' ?>"><?= round($n['calificacion']) ?> %</span></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div></section>
    <section><h2>Certificados</h2><div class="card"><?php if (!$certs): ?><p class="muted">Completa un curso para obtener tu primer certificado.</p><?php else: foreach ($certs as $c): ?>
      <p><strong><?= e($c['nombre_curso']) ?></strong><br><span class="muted"><?= e(fecha_es($c['emitido_en'])) ?></span><br><a href="<?= url('certificado.php?codigo=' . urlencode($c['codigo'])) ?>">Ver</a> · <a href="<?= url('certificado_pdf.php?codigo=' . urlencode($c['codigo'])) ?>">Descargar PDF</a></p><?php endforeach; endif; ?></div></section>
  </div>
</main></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
