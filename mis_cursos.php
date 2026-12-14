<?php
require_once __DIR__ . '/includes/auth.php';
$u = requerir_login();
if (es_admin($u)) { redirect('admin/index.php'); }
$uid = (int) $u['id'];
$st = db()->prepare('SELECT i.*, c.nombre, c.horas, c.nivel, c.id AS cid, c.imagen, cat.nombre AS categoria FROM inscripciones i
    JOIN cursos c ON c.id = i.curso_id JOIN categorias cat ON cat.id = c.categoria_id WHERE i.usuario_id = ? ORDER BY i.ultimo_acceso DESC, i.inscrito_en DESC');
$st->execute([$uid]);
$cursos = $st->fetchAll();
$tit = db()->prepare('SELECT titulo FROM sesiones WHERE id = ?');
$titulo = 'Mis cursos';
include __DIR__ . '/includes/header.php';
?>
<div class="app-layout"><?php include __DIR__ . '/includes/sidebar.php'; ?>
<main class="app-main"><?= flash_render() ?>
  <h1>Mis cursos</h1>
  <?php if (!$cursos): ?><div class="card"><p>No estás inscrito en ningún curso todavía.</p><a class="btn btn-azul" href="<?= url('cursos.php') ?>">Explorar cursos</a></div>
  <?php else: ?><div class="grid g2"><?php foreach ($cursos as $c): $p = progreso_curso($uid, (int) $c['cid']);
      $ultima = null; if ($c['ultima_sesion_id']) { $tit->execute([$c['ultima_sesion_id']]); $ultima = $tit->fetchColumn(); } ?>
    <article class="card curso-card"><img src="<?= e(imagen_curso(['id' => $c['cid'], 'imagen' => $c['imagen']])) ?>" alt="" loading="lazy">
      <div class="cuerpo"><div class="meta"><span class="badge badge-azul"><?= e($c['categoria']) ?></span><span class="badge"><?= e($c['nivel']) ?></span>
        <?= $c['completado_en'] ? '<span class="badge badge-ok">Completado</span>' : '<span class="badge badge-aviso">En progreso</span>' ?></div>
        <h3><?= e($c['nombre']) ?></h3>
        <div class="barra"><span style="width:<?= (int) $p['porcentaje'] ?>%"></span></div>
        <p class="muted"><?= (int) $p['porcentaje'] ?> % · <?= (int) $p['hechas'] ?>/<?= (int) $p['total'] ?> sesiones<?= $ultima ? '<br>Última sesión: ' . e($ultima) : '' ?></p>
        <a class="btn btn-primary btn-bloque" href="<?= url('aprender.php?curso=' . (int) $c['cid']) ?>"><?= $p['porcentaje'] > 0 ? 'Continuar' : 'Empezar' ?></a></div></article>
  <?php endforeach; ?></div><?php endif; ?>
</main></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
