<?php
/* VISTA 01 · INICIO (pública) — Daniel. Conectada a la base por Kukulkán Nexus. */
require_once __DIR__ . '/includes/app.php';

// 1. BÚSQUEDA (formulario superior): modelo de búsqueda pública
$busquedaRealizada = isset($_GET['buscar']) || isset($_GET['puesto']);
$puesto      = trim($_GET['puesto'] ?? '');
$institucion = $_GET['institucion'] ?? 'todas';
$ubicacion   = trim($_GET['ubicacion'] ?? '');

$instituciones = filas("SELECT id_institucion, siglas, nombre FROM institucion WHERE estatus = 'activa' ORDER BY siglas");

// 2. ESTADÍSTICAS (tarjetas con números)
$cifras = fila(
    "SELECT (SELECT count(*) FROM alumno_egresado WHERE estatus_validacion = 'aprobado') AS alumnos,
            (SELECT count(*) FROM empresa WHERE estatus_validacion = 'aprobado') AS empresas,
            (SELECT count(*) FROM vacante WHERE estatus = 'publicada'
                AND (fecha_cierre IS NULL OR fecha_cierre >= CURRENT_DATE)) AS vacantes,
            (SELECT count(*) FROM centro_educativo WHERE estatus = 'activo') AS centros"
);
$estadisticas = [
    ['numero' => number_format($cifras['alumnos']),  'titulo' => 'Alumnos validados',  'subtitulo' => 'por su propia escuela'],
    ['numero' => number_format($cifras['empresas']), 'titulo' => 'Empresas verificadas', 'subtitulo' => 'con RFC y constancia fiscal'],
    ['numero' => number_format($cifras['vacantes']), 'titulo' => 'Vacantes activas',   'subtitulo' => 'publicadas y vigentes'],
    ['numero' => number_format($cifras['centros']),  'titulo' => 'Centros educativos', 'subtitulo' => 'de ' . count($instituciones) . ' instituciones'],
];

// 3. VACANTES: las 6 más recientes, o los resultados de la búsqueda
$resultado = buscar_vacantes([
    'texto'          => $puesto,
    'id_institucion' => $institucion !== 'todas' ? (int)$institucion : null,
    'ubicacion'      => $ubicacion,
], $busquedaRealizada ? 30 : 6);
$totalResultados = $resultado['total'];

$vacantes = [];
foreach ($resultado['filas'] as $v) {
    $vacantes[] = [
        'siglas'      => siglas_empresa($v['empresa']),
        'color_badge' => color_empresa((int)$v['id_empresa']),
        'puesto'      => $v['titulo'],
        'empresa'     => $v['empresa'] . ' · ' . $v['centros'],
        'ubicacion'   => $v['ubicacion'],
        'modalidad'   => etiqueta($v['modalidad']),
        'sueldo'      => rango_sueldo($v['sueldo_min'], $v['sueldo_max']),
        'etiquetas'   => array_slice($v['lista_habilidades'], 0, 3),
    ];
}

// Habilidades más pedidas en vacantes activas ("Populares")
$populares = filas(
    "SELECT h.nombre_habilidad FROM requisito_habilidad rh
       JOIN habilidad h USING (id_habilidad) JOIN vacante v USING (id_vacante)
      WHERE v.estatus = 'publicada' GROUP BY h.nombre_habilidad ORDER BY count(*) DESC LIMIT 4"
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>nexo. | Bolsa de trabajo multi-institucional</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/principal.css">
</head>
<body>

    <!-- BARRA DE NAVEGACIÓN -->
    <header class="navbar">
        <div class="container nav-content">
            <div class="nav-left">
                <a href="index.php" class="brand">
                    <span class="brand-icon">
                        <img src="imagenes/logo.png" alt="logo">
                    </span>
                    <span class="brand-name">nexo<span class="dot">.</span></span>
                </a>
                <nav class="nav-links">
                    <a href="index.php?buscar=1#vacantes">Vacantes</a>
                    <a href="registro_empresa.php">Para empresas</a>
                    <a href="index.php">Para instituciones</a>
                    <a href="index.php">Quiénes somos</a>
                </nav>
            </div>
            <div class="nav-actions">
                <a href="iniciar_sesion.php" class="btn-login">Iniciar sesión</a>
                <a href="registro_alumno.php" class="btn-register">Crear cuenta</a>
            </div>
        </div>
    </header>

    <main>
        <!-- SECCIÓN HERO Y BUSCADOR -->
        <section class="hero-section">
            <div class="container hero-grid">
                <div class="hero-left">
                    <span class="eyebrow">BOLSA DE TRABAJO PARA CUALQUIER INSTITUCIÓN EDUCATIVA</span>
                    <h1>Tu escuela ya te conoce.<br>Las empresas también deberían.</h1>
                    <p class="hero-desc">
                        nexo. conecta a estudiantes y egresados validados por su escuela con empresas verificadas, y te dice qué tanto encajas con cada vacante antes de postularte.
                    </p>

                    <!-- Barra de búsqueda -->
                    <form action="index.php" method="GET" class="search-box">
                        <div class="search-field">
                            <label for="puesto">Puesto o habilidad</label>
                            <input type="text" id="puesto" name="puesto" placeholder="Ej. Desarrollador web" value="<?php echo e($puesto); ?>">
                        </div>
                        <div class="search-field border-left">
                            <label for="institucion">Institución</label>
                            <select id="institucion" name="institucion">
                                <option value="todas">Todas</option>
                                <?php foreach ($instituciones as $i): ?>
                                    <option value="<?php echo $i['id_institucion']; ?>" <?php echo ((string)$institucion === (string)$i['id_institucion']) ? 'selected' : ''; ?>><?php echo e($i['siglas']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="search-field border-left">
                            <label for="ubicacion">Ubicación</label>
                            <input type="text" id="ubicacion" name="ubicacion" placeholder="Ciudad o estado" value="<?php echo e($ubicacion); ?>">
                        </div>
                        <button type="submit" name="buscar" value="1" class="btn-search">Buscar</button>
                    </form>

                    <div class="popular-tags">
                        <span>Populares:</span>
                        <?php foreach ($populares as $pop): ?>
                            <a href="index.php?puesto=<?php echo urlencode($pop['nombre_habilidad']); ?>#vacantes" class="tag-pill"><?php echo e($pop['nombre_habilidad']); ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Tarjeta derecha: ¿Por qué nexo.? -->
                <aside class="why-card">
                    <h2>¿Por qué nexo.?</h2>
                    <div class="why-list">
                        <div class="why-item">
                            <div class="why-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#1e293b" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                    <path d="m9 12 2 2 4-4"/>
                                </svg>
                            </div>
                            <div>
                                <h3>Alumnos validados por su escuela</h3>
                                <p>Cada cuenta la aprueba el centro educativo o se valida con el correo institucional.</p>
                            </div>
                        </div>

                        <div class="why-item">
                            <div class="why-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#1e293b" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="4" y="2" width="16" height="20" rx="2" ry="2"/>
                                    <path d="M9 22v-4h6v4"/>
                                    <path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M12 6h.01"/>
                                    <path d="M12 10h.01"/><path d="M12 14h.01"/><path d="M16 10h.01"/>
                                    <path d="M16 14h.01"/><path d="M8 10h.01"/><path d="M8 14h.01"/>
                                </svg>
                            </div>
                            <div>
                                <h3>Empresas verificadas</h3>
                                <p>Revisamos su RFC y su constancia de situación fiscal antes de que publiquen.</p>
                            </div>
                        </div>

                        <div class="why-item">
                            <div class="why-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#1e293b" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="20" x2="18" y2="10"/>
                                    <line x1="12" y1="20" x2="12" y2="4"/>
                                    <line x1="6" y1="20" x2="6" y2="14"/>
                                </svg>
                            </div>
                            <div>
                                <h3>Compatibilidad clara</h3>
                                <p>Cada vacante indica qué porcentaje de sus requisitos cumples y qué te falta.</p>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </section>

        <!-- SECCIÓN DE MÉTRICAS (Desde BD) -->
        <section class="stats-section">
            <div class="container stats-grid">
                <?php foreach ($estadisticas as $stat): ?>
                    <article class="stat-card">
                        <div class="stat-content">
                            <span class="stat-number"><?php echo htmlspecialchars($stat['numero']); ?></span>
                            <strong class="stat-title"><?php echo htmlspecialchars($stat['titulo']); ?></strong>
                            <span class="stat-sub"><?php echo htmlspecialchars($stat['subtitulo']); ?></span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- SECCIÓN DE VACANTES RECIENTES (Desde BD) -->
        <section class="jobs-section" id="vacantes">
            <div class="container">
                <div class="section-header">
                    <div>
                        <?php if ($busquedaRealizada): ?>
                            <span class="eyebrow">RESULTADOS DE BÚSQUEDA</span>
                            <h2><?php echo $totalResultados; ?> vacante<?php echo $totalResultados == 1 ? '' : 's'; ?> encontrada<?php echo $totalResultados == 1 ? '' : 's'; ?></h2>
                        <?php else: ?>
                            <span class="eyebrow">VACANTES RECIENTES</span>
                            <h2>Oportunidades para tu perfil</h2>
                        <?php endif; ?>
                    </div>
                    <a href="index.php?buscar=1#vacantes" class="btn-outline">Ver todas &rarr;</a>
                </div>

                <?php if (!$vacantes): ?>
                    <p class="job-company">No hay vacantes con esos criterios. Prueba con otra palabra o quita filtros.</p>
                <?php endif; ?>
                <div class="jobs-grid">
                    <?php foreach ($vacantes as $vacante): ?>
                        <a href="iniciar_sesion.php" class="job-card" style="text-decoration:none;color:inherit" title="Inicia sesión para ver el detalle">
                            <div class="job-badge" style="background-color: <?php echo $vacante['color_badge']; ?>; color: <?php echo $vacante['texto_badge'] ?? '#ffffff'; ?>;">
                                <?php echo htmlspecialchars($vacante['siglas']); ?>
                            </div>
                            <div class="job-info">
                                <h3><?php echo htmlspecialchars($vacante['puesto']); ?></h3>
                                <p class="job-company"><?php echo htmlspecialchars($vacante['empresa']); ?></p>
                                <div class="job-meta">
                                    <span class="meta-loc">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                                            <circle cx="12" cy="10" r="3"/>
                                        </svg>
                                        <?php echo htmlspecialchars($vacante['ubicacion']); ?>
                                    </span>
                                    <span><?php echo htmlspecialchars($vacante['modalidad']); ?></span>
                                    <strong><?php echo htmlspecialchars($vacante['sueldo']); ?></strong>
                                </div>
                                <div class="job-tags">
                                    <?php foreach ($vacante['etiquetas'] as $tag): ?>
                                        <span class="skill-tag"><?php echo htmlspecialchars($tag); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- SECCIÓN DE PASOS (Banda oscura) -->
        <section class="steps-section">
            <div class="container steps-grid">
                <div class="step-item">
                    <span class="step-num">01</span>
                    <h3>Tu escuela te valida</h3>
                    <p>Te registras con tu boleta o matrícula. Si usas tu correo institucional, la validación es automática.</p>
                </div>
                <div class="step-item">
                    <span class="step-num">02</span>
                    <h3>Llenas tu CV una vez</h3>
                    <p>Experiencia, habilidades del catálogo con su nivel, idiomas y certificaciones. Puedes subir también tu PDF.</p>
                </div>
                <div class="step-item">
                    <span class="step-num">03</span>
                    <h3>Ves tu compatibilidad</h3>
                    <p>Cada vacante te dice qué porcentaje cumples y qué te falta, antes de postularte.</p>
                </div>
            </div>
        </section>

        <!-- SECCIÓN PARA EMPRESAS E INSTITUCIONES -->
        <section class="audience-section">
            <div class="container audience-grid">
                <article class="audience-card card-mint">
                    <span class="eyebrow">PARA EMPRESAS</span>
                    <h2>Publica una vez, llega a varias escuelas</h2>
                    <p>Dirige tu vacante a los centros y perfiles que te interesan y recibe a los candidatos ordenados por compatibilidad.</p>
                    <a href="registro_empresa.php" class="btn-dark">Registrar mi empresa</a>
                </article>

                <article class="audience-card card-slate">
                    <span class="eyebrow">PARA INSTITUCIONES</span>
                    <h2>Sigue la empleabilidad de tus egresados</h2>
                    <p>Configura tus planes y perfiles de egreso, valida a tus alumnos y consulta indicadores por carrera.</p>
                    <a href="index.php" class="btn-white">Solicitar alta</a>
                </article>
            </div>
        </section>

        <!-- SECCIÓN QUIÉNES SOMOS -->
        <section class="about-section">
            <div class="container about-grid">
                <div class="about-left">
                    <span class="eyebrow">QUIÉNES SOMOS</span>
                    <h2>Kukulkán Nexus</h2>
                    <p>Empresa desarrolladora de software creadora de nexo.</p>
                </div>
                <div class="about-right">
                    <p><strong>Misión.</strong> Desarrollamos soluciones de software web seguras, escalables y accesibles que impulsan la vinculación efectiva entre instituciones educativas, alumnos y egresados, y empresas.</p>
                    <p><strong>Visión.</strong> Consolidarnos como la empresa líder en software para la empleabilidad universitaria y técnica, transformando la conexión entre la academia y el sector productivo.</p>
                </div>
            </div>
        </section>
    </main>

    <!-- PIE DE PÁGINA -->
    <footer class="footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a href="index.php" class="footer-logo">nexo<span class="dot">.</span></a>
                <p>Bolsa de trabajo multi-institucional desarrollada por Kukulkán Nexus. Proyecto de Tecnologías Web, ESCOM-IPN.</p>
            </div>
            <div class="footer-links">
                <div class="footer-col">
                    <h4>Plataforma</h4>
                    <a href="index.php?buscar=1#vacantes">Vacantes</a>
                    <a href="index.php">Empresas</a>
                    <a href="index.php">Instituciones</a>
                </div>
                <div class="footer-col">
                    <h4>Ayuda</h4>
                    <a href="index.php">Preguntas frecuentes</a>
                    <a href="index.php">Aviso de privacidad</a>
                    <a href="index.php">Contacto</a>
                </div>
            </div>
        </div>
    </footer>

</body>
</html>