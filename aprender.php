<?php
require_once __DIR__ . '/includes/auth.php';
$u = requerir_login();
$cursoId = (int) ($_GET['curso'] ?? 0);
$curso = obtener_curso($cursoId, es_admin($u));
if (!$curso) { flash('error', 'Curso no disponible.'); redirect('cursos.php'); }
requerir_acceso_curso($u, $cursoId);
$uid = (int) $u['id'];
$inscrito = esta_inscrito($uid, $cursoId);
$temario = temario_curso($cursoId);

// Lista plana de sesiones para navegar
$plana = [];
foreach ($temario as $mi => $m) { foreach ($m['sesiones'] as $s) { $plana[] = $s['id'] + 0; } }
if (!$plana) { flash('warning', 'Este curso aún no tiene sesiones.'); redirect('detalle_curso.php?id=' . $cursoId); }

$sesionId = (int) ($_GET['sesion'] ?? 0);
if (!in_array($sesionId, $plana, true)) {
    $ult = db()->prepare('SELECT ultima_sesion_id FROM inscripciones WHERE usuario_id = ? AND curso_id = ?');
    $ult->execute([$uid, $cursoId]);
    $ult = (int) $ult->fetchColumn();
    $sesionId = in_array($ult, $plana, true) ? $ult : $plana[0];
}
$st = db()->prepare('SELECT s.*, m.titulo AS modulo FROM sesiones s JOIN modulos m ON m.id = s.modulo_id WHERE s.id = ? AND m.curso_id = ?');
$st->execute([$sesionId, $cursoId]);
$s = $st->fetch();
if ($inscrito) { db()->prepare('UPDATE inscripciones SET ultima_sesion_id = ?, ultimo_acceso = NOW() WHERE usuario_id = ? AND curso_id = ?')->execute([$sesionId, $uid, $cursoId]); }
$hechas = $inscrito ? sesiones_completadas($uid, $cursoId) : [];
$prog = $inscrito ? progreso_curso($uid, $cursoId) : ['porcentaje' => 0, 'hechas' => 0, 'total' => count($plana)];
$pos = array_search($sesionId, $plana, true);
$prev = $plana[$pos - 1] ?? null; $sig = $plana[$pos + 1] ?? null;
$completada = in_array($sesionId, $hechas, true);
$cert = $inscrito ? intentar_emitir_certificado($uid, $cursoId) : null;
$evFinal = db()->prepare('SELECT id, titulo FROM evaluaciones WHERE curso_id = ? AND modulo_id IS NULL'); $evFinal->execute([$cursoId]); $evFinal = $evFinal->fetchAll();

$titulo = $s['titulo'];
include __DIR__ . '/includes/header.php';
?>
<div class="aprender">
  <nav class="temario" aria-label="Temario del curso">
    <h3 style="margin:0"><?= e($curso['nombre']) ?></h3>
    <div class="barra" style="margin:10px 0 4px"><span style="width:<?= (int) $prog['porcentaje'] ?>%"></span></div>
    <span class="muted"><?= (int) $prog['porcentaje'] ?> % · <?= (int) $prog['hechas'] ?>/<?= (int) $prog['total'] ?> sesiones</span>
    <?php foreach ($temario as $i => $m): ?>
      <h4>Módulo <?= $i + 1 ?>: <?= e($m['titulo']) ?></h4>
      <?php foreach ($m['sesiones'] as $ses): $ok = in_array((int) $ses['id'], $hechas, true); ?>
        <a href="<?= url('aprender.php?curso=' . $cursoId . '&sesion=' . (int) $ses['id']) ?>" class="<?= (int) $ses['id'] === $sesionId ? 'actual' : '' ?>"><span class="check <?= $ok ? 'ok' : '' ?>"><?= $ok ? '✓' : '' ?></span><span><?= e($ses['titulo']) ?></span></a>
      <?php endforeach; ?>
      <?php foreach ($m['evaluaciones'] as $ev): $n = $inscrito ? mejor_nota($uid, (int) $ev['id']) : null; ?>
        <a href="<?= url('evaluacion.php?id=' . (int) $ev['id']) ?>"><span class="check <?= $n !== null && $n >= $curso['nota_minima'] ? 'ok' : '' ?>"><?= $n !== null && $n >= $curso['nota_minima'] ? '✓' : '📝' ?></span><span><?= e($ev['titulo']) ?><?= $n !== null ? ' (' . round($n) . ' %)' : '' ?></span></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
    <?php if ($evFinal): ?><h4>Evaluación final</h4>
      <?php foreach ($evFinal as $ev): $n = $inscrito ? mejor_nota($uid, (int) $ev['id']) : null; ?>
        <a href="<?= url('evaluacion.php?id=' . (int) $ev['id']) ?>"><span class="check <?= $n !== null && $n >= $curso['nota_minima'] ? 'ok' : '' ?>"><?= $n !== null && $n >= $curso['nota_minima'] ? '✓' : '🎓' ?></span><span><?= e($ev['titulo']) ?><?= $n !== null ? ' (' . round($n) . ' %)' : '' ?></span></a>
      <?php endforeach; endif; ?>
  </nav>
  <main class="contenido-sesion card">
    <?= flash_render() ?>
    <?php if (!$inscrito): ?><div class="alert alert-info">Estás previsualizando el curso como administrador. El progreso no se guarda.</div><?php endif; ?>
    <?php if ($cert): ?><div class="alert alert-success">🎉 ¡Completaste el curso! Tu certificado ya está disponible. <a href="<?= url('certificado.php?codigo=' . urlencode($cert)) ?>"><strong>Ver certificado</strong></a></div><?php endif; ?>
    <p class="muted"><?= e($s['modulo']) ?></p>
    <h1><?= e($s['titulo']) ?></h1>
    <?php if (trim((string) $s['explicacion']) !== ''): ?><div class="bloque"><p style="font-size:18px"><?= texto_html($s['explicacion']) ?></p></div><?php endif; ?>
    <?= video_html((string) $s['video_url']) ?>
    <?php if ($s['imagen']): ?><div class="bloque"><img src="<?= e(url('assets/uploads/' . $s['imagen'])) ?>" alt="Imagen ilustrativa de la sesión" style="border-radius:14px"></div><?php endif; ?>
    <?php if (trim((string) $s['contenido']) !== ''): ?><div class="bloque"><h3>Contenido</h3><p><?= texto_html($s['contenido']) ?></p></div><?php endif; ?>
    <?php if (trim((string) $s['ejercicios']) !== ''): ?><div class="bloque"><h3>Ejercicios prácticos</h3><p><?= texto_html($s['ejercicios']) ?></p></div><?php endif; ?>
    <?php if (trim((string) $s['actividades']) !== ''): ?><div class="bloque"><h3>Actividad</h3><p><?= texto_html($s['actividades']) ?></p></div><?php endif; ?>
    <?php if ($s['documento']): ?><div class="bloque"><h3>Material descargable</h3><a class="btn btn-ghost" download href="<?= e(url('assets/uploads/' . $s['documento'])) ?>">⬇ Descargar documento</a></div><?php endif; ?>

    <?php if ($inscrito): ?>
      <form method="post" action="<?= url('completar_sesion.php') ?>" class="bloque">
        <?= csrf_field() ?><input type="hidden" name="sesion" value="<?= $sesionId ?>">
        <?php if ($completada): ?>
          <span class="badge badge-ok" style="font-size:15px">✓ Sesión completada</span>
          <button class="btn btn-ghost btn-sm" name="accion" value="desmarcar" type="submit">Desmarcar</button>
        <?php else: ?>
          <button class="btn btn-ok" name="accion" value="completar" type="submit">Marcar como completada</button>
        <?php endif; ?>
      </form>
    <?php endif; ?>
    <div class="nav-sesion">
      <?php if ($prev): ?><a class="btn btn-ghost" href="<?= url('aprender.php?curso=' . $cursoId . '&sesion=' . $prev) ?>">← Anterior</a><?php else: ?><span></span><?php endif; ?>
      <?php if ($sig): ?><a class="btn btn-azul" href="<?= url('aprender.php?curso=' . $cursoId . '&sesion=' . $sig) ?>">Siguiente →</a><?php endif; ?>
    </div>
  </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
