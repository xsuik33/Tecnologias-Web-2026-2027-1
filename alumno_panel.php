<?php
if (isset($_GET['q'])) {
    // AQUÍ SE DEBE CODIFICAR LA CONSULTA DE BÚSQUEDA DE VACANTES, PERSONAS O EMPRESAS EN LA BASE DE DATOS
}

// EJEMPLO: AQUÍ SE DEBE CODIFICAR LA CONSULTA PARA OBTENER LOS DATOS DEL ALUMNO DESDE LA BASE DE DATOS
$alumno = [
    'iniciales' => 'VM',
    'nombre_completo' => 'Valeria Mendoza',
    'primer_nombre' => 'VALERIA',
    'siglas_institucion' => 'IPN',
    'centro' => 'Escuela Superior de Cómputo',
    'carrera' => 'Ing. en Sistemas Comp. 2020'
];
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
            <form action="alumno_panel.php" method="GET" class="topbar-search">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#566273" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" name="q" placeholder="Buscar vacantes, personas o empresas">
            </form>

            <a href="alumno_panel.php" class="notif-btn" aria-label="Notificaciones">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
            </a>

            <a href="alumno_panel.php" class="user-profile">
                <span class="avatar"><?php echo htmlspecialchars($alumno['iniciales']); ?></span>
                <div class="user-meta">
                    <strong><?php echo htmlspecialchars($alumno['nombre_completo']); ?></strong>
                    <span>ESCOM · <?php echo htmlspecialchars($alumno['siglas_institucion']); ?></span>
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
                        <!-- EJEMPLO: CONTEO OBTENIDO DESDE LA BASE DE DATOS -->
                        <span class="nav-pill">3</span>
                    </a>
                    <a href="alumno_panel.php" class="side-link">
                        <span>Guardadas</span>
                        <!-- EJEMPLO: CONTEO OBTENIDO DESDE LA BASE DE DATOS -->
                        <span class="nav-pill">5</span>
                    </a>
                </nav>
            </div>

            <div class="sidebar-bottom">
                <a href="alumno_panel.php" class="side-link">Mi cuenta</a>
                <a href="alumno_panel.php" class="side-link">Cerrar sesión</a>
            </div>
        </aside>

        <!-- CONTENIDO CENTRAL -->
        <main class="dashboard-main">
            <!-- Bienvenida -->
            <div class="welcome-header">
                <div>
                    <span class="eyebrow">HOLA, <?php echo htmlspecialchars($alumno['primer_nombre']); ?></span>
                    <h1>Tu próximo paso empieza aquí.</h1>
                    <p>Tienes una entrevista esta semana y 3 vacantes nuevas con más de 80% de compatibilidad.</p>
                </div>
                <a href="alumno_vacantes.php" class="btn-primary">Explorar vacantes &rarr;</a>
            </div>

            <!-- Tarjetas KPI (Indicadores) -->
            <section class="kpi-grid">
                <!-- EJEMPLO: AQUÍ SE DEBE CODIFICAR LA GENERACIÓN DE LAS TARJETAS DE INDICADORES CON INFORMACIÓN DE LA BASE DE DATOS -->
                <article class="kpi-card">
                    <div class="kpi-inner">
                        <span class="kpi-num">5</span>
                        <strong>Postulaciones activas</strong>
                        <span class="kpi-sub">2 con CV visto</span>
                    </div>
                </article>
            </section>

            <!-- Banner Próxima Entrevista -->
            <!-- EJEMPLO: AQUÍ SE DEBE CODIFICAR LA CONSULTA DE LA PRÓXIMA ENTREVISTA DESDE LA BASE DE DATOS -->
            <section class="interview-banner">
                <div>
                    <span class="banner-eyebrow">PRÓXIMA ENTREVISTA</span>
                    <h2>Frontend Jr. · Nubia Digital</h2>
                    <p>Lunes 24 de noviembre, 10:00 · En línea (Google Meet)</p>
                </div>
                <a href="alumno_panel.php" class="btn-white">Ver detalles</a>
            </section>

            <!-- Cuadrícula Inferior -->
            <div class="bottom-grid">
                <!-- Columna Izquierda: Recomendadas para ti -->
                <section class="panel-card">
                    <div class="card-header">
                        <h2>Recomendadas para ti</h2>
                        <a href="alumno_panel.php" class="link-more">Ver más &rarr;</a>
                    </div>

                    <div class="recommended-list">
                        <!-- EJEMPLO: AQUÍ SE DEBE CODIFICAR LA GENERACIÓN DE LAS VACANTES RECOMENDADAS DESDE LA BASE DE DATOS -->
                        <article class="job-item">
                            <div class="job-badge">K</div>
                            <div class="job-details">
                                <h3>Analista de datos Jr.</h3>
                                <p class="job-company">Kora Analytics</p>
                                <div class="job-meta">
                                    <span>Remoto</span>
                                    <span>Remoto · prácticas</span>
                                    <strong>$16,000 – $20,000</strong>
                                </div>
                                <div class="job-tags">
                                    <span class="skill-tag">SQL</span>
                                    <span class="skill-tag">Python</span>
                                </div>
                            </div>
                            <div class="job-match-area">
                                <div class="match-box">
                                    <strong>88%</strong>
                                    <span>compatible</span>
                                    <div class="match-bar"><div class="match-fill" style="width: 88%;"></div></div>
                                </div>
                                <a href="alumno_panel.php" class="star-btn" aria-label="Guardar vacante">☆</a>
                            </div>
                        </article>
                    </div>
                </section>

                <!-- Columna Derecha: CV y Movimientos -->
                <div class="right-column">
                    <section class="panel-card">
                        <h2>Completa tu currículum</h2>
                        <p class="card-subtitle">Un CV completo sube tu compatibilidad</p>

                        <ul class="cv-checklist">
                            <!-- EJEMPLO: AQUÍ SE DEBE CODIFICAR LA GENERACIÓN DEL ESTADO DE SECCIONES DEL CV DESDE LA BASE DE DATOS -->
                            <li class="cv-item done">
                                <span class="status-dot">✓</span>
                                <span>Datos personales y académicos</span>
                            </li>
                        </ul>

                        <a href="alumno_cv.php" class="btn-outline-full">Continuar &rarr;</a>
                    </section>

                    <section class="panel-card">
                        <h2>Últimos movimientos</h2>
                        <ul class="activity-list">
                            <!-- EJEMPLO: AQUÍ SE DEBE CODIFICAR LA GENERACIÓN DE LOS ÚLTIMOS MOVIMIENTOS DESDE LA BASE DE DATOS -->
                            <li class="activity-item">
                                <strong>Entrevista agendada</strong>
                                <span>Nubia Digital · hace 2 h</span>
                            </li>
                        </ul>
                    </section>
                </div>
            </div>
        </main>
    </div>

</body>
</html>