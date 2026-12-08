<?php
/* Layout de los administradores (vistas 04–09). Sale del encabezado y la barra
   lateral que venían repetidos en cada archivo de vistas1.zip; aquí se llena con
   la sesión. El menú cambia según el rol: admin_global o admin_centro.
   Variables que pone cada vista: $titulo_pagina, $breadcrumb_actual, $menu_activo,
   y opcional $admin_css_app = true para cargar también los estilos de la app. */
require_once __DIR__ . '/../includes/app.php';
$_u = requerir_rol('admin_global', 'admin_centro');
$ad = admin_actual();
$es_global = $_u['rol'] === 'admin_global';

$pend_val = $pend_mod = 0;
if ($es_global) {
    $pend_val = (int)valor("SELECT count(*) FROM empresa WHERE estatus_validacion = 'pendiente'");
    $pend_mod = (int)valor("SELECT count(*) FROM reporte_vacante WHERE estatus = 'pendiente'");
} elseif ($ad['id_centro']) {
    $pend_val = (int)valor("SELECT count(*) FROM alumno_egresado a JOIN plan_estudios p USING (id_plan)
                            WHERE a.estatus_validacion = 'pendiente' AND p.id_centro = ?", [$ad['id_centro']]);
    $pend_mod = (int)valor("SELECT count(*) FROM reporte_vacante r JOIN vacante_centro vc USING (id_vacante)
                            WHERE r.estatus = 'pendiente' AND vc.id_centro = ?", [$ad['id_centro']]);
}
$_noti = notificaciones_sin_leer();
$menu = $es_global
    ? ['instituciones' => ['admin_instituciones.php', 'Instituciones', null],
       'validacion'    => ['centro_validacion.php?tab=empresas', 'Validar empresas', $pend_val],
       'moderacion'    => ['centro_moderacion.php', 'Moderación', $pend_mod]]
    : ['panel'      => ['centro_panel.php', 'Panel', null],
       'validacion' => ['centro_validacion.php', 'Validación', $pend_val],
       'moderacion' => ['centro_moderacion.php', 'Moderación', $pend_mod],
       'planes'     => ['centro_planes.php', 'Planes de estudio', null],
       'perfiles'   => ['centro_perfiles.php', 'Perfiles y habilidades', null]];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($titulo_pagina ?? 'Administración') ?> · nexo.</title>
  <?php if (!empty($admin_css_app)): ?><link rel="stylesheet" href="css/nexo.css"><link rel="stylesheet" href="css/empresa.css"><?php endif; ?>
  <link rel="stylesheet" href="css/admin.css">
</head>
<body>
  <header class="topbar">
    <div class="topbar-left">
      <a href="<?= inicio_por_rol($_u['rol']) ?>" class="brand-logo"><img src="imagenes/logo.png" alt="nexo." style="height:30px; width:auto; display:block;"></a>
      <div class="breadcrumb"><?= e($es_global ? 'Plataforma' : ($ad['siglas_centro'] ?? '')) ?> / <strong><?= $breadcrumb_actual ?? '' ?></strong></div>
    </div>
    <div class="topbar-right">
      <form class="topbar-search" action="centro_validacion.php" method="get">
        <input type="text" name="q" placeholder="Buscar personas o empresas">
      </form>
      <a href="notificaciones.php" class="icon-bell" title="Notificaciones" style="position:relative;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
        <?php if ($_noti): ?><span style="position:absolute; top:-4px; right:-6px; background:var(--rojo); color:#fff; font-size:10px; border-radius:9px; padding:0 5px;"><?= $_noti ?></span><?php endif; ?>
      </a>
      <div class="user-pill">
        <div class="user-avatar"><?= e(iniciales($ad['nombre'], $ad['apellido_paterno'])) ?></div>
        <div class="user-info-text">
          <strong><?= e($ad['nombre'] . ' ' . $ad['apellido_paterno']) ?></strong>
          <span><?= $es_global ? 'Administrador global' : 'Admin. de centro' ?></span>
        </div>
      </div>
    </div>
  </header>

  <div class="app-layout">
    <aside class="sidebar">
      <div>
        <?php if (!$es_global): ?>
        <div class="sidebar-school">
          <div class="school-badge"><?= e($ad['siglas_institucion']) ?></div>
          <div class="school-meta"><strong><?= e($ad['siglas_centro']) ?></strong><span><?= e($ad['institucion']) ?></span></div>
        </div>
        <?php endif; ?>
        <div class="nav-section-title"><?= $es_global ? 'PLATAFORMA' : 'ADMINISTRACIÓN' ?></div>
        <ul class="nav-list">
          <?php foreach ($menu as $k => [$href, $txt, $cnt]): ?>
            <li><a href="<?= $href ?>" class="nav-link <?= ($menu_activo ?? '') === $k ? 'active' : '' ?>"><span class="nav-link-left"><?= $txt ?></span><?php if ($cnt !== null): ?><span class="nav-count <?= $cnt ? '' : 'muted' ?>"><?= $cnt ?></span><?php endif; ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="sidebar-bottom">
        <ul class="nav-list">
          <li><a href="notificaciones.php" class="nav-link <?= ($menu_activo ?? '') === 'notificaciones' ? 'active' : '' ?>"><span class="nav-link-left">Notificaciones</span></a></li>
          <li><a href="cuenta.php" class="nav-link <?= ($menu_activo ?? '') === 'cuenta' ? 'active' : '' ?>"><span class="nav-link-left">Mi cuenta</span></a></li>
          <li><a href="logout.php" class="nav-link"><span class="nav-link-left">Cerrar sesión</span></a></li>
        </ul>
      </div>
    </aside>

    <main class="main-content">
      <?php mostrar_flash(); ?>
