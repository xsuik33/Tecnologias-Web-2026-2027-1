<?php
// Layout de las vistas de la empresa (E, 15, 16 y 17). Cierra con css/layout_fin.php.
// Antes de incluirlo define: $titulo_pagina, $breadcrumb_actual y $menu_activo
// ('inicio' | 'perfil' | 'vacantes' | 'postulantes' | 'notificaciones').
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// base de datos: datos de la empresa con sesión iniciada
// SELECT nombre_comercial, estatus_validacion, nombre_contacto_rh, apellidos_contacto_rh
// FROM empresa WHERE id_usuario = $_SESSION['id_usuario']
$empresa_header = [
    'iniciales'        => 'ND',
    'nombre_comercial' => 'Nubia Digital',
    'verificada'       => true,
    'reclutador'       => 'Ana Torres',
    'reclutador_ini'   => 'AT',
    'total_notifs'     => 3,
    'total_sin_revisar'=> 18,
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($titulo_pagina ?? 'nexo.'); ?> — nexo.</title>
    <link rel="stylesheet" href="css/nexo.css">
    <link rel="stylesheet" href="css/empresa.css">
</head>
<body>

<header class="topbar">
    <div class="topbar-left">
        <!-- a la vista E, panel de la empresa -->
        <a href="empresa_panel.php" class="logo-nexo">nexo</a>
        <div class="breadcrumb">
            <?php echo $breadcrumb_actual ?? ''; ?>
        </div>
    </div>

    <div class="topbar-right">
        <!-- a la vista 17, buscar entre los postulantes -->
        <form action="empresa_postulantes.php" method="get">
            <input type="text" name="q" class="global-search" placeholder="Buscar candidatos o vacantes">
        </form>

        <!-- a la vista 19 de Notificaciones -->
        <a href="notificaciones.php?rol=empresa" class="notif-btn" title="Notificaciones">
            🔔 <span class="notif-badge"><?php echo (int)$empresa_header['total_notifs']; ?></span>
        </a>
        <div class="user-pill">
            <div class="avatar-circle"><?php echo htmlspecialchars($empresa_header['reclutador_ini']); ?></div>
            <div class="user-meta">
                <strong><?php echo htmlspecialchars($empresa_header['reclutador']); ?></strong>
                <small><?php echo htmlspecialchars($empresa_header['nombre_comercial']); ?></small>
            </div>
        </div>
    </div>
</header>

<div class="app-shell">
    <aside class="sidebar">
        <div>
            <div class="school-box">
                <div class="school-badge"><?php echo htmlspecialchars($empresa_header['iniciales']); ?></div>
                <div>
                    <strong><?php echo htmlspecialchars($empresa_header['nombre_comercial']); ?></strong>
                    <span><?php echo $empresa_header['verificada'] ? 'Cuenta verificada' : 'Validación pendiente'; ?></span>
                </div>
            </div>

            <div class="nav-section-title">RECLUTAMIENTO</div>
            <ul class="nav-menu">
                <li><a href="empresa_panel.php" class="<?php echo (($menu_activo ?? '') === 'inicio') ? 'active' : ''; ?>">Inicio</a></li>
                <li><a href="empresa_perfil.php" class="<?php echo (($menu_activo ?? '') === 'perfil') ? 'active' : ''; ?>">Perfil corporativo</a></li>
                <li><a href="empresa_vacante.php" class="<?php echo (($menu_activo ?? '') === 'vacantes') ? 'active' : ''; ?>">Mis vacantes</a></li>
                <li>
                    <a href="empresa_postulantes.php" class="<?php echo (($menu_activo ?? '') === 'postulantes') ? 'active' : ''; ?>">
                        <span>Postulantes</span>
                        <span class="nav-count"><?php echo (int)$empresa_header['total_sin_revisar']; ?></span>
                    </a>
                </li>
                <li><a href="notificaciones.php?rol=empresa" class="<?php echo (($menu_activo ?? '') === 'notificaciones') ? 'active' : ''; ?>">Notificaciones</a></li>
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
