<?php
require_once __DIR__ . '/includes/app.php';

$instituciones = filas("SELECT id_institucion, nombre FROM institucion WHERE estatus = 'activa' ORDER BY nombre");
$centros = filas("SELECT id_centro, id_institucion, nombre, dominio_correo FROM centro_educativo WHERE estatus = 'activo' ORDER BY nombre");
$planes  = filas("SELECT id_plan, id_centro, carrera || ' · plan ' || anio_vigencia AS nombre
                    FROM plan_estudios WHERE estatus = 'vigente' ORDER BY carrera, anio_vigencia DESC");

$errores = [];
$v = $_POST;   // para no borrarle lo que escribió si hay errores

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_alumno'])) {
    csrf_verificar();
    $nombre  = limpiar($v['nombre'] ?? '');
    $ap      = limpiar($v['apellido_paterno'] ?? '');
    $am      = limpiar($v['apellido_materno'] ?? '');
    $boleta  = limpiar($v['boleta'] ?? '');
    $id_plan = (int)($v['plan'] ?? 0);
    $correo  = mb_strtolower(trim($v['correo'] ?? ''));
    $pass    = $v['password'] ?? '';

    if ($nombre === '' || $ap === '')                  $errores[] = 'Escribe tu nombre y tu apellido paterno.';
    elseif (!nombre_valido($nombre, 80) || !nombre_valido($ap, 60) || ($am !== '' && !nombre_valido($am, 60)))
        $errores[] = 'El nombre y los apellidos solo llevan letras, espacios, apóstrofo o guion (nombre hasta 80 caracteres, apellidos hasta 60).';
    if (!preg_match('/^[A-Za-z0-9-]{4,40}$/', $boleta)) $errores[] = 'La boleta o matrícula solo lleva letras, números o guiones.';
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 120) $errores[] = 'El correo no es válido (máximo 120 caracteres).';
    if (strlen($pass) < 10 || strlen($pass) > 72 || !preg_match('/\d/', $pass) || !preg_match('/[^A-Za-z0-9]/', $pass))
        $errores[] = 'La contraseña debe tener de 10 a 72 caracteres, un número y un símbolo.';
    if ($pass !== ($v['confirm_password'] ?? ''))      $errores[] = 'Las contraseñas no coinciden.';
    if (empty($v['privacidad']))                       $errores[] = 'Debes aceptar el aviso de privacidad.';

    $plan = fila('SELECT p.id_plan, c.id_centro, c.dominio_correo FROM plan_estudios p
                    JOIN centro_educativo c USING (id_centro) WHERE p.id_plan = ?', [$id_plan]);
    if (!$plan) $errores[] = 'Elige tu plan de estudios.';

    if (!$errores && valor('SELECT 1 FROM usuario WHERE lower(correo) = ?', [$correo])) {
        $errores[] = 'Ya existe una cuenta con ese correo. Inicia sesión o recupera tu contraseña.';
    }
    if (!$errores && valor('SELECT 1 FROM alumno_egresado WHERE id_plan = ? AND boleta_matricula = ?', [$id_plan, $boleta])) {
        $errores[] = 'Esa boleta ya está registrada en ese plan.';
    }

    if (!$errores) {
        // si el correo es de la escuela (ej. @alumno.ipn.mx) se valida solito
        $dominio    = substr(strrchr($correo, '@'), 1);
        $automatica = $plan['dominio_correo'] && strcasecmp($dominio, $plan['dominio_correo']) === 0;

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $id_usuario = (int)valor("INSERT INTO usuario (correo, password_hash, rol) VALUES (?, ?, 'alumno_egresado') RETURNING id_usuario",
                [$correo, password_hash($pass, PASSWORD_DEFAULT)]);
            $id_egr = (int)valor('INSERT INTO alumno_egresado (id_usuario, id_plan, nombre, apellido_paterno, apellido_materno,
                                         boleta_matricula, estatus_validacion, fecha_validacion)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ' . ($automatica ? 'now()' : 'NULL') . ') RETURNING id_egresado',
                [$id_usuario, $id_plan, $nombre, $ap, $am ?: null, $boleta, $automatica ? 'aprobado' : 'pendiente']);
            consulta("INSERT INTO curriculum (id_egresado, estatus_academico) VALUES (?, 'estudiante')", [$id_egr]);

            if ($automatica) {
                notificar($id_usuario, 'validacion', 'Tu cuenta fue validada automáticamente por tu correo institucional.', 'alumno_panel.php');
            } else {
                notificar($id_usuario, 'validacion', 'Tu cuenta está en revisión. Tu escuela la validará pronto.', 'alumno_panel.php');
                foreach (filas("SELECT id_usuario FROM administrador WHERE id_centro = ?", [$plan['id_centro']]) as $adm) {
                    notificar((int)$adm['id_usuario'], 'validacion', "Nueva cuenta por validar: $nombre $ap ($boleta).", 'centro_validacion.php');
                }
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }

        iniciar_sesion_usuario(['id_usuario' => $id_usuario, 'rol' => 'alumno_egresado']);
        flash($automatica ? 'ok' : 'aviso', $automatica
            ? '¡Bienvenida o bienvenido! Tu cuenta quedó validada. Completa tu currículum.'
            : 'Tu cuenta se creó y está en revisión. Mientras tanto, completa tu currículum.');
        redirigir('alumno_cv.php');
    }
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

        <main class="auth-main">
            <section class="register-card">
                <span class="eyebrow">CREAR CUENTA · PASO 1 DE 2</span>
                <h2>¿Cómo usarás nexo.?</h2>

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

                <?php foreach ($errores as $err): ?>
                    <div role="alert" style="background:#FBE3E1;color:#B23B2E;border-radius:10px;padding:10px 14px;margin:0 0 10px;font-size:14px"><?php echo e($err); ?></div>
                <?php endforeach; ?>

                <form action="registro_alumno.php" method="POST" class="register-form" id="form-registro">
                    <?php echo csrf_campo(); ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nombre">Nombre(s) *</label>
                            <input type="text" id="nombre" name="nombre" maxlength="80" placeholder="Valeria" value="<?php echo e($v['nombre'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="apellido_paterno">Apellido paterno *</label>
                            <input type="text" id="apellido_paterno" name="apellido_paterno" maxlength="60" placeholder="Mendoza" value="<?php echo e($v['apellido_paterno'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="apellido_materno">Apellido materno</label>
                            <input type="text" id="apellido_materno" name="apellido_materno" maxlength="60" placeholder="Ruiz" value="<?php echo e($v['apellido_materno'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="boleta">Boleta o matrícula *</label>
                            <input type="text" id="boleta" name="boleta" maxlength="40" placeholder="2021630412" value="<?php echo e($v['boleta'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="institucion">Institución *</label>
                            <select id="institucion" name="institucion" required>
                                <option value="" disabled selected>Selecciona una institución</option>
                                <?php foreach ($instituciones as $i): ?>
                                    <option value="<?php echo $i['id_institucion']; ?>"><?php echo e($i['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="centro">Centro educativo *</label>
                            <select id="centro" name="centro" required>
                                <option value="" disabled selected>Selecciona un centro</option>
                                
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="plan">Plan de estudios *</label>
                        <select id="plan" name="plan" required>
                            <option value="" disabled selected>Selecciona tu plan de estudios</option>
                            
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="correo">Correo electrónico *</label>
                        <input type="email" id="correo" name="correo" maxlength="120" placeholder="valeria.mendoza@alumno.ipn.mx" value="<?php echo e($v['correo'] ?? ''); ?>" required>
                        <span class="helper-text" id="ayuda-correo">Si usas el correo institucional de tu centro, tu cuenta se validará automáticamente.</span>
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
                    <span class="helper-text tight-top" id="ayuda-pass">Segura: 10 caracteres, número y símbolo</span>

                    <div class="checkbox-group">
                        <input type="checkbox" id="privacidad" name="privacidad" required>
                        <label for="privacidad">Acepto el <a href="aviso_privacidad.php" target="_blank">aviso de privacidad</a> y que mi escuela valide mis datos.</label>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="registrar_alumno" class="btn-submit">Crear cuenta y continuar</button>
                        <a href="iniciar_sesion.php" class="login-redirect">¿Ya tienes cuenta? Inicia sesión</a>
                    </div>
                </form>
            </section>
        </main>
    </div>

<script>
// selects que dependen uno del otro + validación en el navegador (el servidor igual revisa todo)
const CENTROS = <?php echo json_encode($centros, JSON_UNESCAPED_UNICODE); ?>;
const PLANES  = <?php echo json_encode($planes, JSON_UNESCAPED_UNICODE); ?>;
const previo  = <?php echo json_encode(['inst' => $v['institucion'] ?? '', 'centro' => $v['centro'] ?? '', 'plan' => $v['plan'] ?? '']); ?>;
const selInst = document.getElementById('institucion'), selCentro = document.getElementById('centro'), selPlan = document.getElementById('plan');
const correo = document.getElementById('correo'), ayudaCorreo = document.getElementById('ayuda-correo');

function llenar(sel, lista, texto, valor) {
  sel.innerHTML = '<option value="" disabled selected>' + texto + '</option>';
  lista.forEach(o => sel.add(new Option(o.nombre, o.id, false, String(o.id) === String(valor))));
}
function alCambiarInst(valor) {
  llenar(selCentro, CENTROS.filter(c => c.id_institucion == selInst.value).map(c => ({id: c.id_centro, nombre: c.nombre})), 'Selecciona un centro', valor);
  alCambiarCentro(previo.plan);
}
function alCambiarCentro(valor) {
  llenar(selPlan, PLANES.filter(p => p.id_centro == selCentro.value).map(p => ({id: p.id_plan, nombre: p.nombre})), 'Selecciona tu plan de estudios', valor);
  revisarDominio();
}
function revisarDominio() {
  const c = CENTROS.find(c => c.id_centro == selCentro.value);
  const dominio = (correo.value.split('@')[1] || '').toLowerCase();
  if (!c || !c.dominio_correo) { ayudaCorreo.textContent = 'Tu escuela revisará tu cuenta antes de que puedas postularte.'; return; }
  ayudaCorreo.textContent = dominio === c.dominio_correo
    ? 'Como tu correo termina en ' + c.dominio_correo + ', tu cuenta se validará automáticamente.'
    : 'Usa tu correo @' + c.dominio_correo + ' para validarte al instante; con otro correo tu escuela lo revisará.';
}
selInst.addEventListener('change', () => alCambiarInst(''));
selCentro.addEventListener('change', () => alCambiarCentro(''));
correo.addEventListener('input', revisarDominio);
if (previo.inst) { selInst.value = previo.inst; alCambiarInst(previo.centro); }

document.getElementById('form-registro').addEventListener('submit', ev => {
  const p1 = document.getElementById('password'), p2 = document.getElementById('confirm_password');
  const ok = p1.value.length >= 10 && /\d/.test(p1.value) && /[^A-Za-z0-9]/.test(p1.value);
  p1.setCustomValidity(ok ? '' : 'Mínimo 10 caracteres, con un número y un símbolo.');
  p2.setCustomValidity(p1.value === p2.value ? '' : 'Las contraseñas no coinciden.');
  if (!ev.target.reportValidity()) ev.preventDefault();
});
['password', 'confirm_password'].forEach(id => document.getElementById(id).addEventListener('input', e => e.target.setCustomValidity('')));
</script>
</body>
</html>