<?php
// Vista 16 · Gestión de vacante (crear o editar)

$nueva = isset($_GET['nueva']);

// base de datos: catálogos para los selects
// SELECT id_habilidad, nombre_habilidad FROM habilidad ORDER BY nombre_habilidad
// SELECT id_idioma, nombre FROM idioma ORDER BY nombre
// SELECT c.id_centro, c.siglas, i.siglas FROM centro_educativo c JOIN institucion i USING (id_institucion)
$habilidades = ['React', 'JavaScript', 'HTML y CSS', 'Git', 'Trabajo en equipo', 'SQL', 'Python', 'Java', 'Figma', 'Docker'];
$idiomas     = ['Inglés', 'Francés', 'Alemán', 'Japonés'];
$centros     = ['ESCOM · IPN', 'ESIME Zacatenco · IPN', 'Facultad de Ingeniería · UNAM', 'UAM Azcapotzalco'];
$perfiles    = ['Desarrollador de software · ISC 2020', 'Ingeniero en Computación · FI 2016', 'Ingeniero de datos · ISC 2020'];
$niveles     = ['basico' => 'Básico', 'intermedio' => 'Intermedio', 'avanzado' => 'Avanzado', 'experto' => 'Experto'];
$mcer        = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'];

// base de datos: la vacante a editar con sus tablas hijas
// SELECT * FROM vacante WHERE id_vacante = ? AND id_empresa = ?
// + vacante_centro, vacante_perfil, requisito_habilidad, requisito_idioma, vacante_prestacion
$vacante = $nueva ? [
    'titulo' => '', 'estatus' => 'borrador', 'modalidad' => 'hibrido', 'tipo_contrato' => 'practicas',
    'sueldo_min' => '', 'sueldo_max' => '', 'ubicacion' => '', 'horario' => '', 'plazas' => 1, 'cierre' => '',
    'descripcion' => '', 'centros' => [], 'perfiles' => [], 'req_hab' => [], 'req_idi' => [], 'prestaciones' => [],
    'postulantes' => 0,
] : [
    'titulo' => 'Frontend Jr.', 'estatus' => 'publicada', 'modalidad' => 'hibrido', 'tipo_contrato' => 'practicas',
    'sueldo_min' => 18000, 'sueldo_max' => 24000, 'ubicacion' => 'Cuauhtémoc, CDMX', 'horario' => 'L–V 9:00 a 15:00',
    'plazas' => 2, 'cierre' => '2026-12-04',
    'descripcion' => 'Colaborarás en la construcción de interfaces web accesibles con React para clientes del sector educativo, con acompañamiento de un equipo con experiencia.',
    'centros' => ['ESCOM · IPN', 'Facultad de Ingeniería · UNAM'],
    'perfiles' => ['Desarrollador de software · ISC 2020', 'Ingeniero en Computación · FI 2016'],
    'req_hab' => [
        ['React', 'intermedio', 1, true], ['JavaScript', 'intermedio', 1, true], ['HTML y CSS', 'intermedio', null, false],
        ['Git', 'basico', null, false], ['Trabajo en equipo', 'intermedio', null, false],
    ],
    'req_idi' => [['Inglés', 'B2', false]],
    'prestaciones' => ['Apoyo económico', 'Mentoría', 'Equipo de cómputo'],
    'postulantes' => 18,
];

$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validación en el servidor (la misma que hace el navegador)
    if (trim($_POST['titulo'] ?? '') === '') $errores[] = 'Escribe el título de la vacante.';
    if ((float)($_POST['sueldo_max'] ?? 0) < (float)($_POST['sueldo_min'] ?? 0)) $errores[] = 'El sueldo máximo no puede ser menor que el mínimo.';
    if (empty($_POST['centros'])) $errores[] = 'Elige al menos un centro educativo.';
    if (!$errores) {
        // base de datos: dentro de una transacción
        // INSERT/UPDATE vacante; DELETE e INSERT en vacante_centro, vacante_perfil,
        // requisito_habilidad, requisito_idioma y vacante_prestacion
        header('Location: empresa_panel.php');
        exit;
    }
}

$excluyentes = count(array_filter($vacante['req_hab'], fn($r) => $r[3])) + count(array_filter($vacante['req_idi'], fn($r) => $r[2]));

$titulo_pagina = $nueva ? 'Nueva vacante' : 'Editar vacante';
$breadcrumb_actual = 'Reclutamiento / Mis vacantes / <span>' . ($nueva ? 'Nueva vacante' : htmlspecialchars($vacante['titulo'])) . '</span>';
$menu_activo = 'vacantes';

include 'css/layout_empresa_inicio.php';
?>

<form method="post" id="form-vacante">
<div class="view-header">
    <div>
        <div class="eyebrow"><?php echo $nueva ? 'NUEVA VACANTE' : 'EDITAR VACANTE · ' . strtoupper($vacante['estatus']); ?></div>
        <h1><?php echo $nueva ? 'Nueva vacante' : htmlspecialchars($vacante['titulo']); ?></h1>
        <p class="view-subtitle">Los cambios se aplican de inmediato. Los requisitos se usan para calcular la compatibilidad de cada candidato.</p>
    </div>
    <div class="header-actions">
        <?php if ($nueva): ?>
            <button type="submit" name="accion" value="borrador" class="btn btn-secondary">Guardar borrador</button>
            <button type="submit" name="accion" value="publicar" class="btn btn-primary">Publicar</button>
        <?php else: ?>
            <button type="submit" name="accion" value="pausar" class="btn btn-secondary">Pausar</button>
            <button type="submit" name="accion" value="guardar" class="btn btn-primary">Guardar cambios</button>
        <?php endif; ?>
    </div>
</div>

<?php if ($errores): ?>
    <div class="callout callout-ambar" style="margin-bottom:16px;"><?php echo implode('<br>', array_map('htmlspecialchars', $errores)); ?></div>
<?php endif; ?>

<div class="grid-2-1">
    <div class="stack">
        <div class="card">
            <div class="section-num">01</div>
            <h3 style="margin-bottom:12px;">El puesto</h3>
            <div class="form-grid-2">
                <div class="form-group full">
                    <label>Título <span class="req">*</span></label>
                    <input type="text" name="titulo" class="form-control" maxlength="120" required value="<?php echo htmlspecialchars($vacante['titulo']); ?>">
                </div>
                <div class="form-group">
                    <label>Modalidad <span class="req">*</span></label>
                    <div class="pill-tabs">
                        <?php foreach (['presencial' => 'Presencial', 'hibrido' => 'Híbrido', 'remoto' => 'Remoto'] as $k => $t): ?>
                            <label class="pill-tab <?php echo $vacante['modalidad'] === $k ? 'active' : ''; ?>" style="cursor:pointer;">
                                <input type="radio" name="modalidad" value="<?php echo $k; ?>" hidden <?php echo $vacante['modalidad'] === $k ? 'checked' : ''; ?>><?php echo $t; ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label>Tipo de contratación <span class="req">*</span></label>
                    <select name="tipo_contrato" class="form-control">
                        <?php foreach (['practicas' => 'Prácticas', 'medio_tiempo' => 'Medio tiempo', 'tiempo_completo' => 'Tiempo completo', 'proyecto' => 'Proyecto'] as $k => $t): ?>
                            <option value="<?php echo $k; ?>" <?php echo $vacante['tipo_contrato'] === $k ? 'selected' : ''; ?>><?php echo $t; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Sueldo mínimo (MXN) <span class="req">*</span></label>
                    <input type="number" name="sueldo_min" class="form-control" min="0" step="500" required value="<?php echo $vacante['sueldo_min']; ?>">
                </div>
                <div class="form-group">
                    <label>Sueldo máximo (MXN) <span class="req">*</span></label>
                    <input type="number" name="sueldo_max" class="form-control" min="0" step="500" required value="<?php echo $vacante['sueldo_max']; ?>">
                </div>
                <div class="form-group">
                    <label>Ubicación <span class="req">*</span></label>
                    <input type="text" name="ubicacion" class="form-control" maxlength="120" required value="<?php echo htmlspecialchars($vacante['ubicacion']); ?>">
                </div>
                <div class="form-group">
                    <label>Horario <span class="req">*</span></label>
                    <input type="text" name="horario" class="form-control" maxlength="80" required value="<?php echo htmlspecialchars($vacante['horario']); ?>">
                </div>
                <div class="form-group">
                    <label>Plazas <span class="req">*</span></label>
                    <input type="number" name="plazas" class="form-control" min="1" required value="<?php echo (int)$vacante['plazas']; ?>">
                </div>
                <div class="form-group">
                    <label>Cierre de convocatoria</label>
                    <input type="date" name="cierre" class="form-control" value="<?php echo $vacante['cierre']; ?>">
                </div>
                <div class="form-group full">
                    <label>Descripción <span class="req">*</span></label>
                    <textarea name="descripcion" class="form-control" required><?php echo htmlspecialchars($vacante['descripcion']); ?></textarea>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-num">02</div>
            <h3 style="margin-bottom:12px;">A quién va dirigida</h3>
            <div class="form-group">
                <label>Centros educativos <span class="req">*</span></label>
                <?php foreach ($centros as $c): ?>
                    <label style="font-weight:400; display:flex; gap:8px; align-items:center; margin-bottom:6px;">
                        <input type="checkbox" name="centros[]" value="<?php echo htmlspecialchars($c); ?>" style="accent-color:var(--marino);" <?php echo in_array($c, $vacante['centros']) ? 'checked' : ''; ?>>
                        <?php echo htmlspecialchars($c); ?>
                    </label>
                <?php endforeach; ?>
                <div class="help-text">Al menos uno. Cada administrador verá la vacante de su centro.</div>
            </div>
            <div class="form-group">
                <label>Perfiles de egreso</label>
                <?php foreach ($perfiles as $p): ?>
                    <label style="font-weight:400; display:flex; gap:8px; align-items:center; margin-bottom:6px;">
                        <input type="checkbox" name="perfiles[]" value="<?php echo htmlspecialchars($p); ?>" style="accent-color:var(--marino);" <?php echo in_array($p, $vacante['perfiles']) ? 'checked' : ''; ?>>
                        <?php echo htmlspecialchars($p); ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <div class="row-between">
                <div><div class="section-num">03</div><h3>Requisitos</h3></div>
                <button type="button" class="btn btn-secondary btn-sm" data-agregar="tpl-hab" data-destino="tabla-hab">+ Habilidad</button>
            </div>
            <table class="nexo-table" style="margin-top:12px;">
                <thead><tr><th>Habilidad del catálogo</th><th>Nivel mínimo</th><th>Años</th><th>Excluyente</th><th></th></tr></thead>
                <tbody id="tabla-hab">
                <?php foreach ($vacante['req_hab'] as $r): ?>
                    <tr>
                        <td><select name="hab_id[]" class="form-control"><?php foreach ($habilidades as $h): ?><option <?php echo $h === $r[0] ? 'selected' : ''; ?>><?php echo htmlspecialchars($h); ?></option><?php endforeach; ?></select></td>
                        <td><select name="hab_nivel[]" class="form-control"><?php foreach ($niveles as $k => $t): ?><option value="<?php echo $k; ?>" <?php echo $k === $r[1] ? 'selected' : ''; ?>><?php echo $t; ?></option><?php endforeach; ?></select></td>
                        <td><input type="number" name="hab_anios[]" class="form-control" min="0" step="0.5" style="width:70px;" value="<?php echo $r[2]; ?>" placeholder="—"></td>
                        <td><select name="hab_excl[]" class="form-control"><option value="0">No</option><option value="1" <?php echo $r[3] ? 'selected' : ''; ?>>Sí</option></select></td>
                        <td><button type="button" class="btn btn-secondary btn-sm" data-quitar>✕</button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <template id="tpl-hab">
                <tr>
                    <td><select name="hab_id[]" class="form-control"><?php foreach ($habilidades as $h): ?><option><?php echo htmlspecialchars($h); ?></option><?php endforeach; ?></select></td>
                    <td><select name="hab_nivel[]" class="form-control"><?php foreach ($niveles as $k => $t): ?><option value="<?php echo $k; ?>"><?php echo $t; ?></option><?php endforeach; ?></select></td>
                    <td><input type="number" name="hab_anios[]" class="form-control" min="0" step="0.5" style="width:70px;" placeholder="—"></td>
                    <td><select name="hab_excl[]" class="form-control"><option value="0">No</option><option value="1">Sí</option></select></td>
                    <td><button type="button" class="btn btn-secondary btn-sm" data-quitar>✕</button></td>
                </tr>
            </template>

            <div class="row-between" style="margin-top:18px;">
                <strong>Idiomas</strong>
                <button type="button" class="btn btn-secondary btn-sm" data-agregar="tpl-idi" data-destino="tabla-idi">+ Idioma</button>
            </div>
            <table class="nexo-table">
                <tbody id="tabla-idi">
                <?php foreach ($vacante['req_idi'] as $r): ?>
                    <tr>
                        <td><select name="idi_id[]" class="form-control"><?php foreach ($idiomas as $i): ?><option <?php echo $i === $r[0] ? 'selected' : ''; ?>><?php echo $i; ?></option><?php endforeach; ?></select></td>
                        <td><select name="idi_nivel[]" class="form-control"><?php foreach ($mcer as $m): ?><option <?php echo $m === $r[1] ? 'selected' : ''; ?>><?php echo $m; ?></option><?php endforeach; ?></select></td>
                        <td><select name="idi_excl[]" class="form-control"><option value="0">No excluyente</option><option value="1" <?php echo $r[2] ? 'selected' : ''; ?>>Excluyente</option></select></td>
                        <td><button type="button" class="btn btn-secondary btn-sm" data-quitar>✕</button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <template id="tpl-idi">
                <tr>
                    <td><select name="idi_id[]" class="form-control"><?php foreach ($idiomas as $i): ?><option><?php echo $i; ?></option><?php endforeach; ?></select></td>
                    <td><select name="idi_nivel[]" class="form-control"><?php foreach ($mcer as $m): ?><option><?php echo $m; ?></option><?php endforeach; ?></select></td>
                    <td><select name="idi_excl[]" class="form-control"><option value="0">No excluyente</option><option value="1">Excluyente</option></select></td>
                    <td><button type="button" class="btn btn-secondary btn-sm" data-quitar>✕</button></td>
                </tr>
            </template>
            <div class="callout" style="margin-top:14px;">Un requisito excluyente pesa el doble en la compatibilidad. Úsalos solo para lo indispensable.</div>
        </div>

        <div class="card">
            <div class="section-num">04</div>
            <h3 style="margin-bottom:12px;">Prestaciones</h3>
            <div class="form-group">
                <input type="text" name="prestaciones" class="form-control" value="<?php echo htmlspecialchars(implode(', ', $vacante['prestaciones'])); ?>" placeholder="Apoyo económico, Mentoría, ...">
                <div class="help-text">Sepáralas con comas.</div>
            </div>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <h3>Alcance estimado</h3>
            <!-- base de datos: alumnos aprobados de los centros y perfiles elegidos -->
            <div class="big-num"><?php echo $nueva ? '—' : 326; ?></div>
            <p class="muted">alumnos validados en los centros y perfiles elegidos<?php echo $nueva ? '' : ' · 41 con compatibilidad ≥ 80%'; ?></p>
        </div>
        <div class="card">
            <h3 style="margin-bottom:10px;">Lista de revisión</h3>
            <ul class="check-list">
                <li><span class="<?php echo $vacante['sueldo_min'] !== '' ? 'ok' : 'warn'; ?>"><?php echo $vacante['sueldo_min'] !== '' ? '✓' : '!'; ?></span>Sueldo publicado</li>
                <li><span class="<?php echo $vacante['centros'] ? 'ok' : 'warn'; ?>"><?php echo $vacante['centros'] ? '✓' : '!'; ?></span>Al menos un centro</li>
                <li><span class="<?php echo $vacante['req_hab'] ? 'ok' : 'warn'; ?>"><?php echo $vacante['req_hab'] ? '✓' : '!'; ?></span>Requisitos del catálogo</li>
                <li><span class="<?php echo $excluyentes <= 3 ? 'ok' : 'warn'; ?>"><?php echo $excluyentes <= 3 ? '✓' : '!'; ?></span><?php echo $excluyentes; ?> excluyentes: no pongas más de 3</li>
            </ul>
        </div>
        <?php if ($vacante['postulantes']): ?>
            <div class="callout"><?php echo $vacante['postulantes']; ?> personas ya se postularon. Cambiar requisitos recalcula la compatibilidad solo de las postulaciones nuevas.</div>
        <?php endif; ?>
    </div>
</div>
</form>

<script>
// Filas dinámicas de requisitos
document.querySelectorAll('[data-agregar]').forEach(function (b) {
    b.addEventListener('click', function () {
        var tpl = document.getElementById(b.dataset.agregar);
        document.getElementById(b.dataset.destino).appendChild(tpl.content.cloneNode(true));
    });
});
document.addEventListener('click', function (e) {
    if (e.target.matches('[data-quitar]')) e.target.closest('tr').remove();
});
// Modalidad: resaltar la opción elegida
document.querySelectorAll('input[name=modalidad]').forEach(function (r) {
    r.addEventListener('change', function () {
        document.querySelectorAll('input[name=modalidad]').forEach(function (o) { o.parentNode.classList.toggle('active', o.checked); });
    });
});
// Validación antes de enviar
document.getElementById('form-vacante').addEventListener('submit', function (e) {
    var min = Number(this.sueldo_min.value), max = Number(this.sueldo_max.value);
    if (max < min) { e.preventDefault(); alert('El sueldo máximo no puede ser menor que el mínimo.'); return; }
    if (!this.querySelector('input[name="centros[]"]:checked')) { e.preventDefault(); alert('Elige al menos un centro educativo.'); }
});
</script>

<?php include 'css/layout_fin.php'; ?>
