<?php
require_once __DIR__ . '/includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_verificar(); cerrar_sesion(); }
header('Location: ' . url('login.php'));
exit;
