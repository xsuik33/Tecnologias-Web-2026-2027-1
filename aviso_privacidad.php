<?php
require_once __DIR__ . '/includes/app.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aviso de privacidad | nexo.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/principal.css">
</head>
<body>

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
                    <a href="index.php#instituciones">Para instituciones</a>
                    <a href="index.php#quienes-somos">Quiénes somos</a>
                </nav>
            </div>
            <div class="nav-actions">
                <a href="iniciar_sesion.php" class="btn-login">Iniciar sesión</a>
                <a href="registro_alumno.php" class="btn-register">Crear cuenta</a>
            </div>
        </div>
    </header>

    <main>
        <section class="aviso">
            <div class="container aviso-texto">
                <span class="eyebrow">AVISO DE PRIVACIDAD</span>
                <h1>Cómo cuidamos tus datos</h1>
                <p class="aviso-nota">nexo. es un proyecto escolar de Tecnologías Web (ESCOM-IPN). Este aviso explica qué datos pide la plataforma y para qué.</p>

                <h2>Quién es responsable</h2>
                <p>Kukulkán Nexus, equipo desarrollador de nexo. Para cualquier duda escríbenos a <a href="mailto:admin@nexo.mx">admin@nexo.mx</a>.</p>

                <h2>Qué datos pedimos</h2>
                <p><strong>Alumnos y egresados:</strong> nombre, boleta o matrícula, escuela y plan de estudios, correo, teléfono, ciudad y lo que pongas en tu currículum (experiencia, habilidades, idiomas, certificaciones y el PDF si lo subes).</p>
                <p><strong>Empresas:</strong> razón social, RFC, constancia de situación fiscal, datos de contacto de reclutamiento y la información de sus vacantes.</p>

                <h2>Para qué los usamos</h2>
                <p>Para que tu escuela valide tu cuenta, para calcular tu compatibilidad con cada vacante y para que las empresas a las que te postulas puedan revisar tu perfil. Los datos fiscales de las empresas solo los ve el administrador que las valida.</p>

                <h2>Quién los puede ver</h2>
                <p>Tu CV solo lo ven las empresas con vacantes dirigidas a tu centro (si lo dejas visible) y las empresas a las que te postulaste. El administrador de tu centro ve tus datos para validarte. No vendemos ni compartimos datos con nadie más.</p>

                <h2>Tus derechos</h2>
                <p>Puedes corregir tus datos desde «Mi currículum» o «Mi cuenta», ocultar tu CV a las empresas y pedir que borremos tu cuenta escribiendo a <a href="mailto:admin@nexo.mx">admin@nexo.mx</a>.</p>

                <p class="aviso-nota">Última actualización: diciembre de 2026.</p>
            </div>
        </section>
    </main>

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
                    <a href="registro_empresa.php">Empresas</a>
                    <a href="index.php#instituciones">Instituciones</a>
                </div>
                <div class="footer-col">
                    <h4>Ayuda</h4>
                    <a href="index.php#como-funciona">Preguntas frecuentes</a>
                    <a href="aviso_privacidad.php">Aviso de privacidad</a>
                    <a href="mailto:admin@nexo.mx">Contacto</a>
                </div>
            </div>
        </div>
    </footer>

</body>
</html>