<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/archivos.php';
requerir_rol('empresa');
$em = empresa_actual();

$tamanios = ['micro' => 'Micro (1–10)', 'pequena' => 'Pequeña (11–50)', 'mediana' => 'Mediana (51–250)', 'grande' => 'Grande (250+)'];
$estados = catalogo_estados();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $t = fn($k, $max) => mb_substr(limpiar($_POST[$k] ?? ''), 0, $max);
    $err = [];
    // campo => [nombre, máximo de caracteres, obligatorio]; el máximo es el mismo que en la base
    $limites = ['nombre_comercial' => ['el nombre comercial', 120, true], 'sector' => ['el sector', 80, true],
                'direccion' => ['la dirección', 200, true], 'ciudad' => ['la ciudad', 100, true],
                'contacto' => ['el nombre del contacto', 80, true], 'apellidos' => ['los apellidos del contacto', 100, true],
                'cargo' => ['el cargo', 80, false], 'descripcion' => ['la descripción', 1000, false],
                'mision' => ['la misión', 400, false], 'vision' => ['la visión', 400, false], 'sitio_web' => ['el sitio web', 200, false]];
    foreach ($limites as $k => [$txt, $max, $oblig]) {
        $val = limpiar($_POST[$k] ?? '');
        if ($oblig && $val === '') $err[] = "Escribe $txt.";
        elseif (mb_strlen($val) > $max) $err[] = ucfirst($txt) . " admite hasta $max caracteres.";
    }
    foreach (['contacto' => 80, 'apellidos' => 100] as $k => $max) {
        $val = limpiar($_POST[$k] ?? '');
        if ($val !== '' && mb_strlen($val) <= $max && !nombre_valido($val, $max)) { $err[] = 'El nombre y los apellidos del contacto solo llevan letras.'; break; }
    }
    if (!isset($tamanios[$_POST['tamanio'] ?? ''])) $err[] = 'Elige el tamaño.';
    if (!isset($estados[(int)($_POST['id_estado'] ?? 0)])) $err[] = 'Elige el estado.';
    $tel = (preg_match('/^[0-9 ()+-]*$/', limpiar($_POST['telefono'] ?? '')) ? preg_replace('/\D/', '', limpiar($_POST['telefono'] ?? '')) : 'x');
    if (strlen($tel) !== 10) $err[] = 'El teléfono debe tener 10 dígitos.';
    if (!filter_var($_POST['correo'] ?? '', FILTER_VALIDATE_EMAIL) || mb_strlen($_POST['correo']) > 120) $err[] = 'El correo corporativo no es válido (máximo 120 caracteres).';
    $web = $t('sitio_web', 200);
    if ($web !== '' && !preg_match('#^https?://#i', $web)) $web = 'https://' . $web;
    if ($web !== '' && (!filter_var($web, FILTER_VALIDATE_URL) || mb_strlen($web) > 200)) $err[] = 'El sitio web no es válido.';

    if (!$err) {
        consulta('UPDATE empresa SET nombre_comercial = ?, sector = ?, tamanio_empresa = ?, sitio_web = ?, descripcion = ?, mision = ?, vision = ?,
                         direccion = ?, ciudad = ?, id_estado = ?, nombre_contacto_rh = ?, apellidos_contacto_rh = ?, cargo_contacto = ?,
                         telefono_contacto = ?, correo_corporativo = ? WHERE id_empresa = ?',
            [$t('nombre_comercial', 120), $t('sector', 80), $_POST['tamanio'], $web ?: null, $t('descripcion', 1000) ?: null,
             $t('mision', 400) ?: null, $t('vision', 400) ?: null, $t('direccion', 200), $t('ciudad', 100), (int)$_POST['id_estado'],
             $t('contacto', 80), $t('apellidos', 100), $t('cargo', 80) ?: null, $tel, mb_strtolower(trim($_POST['correo'])), $em['id_empresa']]);
        if (!empty($_FILES['logo']['name'])) {
            try {
                consulta('UPDATE empresa SET logo_url = ? WHERE id_empresa = ?', [guardar_logo($_FILES['logo'], (int)$em['id_empresa']), $em['id_empresa']]);
            } catch (RuntimeException $ex) {
                $err[] = $ex->getMessage();
            }
        }
    }
    foreach ($err as $x) flash('error', $x);
    if (!$err) flash('ok', '✓ Cambios guardados.');
    redirigir('empresa_perfil.php');
}

$empresa = [
    'nombre_comercial' => $em['nombre_comercial'],
    'sector'           => $em['sector'],
    'tamanio'          => $em['tamanio_empresa'],
    'sitio_web'        => $em['sitio_web'] ?? '',
    'descripcion'      => $em['descripcion'] ?? '',
    'mision'           => $em['mision'] ?? '',
    'vision'           => $em['vision'] ?? '',
    'razon_social'     => $em['razon_social'],
    'rfc'              => $em['rfc'],
    'constancia'       => 'constancia_' . $em['rfc'] . '.pdf',
    'fecha_validacion' => $em['fecha_validacion'] ? fecha_corta($em['fecha_validacion']) : null,
    'direccion'        => $em['direccion'],
    'ciudad'           => $em['ciudad'],
    'id_estado'        => $em['id_estado'],
    'estado'           => $em['estado'],
    'contacto'         => $em['nombre_contacto_rh'],
    'apellidos'        => $em['apellidos_contacto_rh'],
    'cargo'            => $em['cargo_contacto'] ?? '',
    'telefono'         => $em['telefono_contacto'],
    'correo'           => $em['correo_corporativo'],
    'logo'             => $em['logo_url'],
];
$centros_activos = (int)valor("SELECT count(*) FROM centro_educativo WHERE estatus = 'activo'");
$logo_html = $empresa['logo']
    ? '<img src="' . e($empresa['logo']) . '" alt="Logotipo" style="width:100%;height:100%;object-fit:contain;border-radius:inherit;background:#fff">'
    : null;

$titulo_pagina = 'Perfil corporativo';
$breadcrumb_actual = 'Reclutamiento / <span>Perfil corporativo</span>';
$menu_activo = 'perfil';

include 'css/layout_empresa_inicio.php';
?>

<form method="post" action="empresa_perfil.php" enctype="multipart/form-data">
<?php echo csrf_campo(); ?>
<div class="view-header">
    <div>
        <div class="eyebrow">LO QUE VERÁN LOS CANDIDATOS</div>
        <h1>Perfil corporativo</h1>
        <p class="view-subtitle">Tu misión, visión y descripción aparecen en cada vacante. Los datos fiscales y del reclutador no son públicos.</p>
    </div>
    <div class="header-actions">
        <a href="#vista-previa" class="btn btn-secondary">Ver perfil público</a>
        <button type="submit" class="btn btn-primary">Guardar cambios</button>
    </div>
</div>



<div class="grid-2-1">
    <div class="stack">
        <div class="card">
            <div class="card-title-row"><h3>Información de la empresa</h3><span class="badge-status badge-blue">Pública</span></div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Nombre comercial <span class="req">*</span></label>
                    <input type="text" name="nombre_comercial" class="form-control" maxlength="120" required value="<?php echo htmlspecialchars($empresa['nombre_comercial']); ?>">
                </div>
                <div class="form-group">
                    <label>Sector <span class="req">*</span></label>
                    <input type="text" name="sector" class="form-control" maxlength="80" required value="<?php echo htmlspecialchars($empresa['sector']); ?>">
                </div>
                <div class="form-group">
                    <label>Tamaño <span class="req">*</span></label>
                    <select name="tamanio" class="form-control" required>
                        <?php foreach ($tamanios as $k => $t): ?>
                            <option value="<?php echo $k; ?>" <?php echo $empresa['tamanio'] === $k ? 'selected' : ''; ?>><?php echo $t; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Sitio web</label>
                    <input type="text" name="sitio_web" class="form-control" maxlength="200" placeholder="https://tuempresa.com" value="<?php echo htmlspecialchars($empresa['sitio_web']); ?>">
                </div>
                <div class="form-group full">
                    <label>Descripción</label>
                    <textarea name="descripcion" class="form-control" maxlength="1000"><?php echo htmlspecialchars($empresa['descripcion']); ?></textarea>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-title-row"><h3>Misión y visión</h3><span class="badge-status badge-green">Nuevo</span></div>
            <p class="muted" style="margin-bottom:12px;">Ayudan a los alumnos a decidir si comparten los valores de tu empresa.</p>
            <div class="form-group">
                <label>Misión</label>
                <textarea name="mision" class="form-control" maxlength="400" data-contador="c-mision"><?php echo htmlspecialchars($empresa['mision']); ?></textarea>
                <div class="help-text"><span id="c-mision"><?php echo mb_strlen($empresa['mision']); ?></span> / 400 · qué hace la empresa hoy y para quién</div>
            </div>
            <div class="form-group">
                <label>Visión</label>
                <textarea name="vision" class="form-control" maxlength="400" data-contador="c-vision"><?php echo htmlspecialchars($empresa['vision']); ?></textarea>
                <div class="help-text"><span id="c-vision"><?php echo mb_strlen($empresa['vision']); ?></span> / 400 · a dónde quiere llegar</div>
            </div>
        </div>

        <div class="card">
            <div class="card-title-row"><h3>Datos fiscales</h3><span class="muted">Privados · <?php echo $empresa['fecha_validacion'] ? 'verificados por el administrador el ' . $empresa['fecha_validacion'] : 'en revisión por el administrador'; ?></span></div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Razón social</label>
                    <input type="text" class="form-control" readonly value="<?php echo htmlspecialchars($empresa['razon_social']); ?>">
                    <div class="help-text"><?php if ($empresa_header['verificada']): ?><span class="badge-status badge-green">Verificada</span><?php else: ?><span class="badge-status badge-amber">Pendiente</span><?php endif; ?></div>
                </div>
                <div class="form-group">
                    <label>RFC</label>
                    <input type="text" class="form-control" readonly value="<?php echo htmlspecialchars($empresa['rfc']); ?>">
                </div>
                <div class="form-group full">
                    <label>Constancia fiscal</label>
                    <div class="row"><span class="chip">PDF</span> <a href="ver_constancia.php?id=<?php echo (int)$em['id_empresa']; ?>" target="_blank"><?php echo htmlspecialchars($empresa['constancia']); ?></a></div>
                </div>
                <div class="form-group">
                    <label>Dirección <span class="req">*</span></label>
                    <input type="text" name="direccion" class="form-control" maxlength="200" required value="<?php echo htmlspecialchars($empresa['direccion']); ?>">
                </div>
                <div class="form-group">
                    <label>Ciudad o alcaldía <span class="req">*</span></label>
                    <input type="text" name="ciudad" class="form-control" maxlength="100" required value="<?php echo htmlspecialchars($empresa['ciudad']); ?>">
                </div>
                <div class="form-group">
                    <label>Estado <span class="req">*</span></label>
                    <select name="id_estado" class="form-control" required><?php echo opciones($estados, $empresa['id_estado']); ?></select>
                </div>
            </div>
            <div class="callout callout-ambar">La razón social y el RFC solo los cambia el administrador; si cambian, tu cuenta vuelve a validación.</div>
        </div>

        <div class="card">
            <div class="card-title-row"><h3>Contacto de reclutamiento</h3><span class="muted">Privado · solo para comunicación de procesos</span></div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Nombre(s) <span class="req">*</span></label>
                    <input type="text" name="contacto" class="form-control" maxlength="80" required value="<?php echo htmlspecialchars($empresa['contacto']); ?>">
                </div>
                <div class="form-group">
                    <label>Apellidos <span class="req">*</span></label>
                    <input type="text" name="apellidos" class="form-control" maxlength="100" required value="<?php echo htmlspecialchars($empresa['apellidos']); ?>">
                </div>
                <div class="form-group">
                    <label>Cargo</label>
                    <input type="text" name="cargo" class="form-control" maxlength="80" value="<?php echo htmlspecialchars($empresa['cargo']); ?>">
                </div>
                <div class="form-group">
                    <label>Teléfono <span class="req">*</span></label>
                    <input type="tel" name="telefono" class="form-control" maxlength="14" placeholder="10 dígitos" required value="<?php echo htmlspecialchars($empresa['telefono']); ?>">
                </div>
                <div class="form-group full">
                    <label>Correo corporativo <span class="req">*</span></label>
                    <input type="email" name="correo" class="form-control" required value="<?php echo htmlspecialchars($empresa['correo']); ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="stack">
        <div class="card" style="text-align:center;">
            <h3>Logotipo</h3>
            <div style="display:flex; justify-content:center; margin:16px 0;">
                <div class="company-logo" id="logo-previo" style="width:96px; height:96px; font-size:34px;"><?php echo $logo_html ?? htmlspecialchars($empresa_header['iniciales']); ?></div>
            </div>
            <label class="btn btn-secondary btn-sm">Cambiar logotipo <input type="file" name="logo" id="logo" accept="image/png,image/jpeg" hidden></label>
            <p class="help-text">PNG o JPG · cuadrado · máximo 2 MB · se guarda con «Guardar cambios»</p>
        </div>

        <div class="card" id="vista-previa">
            <h3 style="margin-bottom:12px;">Vista previa en una vacante</h3>
            <div class="row">
                <div class="company-logo"><?php echo $logo_html ?? htmlspecialchars($empresa_header['iniciales']); ?></div>
                <div>
                    <strong><?php echo htmlspecialchars($empresa['nombre_comercial']); ?></strong>
                    <div class="muted"><?php echo htmlspecialchars(($tamanios[$empresa['tamanio']] ?? '') . ' · ' . $empresa['estado']); ?></div>
                </div>
            </div>
            <p class="muted" style="margin-top:12px;"><strong>Misión.</strong> <?php echo htmlspecialchars($empresa['mision']); ?></p>
            <p class="muted" style="margin-top:6px;"><strong>Visión.</strong> <?php echo htmlspecialchars($empresa['vision']); ?></p>
        </div>

        <?php if ($empresa_header['verificada']): ?>
            <div class="callout callout-verde">✓ <strong>Cuenta verificada</strong><br>Puedes publicar en los <?php echo $centros_activos; ?> centros registrados.</div>
        <?php else: ?>
            <div class="callout callout-ambar"><strong>Validación pendiente</strong><br>Un administrador revisará tu RFC y tu constancia.</div>
        <?php endif; ?>
    </div>
</div>
</form>

<script>
document.getElementById('logo').addEventListener('change', function () {
    var a = this.files[0];
    if (!a) return;
    if (a.size > 2 * 1024 * 1024) { alert('El logotipo no debe pasar de 2 MB.'); this.value = ''; return; }
    document.getElementById('logo-previo').innerHTML = '<img src="' + URL.createObjectURL(a) + '" style="width:100%;height:100%;object-fit:contain;border-radius:inherit">';
});
document.querySelectorAll('[data-contador]').forEach(function (t) {
    t.addEventListener('input', function () { document.getElementById(t.dataset.contador).textContent = t.value.length; });
});
</script>

<?php include 'css/layout_fin.php'; ?>
