<?php
require_once __DIR__ . '/includes/auth.php';
$titulo = 'Inicio';
$destacados = db()->query("SELECT c.*, cat.nombre AS categoria,
    (SELECT COUNT(*) FROM modulos m WHERE m.curso_id = c.id) AS modulos
    FROM cursos c JOIN categorias cat ON cat.id = c.categoria_id WHERE c.estado = 'publicado' ORDER BY c.id DESC LIMIT 6")->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<section class="hero"><div class="hero-in">
  <div>
    <h1>Aprende con cursos prácticos y certifica lo que sabes</h1>
    <p>Estudia por módulos y sesiones, demuestra lo aprendido en evaluaciones y obtén un certificado digital verificable.</p>
    <div class="acciones">
      <a class="btn btn-primary" href="<?= url('cursos.php') ?>">Explorar cursos</a>
      <?php if (!$__u): ?><a class="btn btn-ghost" href="<?= url('registro.php') ?>">Crear cuenta gratis</a><?php else: ?><a class="btn btn-ghost" href="<?= url('dashboard.php') ?>">Ir a mi panel</a><?php endif; ?>
    </div>
  </div>
  <img src="<?= url('assets/img/logo.svg') ?>" alt="">
</div></section>
<main class="contenedor">
  <?= flash_render() ?>
  <h2>Cursos disponibles</h2>
  <?php if (!$destacados): ?>
    <div class="card"><p>Aún no hay cursos publicados.</p></div>
  <?php else: ?>
    <div class="grid g3">
      <?php foreach ($destacados as $c): include __DIR__ . '/includes/tarjeta_curso.php'; endforeach; ?>
    </div>
    <p class="centro"><a class="btn btn-azul" href="<?= url('cursos.php') ?>">Ver todos los cursos</a></p>
  <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
