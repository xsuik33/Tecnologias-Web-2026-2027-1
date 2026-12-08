<?php
/* Layout del alumno (Andrés). Cada vista define $titulo_pagina, $breadcrumb_actual
   y $menu_activo y luego incluye este archivo. Los datos salen de la base. */
require_once __DIR__ . '/../includes/app.php';
requerir_rol('alumno_egresado');

$_a = alumno_actual();
$alumno_header = [
    'iniciales'         => iniciales($_a['nombre'], $_a['apellido_paterno']),
    'nombre_corto'      => $_a['nombre'] . ' ' . $_a['apellido_paterno'],
    'siglas_centro'     => $_a['siglas_centro'] . ' · ' . $_a['siglas_institucion'],
    'siglas_institucion'=> $_a['siglas_institucion'],
    'centro'            => $_a['centro'],
    'plan_corto'        => $_a['carrera'] . ' ' . $_a['anio_vigencia'],
    'total_notifs'      => notificaciones_sin_leer(),
    'total_postuladas'  => (int)valor('SELECT count(*) FROM postulacion WHERE id_egresado = ?', [$_a['id_egresado']]),
    'total_guardadas'   => (int)valor('SELECT count(*) FROM vacante_guardada WHERE id_egresado = ?', [$_a['id_egresado']]),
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
        <a href="alumno_panel.php" class="logo-nexo">
             nexo
        </a>
        <div class="breadcrumb">
            <?php echo $breadcrumb_actual ?? ''; ?>
        </div>
    </div>

    <div class="topbar-right">
        <!-- a la vista 12 Búsqueda de Bolsa de vacantes -->
        <form action="alumno_vacantes.php" method="get">
            <input type="text" name="q" class="global-search" placeholder="Buscar vacantes, personas o empresas" value="<?php echo e($_GET['q'] ?? ''); ?>">
        </form>

        <!-- a la vista 19 de Notificaciones -->
        <a href="notificaciones.php" class="notif-btn" title="Notificaciones">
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
                <div class="school-badge"><?php echo e($alumno_header['siglas_institucion']); ?></div>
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
                    <a href="alumno_guardadas.php" class="<?php echo (($menu_activo ?? '') === 'guardadas') ? 'active' : ''; ?>">
                        <span> Guardadas</span>
                        <span class="nav-count"><?php echo (int)$alumno_header['total_guardadas']; ?></span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="sidebar-bottom">
            <ul class="nav-menu">
                <!-- a la vista 20 de Mi cuenta/Configuración -->
                <li><a href="cuenta.php" class="<?php echo (($menu_activo ?? '') === 'cuenta') ? 'active' : ''; ?>">⚙ Mi cuenta</a></li>
                <!-- a la vista 2 de Cerrar sesión/Login -->
                <li><a href="logout.php">↪ Cerrar sesión</a></li>
            </ul>
        </div>
    </aside>

    <main class="main-content">
        <?php mostrar_flash(); ?>
        <?php if ($_a['estatus_validacion'] !== 'aprobado'): ?>
            <div role="status" style="background:#FFF4DB;color:#8A6100;border-radius:10px;padding:10px 14px;margin:0 0 14px;font-size:14px">
                Tu cuenta está <strong><?php echo e(mb_strtolower(etiqueta($_a['estatus_validacion']))); ?></strong> por tu escuela<?php echo $_a['motivo_rechazo'] ? ': ' . e($_a['motivo_rechazo']) : ''; ?>. Puedes completar tu currículum, pero no ver ni postularte a vacantes hasta que te validen.
            </div>
        <?php endif; ?>