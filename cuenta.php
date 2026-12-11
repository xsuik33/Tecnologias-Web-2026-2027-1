<?php
require_once __DIR__ . '/includes/app.php';
$u = requerir_rol();
$rol = $u['rol'];

if (es_post() && ($_POST['accion'] ?? '') === 'datos_admin' && in_array($rol, ['admin_global', 'admin_centro'], true)) {
    csrf_verificar();
    $n = limpiar($_POST['nombre'] ?? ''); $ap = limpiar($_POST['apellido_paterno'] ?? ''); $am = limpiar($_POST['apellido_materno'] ?? '');
    $tel = limpiar($_POST['telefono'] ?? ''); $cargo = limpiar($_POST['cargo'] ?? '');
    if ($n === '' || $ap === '') flash('error', 'Escribe tu nombre y apellido paterno.');
    elseif (!nombre_valido($n, 80) || !nombre_valido($ap, 60) || ($am !== '' && !nombre_valido($am, 60)))
        flash('error', 'El nombre y los apellidos solo llevan letras, espacios, apóstrofo o guion.');
    elseif ($tel !== '' && (mb_strlen($tel) > 25 || !preg_match('/^[0-9 +()\-]{7,18}(\s*(ext\.?|x)\s*\d{1,6})?$/i', $tel)))
        flash('error', 'El teléfono solo lleva números, espacios, +, guiones y una extensión opcional (ej. 55 5729 6000 ext. 52001).');
    elseif (!texto_valido($cargo, 100, false)) flash('error', 'El cargo admite hasta 100 caracteres.');
    else {
        consulta('UPDATE administrador SET nombre = ?, apellido_paterno = ?, apellido_materno = ?, telefono_extension = ?, cargo_departamento = ? WHERE id_usuario = ?',
            [$n, $ap, $am ?: null, $tel ?: null, $cargo ?: null, $u['id_usuario']]);
        flash('ok', 'Tus datos se guardaron.');
    }
    redirigir('cuenta.php');
}

if (es_post()) {
    csrf_verificar();
    $hash = valor('SELECT password_hash FROM usuario WHERE id_usuario = ?', [$u['id_usuario']]);
    $nueva = $_POST['nueva'] ?? '';
    if (!password_verify($_POST['actual'] ?? '', $hash)) {
        flash('error', 'La contraseña actual no es correcta.');
    } elseif (strlen($nueva) < 10 || strlen($nueva) > 72 || !preg_match('/\d/', $nueva) || !preg_match('/[^A-Za-z0-9]/', $nueva)) {
        flash('error', 'La contraseña nueva debe tener de 10 a 72 caracteres, un número y un símbolo.');
    } elseif ($nueva !== ($_POST['confirmar'] ?? '')) {
        flash('error', 'Las contraseñas no coinciden.');
    } else {
        consulta('UPDATE usuario SET password_hash = ? WHERE id_usuario = ?', [password_hash($nueva, PASSWORD_DEFAULT), $u['id_usuario']]);
        notificar((int)$u['id_usuario'], 'sistema', 'Cambiaste tu contraseña.');
        flash('ok', 'Tu contraseña se actualizó.');
    }
    redirigir('cuenta.php');
}

$cuenta = fila('SELECT correo, fecha_registro, ultimo_acceso FROM usuario WHERE id_usuario = ?', [$u['id_usuario']]);

$datos = [];
if ($rol === 'alumno_egresado') {
    $al = alumno_actual();
    $datos = ['Boleta' => $al['boleta_matricula'], 'Escuela' => $al['centro'], 'Estatus' => etiqueta($al['estatus_validacion'])];
    if ($al['estatus_validacion'] === 'rechazado' && $al['motivo_rechazo']) $datos['Motivo del rechazo'] = $al['motivo_rechazo'];
    $nota = 'Para cambiar tu nombre, boleta o plan, pide a tu escuela que corrija tus datos.';
} elseif ($rol === 'empresa') {
    $em = empresa_actual();
    $datos = ['Empresa' => $em['nombre_comercial'], 'RFC' => $em['rfc'], 'Estatus' => etiqueta($em['estatus_validacion'])];
    if ($em['estatus_validacion'] === 'rechazado' && $em['motivo_rechazo']) $datos['Motivo del rechazo'] = $em['motivo_rechazo'];
    $nota = 'Los datos de la empresa se editan en Perfil de empresa.';
} else {
    $ad = admin_actual();
    $datos = ['Rol' => $rol === 'admin_global' ? 'Administrador global' : 'Administrador de centro'];
    if ($ad['id_centro']) $datos['Centro'] = $ad['siglas_centro'] . ' · ' . $ad['siglas_institucion'];
    $nota = '';
}

$titulo_pagina = 'Mi cuenta';
$menu_activo = 'cuenta';
if ($rol === 'alumno_egresado') {
    $breadcrumb_actual = 'Mi espacio / <span>Mi cuenta</span>';
    include 'css/layout_inicio.php';
} elseif ($rol === 'empresa') {
    $breadcrumb_actual = 'Reclutamiento / <span>Mi cuenta</span>';
    include 'css/layout_empresa_inicio.php';
} else {
    $breadcrumb_actual = 'Mi cuenta';
    $admin_css_app = true;
    include 'css/layout_admin_inicio.php';
}
?>

<div class="view-header">
    <div>
        <div class="eyebrow">CONFIGURACIÓN</div>
        <h1>Mi cuenta</h1>
        <p class="view-subtitle">Tus datos de acceso. Las preferencias de avisos están en <a href="notificaciones.php">Notificaciones</a>.</p>
    </div>
</div>

<div class="grid-2-1">
    <div class="card">
        <h2 style="margin-bottom:12px;">Cambiar contraseña</h2>
        <form method="post" action="cuenta.php">
            <?php echo csrf_campo(); ?>
            <div class="form-group"><label>Contraseña actual</label><input type="password" name="actual" class="form-control" required autocomplete="current-password"></div>
            <div class="form-grid-2">
                <div class="form-group"><label>Contraseña nueva</label><input type="password" name="nueva" minlength="10" maxlength="72" class="form-control" required autocomplete="new-password"></div>
                <div class="form-group"><label>Confirmar</label><input type="password" name="confirmar" minlength="10" maxlength="72" class="form-control" required autocomplete="new-password"></div>
            </div>
            <p class="help-text" style="margin-bottom:12px;">Al menos 10 caracteres, con un número y un símbolo.</p>
            <button class="btn btn-primary">Guardar contraseña</button>
        </form>
    </div>
    <div class="card">
        <h3 style="margin-bottom:10px;">Datos de acceso</h3>
        <p style="font-size:14px;"><strong>Correo:</strong> <?php echo e($cuenta['correo']); ?></p>
        <?php foreach ($datos as $k => $v): ?>
            <p style="font-size:14px;"><strong><?php echo e($k); ?>:</strong> <?php echo e($v); ?></p>
        <?php endforeach; ?>
        <p class="help-text" style="margin-top:10px;">Cuenta creada el <?php echo e(fecha_corta($cuenta['fecha_registro'])); ?> · último acceso <?php echo e(hace($cuenta['ultimo_acceso'])); ?>.</p>
        <?php if ($nota): ?><p class="help-text"><?php echo e($nota); ?></p><?php endif; ?>
    </div>
    <?php if (isset($ad)): ?>
    <div class="card">
        <h2 style="margin-bottom:12px;">Mis datos</h2>
        <form method="post" action="cuenta.php">
            <?php echo csrf_campo(); ?><input type="hidden" name="accion" value="datos_admin">
            <div class="form-grid-2">
                <div class="form-group"><label>Nombre *</label><input name="nombre" class="form-control" required maxlength="80" value="<?php echo e($ad['nombre']); ?>"></div>
                <div class="form-group"><label>Apellido paterno *</label><input name="apellido_paterno" class="form-control" required maxlength="60" value="<?php echo e($ad['apellido_paterno']); ?>"></div>
                <div class="form-group"><label>Apellido materno</label><input name="apellido_materno" class="form-control" maxlength="60" value="<?php echo e($ad['apellido_materno'] ?? ''); ?>"></div>
                <div class="form-group"><label>Teléfono / extensión</label><input name="telefono" class="form-control" maxlength="25" value="<?php echo e($ad['telefono_extension'] ?? ''); ?>"></div>
                <div class="form-group full"><label>Cargo o departamento</label><input name="cargo" class="form-control" maxlength="100" value="<?php echo e($ad['cargo_departamento'] ?? ''); ?>"></div>
            </div>
            <button class="btn btn-primary">Guardar datos</button>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php include 'css/layout_fin.php'; ?>
