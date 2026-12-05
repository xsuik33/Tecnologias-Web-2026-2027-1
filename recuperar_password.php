<?php
// EJEMPLO: AQUÍ SE DEBE CODIFICAR LA CONSULTA PARA VALIDAR EL TOKEN Y OBTENER EL CORREO Y TIEMPO RESTANTE DESDE LA BASE DE DATOS
$correoRecuperacion = 'usuario@alumno.ipn.mx';
$minutosRestantes = 24;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_password'])) {
    // AQUÍ SE DEBE CODIFICAR LA CONSULTA PARA ACTUALIZAR LA CONTRASEÑA EN LA BASE DE DATOS
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contraseña | nexo.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/recuperar_password.css">
</head>
<body>

    <div class="auth-layout">
        <!-- PANEL IZQUIERDO -->
        <aside class="auth-sidebar">
            <div class="sidebar-top">
                <a href="recuperar.php" class="brand">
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
                <h1>Te ayudamos a volver.</h1>
                <p class="sidebar-desc">
                    Te enviaremos un enlace que dura 30 minutos para que elijas una contraseña nueva.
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
            <section class="reset-card">
                <a href="recuperar.php" class="back-link">&larr; Volver a iniciar sesión</a>
                <span class="eyebrow">PASO 2 DE 2</span>
                <h2>Elige una contraseña nueva</h2>
                <p class="reset-subtitle">
                    Para <?php echo htmlspecialchars($correoRecuperacion); ?>. El enlace vence en <?php echo $minutosRestantes; ?> min.
                </p>

                <form action="recuperar.php" method="POST" class="reset-form">
                    <div class="form-group">
                        <label for="nueva_password">Contraseña nueva</label>
                        <input type="password" id="nueva_password" name="nueva_password" placeholder="••••••••••••" required>
                    </div>

                    <ul class="password-rules">
                        <li class="rule-valid"><span>✓</span> Al menos 8 caracteres</li>
                        <li class="rule-valid"><span>✓</span> Un número</li>
                        <li class="rule-pending"><span>○</span> Un símbolo</li>
                    </ul>

                    <div class="form-group">
                        <label for="confirmar_password">Confirmar contraseña</label>
                        <input type="password" id="confirmar_password" name="confirmar_password" placeholder="••••••••••••" required>
                    </div>

                    <button type="submit" name="guardar_password" class="btn-submit">Guardar contraseña</button>
                </form>

                <div class="alert-success" role="status">
                    <span class="alert-icon">✓</span>
                    <div class="alert-content">
                        <strong>Paso 1 completado</strong>
                        <p>Enviamos el enlace a tu correo. Si no llega en 5 minutos, revisa la carpeta de spam.</p>
                    </div>
                </div>
            </section>
        </main>
    </div>

</body>
</html>