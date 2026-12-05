<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_alumno'])) {
    // AQUÍ SE DEBE CODIFICAR LA CONSULTA PARA INSERTAR AL ALUMNO EN LA BASE DE DATOS
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta - Alumno | nexo.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/registro_alumno.css">
</head>
<body>

    <div class="auth-layout">
        <!-- PANEL IZQUIERDO -->
        <aside class="auth-sidebar">
            <div class="sidebar-top">
                <a href="registro_alumno.php" class="brand">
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
                <h1>Empieza con tu escuela, no desde cero.</h1>
                <p class="sidebar-desc">
                    Elige tu tipo de cuenta. Los alumnos los valida su escuela; las empresas, el administrador de los centros a los que publican.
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
                    <a href="registro_alumno.php" class="role-card active">
                        <span class="role-check checked">✓</span>
                        <div class="role-text">
                            <strong>Soy alumno o egresado</strong>
                            <span>Busco prácticas o empleo</span>
                        </div>
                    </a>
                    <a href="registro_empresa.php" class="role-card">
                        <span class="role-check"></span>
                        <div class="role-text">
                            <strong>Soy una empresa</strong>
                            <span>Quiero publicar vacantes</span>
                        </div>
                    </a>
                </div>

                <!-- Formulario -->
                <form action="registro_alumno.php" method="POST" class="register-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nombre">Nombre(s) *</label>
                            <input type="text" id="nombre" name="nombre" placeholder="Valeria" required>
                        </div>
                        <div class="form-group">
                            <label for="apellido_paterno">Apellido paterno *</label>
                            <input type="text" id="apellido_paterno" name="apellido_paterno" placeholder="Mendoza" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="apellido_materno">Apellido materno</label>
                            <input type="text" id="apellido_materno" name="apellido_materno" placeholder="Ruiz">
                        </div>
                        <div class="form-group">
                            <label for="boleta">Boleta o matrícula *</label>
                            <input type="text" id="boleta" name="boleta" placeholder="2021630412" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="institucion">Institución *</label>
                            <select id="institucion" name="institucion" required>
                                <option value="" disabled selected>Selecciona una institución</option>
                                <!-- EJEMPLO: AQUÍ SE DEBE CODIFICAR LA GENERACIÓN DE OPCIONES DESDE LA BASE DE DATOS -->
                                <option value="1">Instituto Politécnico Nacional</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="centro">Centro educativo *</label>
                            <select id="centro" name="centro" required>
                                <option value="" disabled selected>Selecciona un centro</option>
                                <!-- EJEMPLO: AQUÍ SE DEBE CODIFICAR LA GENERACIÓN DE OPCIONES DESDE LA BASE DE DATOS -->
                                <option value="1">Escuela Superior de Cómputo</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="plan">Plan de estudios *</label>
                        <select id="plan" name="plan" required>
                            <option value="" disabled selected>Selecciona tu plan de estudios</option>
                            <!-- EJEMPLO: AQUÍ SE DEBE CODIFICAR LA GENERACIÓN DE OPCIONES DESDE LA BASE DE DATOS -->
                            <option value="1">Ingeniería en Sistemas Computacionales · plan 2020</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="correo">Correo electrónico *</label>
                        <input type="email" id="correo" name="correo" placeholder="valeria.mendoza@alumno.ipn.mx" required>
                        <span class="helper-text">Como tu correo termina en alumno.ipn.mx, tu cuenta se validará automáticamente.</span>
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
                    <span class="helper-text tight-top">Segura: 10 caracteres, número y símbolo</span>

                    <div class="checkbox-group">
                        <input type="checkbox" id="privacidad" name="privacidad" required>
                        <label for="privacidad">Acepto el aviso de privacidad y que mi escuela valide mis datos.</label>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="registrar_alumno" class="btn-submit">Crear cuenta y continuar</button>
                        <a href="iniciar_sesion.php" class="login-redirect">¿Ya tienes cuenta? Inicia sesión</a>
                    </div>
                </form>
            </section>
        </main>
    </div>

</body>
</html>