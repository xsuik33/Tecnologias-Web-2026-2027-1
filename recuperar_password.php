<?php
/* VISTA 18 · RECUPERAR CONTRASEÑA — Daniel. Conectada a la base por Kukulkán Nexus.
   Paso 1: el usuario escribe su correo y se genera un enlace que vence en 30 min.
   Paso 2: con ?token=... elige la contraseña nueva. */
require_once __DIR__ . '/includes/app.php';

$token  = $_GET['token'] ?? $_POST['token'] ?? '';
$paso   = $token !== '' ? 2 : 1;
$errores = [];
$enlaceDev = null;      // sin servidor de correo, el enlace se muestra en pantalla
$enviado = false;

if ($paso === 1 && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pedir_enlace'])) {
    csrf_verificar();
    $correo = mb_strtolower(trim($_POST['correo'] ?? ''));
    $u = fila("SELECT id_usuario FROM usuario WHERE lower(correo) = ? AND estatus_cuenta = 'activa'", [$correo]);
    if ($u) {
        $crudo = bin2hex(random_bytes(32));
        // En la base solo se guarda el hash del token: si alguien lee la tabla, no puede usarlo.
        consulta("UPDATE usuario SET token_recuperacion = ?, token_expira = now() + interval '30 minutes' WHERE id_usuario = ?",
            [hash('sha256', $crudo), $u['id_usuario']]);
        $esquema = (($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
        $enlaceDev = $esquema . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . '/recuperar_password.php?token=' . $crudo;
        $enlaceDev = str_replace('//recuperar', '/recuperar', $enlaceDev);
    }
    // Mismo mensaje exista o no el correo, para no revelar qué cuentas existen.
    $enviado = true;
}

$cuenta = null;
if ($paso === 2) {
    $cuenta = fila("SELECT id_usuario, correo, ceil(extract(epoch FROM token_expira - now()) / 60) AS minutos
                      FROM usuario WHERE token_recuperacion = ? AND token_expira > now()", [hash('sha256', $token)]);
    if (!$cuenta) {
        flash('error', 'El enlace no es válido o ya venció. Pide uno nuevo.');
        redirigir('recuperar_password.php');
    }
}
$correoRecuperacion = $cuenta['correo'] ?? '';
$minutosRestantes   = (int)($cuenta['minutos'] ?? 30);

if ($paso === 2 && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_password'])) {
    csrf_verificar();
    $nueva = $_POST['nueva_password'] ?? '';
    if (strlen($nueva) < 10 || !preg_match('/\d/', $nueva) || !preg_match('/[^A-Za-z0-9]/', $nueva)) {
        $errores[] = 'La contraseña debe tener al menos 10 caracteres, un número y un símbolo.';
    }
    if ($nueva !== ($_POST['confirmar_password'] ?? '')) {
        $errores[] = 'Las contraseñas no coinciden.';
    }
    if (!$errores) {
        consulta('UPDATE usuario SET password_hash = ?, token_recuperacion = NULL, token_expira = NULL WHERE id_usuario = ?',
            [password_hash($nueva, PASSWORD_DEFAULT), $cuenta['id_usuario']]);
        notificar((int)$cuenta['id_usuario'], 'sistema', 'Tu contraseña se cambió. Si no fuiste tú, avisa a tu escuela.');
        flash('ok', 'Listo, tu contraseña se actualizó. Ya puedes iniciar sesión.');
        redirigir('iniciar_sesion.php');
    }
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
                <a href="index.php" class="brand">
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
                <a href="iniciar_sesion.php" class="back-link">&larr; Volver a iniciar sesión</a>
                <?php if ($paso === 1): ?>
                <span class="eyebrow">PASO 1 DE 2</span>
                <h2>¿Olvidaste tu contraseña?</h2>
                <p class="reset-subtitle">Escribe el correo con el que te registraste y te enviaremos un enlace que dura 30 minutos.</p>
                <?php mostrar_flash(); ?>
                <form action="recuperar_password.php" method="POST" class="reset-form">
                    <?php echo csrf_campo(); ?>
                    <div class="form-group">
                        <label for="correo">Correo electrónico</label>
                        <input type="email" id="correo" name="correo" placeholder="usuario@alumno.ipn.mx" required autofocus>
                    </div>
                    <button type="submit" name="pedir_enlace" class="btn-submit">Enviar enlace</button>
                </form>
                <?php if ($enviado): ?>
                    <div class="alert-success" role="status">
                        <span class="alert-icon">✓</span>
                        <div class="alert-content">
                            <strong>Paso 1 completado</strong>
                            <p>Si el correo está registrado, enviamos el enlace. Si no llega en 5 minutos, revisa la carpeta de spam.</p>
                            <?php if ($enlaceDev): ?>
                                <p style="margin-top:8px"><strong>Modo de desarrollo</strong> (aún no hay servidor de correo):
                                    <a href="<?php echo e($enlaceDev); ?>">abrir el enlace de recuperación</a></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <?php else: ?>
                <span class="eyebrow">PASO 2 DE 2</span>
                <h2>Elige una contraseña nueva</h2>
                <p class="reset-subtitle">
                    Para <?php echo htmlspecialchars($correoRecuperacion); ?>. El enlace vence en <?php echo $minutosRestantes; ?> min.
                </p>

                <?php foreach ($errores as $err): ?>
                    <div role="alert" style="background:#FBE3E1;color:#B23B2E;border-radius:10px;padding:10px 14px;margin:0 0 10px;font-size:14px"><?php echo e($err); ?></div>
                <?php endforeach; ?>
                <form action="recuperar_password.php" method="POST" class="reset-form" id="form-nueva">
                    <?php echo csrf_campo(); ?>
                    <input type="hidden" name="token" value="<?php echo e($token); ?>">
                    <div class="form-group">
                        <label for="nueva_password">Contraseña nueva</label>
                        <input type="password" id="nueva_password" name="nueva_password" placeholder="••••••••••••" required>
                    </div>

                    <ul class="password-rules">
                        <li class="rule-pending" data-regla="largo"><span>○</span> Al menos 10 caracteres</li>
                        <li class="rule-pending" data-regla="numero"><span>○</span> Un número</li>
                        <li class="rule-pending" data-regla="simbolo"><span>○</span> Un símbolo</li>
                    </ul>

                    <div class="form-group">
                        <label for="confirmar_password">Confirmar contraseña</label>
                        <input type="password" id="confirmar_password" name="confirmar_password" placeholder="••••••••••••" required>
                    </div>

                    <button type="submit" name="guardar_password" class="btn-submit">Guardar contraseña</button>
                </form>
                <?php endif; ?>
            </section>
        </main>
    </div>

<script>
// Reglas de la contraseña en vivo (vista 18).
const nueva = document.getElementById('nueva_password');
if (nueva) {
  const reglas = { largo: v => v.length >= 10, numero: v => /\d/.test(v), simbolo: v => /[^A-Za-z0-9]/.test(v) };
  nueva.addEventListener('input', () => {
    for (const [k, prueba] of Object.entries(reglas)) {
      const li = document.querySelector('[data-regla="' + k + '"]'), ok = prueba(nueva.value);
      li.className = ok ? 'rule-valid' : 'rule-pending';
      li.querySelector('span').textContent = ok ? '✓' : '○';
    }
  });
  document.getElementById('form-nueva').addEventListener('submit', ev => {
    const c = document.getElementById('confirmar_password');
    const ok = Object.values(reglas).every(r => r(nueva.value));
    nueva.setCustomValidity(ok ? '' : 'Cumple las tres reglas.');
    c.setCustomValidity(c.value === nueva.value ? '' : 'Las contraseñas no coinciden.');
    if (!ev.target.reportValidity()) ev.preventDefault();
    nueva.setCustomValidity(''); c.setCustomValidity('');
  });
}
</script>
</body>
</html>