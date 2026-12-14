<?php
require_once __DIR__ . '/includes/auth.php';
if ($__ya = usuario_actual()) { redirect($__ya['rol'] === 'admin' ? 'admin/index.php' : 'dashboard.php'); }
$errores = [];
$v = ['nombre' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $v['nombre'] = trim($_POST['nombre'] ?? '');
    $v['email']  = trim($_POST['email'] ?? '');
    $p1 = (string) ($_POST['password'] ?? '');
    $p2 = (string) ($_POST['password2'] ?? '');
    if (mb_strlen($v['nombre']) < 3 || mb_strlen($v['nombre']) > 120) { $errores[] = 'Escribe tu nombre completo (mínimo 3 caracteres).'; }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) { $errores[] = 'El correo electrónico no es válido.'; }
    if ($m = validar_password($p1)) { $errores[] = $m; }
    if ($p1 !== $p2) { $errores[] = 'Las contraseñas no coinciden.'; }
    if (!$errores && buscar_usuario_por_email($v['email'])) { $errores[] = 'Ya existe una cuenta con ese correo.'; }
    if (!$errores) {
        $id = crear_usuario($v['nombre'], $v['email'], $p1);
        iniciar_sesion($id);
        flash('success', 'Cuenta creada. ¡Ya puedes inscribirte en un curso!');
        redirect('cursos.php');
    }
}
$titulo = 'Crear cuenta';
include __DIR__ . '/includes/header.php';
?>
<main class="contenedor">
  <div class="card form-card">
    <h1>Crear cuenta</h1>
    <?php foreach ($errores as $m): ?><div class="alert alert-error" role="alert"><?= e($m) ?></div><?php endforeach; ?>
    <form method="post" id="formRegistro" novalidate>
      <?= csrf_field() ?>
      <label for="nombre">Nombre completo</label>
      <input id="nombre" type="text" name="nombre" value="<?= e($v['nombre']) ?>" required maxlength="120" autocomplete="name">
      <label for="email">Correo electrónico</label>
      <input id="email" type="email" name="email" value="<?= e($v['email']) ?>" required autocomplete="email">
      <label for="password">Contraseña</label>
      <input id="password" type="password" name="password" required autocomplete="new-password">
      <label for="password2">Repite la contraseña</label>
      <input id="password2" type="password" name="password2" required autocomplete="new-password">
      <div class="error-campo" data-error-pass></div>
      <p class="muted">Mínimo 8 caracteres, con letras y números.</p>
      <button class="btn btn-primary btn-bloque" type="submit">Crear cuenta</button>
    </form>
    <p class="muted centro">¿Ya tienes cuenta? <a href="<?= url('login.php') ?>">Inicia sesión</a></p>
  </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
