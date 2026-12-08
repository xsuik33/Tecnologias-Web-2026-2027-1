<?php
// Layout de las vistas de la empresa (E, 15, 16 y 17). Cierra con css/layout_fin.php.
// Antes de incluirlo define: $titulo_pagina, $breadcrumb_actual y $menu_activo
// ('inicio' | 'perfil' | 'vacantes' | 'postulantes' | 'notificaciones' | 'cuenta').
require_once __DIR__ . '/../includes/app.php';
requerir_rol('empresa');

$_em = empresa_actual();
$empresa_header = [
    'iniciales'        => siglas_empresa($_em['nombre_comercial']),
    'nombre_comercial' => $_em['nombre_comercial'],
    'verificada'       => $_em['estatus_validacion'] === 'aprobado',
    'estatus'          => $_em['estatus_validacion'],
    'reclutador'       => trim($_em['nombre_contacto_rh'] . ' ' . $_em['apellidos_contacto_rh']),
    'reclutador_ini'   => iniciales($_em['nombre_contacto_rh'], $_em['apellidos_contacto_rh']),
    'total_notifs'     => notificaciones_sin_leer(),
    'total_sin_revisar'=> (int)valor("SELECT count(*) FROM postulacion p JOIN vacante v USING (id_vacante)
                                       WHERE v.id_empresa = ? AND p.estatus = 'postulado'", [$_em['id_empresa']]),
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
            <input type="text" name="q" class="global-search" placeholder="Buscar candidatos o vacantes" value="<?php echo e($_GET['q'] ?? ''); ?>">
        </form>

        <!-- a la vista 19 de Notificaciones -->
        <a href="notificaciones.php" class="notif-btn" title="Notificaciones">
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
                    <span><?php echo $empresa_header['verificada'] ? 'Cuenta verificada' : ($empresa_header['estatus'] === 'rechazado' ? 'Validación rechazada' : 'Validación pendiente'); ?></span>
                </div>
            </div>

            <div class="nav-section-title">RECLUTAMIENTO</div>
            <ul class="nav-menu">
                <li><a href="empresa_panel.php" class="<?php echo (($menu_activo ?? '') === 'inicio') ? 'active' : ''; ?>">Inicio</a></li>
                <li><a href="empresa_perfil.php" class="<?php echo (($menu_activo ?? '') === 'perfil') ? 'active' : ''; ?>">Perfil corporativo</a></li>
                <li><a href="empresa_panel.php#vacantes" class="<?php echo (($menu_activo ?? '') === 'vacantes') ? 'active' : ''; ?>">Mis vacantes</a></li>
                <li>
                    <a href="empresa_postulantes.php" class="<?php echo (($menu_activo ?? '') === 'postulantes') ? 'active' : ''; ?>">
                        <span>Postulantes</span>
                        <span class="nav-count"><?php echo (int)$empresa_header['total_sin_revisar']; ?></span>
                    </a>
                </li>
                <li><a href="notificaciones.php" class="<?php echo (($menu_activo ?? '') === 'notificaciones') ? 'active' : ''; ?>">Notificaciones</a></li>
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
        <?php if (!$empresa_header['verificada']): ?>
            <div role="status" style="background:#FFF4DB;color:#8A6100;border-radius:10px;padding:10px 14px;margin:0 0 14px;font-size:14px">
                <?php if ($empresa_header['estatus'] === 'rechazado'): ?>
                    Tu registro fue rechazado<?php echo $_em['motivo_rechazo'] ? ': ' . e($_em['motivo_rechazo']) : ''; ?>. Corrige tus datos en Perfil corporativo y escribe al administrador.
                <?php else: ?>
                    Tu empresa está en revisión. Puedes completar tu perfil y preparar vacantes como borrador, pero no publicarlas hasta que te aprueben.
                <?php endif; ?>
            </div>
        <?php endif; ?>
