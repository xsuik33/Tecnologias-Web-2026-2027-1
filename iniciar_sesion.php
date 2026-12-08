<?php
/* VISTA 02 · INICIAR SESIÓN — Daniel. Conectada a la base por Kukulkán Nexus. */
require_once __DIR__ . '/includes/app.php';

// Si ya hay sesión, se manda directo a su espacio.
if (usuario()) {
    redirigir(inicio_por_rol(usuario()['rol']));
}

$mostrarAvisoRevision = false;
$error  = '';
$correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['entrar'])) {
    csrf_verificar();
    $correo   = mb_strtolower(trim($_POST['correo'] ?? ''));
    $password = $_POST['password'] ?? '';
    $mantenerSesion = isset($_POST['recordar']);

    // Valida correo, contraseña y estado de la cuenta.
    $u = fila('SELECT id_usuario, correo, password_hash, rol, estatus_cuenta FROM usuario WHERE lower(correo) = ?', [$correo]);

    if (!$u || !password_verify($password, $u['password_hash'])) {
        $error = 'El correo o la contraseña no son correctos.';
    } elseif ($u['estatus_cuenta'] !== 'activa') {
        $error = 'Tu cuenta está desactivada. Escribe a tu escuela o al administrador.';
    } else {
        iniciar_sesion_usuario($u, $mantenerSesion);
        if ($u['rol'] === 'alumno_egresado'
            && valor('SELECT estatus_validacion FROM alumno_egresado WHERE id_usuario = ?', [$u['id_usuario']]) !== 'aprobado') {
            flash('aviso', 'Tu cuenta sigue en revisión: puedes completar tu currículum, pero no postularte hasta que tu escuela te valide.');
        }
        if ($u['rol'] === 'empresa'
            && valor('SELECT estatus_validacion FROM empresa WHERE id_usuario = ?', [$u['id_usuario']]) !== 'aprobado') {
            flash('aviso', 'Tu empresa sigue en revisión: puedes completar tu perfil, pero no publicar vacantes hasta que sea aprobada.');
        }
        redirigir(inicio_por_rol($u['rol']));
    }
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
                <a href="iniciar_sesion.php" class="brand">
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

                <?php mostrar_flash(); ?>
                <?php if ($error): ?>
                    <div class="alert-warning" role="alert" style="margin:0 0 16px">
                        <span class="alert-icon">!</span>
                        <div class="alert-content"><strong><?php echo e($error); ?></strong></div>
                    </div>
                <?php endif; ?>

                <form action="iniciar_sesion.php" method="POST" class="login-form">
                    <?php echo csrf_campo(); ?>
                    <div class="form-group">
                        <label for="correo">Correo electrónico</label>
                        <input type="email" id="correo" name="correo" placeholder="usuario@alumno.ipn.mx" value="<?php echo e($correo); ?>" required autofocus>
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
                    <p>¿Aún no tienes cuenta? <a href="registro_alumno.php">Regístrate como alumno</a> o <a href="registro_empresa.php">como empresa</a></p>
                </div>
            </section>
        </main>
    </div>

</body>
</html>