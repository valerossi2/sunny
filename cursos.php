<?php
require_once __DIR__ . '/includes/auth.php';
$titulo = 'Catálogo de cursos';
$q = trim($_GET['q'] ?? '');
$cat = (int) ($_GET['categoria'] ?? 0);
$nivel = $_GET['nivel'] ?? '';
$orden = $_GET['orden'] ?? 'nombre';
$niveles = ['Básico', 'Intermedio', 'Avanzado'];
$ordenes = ['nombre' => 'c.nombre ASC', 'horas_asc' => 'c.horas ASC, c.nombre ASC', 'horas_desc' => 'c.horas DESC, c.nombre ASC'];
if (!isset($ordenes[$orden])) { $orden = 'nombre'; }

$where = ["c.estado = 'publicado'"]; $par = [];
if ($q !== '') { $where[] = '(c.nombre LIKE ? OR c.descripcion_corta LIKE ?)'; $par[] = "%$q%"; $par[] = "%$q%"; }
if ($cat > 0) { $where[] = 'c.categoria_id = ?'; $par[] = $cat; }
if (in_array($nivel, $niveles, true)) { $where[] = 'c.nivel = ?'; $par[] = $nivel; } else { $nivel = ''; }
$st = db()->prepare('SELECT c.*, cat.nombre AS categoria, (SELECT COUNT(*) FROM modulos m WHERE m.curso_id = c.id) AS modulos
    FROM cursos c JOIN categorias cat ON cat.id = c.categoria_id WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $ordenes[$orden]);
$st->execute($par);
$cursos = $st->fetchAll();
$categorias = db()->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<main class="contenedor">
  <?= flash_render() ?>
  <h1>Catálogo de cursos</h1>
  <form class="filtros card" method="get" data-autoenviar role="search">
    <div><label for="q">Buscar</label><input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Nombre o tema del curso"></div>
    <div><label for="categoria">Categoría</label><select id="categoria" name="categoria"><option value="0">Todas</option>
      <?php foreach ($categorias as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $cat === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option><?php endforeach; ?></select></div>
    <div><label for="nivel">Nivel</label><select id="nivel" name="nivel"><option value="">Todos</option>
      <?php foreach ($niveles as $n): ?><option <?= $nivel === $n ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?></select></div>
    <div><label for="orden">Ordenar por</label><select id="orden" name="orden">
      <option value="nombre" <?= $orden === 'nombre' ? 'selected' : '' ?>>Nombre (A-Z)</option>
      <option value="horas_asc" <?= $orden === 'horas_asc' ? 'selected' : '' ?>>Duración: menor a mayor</option>
      <option value="horas_desc" <?= $orden === 'horas_desc' ? 'selected' : '' ?>>Duración: mayor a menor</option></select></div>
    <div><button class="btn btn-azul" type="submit">Buscar</button></div>
  </form>
  <p class="muted"><?= count($cursos) ?> curso(s) encontrado(s)</p>
  <?php if (!$cursos): ?>
    <div class="card centro"><p>No hay cursos que coincidan con tu búsqueda.</p><a class="btn btn-ghost" href="<?= url('cursos.php') ?>">Limpiar filtros</a></div>
  <?php else: ?>
    <div class="grid g3"><?php foreach ($cursos as $c): include __DIR__ . '/includes/tarjeta_curso.php'; endforeach; ?></div>
  <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
