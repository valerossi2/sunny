<?php
require_once __DIR__ . '/includes/auth.php';
$id = (int) ($_GET['id'] ?? 0);
$u = usuario_actual();
$c = obtener_curso($id, es_admin($u));
if (!$c) { http_response_code(404); $titulo = 'Curso no encontrado'; include __DIR__ . '/includes/header.php'; echo '<main class="contenedor"><div class="card"><h1>Curso no encontrado</h1><a href="' . url('cursos.php') . '">Volver al catálogo</a></div></main>'; include __DIR__ . '/includes/footer.php'; exit; }
$titulo = $c['nombre'];
$est = estadisticas_curso($id);
$temario = temario_curso($id);
$inscrito = $u ? esta_inscrito((int) $u['id'], $id) : false;
$prog = $inscrito ? progreso_curso((int) $u['id'], $id) : null;
$finales = db()->prepare('SELECT COUNT(*) FROM evaluaciones WHERE curso_id = ?'); $finales->execute([$id]); $nEval = (int) $finales->fetchColumn();
include __DIR__ . '/includes/header.php';
?>
<main class="contenedor">
  <?= flash_render() ?>
  <div class="grid" style="grid-template-columns:minmax(0,2fr) minmax(0,1fr);align-items:start">
    <div>
      <div class="meta"><span class="badge badge-azul"><?= e($c['categoria']) ?></span><span class="badge"><?= e($c['nivel']) ?></span>
        <?php if ($c['estado'] !== 'publicado'): ?><span class="badge badge-aviso"><?= e(ucfirst($c['estado'])) ?> (solo visible para administradores)</span><?php endif; ?></div>
      <h1><?= e($c['nombre']) ?></h1>
      <p class="muted" style="font-size:18px"><?= e($c['descripcion_corta']) ?></p>
      <img src="<?= e(imagen_curso($c)) ?>" alt="" style="width:100%;border-radius:16px;margin:12px 0">
      <section class="bloque"><h2>Descripción</h2><p><?= texto_html($c['descripcion']) ?></p></section>
      <?php if (trim((string) $c['objetivos']) !== ''): ?><section class="bloque"><h2>Objetivos de aprendizaje</h2><?= lista_html($c['objetivos']) ?></section><?php endif; ?>
      <?php if (trim((string) $c['aprendizajes']) !== ''): ?><section class="bloque"><h2>Qué aprenderás</h2><?= lista_html($c['aprendizajes']) ?></section><?php endif; ?>
      <?php if (trim((string) $c['requisitos']) !== ''): ?><section class="bloque"><h2>Requisitos previos</h2><?= lista_html($c['requisitos']) ?></section><?php endif; ?>
      <?php if (trim((string) $c['habilidades']) !== ''): ?><section class="bloque"><h2>Habilidades que desarrollarás</h2><?= lista_html($c['habilidades']) ?></section><?php endif; ?>
      <section class="bloque"><h2>Temario</h2>
        <?php if (!$temario): ?><p class="muted">El temario de este curso se está preparando.</p><?php endif; ?>
        <?php foreach ($temario as $i => $m): ?>
          <div class="card" style="margin-bottom:12px"><h3>Módulo <?= $i + 1 ?>: <?= e($m['titulo']) ?></h3>
            <ol style="margin:0;padding-left:22px"><?php foreach ($m['sesiones'] as $s): ?><li><?= e($s['titulo']) ?></li><?php endforeach; ?></ol>
            <?php foreach ($m['evaluaciones'] as $ev): ?><p class="muted" style="margin:8px 0 0">📝 Evaluación: <?= e($ev['titulo']) ?></p><?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </section>
    </div>
    <aside class="card" style="position:sticky;top:78px">
      <div class="grid g2" style="gap:10px">
        <div class="stat"><div class="num"><?= (int) $c['horas'] ?></div><div class="muted">horas</div></div>
        <div class="stat"><div class="num"><?= (int) $est['modulos'] ?></div><div class="muted">módulos</div></div>
        <div class="stat"><div class="num"><?= (int) $est['sesiones'] ?></div><div class="muted">sesiones</div></div>
        <div class="stat"><div class="num"><?= $nEval ?></div><div class="muted">evaluaciones</div></div>
      </div>
      <hr style="border:0;border-top:1px solid var(--borde)">
      <p><strong>Certificado:</strong> al completar todas las sesiones y aprobar las evaluaciones con al menos <?= (int) $c['nota_minima'] ?> %, recibirás un certificado digital verificable emitido por <?= e(config_valor('institucion', APP_NAME)) ?>.</p>
      <?php if ($inscrito): ?>
        <p><div class="barra"><span style="width:<?= (int) $prog['porcentaje'] ?>%"></span></div><span class="muted"><?= (int) $prog['porcentaje'] ?> % completado</span></p>
        <a class="btn btn-primary btn-bloque" href="<?= url('aprender.php?curso=' . $id) ?>"><?= $prog['porcentaje'] > 0 ? 'Continuar el curso' : 'Empezar el curso' ?></a>
      <?php elseif ($u): ?>
        <?php if ($c['estado'] === 'publicado' && $est['sesiones'] > 0): ?>
          <form method="post" action="<?= url('inscribir.php') ?>"><?= csrf_field() ?><input type="hidden" name="curso" value="<?= $id ?>"><button class="btn btn-primary btn-bloque" type="submit">Inscribirme gratis</button></form>
        <?php else: ?><p class="alert alert-warning">Este curso aún no tiene contenido disponible para inscripción.</p><?php endif; ?>
        <?php if (es_admin($u)): ?><a class="btn btn-ghost btn-bloque" style="margin-top:10px" href="<?= url('aprender.php?curso=' . $id) ?>">Previsualizar contenido</a><?php endif; ?>
      <?php else: ?>
        <?php $_SESSION['volver'] = $_SERVER['REQUEST_URI']; ?>
        <a class="btn btn-primary btn-bloque" href="<?= url('login.php') ?>">Inicia sesión para inscribirte</a>
        <p class="centro muted">¿Sin cuenta? <a href="<?= url('registro.php') ?>">Regístrate</a></p>
      <?php endif; ?>
    </aside>
  </div>
</main>
<style>@media(max-width:900px){main .grid[style*="2fr"]{grid-template-columns:1fr!important}}</style>
<?php include __DIR__ . '/includes/footer.php'; ?>
