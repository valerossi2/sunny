<?php
require_once __DIR__ . '/includes/auth.php';
if ($__ya = usuario_actual()) { redirect($__ya['rol'] === 'admin' ? 'admin/index.php' : 'dashboard.php'); }
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $email = trim($_POST['email'] ?? '');
    $pass  = (string) ($_POST['password'] ?? '');
    $_SESSION['intentos'] = $_SESSION['intentos'] ?? ['n' => 0, 't' => time()];
    if (time() - $_SESSION['intentos']['t'] > 300) { $_SESSION['intentos'] = ['n' => 0, 't' => time()]; }
    if ($_SESSION['intentos']['n'] >= 5) {
        $error = 'Demasiados intentos. Espera unos minutos e inténtalo de nuevo.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
        $error = 'Escribe un correo y una contraseña válidos.';
    } else {
        $u = buscar_usuario_por_email($email);
        if ($u && password_verify($pass, $u['password'])) {
            $volver = $_SESSION['volver'] ?? '';
            iniciar_sesion((int) $u['id']);
            $_SESSION['intentos'] = ['n' => 0, 't' => time()];
            flash('success', 'Bienvenido, ' . $u['nombre'] . '.');
            if ($volver !== '' && strpos($volver, BASE_URL) === 0 && strpos($volver, '//') !== 0) { redirect($volver); }
            redirect($u['rol'] === 'admin' ? 'admin/index.php' : 'dashboard.php');
        }
        $_SESSION['intentos']['n']++;
        $error = 'Correo o contraseña incorrectos.';
    }
}
$titulo = 'Iniciar sesión';
include __DIR__ . '/includes/header.php';
?>
<main class="contenedor">
  <div class="card form-card">
    <h1>Iniciar sesión</h1>
    <?= flash_render() ?>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <label for="email">Correo electrónico</label>
      <input id="email" type="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
      <label for="password">Contraseña</label>
      <input id="password" type="password" name="password" required autocomplete="current-password">
      <p><button class="btn btn-primary btn-bloque" type="submit">Entrar</button></p>
    </form>
    <p class="muted centro">¿No tienes cuenta? <a href="<?= url('registro.php') ?>">Regístrate</a></p>
  </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
