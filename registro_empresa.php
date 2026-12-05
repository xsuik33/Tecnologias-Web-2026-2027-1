<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_empresa'])) {
    // AQUÍ SE DEBE CODIFICAR LA CONSULTA PARA INSERTAR LA EMPRESA Y GUARDAR SU CONSTANCIA EN LA BASE DE DATOS
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta - Empresa | nexo.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/registro_empresa.css">
</head>
<body>

    <div class="auth-layout">
        <!-- PANEL IZQUIERDO -->
        <aside class="auth-sidebar">
            <div class="sidebar-top">
                <a href="registro_empresa.php" class="brand">
                    <span class="brand-icon">
                        <svg width="26" height="15" viewBox="0 0 28 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M7.5 13.5C4.46243 13.5 2 11.0376 2 8C2 4.96243 4.46243 2.5 7.5 2.5C11.5 2.5 16.5 13.5 20.5 13.5C23.5376 13.5 26 11.0376 26 8C26 4.96243 23.5376 2.5 20.5 2.5C16.5 2.5 11.5 13.5 7.5 13.5Z" stroke="#1B2B48" stroke-width="2.6" stroke-linecap="round"/>
                            <path d="M20.5 2.5C23.5376 2.5 26 4.96243 26 8C26 11.0376 23.5376 13.5 20.5 13.5C18.2 13.5 15.8 11.4 14 9.2" stroke="#2A9D9F" stroke-width="2.6" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <span class="brand-name">nexo<span class="dot">.</span></span>
                </a>
            </div>

            <div class="sidebar-middle">
                <h1>Encuentra talento que ya fue validado.</h1>
                <p class="sidebar-desc">
                    Tus datos fiscales se revisan una sola vez. Después puedes publicar vacantes para cualquier centro registrado.
                </p>

                <ul class="benefits-list">
                    <li>
                        <svg class="check-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span>Cuentas de alumnos validada por su escuela</span>
                    </li>
                    <li>
                        <svg class="check-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span>Empresas verificadas con RFC y constancia fiscal</span>
                    </li>
                    <li>
                        <svg class="check-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span>Tus datos solo los ven las empresas de tu centro</span>
                    </li>
                </ul>
            </div>

            <footer class="sidebar-footer">
                Bolsa de trabajo multi-institucional · Kukulkán Nexus · ESCOM-IPN
            </footer>
        </aside>

        <!-- PANEL DERECHO -->
        <main class="auth-main">
            <section class="register-card">
                <span class="eyebrow">CREAR CUENTA · PASO 1 DE 2</span>
                <h2>¿Cómo usarás nexo.?</h2>

                <!-- Selector de tipo de cuenta -->
                <div class="role-grid">
                    <a href="registro_alumno.php" class="role-card">
                        <span class="role-check"></span>
                        <div class="role-text">
                            <strong>Soy alumno o egresado</strong>
                            <span>Busco prácticas o empleo</span>
                        </div>
                    </a>
                    <a href="registro_empresa.php" class="role-card active">
                        <span class="role-check checked">✓</span>
                        <div class="role-text">
                            <strong>Soy una empresa</strong>
                            <span>Quiero publicar vacantes</span>
                        </div>
                    </a>
                </div>

                <!-- Formulario -->
                <form action="registro_empresa.php" method="POST" enctype="multipart/form-data" class="register-form">
                    <div class="form-group">
                        <label for="razon_social">Razón social *</label>
                        <input type="text" id="razon_social" name="razon_social" placeholder="Nubia Digital S.A. de C.V." required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="nombre_comercial">Nombre comercial *</label>
                            <input type="text" id="nombre_comercial" name="nombre_comercial" placeholder="Nubia Digital" required>
                        </div>
                        <div class="form-group">
                            <label for="rfc">RFC *</label>
                            <input type="text" id="rfc" name="rfc" maxlength="13" placeholder="NDI210315AB1" required>
                            <span class="helper-text">12 caracteres para personas morales</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="constancia">Constancia de situación fiscal (PDF) *</label>
                        <input type="file" id="constancia" name="constancia" accept=".pdf" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="reclutador">Nombre del reclutador *</label>
                            <input type="text" id="reclutador" name="reclutador" placeholder="Ana Torres" required>
                        </div>
                        <div class="form-group">
                            <label for="correo">Correo de acceso *</label>
                            <input type="email" id="correo" name="correo" placeholder="talento@nubia.example" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="password">Contraseña *</label>
                            <input type="password" id="password" name="password" placeholder="••••••••••" required>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirmar contraseña *</label>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="••••••••••" required>
                        </div>
                    </div>

                    <div class="info-banner" role="status">
                        <span class="info-icon">i</span>
                        <div class="info-content">
                            <strong>Tu empresa quedará pendiente</strong>
                            <p>Un administrador revisará tu RFC y tu constancia. Te avisaremos por correo y en tus notificaciones.</p>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="registrar_empresa" class="btn-submit">Enviar registro</button>
                    </div>
                </form>
            </section>
        </main>
    </div>

</body>
</html>