<?php
// Vista 15 · Perfil corporativo

// base de datos: SELECT * FROM empresa WHERE id_usuario = $_SESSION['id_usuario']
$empresa = [
    'nombre_comercial' => 'Nubia Digital',
    'sector'           => 'Tecnología y software',
    'tamanio'          => 'mediana',
    'sitio_web'        => 'nubia.example',
    'descripcion'      => 'Creamos soluciones digitales centradas en las personas para escuelas y gobiernos. Impulsamos el talento joven con proyectos reales, mentoría y una cultura de colaboración.',
    'mision'           => 'Hacer que la tecnología pública sea fácil de usar para cualquier persona.',
    'vision'           => 'Ser en 2030 el estudio de referencia en servicios digitales accesibles de Latinoamérica.',
    'razon_social'     => 'Nubia Digital S.A. de C.V.',
    'rfc'              => 'NDI210315AB1',
    'constancia'       => 'constancia_nubia.pdf',
    'fecha_validacion' => '9 nov',
    'direccion'        => 'Av. del Talento 120, piso 4, col. Centro',
    'ciudad'           => 'Cuauhtémoc, Ciudad de México',
    'contacto'         => 'Ana',
    'apellidos'        => 'Torres Gómez',
    'cargo'            => 'Coordinadora de Talento',
    'telefono'         => '55 5550 0140',
    'correo'           => 'talento@nubia.example',
];

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // base de datos: UPDATE empresa SET nombre_comercial = ?, sector = ?, ... WHERE id_usuario = ?
    foreach (['nombre_comercial', 'sector', 'tamanio', 'sitio_web', 'descripcion', 'mision', 'vision', 'direccion', 'ciudad', 'contacto', 'apellidos', 'cargo', 'telefono', 'correo'] as $campo) {
        if (isset($_POST[$campo])) $empresa[$campo] = trim($_POST[$campo]);
    }
    $mensaje = 'Cambios guardados.';
}

$tamanios = ['micro' => 'Micro (1–10)', 'pequena' => 'Pequeña (11–50)', 'mediana' => 'Mediana (51–250)', 'grande' => 'Grande (250+)'];

$titulo_pagina = 'Perfil corporativo';
$breadcrumb_actual = 'Reclutamiento / <span>Perfil corporativo</span>';
$menu_activo = 'perfil';

include 'css/layout_empresa_inicio.php';
?>

<form method="post" action="empresa_perfil.php">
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

<?php if ($mensaje): ?>
    <div class="callout callout-verde" style="margin-bottom:16px;">✓ <?php echo $mensaje; ?></div>
<?php endif; ?>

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
                    <input type="text" name="sitio_web" class="form-control" maxlength="200" value="<?php echo htmlspecialchars($empresa['sitio_web']); ?>">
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
            <div class="card-title-row"><h3>Datos fiscales</h3><span class="muted">Privados · verificados por el administrador el <?php echo $empresa['fecha_validacion']; ?></span></div>
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Razón social</label>
                    <input type="text" class="form-control" readonly value="<?php echo htmlspecialchars($empresa['razon_social']); ?>">
                    <div class="help-text"><span class="badge-status badge-green">Verificada</span></div>
                </div>
                <div class="form-group">
                    <label>RFC</label>
                    <input type="text" class="form-control" readonly value="<?php echo htmlspecialchars($empresa['rfc']); ?>">
                </div>
                <div class="form-group full">
                    <label>Constancia fiscal</label>
                    <div class="row"><span class="chip">PDF</span> <?php echo htmlspecialchars($empresa['constancia']); ?></div>
                </div>
                <div class="form-group">
                    <label>Dirección <span class="req">*</span></label>
                    <input type="text" name="direccion" class="form-control" maxlength="200" required value="<?php echo htmlspecialchars($empresa['direccion']); ?>">
                </div>
                <div class="form-group">
                    <label>Ciudad y estado <span class="req">*</span></label>
                    <input type="text" name="ciudad" class="form-control" maxlength="100" required value="<?php echo htmlspecialchars($empresa['ciudad']); ?>">
                </div>
            </div>
            <div class="callout callout-ambar">Cambiar la razón social o el RFC vuelve a mandar tu cuenta a validación.</div>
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
                    <input type="tel" name="telefono" class="form-control" maxlength="20" required value="<?php echo htmlspecialchars($empresa['telefono']); ?>">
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
                <div class="company-logo" style="width:96px; height:96px; font-size:34px;"><?php echo htmlspecialchars($empresa_header['iniciales']); ?></div>
            </div>
            <!-- entrega final: subir el archivo a storage/logos -->
            <label class="btn btn-secondary btn-sm">Cambiar logotipo <input type="file" name="logo" accept="image/png,image/jpeg,image/svg+xml" hidden></label>
            <p class="help-text">PNG, JPG o SVG · cuadrado · máximo 2 MB</p>
        </div>

        <div class="card" id="vista-previa">
            <h3 style="margin-bottom:12px;">Vista previa en una vacante</h3>
            <div class="row">
                <div class="company-logo"><?php echo htmlspecialchars($empresa_header['iniciales']); ?></div>
                <div>
                    <strong><?php echo htmlspecialchars($empresa['nombre_comercial']); ?></strong>
                    <div class="muted"><?php echo htmlspecialchars($tamanios[$empresa['tamanio']] ?? ''); ?> · CDMX</div>
                </div>
            </div>
            <p class="muted" style="margin-top:12px;"><strong>Misión.</strong> <?php echo htmlspecialchars($empresa['mision']); ?></p>
            <p class="muted" style="margin-top:6px;"><strong>Visión.</strong> <?php echo htmlspecialchars($empresa['vision']); ?></p>
        </div>

        <div class="callout callout-verde">✓ <strong>Cuenta verificada</strong><br>Puedes publicar en los 11 centros registrados.</div>
    </div>
</div>
</form>

<script>
// Contador de caracteres de misión y visión
document.querySelectorAll('[data-contador]').forEach(function (t) {
    t.addEventListener('input', function () { document.getElementById(t.dataset.contador).textContent = t.value.length; });
});
</script>

<?php include 'css/layout_fin.php'; ?>
