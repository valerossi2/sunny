<?php
require_once __DIR__ . '/includes/auth.php';
$u = requerir_login();
$uid = (int) $u['id'];
$evId = (int) ($_GET['id'] ?? $_POST['evaluacion'] ?? 0);
$st = db()->prepare('SELECT e.*, c.nombre AS curso, c.nota_minima, c.estado FROM evaluaciones e JOIN cursos c ON c.id = e.curso_id WHERE e.id = ?');
$st->execute([$evId]);
$ev = $st->fetch();
if (!$ev) { http_response_code(404); exit('Evaluación no encontrada.'); }
$cursoId = (int) $ev['curso_id'];
requerir_acceso_curso($u, $cursoId);
$inscrito = esta_inscrito($uid, $cursoId);
$minima = (int) $ev['nota_minima'];

// Requisito previo: sesiones completadas (del módulo o de todo el curso si es final)
function sesiones_pendientes(int $uid, array $ev): int {
    if ($ev['modulo_id']) {
        $q = db()->prepare('SELECT COUNT(*) FROM sesiones s LEFT JOIN progreso p ON p.sesion_id = s.id AND p.usuario_id = ? WHERE s.modulo_id = ? AND p.sesion_id IS NULL');
        $q->execute([$uid, $ev['modulo_id']]);
    } else {
        $q = db()->prepare('SELECT COUNT(*) FROM sesiones s JOIN modulos m ON m.id = s.modulo_id LEFT JOIN progreso p ON p.sesion_id = s.id AND p.usuario_id = ? WHERE m.curso_id = ? AND p.sesion_id IS NULL');
        $q->execute([$uid, $ev['curso_id']]);
    }
    return (int) $q->fetchColumn();
}
$preg = db()->prepare('SELECT * FROM preguntas WHERE evaluacion_id = ? ORDER BY id');
$preg->execute([$evId]);
$preguntas = $preg->fetchAll();
$resp = db()->prepare('SELECT * FROM respuestas WHERE pregunta_id = ? ORDER BY id');
foreach ($preguntas as &$p) { $resp->execute([$p['id']]); $p['respuestas'] = $resp->fetchAll(); }
unset($p);

/* ---- POST: corregir y guardar el intento ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    if (!$inscrito) { flash('warning', 'Los administradores no pueden registrar intentos.'); redirect('evaluacion.php?id=' . $evId); }
    if (!$preguntas || sesiones_pendientes($uid, $ev) > 0) { flash('warning', 'Aún no puedes realizar esta evaluación.'); redirect('evaluacion.php?id=' . $evId); }
    $elegidas = $_POST['p'] ?? [];
    $correctas = 0; $detalle = [];
    foreach ($preguntas as $p) {
        $elegida = (int) ($elegidas[$p['id']] ?? 0);
        $ok = false; $idCorrecta = 0;
        foreach ($p['respuestas'] as $r) {
            if ($r['es_correcta']) { $idCorrecta = (int) $r['id']; }
            if ((int) $r['id'] === $elegida && $r['es_correcta']) { $ok = true; }
        }
        if ($ok) { $correctas++; }
        $detalle[] = ['pregunta' => (int) $p['id'], 'elegida' => $elegida, 'correcta' => $idCorrecta, 'ok' => $ok];
    }
    $nota = round($correctas * 100 / count($preguntas), 2);
    $ins = db()->prepare('INSERT INTO intentos_evaluacion (usuario_id, evaluacion_id, calificacion, aprobado, detalle) VALUES (?,?,?,?,?)');
    $ins->execute([$uid, $evId, $nota, $nota >= $minima ? 1 : 0, json_encode($detalle)]);
    $intento = (int) db()->lastInsertId();
    intentar_emitir_certificado($uid, $cursoId);
    redirect('evaluacion.php?id=' . $evId . '&intento=' . $intento);
}

/* ---- Ver resultado de un intento propio ---- */
$resultado = null;
if (isset($_GET['intento'])) {
    $q = db()->prepare('SELECT * FROM intentos_evaluacion WHERE id = ? AND usuario_id = ? AND evaluacion_id = ?');
    $q->execute([(int) $_GET['intento'], $uid, $evId]);
    $resultado = $q->fetch() ?: null;
    if ($resultado) { $resultado['detalle'] = array_column(json_decode($resultado['detalle'], true) ?: [], null, 'pregunta'); }
}
$pend = $inscrito ? sesiones_pendientes($uid, $ev) : 0;
$intentos = db()->prepare('SELECT id, calificacion, aprobado, realizado_en FROM intentos_evaluacion WHERE usuario_id = ? AND evaluacion_id = ? ORDER BY id DESC');
$intentos->execute([$uid, $evId]);
$intentos = $intentos->fetchAll();
$cert = $inscrito ? intentar_emitir_certificado($uid, $cursoId) : null;
$titulo = $ev['titulo'];
include __DIR__ . '/includes/header.php';
?>
<main class="contenedor" style="max-width:860px">
  <?= flash_render() ?>
  <p><a href="<?= url('aprender.php?curso=' . $cursoId) ?>">← Volver al curso «<?= e($ev['curso']) ?>»</a></p>
  <h1><?= e($ev['titulo']) ?></h1>
  <p class="muted">Nota mínima para aprobar: <?= $minima ?> %. Puedes repetir la evaluación las veces que quieras; cuenta tu mejor nota.</p>

  <?php if ($resultado): $aprobado = (bool) $resultado['aprobado']; ?>
    <div class="card centro" style="margin-bottom:22px">
      <div class="nota-grande" style="color:var(<?= $aprobado ? '--ok' : '--err' ?>)"><?= round($resultado['calificacion']) ?> %</div>
      <p><span class="badge <?= $aprobado ? 'badge-ok' : 'badge-err' ?>" style="font-size:15px"><?= $aprobado ? 'Aprobado' : 'No aprobado' ?></span></p>
      <?php if ($cert): ?><div class="alert alert-success">🎉 ¡Cumpliste todos los requisitos! <a href="<?= url('certificado.php?codigo=' . urlencode($cert)) ?>"><strong>Ver mi certificado</strong></a></div><?php endif; ?>
      <a class="btn btn-azul" href="<?= url('evaluacion.php?id=' . $evId) ?>">Intentar de nuevo</a>
    </div>
    <?php foreach ($preguntas as $i => $p): $d = $resultado['detalle'][$p['id']] ?? null; ?>
      <div class="card pregunta"><strong><?= $i + 1 ?>. <?= e($p['enunciado']) ?></strong>
        <?php foreach ($p['respuestas'] as $r):
          $cls = ''; $marca = '';
          if ($d && (int) $r['id'] === $d['correcta']) { $cls = 'correcta'; $marca = ' ✓ Respuesta correcta'; }
          if ($d && (int) $r['id'] === $d['elegida'] && !$d['ok']) { $cls = 'incorrecta'; $marca = ' ✗ Tu respuesta'; }
          elseif ($d && (int) $r['id'] === $d['elegida'] && $d['ok']) { $marca = ' ✓ Tu respuesta'; } ?>
          <div class="opcion <?= $cls ?>"><span><?= e($r['texto']) ?><strong><?= e($marca) ?></strong></span></div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  <?php elseif (!$preguntas): ?>
    <div class="card"><p>Esta evaluación todavía no tiene preguntas.</p></div>
  <?php elseif ($pend > 0): ?>
    <div class="card alert-warning"><p>Debes completar <?= $pend ?> sesión(es) <?= $ev['modulo_id'] ? 'de este módulo' : 'del curso' ?> antes de realizar esta evaluación.</p><a class="btn btn-azul" href="<?= url('aprender.php?curso=' . $cursoId) ?>">Ir al curso</a></div>
  <?php elseif (!$inscrito): ?>
    <div class="alert alert-info">Previsualización de administrador: no se pueden enviar respuestas.</div>
    <?php foreach ($preguntas as $i => $p): ?><div class="card pregunta"><strong><?= $i + 1 ?>. <?= e($p['enunciado']) ?></strong><?php foreach ($p['respuestas'] as $r): ?><div class="opcion <?= $r['es_correcta'] ? 'correcta' : '' ?>"><?= e($r['texto']) ?></div><?php endforeach; ?></div><?php endforeach; ?>
  <?php else: ?>
    <form method="post" id="formEvaluacion" novalidate>
      <?= csrf_field() ?><input type="hidden" name="evaluacion" value="<?= $evId ?>">
      <?php foreach ($preguntas as $i => $p): ?>
        <fieldset class="card pregunta" style="border:1px solid var(--borde)"><legend><?= $i + 1 ?>. <?= e($p['enunciado']) ?></legend>
          <?php foreach ($p['respuestas'] as $r): ?>
            <label class="opcion"><input type="radio" name="p[<?= (int) $p['id'] ?>]" value="<?= (int) $r['id'] ?>" required> <?= e($r['texto']) ?></label>
          <?php endforeach; ?>
        </fieldset>
      <?php endforeach; ?>
      <button class="btn btn-primary" type="submit">Enviar respuestas</button>
    </form>
  <?php endif; ?>

  <?php if ($intentos): ?>
    <h2 style="margin-top:32px">Mis intentos</h2>
    <div class="card tabla-wrap"><table><thead><tr><th>Fecha</th><th>Nota</th><th>Resultado</th><th></th></tr></thead><tbody>
      <?php foreach ($intentos as $it): ?><tr><td><?= e(date('d/m/Y H:i', strtotime($it['realizado_en']))) ?></td><td><?= round($it['calificacion']) ?> %</td><td><span class="badge <?= $it['aprobado'] ? 'badge-ok' : 'badge-err' ?>"><?= $it['aprobado'] ? 'Aprobado' : 'No aprobado' ?></span></td><td><a href="<?= url('evaluacion.php?id=' . $evId . '&intento=' . (int) $it['id']) ?>">Ver detalle</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
