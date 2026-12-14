<?php
// Imagen representativa generada cuando el curso no tiene una subida
require_once __DIR__ . '/includes/functions.php';
$id = (int) ($_GET['id'] ?? 0);
$st = db()->prepare('SELECT nombre FROM cursos WHERE id = ?');
$st->execute([$id]);
$nombre = $st->fetchColumn() ?: 'Curso';
$palabras = preg_split('/\s+/', trim($nombre));
$ini = '';
foreach ($palabras as $w) { if (mb_strlen($w) > 2 && mb_strlen($ini) < 2) { $ini .= mb_strtoupper(mb_substr($w, 0, 1)); } }
if ($ini === '') { $ini = mb_strtoupper(mb_substr($nombre, 0, 1)); }
$h1 = ($id * 47) % 360; $h2 = ($h1 + 40) % 360;
header('Content-Type: image/svg+xml');
header('Cache-Control: public, max-age=86400');
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 360"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="hsl(<?= $h1 ?>,60%,32%)"/><stop offset="1" stop-color="hsl(<?= $h2 ?>,65%,48%)"/></linearGradient></defs><rect width="640" height="360" fill="url(#g)"/><g fill="none" stroke="#fff" stroke-opacity=".18" stroke-width="3"><circle cx="520" cy="60" r="120"/><circle cx="560" cy="300" r="80"/><circle cx="90" cy="320" r="100"/></g><circle cx="320" cy="180" r="84" fill="#FFC53D"/><text x="320" y="205" text-anchor="middle" font-family="Arial,sans-serif" font-weight="800" font-size="72" fill="#1B1F4B"><?= htmlspecialchars($ini, ENT_QUOTES, 'UTF-8') ?></text></svg>
