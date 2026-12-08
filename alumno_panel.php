<?php
/* VISTA 10 · PANEL DEL ALUMNO — Daniel. Conectada a la base por Kukulkán Nexus. */
require_once __DIR__ . '/includes/app.php';
requerir_rol('alumno_egresado');

$a = alumno_actual();
$validado = $a['estatus_validacion'] === 'aprobado';
$alumno = [
    'iniciales'          => iniciales($a['nombre'], $a['apellido_paterno']),
    'nombre_completo'    => $a['nombre'] . ' ' . $a['apellido_paterno'],
    'primer_nombre'      => mb_strtoupper(explode(' ', $a['nombre'])[0]),
    'siglas_institucion' => $a['siglas_institucion'],
    'siglas_centro'      => $a['siglas_centro'],
    'centro'             => $a['centro'],
    'carrera'            => $a['carrera'] . ' ' . $a['anio_vigencia'],
];
$idE = (int)$a['id_egresado'];

// Indicadores
$k = fila("SELECT count(*) FILTER (WHERE estatus NOT IN ('seleccionado','no_seleccionado')) AS activas,
                  count(*) FILTER (WHERE estatus = 'cv_visto') AS vistos,
                  count(*) FILTER (WHERE estatus = 'entrevista') AS entrevistas,
                  count(*) AS total
             FROM postulacion WHERE id_egresado = ?", [$idE]);
$guardadas = (int)valor('SELECT count(*) FROM vacante_guardada WHERE id_egresado = ?', [$idE]);
$notifs = notificaciones_sin_leer();

$recomendadas = $validado
    ? buscar_vacantes(['id_centro' => $a['id_centro'], 'id_egresado' => $idE, 'orden' => 'match'], 3)
    : ['total' => 0, 'filas' => []];
$altas = count(array_filter($recomendadas['filas'], fn($v) => $v['porcentaje'] >= 80));
$disponibles = $validado ? buscar_vacantes(['id_centro' => $a['id_centro']], 1)['total'] : 0;
$idsGuardadas = array_column(filas('SELECT id_vacante FROM vacante_guardada WHERE id_egresado = ?', [$idE]), 'id_vacante');

// Estado de cada sección del CV
$cv = fila('SELECT (SELECT count(*) FROM experiencia_laboral WHERE id_curriculum = c.id_curriculum) AS exp,
                   (SELECT count(*) FROM curriculum_habilidad WHERE id_curriculum = c.id_curriculum) AS hab,
                   (SELECT count(*) FROM curriculum_idioma WHERE id_curriculum = c.id_curriculum) AS idi,
                   (SELECT count(*) FROM curriculum_certificacion WHERE id_curriculum = c.id_curriculum) AS cert
              FROM curriculum c WHERE c.id_egresado = ?', [$idE]) ?? ['exp' => 0, 'hab' => 0, 'idi' => 0, 'cert' => 0];
$secciones = [
    ['Datos personales y académicos', $a['telefono'] && $a['id_perfil'] && $a['objetivo_profesional']],
    ['Experiencia', $cv['exp'] > 0],
    ['Habilidades', $cv['hab'] > 0],
    ['Idiomas', $cv['idi'] > 0],
    ['Certificaciones y cursos', $cv['cert'] > 0],
];
$completas = count(array_filter($secciones, fn($x) => $x[1]));

$kpis = [
    ['num' => $k['activas'], 'titulo' => 'Postulaciones activas', 'sub' => $k['vistos'] . ' con CV visto'],
    ['num' => $k['entrevistas'], 'titulo' => 'Entrevistas', 'sub' => 'en proceso'],
    ['num' => $disponibles, 'titulo' => 'Vacantes para ti', 'sub' => 'dirigidas a ' . $a['siglas_centro']],
    ['num' => round($completas * 100 / 5) . '%', 'titulo' => 'CV completo', 'sub' => "$completas de 5 secciones"],
];

$entrevista = fila("SELECT en.fecha_hora, en.modalidad, en.lugar_enlace, v.titulo, em.nombre_comercial
                      FROM entrevista en JOIN postulacion p USING (id_postulacion)
                      JOIN vacante v USING (id_vacante) JOIN empresa em USING (id_empresa)
                     WHERE p.id_egresado = ? AND en.estatus = 'agendada' AND en.fecha_hora >= now()
                     ORDER BY en.fecha_hora LIMIT 1", [$idE]);

$movimientos = filas("SELECT h.estatus, h.fecha, h.comentario, em.nombre_comercial, v.titulo
                        FROM postulacion_historial h JOIN postulacion p USING (id_postulacion)
                        JOIN vacante v USING (id_vacante) JOIN empresa em USING (id_empresa)
                       WHERE p.id_egresado = ? ORDER BY h.fecha DESC LIMIT 4", [$idE]);

$frase = !$validado
    ? 'Tu cuenta está en revisión por tu escuela. Mientras tanto completa tu currículum.'
    : ($entrevista ? 'Tienes una entrevista próxima' : 'Aún no tienes entrevistas agendadas')
      . ($altas ? " y $altas vacante" . ($altas > 1 ? 's' : '') . ' con más de 80% de compatibilidad.' : '. Explora la bolsa para encontrar tu siguiente oportunidad.');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi espacio - Inicio | nexo.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/alumno_panel.css">
</head>
<body>

    <!-- BARRA SUPERIOR -->
    <header class="topbar">
        <div class="topbar-left">
            <a href="alumno_panel.php" class="brand">
                <span class="brand-icon">
                    <svg width="24" height="14" viewBox="0 0 28 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M7.5 13.5C4.46243 13.5 2 11.0376 2 8C2 4.96243 4.46243 2.5 7.5 2.5C11.5 2.5 16.5 13.5 20.5 13.5C23.5376 13.5 26 11.0376 26 8C26 4.96243 23.5376 2.5 20.5 2.5C16.5 2.5 11.5 13.5 7.5 13.5Z" stroke="#1B2B48" stroke-width="2.6" stroke-linecap="round"/>
                        <path d="M20.5 2.5C23.5376 2.5 26 4.96243 26 8C26 11.0376 23.5376 13.5 20.5 13.5C18.2 13.5 15.8 11.4 14 9.2" stroke="#2A9D9F" stroke-width="2.6" stroke-linecap="round"/>
                    </svg>
                </span>
                <span class="brand-name">nexo<span class="dot">.</span></span>
            </a>
            <span class="breadcrumb">Mi espacio / Inicio</span>
        </div>

        <div class="topbar-right">
            <form action="alumno_vacantes.php" method="GET" class="topbar-search">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#566273" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" name="q" placeholder="Buscar vacantes, personas o empresas">
            </form>

            <a href="notificaciones.php" class="notif-btn" aria-label="Notificaciones" style="position:relative">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
                <?php if ($notifs): ?><span style="position:absolute;top:-4px;right:-4px;background:#2A9D9F;color:#fff;border-radius:9px;font-size:10px;padding:1px 5px;font-weight:700"><?php echo $notifs; ?></span><?php endif; ?>
            </a>

            <a href="cuenta.php" class="user-profile">
                <span class="avatar"><?php echo htmlspecialchars($alumno['iniciales']); ?></span>
                <div class="user-meta">
                    <strong><?php echo htmlspecialchars($alumno['nombre_completo']); ?></strong>
                    <span><?php echo e($alumno['siglas_centro']); ?> · <?php echo htmlspecialchars($alumno['siglas_institucion']); ?></span>
                </div>
            </a>
        </div>
    </header>

    <!-- CONTENEDOR PRINCIPAL (SIDEBAR + DASHBOARD) -->
    <div class="dashboard-layout">
        <!-- BARRA LATERAL -->
        <aside class="sidebar">
            <div class="sidebar-top">
                <div class="school-box">
                    <span class="school-badge"><?php echo htmlspecialchars($alumno['siglas_institucion']); ?></span>
                    <div class="school-info">
                        <strong><?php echo htmlspecialchars($alumno['centro']); ?></strong>
                        <span><?php echo htmlspecialchars($alumno['carrera']); ?></span>
                    </div>
                </div>

                <span class="menu-label">MI ESPACIO</span>
                <nav class="side-nav">
                    <a href="alumno_panel.php" class="side-link active">
                        <span>Inicio</span>
                    </a>
                    <a href="alumno_cv.php" class="side-link">
                        <span>Mi currículum</span>
                    </a>
                    <a href="alumno_vacantes.php" class="side-link">
                        <span>Bolsa de vacantes</span>
                    </a>
                    <a href="alumno_postulaciones.php" class="side-link">
                        <span>Mis postulaciones</span>
                        <span class="nav-pill"><?php echo (int)$k['total']; ?></span>
                    </a>
                    <a href="alumno_guardadas.php" class="side-link">
                        <span>Guardadas</span>
                        <span class="nav-pill"><?php echo $guardadas; ?></span>
                    </a>
                </nav>
            </div>

            <div class="sidebar-bottom">
                <a href="cuenta.php" class="side-link">Mi cuenta</a>
                <a href="logout.php" class="side-link">Cerrar sesión</a>
            </div>
        </aside>

        <!-- CONTENIDO CENTRAL -->
        <main class="dashboard-main">
            <!-- Bienvenida -->
            <?php mostrar_flash(); ?>
            <div class="welcome-header">
                <div>
                    <span class="eyebrow">HOLA, <?php echo htmlspecialchars($alumno['primer_nombre']); ?></span>
                    <h1>Tu próximo paso empieza aquí.</h1>
                    <p><?php echo e($frase); ?></p>
                </div>
                <a href="alumno_vacantes.php" class="btn-primary">Explorar vacantes &rarr;</a>
            </div>

            <!-- Tarjetas KPI (Indicadores) -->
            <section class="kpi-grid">
                <?php foreach ($kpis as $kp): ?>
                <article class="kpi-card">
                    <div class="kpi-inner">
                        <span class="kpi-num"><?php echo e((string)$kp['num']); ?></span>
                        <strong><?php echo e($kp['titulo']); ?></strong>
                        <span class="kpi-sub"><?php echo e($kp['sub']); ?></span>
                    </div>
                </article>
                <?php endforeach; ?>
            </section>

            <!-- Banner Próxima Entrevista -->
            <?php if ($entrevista): ?>
            <section class="interview-banner">
                <div>
                    <span class="banner-eyebrow">PRÓXIMA ENTREVISTA</span>
                    <h2><?php echo e($entrevista['titulo'] . ' · ' . $entrevista['nombre_comercial']); ?></h2>
                    <p><?php echo e(fecha_hora($entrevista['fecha_hora']) . ' · ' . etiqueta($entrevista['modalidad']) . ' · ' . $entrevista['lugar_enlace']); ?></p>
                </div>
                <a href="alumno_postulaciones.php" class="btn-white">Ver detalles</a>
            </section>
            <?php endif; ?>

            <!-- Cuadrícula Inferior -->
            <div class="bottom-grid">
                <!-- Columna Izquierda: Recomendadas para ti -->
                <section class="panel-card">
                    <div class="card-header">
                        <h2>Recomendadas para ti</h2>
                        <a href="alumno_vacantes.php?orden=match" class="link-more">Ver más &rarr;</a>
                    </div>

                    <div class="recommended-list">
                        <?php if (!$recomendadas['filas']): ?>
                            <p class="card-subtitle"><?php echo $validado ? 'Aún no hay vacantes para tu centro.' : 'Verás recomendaciones cuando tu escuela valide tu cuenta.'; ?></p>
                        <?php endif; ?>
                        <?php foreach ($recomendadas['filas'] as $r): ?>
                        <article class="job-item">
                            <div class="job-badge" style="background:<?php echo color_empresa((int)$r['id_empresa']); ?>;color:#fff"><?php echo e(siglas_empresa($r['empresa'])); ?></div>
                            <div class="job-details">
                                <h3><a href="alumno_vacante_detalle.php?id=<?php echo $r['id_vacante']; ?>" style="color:inherit;text-decoration:none"><?php echo e($r['titulo']); ?></a></h3>
                                <p class="job-company"><?php echo e($r['empresa']); ?></p>
                                <div class="job-meta">
                                    <span><?php echo e($r['ubicacion']); ?></span>
                                    <span><?php echo e(etiqueta($r['modalidad']) . ' · ' . mb_strtolower(etiqueta($r['tipo_contrato']))); ?></span>
                                    <strong><?php echo rango_sueldo($r['sueldo_min'], $r['sueldo_max']); ?></strong>
                                </div>
                                <div class="job-tags">
                                    <?php foreach (array_slice($r['lista_habilidades'], 0, 3) as $h): ?><span class="skill-tag"><?php echo e($h); ?></span><?php endforeach; ?>
                                </div>
                            </div>
                            <div class="job-match-area">
                                <div class="match-box">
                                    <strong><?php echo (int)$r['porcentaje']; ?>%</strong>
                                    <span>compatible</span>
                                    <div class="match-bar"><div class="match-fill" style="width: <?php echo (int)$r['porcentaje']; ?>%;"></div></div>
                                </div>
                                <form method="post" action="alumno_guardar.php" style="margin:0">
                                    <?php echo csrf_campo(); ?>
                                    <input type="hidden" name="id_vacante" value="<?php echo $r['id_vacante']; ?>">
                                    <input type="hidden" name="volver" value="alumno_panel.php">
                                    <?php $g = in_array($r['id_vacante'], $idsGuardadas); ?>
                                    <button class="star-btn" aria-label="<?php echo $g ? 'Quitar de guardadas' : 'Guardar vacante'; ?>" style="border:0;background:none;cursor:pointer;font-size:18px"><?php echo $g ? '★' : '☆'; ?></button>
                                </form>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- Columna Derecha: CV y Movimientos -->
                <div class="right-column">
                    <section class="panel-card">
                        <h2>Completa tu currículum</h2>
                        <p class="card-subtitle">Un CV completo sube tu compatibilidad</p>

                        <ul class="cv-checklist">
                            <?php foreach ($secciones as [$nombreSec, $hecha]): ?>
                            <li class="cv-item <?php echo $hecha ? 'done' : ''; ?>">
                                <span class="status-dot"><?php echo $hecha ? '✓' : '○'; ?></span>
                                <span><?php echo e($nombreSec); ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>

                        <a href="alumno_cv.php" class="btn-outline-full">Continuar &rarr;</a>
                    </section>

                    <section class="panel-card">
                        <h2>Últimos movimientos</h2>
                        <ul class="activity-list">
                            <?php if (!$movimientos): ?><li class="activity-item"><span>Aún no hay movimientos. Postúlate a una vacante para empezar.</span></li><?php endif; ?>
                            <?php foreach ($movimientos as $m): ?>
                            <li class="activity-item">
                                <strong><?php echo e($m['comentario'] ?: etiqueta($m['estatus'])); ?></strong>
                                <span><?php echo e($m['nombre_comercial'] . ' · ' . $m['titulo'] . ' · ' . hace($m['fecha'])); ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                </div>
            </div>
        </main>
    </div>

</body>
</html>