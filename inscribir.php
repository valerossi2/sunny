<?php
require_once __DIR__ . '/includes/auth.php';
$u = requerir_login();
solo_post();
$cursoId = (int) ($_POST['curso'] ?? 0);
$c = obtener_curso($cursoId);
if (!$c) { flash('error', 'El curso no está disponible.'); redirect('cursos.php'); }
$est = estadisticas_curso($cursoId);
if ($est['sesiones'] < 1) { flash('warning', 'Este curso todavía no tiene sesiones.'); redirect('detalle_curso.php?id=' . $cursoId); }
$st = db()->prepare('INSERT IGNORE INTO inscripciones (usuario_id, curso_id) VALUES (?, ?)');
$st->execute([$u['id'], $cursoId]);
flash('success', $st->rowCount() ? 'Te inscribiste en «' . $c['nombre'] . '».' : 'Ya estabas inscrito en este curso.');
redirect('aprender.php?curso=' . $cursoId);
