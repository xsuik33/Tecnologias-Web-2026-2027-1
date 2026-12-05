<?php
$mostrarAvisoRevision = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['entrar'])) {
    $correo = $_POST['correo'] ?? '';
    $password = $_POST['password'] ?? '';
    $mantenerSesion = isset($_POST['recordar']);

    // AQUÍ SE DEBE ESCRIBIR LA CONSULTA A LA BASE DE DATOS PARA VALIDAR EL CORREO, LA CONTRASEÑA Y EL ESTADO DE LA CUENTA
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | nexo.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/iniciar_sesion.css">
</head>
<body>

    <div class="auth-layout">
        <!-- PANEL IZQUIERDO INFORMATIVO -->
        <aside class="auth-sidebar">
            <div class="sidebar-top">
                <a href="login.php" class="brand">
                    <span class="brand-icon">
                        <img src="imagenes/logo.png" alt="logo">
                    </span>
                    <span class="brand-name">nexo<span class="dot">.</span></span>
                </a>
            </div>

            <div class="sidebar-middle">
                <h1>Qué gusto verte de nuevo.</h1>
                <p class="sidebar-desc">
                    Entra con el correo con el que te registraste. Te llevaremos a tu espacio según tu tipo de cuenta.
                </p>

                <ul class="benefits-list">
                    <li>
                        <svg class="check-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span>Cuentas de alumnos validados por su escuela</span>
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

        <!-- PANEL DERECHO CON FORMULARIO -->
        <main class="auth-main">
            <section class="login-card">
                <span class="eyebrow">INICIAR SESIÓN</span>
                <h2>Entra a tu cuenta</h2>

                <form action="login.php" method="POST" class="login-form">
                    <div class="form-group">
                        <label for="correo">Correo electrónico</label>
                        <input type="email" id="correo" name="correo" placeholder="usuario@alumno.ipn.mx" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <input type="password" id="password" name="password" placeholder="••••••••••••" required>
                        <a href="recuperar_password.php" class="forgot-link">¿La olvidaste? Recupérala aquí</a>
                    </div>

                    <div class="checkbox-group">
                        <input type="checkbox" id="recordar" name="recordar">
                        <label for="recordar">Mantener la sesión iniciada en este equipo</label>
                    </div>

                    <button type="submit" name="entrar" class="btn-submit">Entrar</button>
                </form>

                <?php if ($mostrarAvisoRevision): ?>
                    <div class="alert-warning" role="alert">
                        <span class="alert-icon">!</span>
                        <div class="alert-content">
                            <strong>Tu cuenta sigue en revisión</strong>
                            <p>Puedes completar tu currículum, pero no postularte hasta que tu escuela te valide.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="card-footer">
                    <p>¿Aún no tienes cuenta? <a href="registro_alumno.php">Regístrate</a></p>
                </div>
            </section>
        </main>
    </div>

</body>
</html>