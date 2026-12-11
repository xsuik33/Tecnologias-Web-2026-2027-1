<?php
require_once __DIR__ . '/includes/app.php';
requerir_rol('empresa');
$em = empresa_actual();
$idEm = (int)$em['id_empresa'];

$filtro = $_GET['estado'] ?? 'todos';
if ($filtro === 'postulado') $filtro = 'nuevo';
$busca  = trim($_GET['q'] ?? '');
$sel    = (int)($_GET['c'] ?? 0);

$misVacantes = filas("SELECT v.id_vacante, v.titulo, count(p.id_postulacion) AS total FROM vacante v LEFT JOIN postulacion p USING (id_vacante)
                       WHERE v.id_empresa = ? AND v.estatus <> 'borrador' GROUP BY v.id_vacante, v.titulo ORDER BY count(p.id_postulacion) DESC, v.titulo", [$idEm]);
$idV = (int)($_GET['vacante'] ?? $_GET['id'] ?? ($misVacantes[0]['id_vacante'] ?? 0));
$vac = fila('SELECT id_vacante, titulo FROM vacante WHERE id_vacante = ? AND id_empresa = ?', [$idV, $idEm]);

$estados = [
    'nuevo'           => ['badge-blue', 'Nuevo'],
    'cv_visto'        => ['badge-neutral', 'CV visto'],
    'entrevista'      => ['badge-amber', 'Entrevista'],
    'seleccionado'    => ['badge-green', 'Seleccionado'],
    'no_seleccionado' => ['badge-neutral', 'No seleccionado'],
];
$aBD = fn($e) => $e === 'nuevo' ? 'postulado' : $e;      // ojo: en la base "nuevo" se guarda como postulado
$deBD = fn($e) => $e === 'postulado' ? 'nuevo' : $e;

// cambia el estado del candidato y le avisa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $vac) {
    csrf_verificar();
    $idP = (int)($_POST['id_postulacion'] ?? 0);
    $post = fila('SELECT p.*, a.id_usuario AS usuario_alumno, a.nombre FROM postulacion p JOIN alumno_egresado a USING (id_egresado)
                   WHERE p.id_postulacion = ? AND p.id_vacante = ?', [$idP, $vac['id_vacante']]);
    $nuevo = $_POST['estado'] ?? '';
    if ($post && isset($estados[$nuevo])) {
        $err = null;
        if ($nuevo === 'entrevista') {
            $fecha = limpiar($_POST['fecha'] ?? '');
            $lugar = limpiar($_POST['lugar'] ?? '');
            $f = DateTime::createFromFormat('!Y-m-d\TH:i', $fecha) ?: DateTime::createFromFormat('!Y-m-d\TH:i:s', $fecha);
            if (!$f || $f < new DateTime() || $f > new DateTime('+1 year') || $lugar === '')
                $err = 'Para agendar la entrevista indica una fecha futura (máximo dentro de un año) y el lugar o enlace.';
            elseif (mb_strlen($lugar) > 500) $err = 'El lugar o enlace admite hasta 500 caracteres.';
            else $_POST['fecha'] = $f->format('Y-m-d H:i:s');
        }
        if ($err) {
            flash('error', $err);
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            $retro = mb_substr(limpiar($_POST['retro'] ?? ''), 0, 2000) ?: null;
            consulta('UPDATE postulacion SET estatus = ?, retroalimentacion = ? WHERE id_postulacion = ?', [$aBD($nuevo), $retro, $idP]);
            if ($aBD($nuevo) !== $post['estatus']) {
                consulta('INSERT INTO postulacion_historial (id_postulacion, estatus, cambiado_por, comentario) VALUES (?, ?, ?, ?)',
                    [$idP, $aBD($nuevo), $_SESSION['id_usuario'], ['nuevo' => 'Postulación reabierta', 'cv_visto' => 'La empresa revisó tu CV',
                     'entrevista' => 'Entrevista agendada', 'seleccionado' => 'Fuiste seleccionado', 'no_seleccionado' => 'El proceso terminó'][$nuevo]]);
            }
            if ($nuevo === 'entrevista') {
                consulta("UPDATE entrevista SET estatus = 'cancelada' WHERE id_postulacion = ? AND estatus = 'agendada'", [$idP]);
                consulta('INSERT INTO entrevista (id_postulacion, fecha_hora, modalidad, lugar_enlace) VALUES (?, ?, ?, ?)',
                    [$idP, $_POST['fecha'], ($_POST['modalidad'] ?? '') === 'presencial' ? 'presencial' : 'en_linea', $lugar]);
            }
            $msg = match ($nuevo) {
                'entrevista'      => "{$em['nombre_comercial']} te invitó a una entrevista para {$vac['titulo']} el " . fecha_hora($_POST['fecha']) . '.',
                'seleccionado'    => "¡Felicidades! {$em['nombre_comercial']} te seleccionó para {$vac['titulo']}.",
                'no_seleccionado' => "{$em['nombre_comercial']} cerró tu proceso para {$vac['titulo']}. Revisa sus comentarios.",
                default           => "Tu postulación a {$vac['titulo']} cambió a: " . $estados[$nuevo][1] . '.',
            };
            notificar((int)$post['usuario_alumno'], $nuevo === 'entrevista' ? 'entrevista' : 'postulacion', $msg, 'alumno_postulaciones.php?tab=todas&sel=' . $idP);
            $pdo->commit();
            flash('ok', 'Cambios guardados. Se notificó a ' . $post['nombre'] . '.');
        }
    }
    redirigir('empresa_postulantes.php?vacante=' . $vac['id_vacante'] . '&estado=' . urlencode($filtro) . '&c=' . $idP);
}

$vacante = ['titulo' => $vac['titulo'] ?? 'Sin vacantes', 'total' => 0];
$candidatos = [];
$conteos = array_fill_keys(['todos', 'nuevo', 'cv_visto', 'entrevista', 'finalizados'], 0);
if ($vac) {
    foreach (filas("SELECT p.id_postulacion, p.id_egresado, p.porcentaje_match, p.estatus, p.retroalimentacion, p.fecha_postulacion,
                           a.nombre, a.apellido_paterno, a.estatus_validacion, cv.estatus_academico, cv.anio_egreso, cv.id_curriculum,
                           cv.url_linkedin, cv.archivo_cv_pdf_url, c.siglas AS centro, i.siglas AS inst, pl.carrera, pl.anio_vigencia, pf.nombre_perfil
                      FROM postulacion p JOIN alumno_egresado a USING (id_egresado) LEFT JOIN curriculum cv USING (id_egresado)
                      JOIN plan_estudios pl ON pl.id_plan = a.id_plan JOIN centro_educativo c ON c.id_centro = pl.id_centro
                      JOIN institucion i ON i.id_institucion = c.id_institucion LEFT JOIN perfil pf ON pf.id_perfil = cv.id_perfil
                     WHERE p.id_vacante = ? ORDER BY p.porcentaje_match DESC, p.fecha_postulacion", [$vac['id_vacante']]) as $r) {
        $estado = $deBD($r['estatus']);
        $candidatos[(int)$r['id_postulacion']] = [
            'ini' => iniciales($r['nombre'], $r['apellido_paterno']), 'nombre' => $r['nombre'] . ' ' . $r['apellido_paterno'],
            'sub' => etiqueta($r['estatus_academico']) . ($r['anio_egreso'] ? ' · egreso ' . $r['anio_egreso'] : ''),
            'escuela' => $r['centro'] . ' · ' . $r['inst'], 'compat' => (int)$r['porcentaje_match'], 'estado' => $estado,
            'id_egresado' => (int)$r['id_egresado'], 'id_curriculum' => $r['id_curriculum'], 'retro' => $r['retroalimentacion'],
            'plan' => $r['carrera'] . ' ' . $r['anio_vigencia'], 'perfil' => $r['nombre_perfil'], 'linkedin' => $r['url_linkedin'],
            'pdf' => (bool)$r['archivo_cv_pdf_url'], 'validado' => $r['estatus_validacion'] === 'aprobado', 'centro' => $r['centro'],
        ];
        $conteos['todos']++;
        if (in_array($estado, ['seleccionado', 'no_seleccionado'])) $conteos['finalizados']++; else $conteos[$estado]++;
    }
    $vacante['total'] = count($candidatos);
}

$lista = array_filter($candidatos, function ($c) use ($filtro, $busca) {
    if (in_array($filtro, ['nuevo', 'cv_visto', 'entrevista'], true) && $c['estado'] !== $filtro) return false;
    if ($filtro === 'finalizados' && !in_array($c['estado'], ['seleccionado', 'no_seleccionado'])) return false;
    if ($busca !== '' && mb_stripos($c['nombre'] . ' ' . $c['escuela'], $busca) === false) return false;
    return true;
});
$sel = isset($candidatos[$sel]) ? $sel : (array_key_first($lista) ?? 0);
$c = $candidatos[$sel] ?? null;

$detalle = [];
$entrevista = null;
if ($c) {
    foreach (requisitos_frente_cv($vac['id_vacante'], $c['id_curriculum'] ? (int)$c['id_curriculum'] : null) as $r) {
        $detalle[] = [$r['nombre'] . ($r['es_excluyente'] ? ' ★' : ''),
                      $r['tiene'] === null ? 'no tiene' : ($r['tipo'] === 'idioma' ? $r['tiene'] : etiqueta($r['tiene'])) . ' (pide ' . ($r['tipo'] === 'idioma' ? $r['pedido'] : mb_strtolower(etiqueta($r['pedido']))) . ')',
                      ['si' => 's', 'parcial' => 'm', 'no' => 'n'][$r['cumple']]];
    }
    $entrevista = fila("SELECT * FROM entrevista WHERE id_postulacion = ? AND estatus = 'agendada' ORDER BY fecha_hora DESC LIMIT 1", [$sel]);
}
$base_url = 'empresa_postulantes.php?vacante=' . ($vac['id_vacante'] ?? 0);

$titulo_pagina = 'Revisión de postulantes';
$breadcrumb_actual = 'Reclutamiento / <span>Postulantes</span>';
$menu_activo = 'postulantes';

include 'css/layout_empresa_inicio.php';
?>

<div class="view-header">
    <div>
        <div class="eyebrow"><?php echo htmlspecialchars($vacante['titulo']); ?> · <?php echo $vacante['total']; ?> POSTULANTES</div>
        <h1>Revisión de postulantes</h1>
        <p class="view-subtitle">Ordenados por compatibilidad. Al abrir un CV, el alumno ve que su estado cambió a “CV visto”.</p>
    </div>
    <form class="header-actions" method="get">
        <select name="vacante" class="form-control" style="width:260px;" onchange="this.form.submit()">
            <?php foreach ($misVacantes as $mv): ?>
                <option value="<?php echo $mv['id_vacante']; ?>" <?php echo $mv['id_vacante'] == ($vac['id_vacante'] ?? 0) ? 'selected' : ''; ?>>Vacante: <?php echo e($mv['titulo']); ?> (<?php echo (int)$mv['total']; ?>)</option>
            <?php endforeach; ?>
            <?php if (!$misVacantes): ?><option>Aún no publicas vacantes</option><?php endif; ?>
        </select>
    </form>
</div>



<div class="row-between" style="margin-bottom:16px;">
    <div class="pill-tabs" style="margin:0;">
        <?php foreach (['todos' => 'Todos', 'nuevo' => 'Nuevos', 'cv_visto' => 'CV visto', 'entrevista' => 'Entrevista', 'finalizados' => 'Finalizados'] as $k => $t): ?>
            <a href="<?php echo $base_url; ?>&estado=<?php echo $k; ?>" class="pill-tab <?php echo $filtro === $k ? 'active' : ''; ?>"><?php echo $t . ' · ' . $conteos[$k]; ?></a>
        <?php endforeach; ?>
    </div>
    <form method="get"><input type="hidden" name="vacante" value="<?php echo (int)($vac['id_vacante'] ?? 0); ?>"><input type="hidden" name="estado" value="<?php echo htmlspecialchars($filtro); ?>"><input type="text" name="q" class="form-control" style="width:240px;" placeholder="Buscar por nombre o escuela" value="<?php echo htmlspecialchars($busca); ?>"></form>
</div>

<div class="grid-master-detail">
    <div class="card" style="padding:0;">
        <table class="nexo-table">
            <thead><tr><th>#</th><th>Candidato</th><th>Escuela</th><th>Compat.</th><th>Estado</th></tr></thead>
            <tbody>
            <?php $pos = 0; foreach ($lista as $id => $p): $pos++; ?>
                <tr class="<?php echo $id === $sel ? 'selected-row' : ''; ?>" style="cursor:pointer;" onclick="location.href='<?php echo $base_url; ?>&estado=<?php echo urlencode($filtro); ?>&q=<?php echo urlencode($busca); ?>&c=<?php echo $id; ?>'">
                    <td><?php echo $pos; ?></td>
                    <td><div class="cand"><div class="avatar-circle"><?php echo e($p['ini']); ?></div><div><strong><?php echo htmlspecialchars($p['nombre']); ?></strong><div class="muted"><?php echo htmlspecialchars($p['sub']); ?></div></div></div></td>
                    <td><?php echo htmlspecialchars($p['escuela']); ?></td>
                    <td>
                        <strong><?php echo $p['compat']; ?>%</strong>
                        <div class="progress-track" style="width:70px;"><div class="progress-fill" style="width:<?php echo $p['compat']; ?>%"></div></div>
                    </td>
                    <td><span class="badge-status <?php echo $estados[$p['estado']][0]; ?>"><?php echo $estados[$p['estado']][1]; ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$lista): ?><tr><td colspan="5" class="muted" style="text-align:center;">No hay candidatos con ese filtro.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if (!$c): ?>
    <div class="card"><h3>Sin candidatos</h3><p class="muted" style="margin-top:8px;">Cuando los alumnos se postulen a esta vacante aparecerán aquí, ordenados por compatibilidad.</p></div>
    <?php else: ?>
    <form class="card" method="post" action="<?php echo $base_url; ?>&estado=<?php echo urlencode($filtro); ?>">
        <?php echo csrf_campo(); ?>
        <input type="hidden" name="id_postulacion" value="<?php echo $sel; ?>">
        <div class="row-between">
            <div class="cand">
                <div class="avatar-circle" style="width:44px;height:44px;"><?php echo e($c['ini']); ?></div>
                <div><strong><?php echo htmlspecialchars($c['nombre']); ?></strong><div class="muted"><?php echo e(implode(' · ', array_filter([$c['plan'], $c['escuela'], $c['perfil']]))); ?></div></div>
            </div>
            <div class="compat-box"><div class="compat-label">compatible</div><div class="compat-num"><?php echo $c['compat']; ?>%</div></div>
        </div>
        <span class="badge-status <?php echo $c['validado'] ? 'badge-green' : 'badge-amber'; ?>" style="margin:10px 0;"><?php echo $c['validado'] ? 'Validado por ' . e($c['centro']) : 'Validación pendiente'; ?></span>

        <?php foreach ($detalle as $d): ?>
            <div class="req-line"><span><span class="<?php echo $d[2]; ?>" <?php echo $d[2] === 'n' ? 'style="color:#B23B2E"' : ''; ?>><?php echo ['s' => '✓', 'm' => '½', 'n' => '✕'][$d[2]]; ?></span> <?php echo e($d[0]); ?></span><span class="muted"><?php echo e($d[1]); ?></span></div>
        <?php endforeach; ?>
        <?php if (!$detalle): ?><p class="muted">La vacante no tiene requisitos registrados.</p><?php endif; ?>

        <div class="row" style="margin:14px 0;">
            <a href="cv_ver.php?id=<?php echo $c['id_egresado']; ?>&p=<?php echo $sel; ?>" target="_blank" class="btn btn-secondary btn-sm" onclick="setTimeout(function(){ location.reload(); }, 800)">Ver CV completo</a>
            <?php if ($c['pdf']): ?><a href="cv_ver.php?id=<?php echo $c['id_egresado']; ?>&pdf=1" target="_blank" class="btn btn-secondary btn-sm">PDF ⇩</a><?php endif; ?>
            <?php if ($c['linkedin']): ?><a href="<?php echo e($c['linkedin']); ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">LinkedIn ↗</a><?php endif; ?>
        </div>

        <div class="form-group">
            <label>Estado del proceso</label>
            <select name="estado" class="form-control" id="sel-estado">
                <?php foreach ($estados as $k => $e): ?><option value="<?php echo $k; ?>" <?php echo $c['estado'] === $k ? 'selected' : ''; ?>><?php echo $e[1]; ?></option><?php endforeach; ?>
            </select>
        </div>
        <div id="bloque-entrevista" style="<?php echo $c['estado'] === 'entrevista' ? '' : 'display:none;'; ?>">
            <div class="form-grid-2">
                <div class="form-group"><label>Fecha y hora</label><input type="datetime-local" name="fecha" class="form-control" min="<?php echo date('Y-m-d\TH:i'); ?>" value="<?php echo $entrevista ? date('Y-m-d\TH:i', strtotime($entrevista['fecha_hora'])) : ''; ?>"></div>
                <div class="form-group"><label>Modalidad</label><select name="modalidad" class="form-control"><?php echo opciones(['en_linea' => 'En línea', 'presencial' => 'Presencial'], $entrevista['modalidad'] ?? 'en_linea'); ?></select></div>
                <div class="form-group full"><label>Lugar o enlace</label><input type="text" name="lugar" class="form-control" maxlength="500" placeholder="https://meet.google.com/... o dirección" value="<?php echo e($entrevista['lugar_enlace'] ?? ''); ?>"></div>
            </div>
        </div>
        <div class="form-group">
            <label>Retroalimentación para el candidato</label>
            <textarea name="retro" class="form-control" maxlength="2000" placeholder="El candidato la verá en Mis postulaciones"><?php echo e($c['retro'] ?? ''); ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Guardar y notificar</button>
    </form>
    <?php endif; ?>
</div>

<script>
document.getElementById('sel-estado') && document.getElementById('sel-estado').addEventListener('change', function () {
    document.getElementById('bloque-entrevista').style.display = this.value === 'entrevista' ? '' : 'none';
});
</script>

<?php include 'css/layout_fin.php'; ?>
