<?php
require_once __DIR__ . '/includes/app.php';
requerir_rol('empresa');
$em = empresa_actual();
$idEm = (int)$em['id_empresa'];

$id    = (int)($_GET['id'] ?? 0);
$nueva = isset($_GET['nueva']) || !$id;

$habilidades = array_column(filas('SELECT id_habilidad, nombre_habilidad FROM habilidad ORDER BY nombre_habilidad'), 'nombre_habilidad', 'id_habilidad');
$idiomas     = array_column(filas('SELECT id_idioma, nombre FROM idioma ORDER BY nombre'), 'nombre', 'id_idioma');
$centros     = array_column(filas("SELECT c.id_centro, c.siglas || ' · ' || i.siglas AS nombre FROM centro_educativo c
                                     JOIN institucion i USING (id_institucion) WHERE c.estatus = 'activo' ORDER BY i.siglas, c.siglas"), 'nombre', 'id_centro');
$perfiles    = filas("SELECT pf.id_perfil, pf.nombre_perfil || ' · ' || c.siglas || ' ' || p.anio_vigencia AS nombre, p.id_centro
                        FROM perfil pf JOIN plan_estudios p USING (id_plan) JOIN centro_educativo c USING (id_centro)
                       WHERE p.estatus = 'vigente' ORDER BY c.siglas, pf.nombre_perfil");
$niveles     = ['basico' => 'Básico', 'intermedio' => 'Intermedio', 'avanzado' => 'Avanzado', 'experto' => 'Experto'];
$mcer        = ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'];

$vacante = [
    'titulo' => '', 'estatus' => 'borrador', 'modalidad' => 'hibrido', 'tipo_contrato' => 'practicas',
    'sueldo_min' => '', 'sueldo_max' => '', 'ubicacion' => '', 'horario' => '', 'plazas' => 1, 'cierre' => '',
    'descripcion' => '', 'centros' => [], 'perfiles' => [], 'req_hab' => [], 'req_idi' => [], 'prestaciones' => [],
    'postulantes' => 0,
];
if (!$nueva) {
    $v = fila('SELECT * FROM vacante WHERE id_vacante = ? AND id_empresa = ?', [$id, $idEm]);
    if (!$v) {
        flash('error', 'La vacante no existe o no es de tu empresa.');
        redirigir('empresa_panel.php');
    }
    $vacante = [
        'titulo' => $v['titulo'], 'estatus' => $v['estatus'], 'modalidad' => $v['modalidad'], 'tipo_contrato' => $v['tipo_contrato'],
        'sueldo_min' => (float)$v['sueldo_min'], 'sueldo_max' => (float)$v['sueldo_max'], 'ubicacion' => $v['ubicacion'],
        'horario' => $v['horario'], 'plazas' => $v['numero_plazas'], 'cierre' => $v['fecha_cierre'] ?? '', 'descripcion' => $v['descripcion'],
        'motivo_baja' => $v['motivo_baja'],
        'centros'  => array_column(filas('SELECT id_centro FROM vacante_centro WHERE id_vacante = ?', [$id]), 'id_centro'),
        'perfiles' => array_column(filas('SELECT id_perfil FROM vacante_perfil WHERE id_vacante = ?', [$id]), 'id_perfil'),
        'req_hab'  => array_map(fn($r) => [$r['id_habilidad'], $r['nivel_requerido'], $r['anios_experiencia_min'] !== null ? (float)$r['anios_experiencia_min'] : null, $r['es_excluyente']],
                       filas('SELECT * FROM requisito_habilidad WHERE id_vacante = ? ORDER BY es_excluyente DESC', [$id])),
        'req_idi'  => array_map(fn($r) => [$r['id_idioma'], $r['nivel_minimo'], $r['es_excluyente']], filas('SELECT * FROM requisito_idioma WHERE id_vacante = ?', [$id])),
        'prestaciones' => array_column(filas('SELECT prestacion FROM vacante_prestacion WHERE id_vacante = ?', [$id]), 'prestacion'),
        'postulantes'  => (int)valor('SELECT count(*) FROM postulacion WHERE id_vacante = ?', [$id]),
    ];
}

$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();
    $accion = $_POST['accion'] ?? 'guardar';
    $vacante = array_merge($vacante, [
        'titulo' => limpiar($_POST['titulo'] ?? ''), 'modalidad' => $_POST['modalidad'] ?? '', 'tipo_contrato' => $_POST['tipo_contrato'] ?? '',
        'sueldo_min' => $_POST['sueldo_min'] ?? '', 'sueldo_max' => $_POST['sueldo_max'] ?? '', 'ubicacion' => limpiar($_POST['ubicacion'] ?? ''),
        'horario' => limpiar($_POST['horario'] ?? ''), 'plazas' => (int)($_POST['plazas'] ?? 1), 'cierre' => $_POST['cierre'] ?? '',
        'descripcion' => limpiar($_POST['descripcion'] ?? ''),
        'centros' => array_values(array_intersect(array_map('intval', $_POST['centros'] ?? []), array_keys($centros))),
        'perfiles' => array_map('intval', $_POST['perfiles'] ?? []),
        'prestaciones' => array_values(array_unique(array_filter(array_map(fn($x) => mb_substr(limpiar($x), 0, 80), explode(',', limpiar($_POST['prestaciones'] ?? '')))))),
        'req_hab' => [], 'req_idi' => [],
    ]);
    foreach ($_POST['hab_id'] ?? [] as $i => $h) {
        if (isset($habilidades[(int)$h]) && isset($niveles[$_POST['hab_nivel'][$i] ?? ''])) {
            $an = $_POST['hab_anios'][$i] ?? '';
            $vacante['req_hab'][(int)$h] = [(int)$h, $_POST['hab_nivel'][$i], $an === '' ? null : max(0, min(50, (float)$an)), ($_POST['hab_excl'][$i] ?? '0') === '1'];
        }
    }
    foreach ($_POST['idi_id'] ?? [] as $i => $d) {
        if (isset($idiomas[(int)$d]) && in_array($_POST['idi_nivel'][$i] ?? '', $mcer, true)) {
            $vacante['req_idi'][(int)$d] = [(int)$d, $_POST['idi_nivel'][$i], ($_POST['idi_excl'][$i] ?? '0') === '1'];
        }
    }

    if ($vacante['titulo'] === '') $errores[] = 'Escribe el título de la vacante.';
    elseif (mb_strlen($vacante['titulo']) > 120) $errores[] = 'El título admite hasta 120 caracteres.';
    if (mb_strlen($vacante['ubicacion']) > 120 || mb_strlen($vacante['horario']) > 80 || mb_strlen($vacante['descripcion']) > 5000)
        $errores[] = 'Revisa los largos: ubicación hasta 120 caracteres, horario hasta 80 y descripción hasta 5000.';
    if (count($vacante['prestaciones']) > 20) $errores[] = 'Pon como máximo 20 prestaciones.';
    if (!in_array($vacante['modalidad'], ['presencial', 'hibrido', 'remoto'], true)) $errores[] = 'Elige la modalidad.';
    if (!in_array($vacante['tipo_contrato'], ['practicas', 'medio_tiempo', 'tiempo_completo', 'proyecto'], true)) $errores[] = 'Elige el tipo de contratación.';
    if ($vacante['sueldo_min'] === '' || $vacante['sueldo_max'] === '') $errores[] = 'Escribe el rango de sueldo.';
    elseif (!numero_valido($vacante['sueldo_min'], 0, 1000000) || !numero_valido($vacante['sueldo_max'], 0, 1000000))
        $errores[] = 'El sueldo debe ser un número entre $0 y $1,000,000 mensuales.';
    elseif ((float)$vacante['sueldo_max'] < (float)$vacante['sueldo_min']) $errores[] = 'El sueldo máximo no puede ser menor que el mínimo.';
    if ($vacante['ubicacion'] === '' || $vacante['horario'] === '' || $vacante['descripcion'] === '') $errores[] = 'Llena ubicación, horario y descripción.';
    if ($vacante['plazas'] < 1 || $vacante['plazas'] > 100) $errores[] = 'El número de plazas va de 1 a 100.';
    if ($vacante['cierre'] !== '' && $vacante['cierre'] < date('Y-m-d') && in_array($accion, ['publicar'], true)) $errores[] = 'La fecha de cierre ya pasó.';
    if ($vacante['cierre'] !== '' && !fecha_valida($vacante['cierre'], 2000, 1)) $errores[] = 'La fecha de cierre debe ser una fecha real y como máximo dentro de un año.';
    if (empty($vacante['centros'])) $errores[] = 'Elige al menos un centro educativo.';
    if (count(array_filter($vacante['req_hab'], fn($r) => $r[3])) + count(array_filter($vacante['req_idi'], fn($r) => $r[2])) > 3) $errores[] = 'No pongas más de 3 requisitos excluyentes.';

    $estatus = match ($accion) {
        'publicar' => 'publicada',
        'pausar'   => 'pausada',
        'borrador' => 'borrador',
        default    => $vacante['estatus'],
    };
    if ($estatus === 'publicada' && $em['estatus_validacion'] !== 'aprobado') $errores[] = 'Podrás publicar cuando un administrador apruebe tu empresa. Guárdala como borrador.';
    if ($vacante['estatus'] === 'baja') $errores[] = 'Esta vacante fue dada de baja por un administrador y no se puede editar.';

    if (!$errores) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $datos = [$vacante['titulo'], $vacante['descripcion'], $vacante['modalidad'], $vacante['tipo_contrato'], (float)$vacante['sueldo_min'],
                      (float)$vacante['sueldo_max'], $vacante['ubicacion'], $vacante['plazas'], $vacante['horario'], $vacante['cierre'] ?: null, $estatus];
            if ($nueva) {
                $id = (int)valor("INSERT INTO vacante (titulo, descripcion, modalidad, tipo_contrato, sueldo_min, sueldo_max, ubicacion,
                                         numero_plazas, horario, fecha_cierre, estatus, id_empresa, fecha_publicacion)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CASE WHEN ? = 'publicada' THEN CURRENT_DATE END) RETURNING id_vacante",
                    array_merge($datos, [$idEm, $estatus]));
            } else {
                consulta("UPDATE vacante SET titulo = ?, descripcion = ?, modalidad = ?, tipo_contrato = ?, sueldo_min = ?, sueldo_max = ?,
                                 ubicacion = ?, numero_plazas = ?, horario = ?, fecha_cierre = ?, estatus = ?,
                                 fecha_publicacion = COALESCE(fecha_publicacion, CASE WHEN ? = 'publicada' THEN CURRENT_DATE END)
                           WHERE id_vacante = ? AND id_empresa = ?", array_merge($datos, [$estatus, $id, $idEm]));
                foreach (['vacante_centro', 'vacante_perfil', 'requisito_habilidad', 'requisito_idioma', 'vacante_prestacion'] as $t) {
                    consulta("DELETE FROM $t WHERE id_vacante = ?", [$id]);
                }
            }
            foreach ($vacante['centros'] as $c)  consulta('INSERT INTO vacante_centro (id_vacante, id_centro) VALUES (?, ?)', [$id, $c]);
            foreach ($vacante['perfiles'] as $p) consulta('INSERT INTO vacante_perfil (id_vacante, id_perfil) SELECT ?, id_perfil FROM perfil WHERE id_perfil = ?', [$id, $p]);
            foreach ($vacante['req_hab'] as $r)  consulta('INSERT INTO requisito_habilidad (id_vacante, id_habilidad, nivel_requerido, anios_experiencia_min, es_excluyente) VALUES (?, ?, ?, ?, ?)',
                                                          [$id, $r[0], $r[1], $r[2], $r[3] ? 'true' : 'false']);
            foreach ($vacante['req_idi'] as $r)  consulta('INSERT INTO requisito_idioma (id_vacante, id_idioma, nivel_minimo, es_excluyente) VALUES (?, ?, ?, ?)',
                                                          [$id, $r[0], $r[1], $r[2] ? 'true' : 'false']);
            foreach ($vacante['prestaciones'] as $p) consulta('INSERT INTO vacante_prestacion (id_vacante, prestacion) VALUES (?, ?)', [$id, $p]);
            bitacora($nueva ? 'crear_vacante' : 'editar_vacante', 'vacante', $id, "estatus=$estatus");
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        flash('ok', '«' . $vacante['titulo'] . '» se guardó como ' . mb_strtolower(etiqueta($estatus)) . '.');
        redirigir('empresa_panel.php#vacantes');
    }
    $vacante['req_hab'] = array_values($vacante['req_hab']);
    $vacante['req_idi'] = array_values($vacante['req_idi']);
}

$excluyentes = count(array_filter($vacante['req_hab'], fn($r) => $r[3])) + count(array_filter($vacante['req_idi'], fn($r) => $r[2]));

// cuántos alumnos podrían ver la vacante según los centros y perfiles elegidos
$alcance = null;
$alcance80 = null;
if ($vacante['centros']) {
    $inC = implode(',', array_map('intval', $vacante['centros']));
    $filtroPerfil = $vacante['perfiles'] ? ' AND cv.id_perfil IN (' . implode(',', array_map('intval', $vacante['perfiles'])) . ')' : '';
    $alcance = (int)valor("SELECT count(*) FROM alumno_egresado a JOIN plan_estudios p USING (id_plan) LEFT JOIN curriculum cv USING (id_egresado)
                           WHERE a.estatus_validacion = 'aprobado' AND p.id_centro IN ($inC) $filtroPerfil");
    if (!$nueva) {
        $alcance80 = (int)valor("SELECT count(*) FROM alumno_egresado a JOIN plan_estudios p USING (id_plan) LEFT JOIN curriculum cv USING (id_egresado)
                                 WHERE a.estatus_validacion = 'aprobado' AND p.id_centro IN ($inC) $filtroPerfil
                                   AND " . sql_match((int)$id, 'a.id_egresado') . " >= 80", []);
    }
}

$titulo_pagina = $nueva ? 'Nueva vacante' : 'Editar vacante';
$breadcrumb_actual = 'Reclutamiento / Mis vacantes / <span>' . ($nueva ? 'Nueva vacante' : htmlspecialchars($vacante['titulo'])) . '</span>';
$menu_activo = 'vacantes';

include 'css/layout_empresa_inicio.php';
?>

<form method="post" id="form-vacante" action="empresa_vacante.php<?php echo $nueva ? '?nueva=1' : '?id=' . $id; ?>">
<?php echo csrf_campo(); ?>
<div class="view-header">
    <div>
        <div class="eyebrow"><?php echo $nueva ? 'NUEVA VACANTE' : 'EDITAR VACANTE · ' . mb_strtoupper(etiqueta($vacante['estatus'])); ?></div>
        <h1><?php echo $nueva ? 'Nueva vacante' : htmlspecialchars($vacante['titulo']); ?></h1>
        <p class="view-subtitle">Los cambios se aplican de inmediato. Los requisitos se usan para calcular la compatibilidad de cada candidato.</p>
    </div>
    <div class="header-actions">
        <?php if ($nueva): ?>
            <button type="submit" name="accion" value="borrador" class="btn btn-secondary">Guardar borrador</button>
            <button type="submit" name="accion" value="publicar" class="btn btn-primary">Publicar</button>
        <?php elseif ($vacante['estatus'] === 'baja'): ?>
            <span class="badge-status badge-neutral">Dada de baja: <?php echo e($vacante['motivo_baja'] ?? ''); ?></span>
        <?php else: ?>
            <?php if ($vacante['estatus'] === 'publicada'): ?>
                <button type="submit" name="accion" value="pausar" class="btn btn-secondary">Pausar</button>
            <?php else: ?>
                <button type="submit" name="accion" value="publicar" class="btn btn-secondary">Publicar</button>
            <?php endif; ?>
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
                    <input type="number" name="sueldo_min" class="form-control" min="0" max="1000000" step="500" required value="<?php echo e((string)$vacante['sueldo_min']); ?>">
                </div>
                <div class="form-group">
                    <label>Sueldo máximo (MXN) <span class="req">*</span></label>
                    <input type="number" name="sueldo_max" class="form-control" min="0" max="1000000" step="500" required value="<?php echo e((string)$vacante['sueldo_max']); ?>">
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
                    <input type="number" name="plazas" class="form-control" min="1" max="100" required value="<?php echo (int)$vacante['plazas']; ?>">
                </div>
                <div class="form-group">
                    <label>Cierre de convocatoria</label>
                    <input type="date" name="cierre" class="form-control" min="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d', strtotime('+1 year')); ?>" value="<?php echo e($vacante['cierre']); ?>">
                </div>
                <div class="form-group full">
                    <label>Descripción <span class="req">*</span></label>
                    <textarea name="descripcion" class="form-control" maxlength="5000" required><?php echo htmlspecialchars($vacante['descripcion']); ?></textarea>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-num">02</div>
            <h3 style="margin-bottom:12px;">A quién va dirigida</h3>
            <div class="form-group">
                <label>Centros educativos <span class="req">*</span></label>
                <?php foreach ($centros as $cid => $c): ?>
                    <label style="font-weight:400; display:flex; gap:8px; align-items:center; margin-bottom:6px;">
                        <input type="checkbox" name="centros[]" value="<?php echo $cid; ?>" style="accent-color:var(--marino);" <?php echo in_array($cid, $vacante['centros']) ? 'checked' : ''; ?>>
                        <?php echo htmlspecialchars($c); ?>
                    </label>
                <?php endforeach; ?>
                <div class="help-text">Al menos uno. Cada administrador verá la vacante de su centro.</div>
            </div>
            <div class="form-group">
                <label>Perfiles de egreso</label>
                <div class="help-text" style="margin-bottom:6px;">Opcional. Solo aparecen los perfiles de los centros marcados.</div>
                <?php foreach ($perfiles as $p): ?>
                    <label data-centro="<?php echo $p['id_centro']; ?>" style="font-weight:400; display:flex; gap:8px; align-items:center; margin-bottom:6px;">
                        <input type="checkbox" name="perfiles[]" value="<?php echo $p['id_perfil']; ?>" style="accent-color:var(--marino);" <?php echo in_array($p['id_perfil'], $vacante['perfiles']) ? 'checked' : ''; ?>>
                        <?php echo htmlspecialchars($p['nombre']); ?>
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
                        <td><select name="hab_id[]" class="form-control"><?php foreach ($habilidades as $hid => $h): ?><option value="<?php echo $hid; ?>" <?php echo $hid == $r[0] ? 'selected' : ''; ?>><?php echo htmlspecialchars($h); ?></option><?php endforeach; ?></select></td>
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
                    <td><select name="hab_id[]" class="form-control"><?php foreach ($habilidades as $hid => $h): ?><option value="<?php echo $hid; ?>"><?php echo htmlspecialchars($h); ?></option><?php endforeach; ?></select></td>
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
                        <td><select name="idi_id[]" class="form-control"><?php foreach ($idiomas as $iid => $i): ?><option value="<?php echo $iid; ?>" <?php echo $iid == $r[0] ? 'selected' : ''; ?>><?php echo e($i); ?></option><?php endforeach; ?></select></td>
                        <td><select name="idi_nivel[]" class="form-control"><?php foreach ($mcer as $m): ?><option <?php echo $m === $r[1] ? 'selected' : ''; ?>><?php echo $m; ?></option><?php endforeach; ?></select></td>
                        <td><select name="idi_excl[]" class="form-control"><option value="0">No excluyente</option><option value="1" <?php echo $r[2] ? 'selected' : ''; ?>>Excluyente</option></select></td>
                        <td><button type="button" class="btn btn-secondary btn-sm" data-quitar>✕</button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <template id="tpl-idi">
                <tr>
                    <td><select name="idi_id[]" class="form-control"><?php foreach ($idiomas as $iid => $i): ?><option value="<?php echo $iid; ?>" <?php echo $i === 'Inglés' ? 'selected' : ''; ?>><?php echo e($i); ?></option><?php endforeach; ?></select></td>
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
            <div class="big-num"><?php echo $alcance === null ? '—' : number_format($alcance); ?></div>
            <p class="muted">alumnos validados en los centros y perfiles elegidos<?php echo $alcance80 !== null ? ' · ' . $alcance80 . ' con compatibilidad ≥ 80%' : ''; ?></p>
            <p class="help-text">Se actualiza al guardar.</p>
        </div>
        <div class="card">
            <h3 style="margin-bottom:10px;">Lista de revisión</h3>
            <ul class="check-list">
                <li><span class="<?php echo $vacante['sueldo_min'] !== '' ? 'ok' : 'warn'; ?>"><?php echo $vacante['sueldo_min'] !== '' ? '✓' : '!'; ?></span>Sueldo publicado</li>
                <li><span class="<?php echo $empresa_header['verificada'] ? 'ok' : 'warn'; ?>"><?php echo $empresa_header['verificada'] ? '✓' : '!'; ?></span>Empresa verificada (para publicar)</li>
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
document.querySelectorAll('[data-agregar]').forEach(function (b) {
    b.addEventListener('click', function () {
        var tpl = document.getElementById(b.dataset.agregar);
        document.getElementById(b.dataset.destino).appendChild(tpl.content.cloneNode(true));
    });
});
document.addEventListener('click', function (e) {
    if (e.target.matches('[data-quitar]')) e.target.closest('tr').remove();
});
document.querySelectorAll('input[name=modalidad]').forEach(function (r) {
    r.addEventListener('change', function () {
        document.querySelectorAll('input[name=modalidad]').forEach(function (o) { o.parentNode.classList.toggle('active', o.checked); });
    });
});
function filtrarPerfiles() {
    var marcados = Array.from(document.querySelectorAll('input[name="centros[]"]:checked')).map(function (c) { return c.value; });
    document.querySelectorAll('label[data-centro]').forEach(function (l) {
        var visible = marcados.indexOf(l.dataset.centro) !== -1;
        l.style.display = visible ? 'flex' : 'none';
        if (!visible) l.querySelector('input').checked = false;
    });
}
document.querySelectorAll('input[name="centros[]"]').forEach(function (c) { c.addEventListener('change', filtrarPerfiles); });
filtrarPerfiles();
document.getElementById('form-vacante').addEventListener('submit', function (e) {
    var min = Number(this.sueldo_min.value), max = Number(this.sueldo_max.value);
    if (max < min) { e.preventDefault(); alert('El sueldo máximo no puede ser menor que el mínimo.'); return; }
    if (!this.querySelector('input[name="centros[]"]:checked')) { e.preventDefault(); alert('Elige al menos un centro educativo.'); return; }
    var ids = Array.from(this.querySelectorAll('select[name="hab_id[]"]')).map(function (s) { return s.value; });
    if (new Set(ids).size !== ids.length) { e.preventDefault(); alert('Hay una habilidad repetida en los requisitos.'); return; }
    var excl = Array.from(this.querySelectorAll('select[name="hab_excl[]"], select[name="idi_excl[]"]')).filter(function (s) { return s.value === '1'; }).length;
    if (excl > 3) { e.preventDefault(); alert('No pongas más de 3 requisitos excluyentes.'); }
});
</script>

<?php include 'css/layout_fin.php'; ?>
