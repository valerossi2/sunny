<?php
require_once __DIR__ . '/includes/auth.php';
$u = requerir_login();
solo_post();
$sesionId = (int) ($_POST['sesion'] ?? 0);
$st = db()->prepare('SELECT m.curso_id FROM sesiones s JOIN modulos m ON m.id = s.modulo_id WHERE s.id = ?');
$st->execute([$sesionId]);
$cursoId = (int) $st->fetchColumn();
if (!$cursoId || !esta_inscrito((int) $u['id'], $cursoId)) { http_response_code(403); exit('No tienes acceso a esta sesión.'); }

if (($_POST['accion'] ?? 'completar') === 'desmarcar') {
    db()->prepare('DELETE FROM progreso WHERE usuario_id = ? AND sesion_id = ?')->execute([$u['id'], $sesionId]);
    flash('info', 'Sesión desmarcada.');
    redirect('aprender.php?curso=' . $cursoId . '&sesion=' . $sesionId);
}
db()->prepare('INSERT IGNORE INTO progreso (usuario_id, sesion_id) VALUES (?, ?)')->execute([$u['id'], $sesionId]);
$cert = intentar_emitir_certificado((int) $u['id'], $cursoId);
// Siguiente sesión del curso, o la actual si es la última
$todas = db()->prepare('SELECT s.id FROM sesiones s JOIN modulos m ON m.id = s.modulo_id WHERE m.curso_id = ? ORDER BY m.orden, m.id, s.orden, s.id');
$todas->execute([$cursoId]);
$ids = array_map('intval', $todas->fetchAll(PDO::FETCH_COLUMN));
$pos = array_search($sesionId, $ids, true);
$destino = $ids[$pos + 1] ?? $sesionId;
flash('success', 'Sesión completada. ¡Buen trabajo!');
redirect('aprender.php?curso=' . $cursoId . '&sesion=' . $destino);
