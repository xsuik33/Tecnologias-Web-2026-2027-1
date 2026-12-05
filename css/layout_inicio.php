<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// conexion a base de datos del login?

$alumno_header = [
    'iniciales'         => '',
    'nombre_corto'      => '',
    'siglas_centro'     => '',
    'centro'            => '',
    'plan_corto'        => '',
    'total_notifs'      => 0,
    'total_postuladas'  => 0,
    'total_guardadas'   => 0,
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($titulo_pagina ?? 'nexo.'); ?> — nexo.</title>
    <link rel="stylesheet" href="css/nexo.css">
</head>
<body>

<header class="topbar">
    <div class="topbar-left">
        <!-- cambiar a vista de inicio, la 10 creo -->
        <a href="alumno_vacantes.php" class="logo-nexo">
             nexo
        </a>
        <div class="breadcrumb">
            <?php echo $breadcrumb_actual ?? ''; ?>
        </div>
    </div>

    <div class="topbar-right">
        <!-- a la vista 12 Búsqueda de Bolsa de vacantes -->
        <form action="alumno_vacantes.php" method="get">
            <input type="text" name="q" class="global-search" placeholder="Buscar vacantes, personas o empresas">
        </form>

        <!-- a la vista 19 de Notificaciones -->
        <a href="#" class="notif-btn" title="Notificaciones">
            🔔 <span class="notif-badge"><?php echo (int)$alumno_header['total_notifs']; ?></span>
        </a>
        <!-- modificar con la base de datos -->
        <div class="user-pill">
            <div class="avatar-circle"><?php echo htmlspecialchars($alumno_header['iniciales'] ?: 'AL'); ?></div>
            <div class="user-meta">
                <strong><?php echo htmlspecialchars($alumno_header['nombre_corto'] ?: 'Nombre del alumno'); ?></strong>
                <small><?php echo htmlspecialchars($alumno_header['siglas_centro'] ?: 'Escuela · Institución'); ?></small>
            </div>
        </div>
    </div>
</header>

<div class="app-shell">
    <aside class="sidebar">
        <div>
            <div class="school-box">
                <div class="school-badge">IPN</div>
                <div>
                    <strong><?php echo htmlspecialchars($alumno_header['centro'] ?: 'Centro académico'); ?></strong>
                    <span><?php echo htmlspecialchars($alumno_header['plan_corto'] ?: 'Plan de estudios'); ?></span>
                </div>
            </div>

            <div class="nav-section-title">MI ESPACIO</div>
            <ul class="nav-menu">
                <li>
                    <!-- a la vista 10 de Panel del alumno -->
                    <a href="alumno_panel.php" class="<?php echo (($menu_activo ?? '') === 'inicio') ? 'active' : ''; ?>"> Inicio</a>
                </li>
                <li>
                    <!-- a la vista 11 de Mi currículum -->
                    <a href="alumno_cv.php" class="<?php echo (($menu_activo ?? '') === 'cv') ? 'active' : ''; ?>"> Mi currículum</a>
                </li>
                <li>
                    <!-- a la vista 12 de Bolsa de vacantes -->
                    <a href="alumno_vacantes.php" class="<?php echo (($menu_activo ?? '') === 'vacantes') ? 'active' : ''; ?>"> Bolsa de vacantes</a>
                </li>
                <li>
                    <!-- a la vista 14 de Mis postulaciones -->
                    <a href="alumno_postulaciones.php" class="<?php echo (($menu_activo ?? '') === 'postulaciones') ? 'active' : ''; ?>">
                        <span> Mis postulaciones</span>
                        <span class="nav-count"><?php echo (int)$alumno_header['total_postuladas']; ?></span>
                    </a>
                </li>
                <li>
                    <!-- a la vista 15 de Vacantes guardadas -->
                    <a href="#" class="<?php echo (($menu_activo ?? '') === 'guardadas') ? 'active' : ''; ?>">
                        <span> Guardadas</span>
                        <span class="nav-count"><?php echo (int)$alumno_header['total_guardadas']; ?></span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="sidebar-bottom">
            <ul class="nav-menu">
                <!-- a la vista 20 de Mi cuenta/Configuración -->
                <li><a href="#">⚙ Mi cuenta</a></li>
                <!-- a la vista 2 de Cerrar sesión/Login -->
                <li><a href="#">↪ Cerrar sesión</a></li>
            </ul>
        </div>
    </aside>

    <main class="main-content">