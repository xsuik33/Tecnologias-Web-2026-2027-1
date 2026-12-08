<?php
/* Cerrar sesión (enlace "Cerrar sesión" de todos los menús). */
require_once __DIR__ . '/includes/app.php';
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
session_start();
flash('ok', 'Cerraste sesión. ¡Hasta pronto!');
redirigir('iniciar_sesion.php');
