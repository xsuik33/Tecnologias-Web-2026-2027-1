<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/archivos.php';

$estados = catalogo_estados();
$errores = [];
$v = $_POST;
$tamanios = ['micro' => etiqueta('micro'), 'pequena' => etiqueta('pequena'), 'mediana' => etiqueta('mediana'), 'grande' => etiqueta('grande')];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_empresa'])) {
    csrf_verificar();
    $razon   = limpiar($v['razon_social'] ?? '');
    $nombre  = limpiar($v['nombre_comercial'] ?? '');
    $rfc     = mb_strtoupper(trim($v['rfc'] ?? ''));
    $recl    = preg_replace('/\s+/u', ' ', limpiar($v['reclutador'] ?? ''));
    $correo  = mb_strtolower(trim($v['correo'] ?? ''));
    $pass    = $v['password'] ?? '';
    $sector  = limpiar($v['sector'] ?? '');
    $tamanio = $v['tamanio'] ?? '';
    $estado  = (int)($v['id_estado'] ?? 0);
    $tel     = (preg_match('/^[0-9 ()+-]*$/', limpiar($v['telefono'] ?? '')) ? preg_replace('/\D/', '', limpiar($v['telefono'] ?? '')) : 'x');

    if ($razon === '' || $nombre === '')  $errores[] = 'Escribe la razón social y el nombre comercial.';
    elseif (!texto_valido($razon, 160) || !texto_valido($nombre, 120)) $errores[] = 'La razón social admite hasta 160 caracteres y el nombre comercial hasta 120.';
    // RFC: 12 o 13 caracteres = letras + fecha AAMMDD + homoclave
    if (!preg_match('/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/u', $rfc)) $errores[] = 'El RFC no tiene un formato válido.';
    $partes = preg_split('/\s+/', $recl, 2);
    if ($recl === '')                     $errores[] = 'Escribe el nombre del reclutador.';
    elseif (count($partes) < 2 || !nombre_valido($partes[0], 80) || !nombre_valido($partes[1], 100))
        $errores[] = 'Escribe nombre y apellido del reclutador, solo con letras (ej. Ana Torres).';
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 120) $errores[] = 'El correo no es válido (máximo 120 caracteres).';
    if ($sector === '' || mb_strlen($sector) > 80 || !isset($tamanios[$tamanio]) || !isset($estados[$estado]))
        $errores[] = 'Indica el sector, el tamaño y el estado de la empresa.';
    if (strlen($tel) !== 10)              $errores[] = 'El teléfono debe tener 10 dígitos.';
    if (strlen($pass) < 10 || strlen($pass) > 72 || !preg_match('/\d/', $pass) || !preg_match('/[^A-Za-z0-9]/', $pass))
        $errores[] = 'La contraseña debe tener de 10 a 72 caracteres, un número y un símbolo.';
    if ($pass !== ($v['confirm_password'] ?? '')) $errores[] = 'Las contraseñas no coinciden.';
    if ($err = validar_pdf($_FILES['constancia'] ?? null)) $errores[] = $err;

    if (!$errores && valor('SELECT 1 FROM usuario WHERE lower(correo) = ?', [$correo])) $errores[] = 'Ya existe una cuenta con ese correo.';
    if (!$errores && valor('SELECT 1 FROM empresa WHERE rfc = ?', [$rfc]))              $errores[] = 'Ese RFC ya está registrado.';

    if (!$errores) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $ruta = guardar_pdf($_FILES['constancia'], 'rfc_' . $rfc);
            $id_usuario = (int)valor("INSERT INTO usuario (correo, password_hash, rol) VALUES (?, ?, 'empresa') RETURNING id_usuario",
                [$correo, password_hash($pass, PASSWORD_DEFAULT)]);
            $id_empresa = (int)valor("INSERT INTO empresa (id_usuario, razon_social, nombre_comercial, rfc, constancia_fiscal_url,
                                        sector, tamanio_empresa, direccion, ciudad, id_estado, nombre_contacto_rh,
                                        apellidos_contacto_rh, correo_corporativo, telefono_contacto)
                                      VALUES (?, ?, ?, ?, ?, ?, ?, 'Por completar', 'Por completar', ?, ?, ?, ?, ?) RETURNING id_empresa",
                [$id_usuario, $razon, $nombre, $rfc, $ruta, $sector, $tamanio, $estado, $partes[0], $partes[1] ?? '', $correo, $tel]);
            notificar($id_usuario, 'validacion', 'Recibimos tu registro. Un administrador revisará tu RFC y tu constancia.', 'empresa_perfil.php');
            foreach (filas("SELECT id_usuario FROM usuario WHERE rol = 'admin_global'") as $adm) {
                notificar((int)$adm['id_usuario'], 'validacion', "Nueva empresa por validar: $nombre ($rfc).", 'centro_validacion.php?tab=empresas');
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        iniciar_sesion_usuario(['id_usuario' => $id_usuario, 'rol' => 'empresa']);
        flash('aviso', 'Tu empresa quedó pendiente de revisión. Mientras tanto completa tu perfil corporativo.');
        redirigir('empresa_perfil.php');
    }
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

        <main class="auth-main">
            <section class="register-card">
                <span class="eyebrow">CREAR CUENTA · PASO 1 DE 2</span>
                <h2>¿Cómo usarás nexo.?</h2>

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

                <?php foreach ($errores as $err): ?>
                    <div role="alert" style="background:#FBE3E1;color:#B23B2E;border-radius:10px;padding:10px 14px;margin:0 0 10px;font-size:14px"><?php echo e($err); ?></div>
                <?php endforeach; ?>

                <form action="registro_empresa.php" method="POST" enctype="multipart/form-data" class="register-form" id="form-empresa">
                    <?php echo csrf_campo(); ?>
                    <div class="form-group">
                        <label for="razon_social">Razón social *</label>
                        <input type="text" id="razon_social" name="razon_social" maxlength="160" placeholder="Nubia Digital S.A. de C.V." value="<?php echo e($v['razon_social'] ?? ''); ?>" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="nombre_comercial">Nombre comercial *</label>
                            <input type="text" id="nombre_comercial" name="nombre_comercial" maxlength="120" placeholder="Nubia Digital" value="<?php echo e($v['nombre_comercial'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="rfc">RFC *</label>
                            <input type="text" id="rfc" name="rfc" maxlength="13" placeholder="NDI210315AB1" value="<?php echo e($v['rfc'] ?? ''); ?>" style="text-transform:uppercase" required>
                            <span class="helper-text" id="ayuda-rfc">12 caracteres para personas morales</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="constancia">Constancia de situación fiscal (PDF) *</label>
                        <input type="file" id="constancia" name="constancia" accept=".pdf,application/pdf" required>
                        <span class="helper-text">PDF de máximo 5 MB</span>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="sector">Sector *</label>
                            <input type="text" id="sector" name="sector" maxlength="80" placeholder="Tecnología" value="<?php echo e($v['sector'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="tamanio">Tamaño *</label>
                            <select id="tamanio" name="tamanio" required>
                                <option value="" disabled <?php echo empty($v['tamanio']) ? 'selected' : ''; ?>>Selecciona</option>
                                <?php echo opciones($tamanios, $v['tamanio'] ?? null); ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="id_estado">Estado *</label>
                            <select id="id_estado" name="id_estado" required>
                                <option value="" disabled <?php echo empty($v['id_estado']) ? 'selected' : ''; ?>>Selecciona</option>
                                <?php echo opciones($estados, $v['id_estado'] ?? null); ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="telefono">Teléfono de contacto *</label>
                            <input type="tel" id="telefono" name="telefono" placeholder="5512345678" maxlength="14" value="<?php echo e($v['telefono'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="reclutador">Nombre del reclutador *</label>
                            <input type="text" id="reclutador" name="reclutador" maxlength="180" placeholder="Ana Torres" value="<?php echo e($v['reclutador'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="correo">Correo de acceso *</label>
                            <input type="email" id="correo" name="correo" maxlength="120" placeholder="talento@nubia.example" value="<?php echo e($v['correo'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="password">Contraseña *</label>
                            <input type="password" id="password" maxlength="72" name="password" placeholder="••••••••••" required>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirmar contraseña *</label>
                            <input type="password" id="confirm_password" maxlength="72" name="confirm_password" placeholder="••••••••••" required>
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

<script>
// validación en el navegador (RFC, PDF y contraseñas); el servidor vuelve a revisar
const f = document.getElementById('form-empresa');
const rfc = document.getElementById('rfc'), ayudaRfc = document.getElementById('ayuda-rfc');
rfc.addEventListener('input', () => {
  rfc.value = rfc.value.toUpperCase();
  const ok = /^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/.test(rfc.value);
  ayudaRfc.textContent = rfc.value === '' ? '12 caracteres para personas morales'
    : ok ? (rfc.value.length === 12 ? 'RFC de persona moral válido' : 'RFC de persona física válido') : 'Formato: 3 o 4 letras, fecha AAMMDD y 3 caracteres';
  rfc.setCustomValidity(ok || rfc.value === '' ? '' : 'RFC con formato no válido');
});
document.getElementById('constancia').addEventListener('change', e => {
  const a = e.target.files[0];
  e.target.setCustomValidity(a && a.size > 5 * 1024 * 1024 ? 'El PDF no debe pasar de 5 MB.' : '');
  e.target.reportValidity();
});
f.addEventListener('submit', ev => {
  const p1 = document.getElementById('password'), p2 = document.getElementById('confirm_password');
  p1.setCustomValidity(p1.value.length >= 10 && /\d/.test(p1.value) && /[^A-Za-z0-9]/.test(p1.value) ? '' : 'Mínimo 10 caracteres, con un número y un símbolo.');
  p2.setCustomValidity(p1.value === p2.value ? '' : 'Las contraseñas no coinciden.');
  if (!f.reportValidity()) ev.preventDefault();
});
['password', 'confirm_password'].forEach(id => document.getElementById(id).addEventListener('input', e => e.target.setCustomValidity('')));
</script>
</body>
</html>