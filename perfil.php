<?php
require_once __DIR__ . '/includes/auth.php';
$u = requerir_login();
$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $nombre = trim($_POST['nombre'] ?? '');
    if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 120) { $errores[] = 'Escribe un nombre válido (mínimo 3 caracteres).'; }
    $nueva = (string) ($_POST['password'] ?? '');
    if ($nueva !== '') {
        if ($m = validar_password($nueva)) { $errores[] = $m; }
        $actual = buscar_usuario_por_email($u['email']);
        if (!password_verify((string) ($_POST['actual'] ?? ''), $actual['password'])) { $errores[] = 'La contraseña actual no es correcta.'; }
    }
    $foto = '';
    if (!$errores) { try { $foto = subir_archivo('foto', 'imagen'); } catch (RuntimeException $e) { $errores[] = $e->getMessage(); } }
    if (!$errores) {
        db()->prepare('UPDATE usuarios SET nombre = ? WHERE id = ?')->execute([$nombre, $u['id']]);
        if ($nueva !== '') { db()->prepare('UPDATE usuarios SET password = ? WHERE id = ?')->execute([password_hash($nueva, PASSWORD_DEFAULT), $u['id']]); }
        if ($foto !== '') { borrar_archivo($u['foto']); db()->prepare('UPDATE usuarios SET foto = ? WHERE id = ?')->execute([$foto, $u['id']]); }
        flash('success', 'Perfil actualizado.');
        redirect('perfil.php');
    }
}
$titulo = 'Mi perfil';
include __DIR__ . '/includes/header.php';
?>
<div class="app-layout"><?php include __DIR__ . '/includes/sidebar.php'; ?>
<main class="app-main"><?= flash_render() ?>
  <h1>Mi perfil</h1>
  <?php foreach ($errores as $m): ?><div class="alert alert-error"><?= e($m) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" class="card" style="max-width:560px"><?= csrf_field() ?>
    <label for="nombre">Nombre completo</label><input id="nombre" type="text" name="nombre" value="<?= e($u['nombre']) ?>" required maxlength="120">
    <p class="muted">El nombre se usará en tus certificados nuevos.</p>
    <label>Correo</label><input type="text" value="<?= e($u['email']) ?>" disabled>
    <label for="foto">Fotografía de perfil (JPG, PNG o WebP, máx. 2 MB)</label><input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp">
    <hr style="border:0;border-top:1px solid var(--borde);margin:20px 0">
    <strong>Cambiar contraseña (opcional)</strong>
    <label for="actual">Contraseña actual</label><input id="actual" type="password" name="actual" autocomplete="current-password">
    <label for="password">Nueva contraseña</label><input id="password" type="password" name="password" autocomplete="new-password">
    <p><button class="btn btn-primary" type="submit">Guardar cambios</button></p>
  </form>
</main></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
