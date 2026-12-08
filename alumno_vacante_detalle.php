<?php
/* VISTA 13 · DETALLE DE VACANTE — Andrés. Conectada a la base por Kukulkán Nexus. */
require_once __DIR__ . '/includes/app.php';
requerir_rol('alumno_egresado');
$al = alumno_actual();
$id_vacante = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Solo se ve si está publicada, dirigida al centro del alumno y el alumno está validado.
$v = fila("SELECT v.*, em.id_usuario AS id_usuario_empresa, em.nombre_comercial, em.sector, em.tamanio_empresa,
                  em.descripcion AS empresa_desc, em.mision, em.vision, em.estatus_validacion AS empresa_estatus
             FROM vacante v JOIN empresa em USING (id_empresa)
            WHERE v.id_vacante = ? AND v.estatus = 'publicada'
              AND EXISTS (SELECT 1 FROM vacante_centro vc WHERE vc.id_vacante = v.id_vacante AND vc.id_centro = ?)",
    [$id_vacante, $al['id_centro']]);
if (!$v || $al['estatus_validacion'] !== 'aprobado') {
    flash('aviso', $al['estatus_validacion'] !== 'aprobado'
        ? 'Podrás ver el detalle de las vacantes cuando tu escuela valide tu cuenta.'
        : 'La vacante no existe o no está dirigida a tu centro.');
    redirigir('alumno_vacantes.php');
}

$postulacion = fila('SELECT id_postulacion, estatus FROM postulacion WHERE id_vacante = ? AND id_egresado = ?', [$id_vacante, $al['id_egresado']]);
$postulado = (bool)$postulacion;
$cerrada = $v['fecha_cierre'] && $v['fecha_cierre'] < date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_postular']) && !$postulado && !$cerrada) {
    csrf_verificar();
    $pdo = db();
    $pdo->beginTransaction();
    $idP = (int)valor('INSERT INTO postulacion (id_vacante, id_egresado, porcentaje_match)
                       VALUES (?, ?, fn_porcentaje_match(?, ?)) RETURNING id_postulacion',
        [$id_vacante, $al['id_egresado'], $id_vacante, $al['id_egresado']]);
    consulta("INSERT INTO postulacion_historial (id_postulacion, estatus, cambiado_por, comentario)
              VALUES (?, 'postulado', ?, 'Postulación enviada')", [$idP, $al['id_usuario']]);
    notificar((int)$v['id_usuario_empresa'], 'postulacion',
        "Nueva postulación de {$al['nombre']} {$al['apellido_paterno']} para {$v['titulo']}.", "empresa_postulantes.php?id=$id_vacante");
    notificar((int)$al['id_usuario'], 'postulacion', "Te postulaste a {$v['titulo']} en {$v['nombre_comercial']}.", 'alumno_postulaciones.php');
    $pdo->commit();
    flash('ok', '✓ Postulación registrada correctamente.');
    redirigir("alumno_vacante_detalle.php?id=$id_vacante");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_reportar'])) {
    csrf_verificar();
    $motivo = $_POST['motivo'] ?? '';
    if (isset(ETIQUETAS[$motivo]) && in_array($motivo, ['sueldo_distinto','cobro','discriminacion','informacion_falsa','otro'], true)) {
        $nuevo = consulta('INSERT INTO reporte_vacante (id_vacante, id_egresado, motivo, detalle) VALUES (?, ?, ?, ?)
                           ON CONFLICT (id_vacante, id_egresado) DO NOTHING',
            [$id_vacante, $al['id_egresado'], $motivo, mb_substr(trim($_POST['detalle'] ?? ''), 0, 500) ?: null])->rowCount();
        if ($nuevo) {
            foreach (filas('SELECT id_usuario FROM administrador WHERE id_centro = ?', [$al['id_centro']]) as $adm) {
                notificar((int)$adm['id_usuario'], 'sistema', "Un alumno reportó la vacante {$v['titulo']}.", 'centro_moderacion.php');
            }
        }
        flash('ok', $nuevo ? 'Gracias. Tu escuela revisará el reporte.' : 'Ya habías reportado esta vacante.');
    }
    redirigir("alumno_vacante_detalle.php?id=$id_vacante");
}

$requisitos = requisitos_frente_cv($id_vacante, $al['id_curriculum'] ? (int)$al['id_curriculum'] : null);
// Subtotal por tipo con la misma fórmula del algoritmo (excluyente pesa 2).
$sub = ['habilidad' => [0, 0], 'idioma' => [0, 0]];
foreach ($requisitos as $r) {
    $w = $r['es_excluyente'] ? 2 : 1;
    $sub[$r['tipo']][0] += $w * ['si' => 1, 'parcial' => 0.5, 'no' => 0][$r['cumple']];
    $sub[$r['tipo']][1] += $w;
}
$pct = fn($t) => $sub[$t][1] ? round(100 * $sub[$t][0] / $sub[$t][1]) : 100;
$compat = (int)valor('SELECT fn_porcentaje_match(?, ?)', [$id_vacante, $al['id_egresado']]);
$faltan = array_filter($requisitos, fn($r) => $r['cumple'] !== 'si');
$dias = dias_restantes($v['fecha_cierre']);
$guardada = (bool)valor('SELECT 1 FROM vacante_guardada WHERE id_egresado = ? AND id_vacante = ?', [$al['id_egresado'], $id_vacante]);

$vac = [
    'id'                 => $v['id_vacante'],
    'id_empresa'         => $v['id_empresa'],
    'siglas'             => siglas_empresa($v['nombre_comercial']),
    'color'              => color_empresa((int)$v['id_empresa']),
    'titulo'             => $v['titulo'],
    'cierre'             => $cerrada ? 'Cerró el ' . fecha_corta($v['fecha_cierre']) : ($dias !== null ? "Cierra en $dias día" . ($dias == 1 ? '' : 's') . ' · ' . fecha_corta($v['fecha_cierre']) : 'Sin fecha de cierre'),
    'empresa'            => $v['nombre_comercial'],
    'sector'             => $v['sector'],
    'verificada'         => $v['empresa_estatus'] === 'aprobado',
    'ubicacion'          => $v['ubicacion'],
    'modalidad'          => etiqueta($v['modalidad']),
    'horario'            => $v['horario'],
    'contrato'           => etiqueta($v['tipo_contrato']),
    'plazas'             => $v['numero_plazas'],
    'sueldo_texto'       => rango_sueldo($v['sueldo_min'], $v['sueldo_max']),
    'descripcion'        => $v['descripcion'],
    'dirigida_a'         => array_merge(
        array_column(filas('SELECT c.siglas FROM vacante_centro vc JOIN centro_educativo c USING (id_centro) WHERE vc.id_vacante = ? ORDER BY 1', [$id_vacante]), 'siglas'),
        array_column(filas('SELECT pf.nombre_perfil FROM vacante_perfil vp JOIN perfil pf USING (id_perfil) WHERE vp.id_vacante = ? ORDER BY 1', [$id_vacante]), 'nombre_perfil')),
    'requisitos'         => array_map(fn($r) => [
        'nombre'     => $r['nombre'],
        'excluyente' => $r['es_excluyente'],
        'estado'     => ['si' => 'ok', 'parcial' => 'medio', 'no' => 'no'][$r['cumple']],
        'pide'       => $r['tipo'] === 'idioma' ? $r['pedido'] : mb_strtolower(etiqueta($r['pedido'])),
        'tu'         => $r['tiene'] === null ? 'no lo tienes' : ($r['tipo'] === 'idioma' ? $r['tiene'] : mb_strtolower(etiqueta($r['tiene']))),
    ], $requisitos),
    'prestaciones'       => array_column(filas('SELECT prestacion FROM vacante_prestacion WHERE id_vacante = ? ORDER BY 1', [$id_vacante]), 'prestacion'),
    'compatibilidad'     => $compat,
    'compat_habilidades' => $pct('habilidad'),
    'compat_idiomas'     => $pct('idioma'),
    'resumen_compat'     => $faltan
        ? 'Para subir tu compatibilidad, mejora en: ' . implode(', ', array_map(fn($r) => $r['nombre'], array_slice($faltan, 0, 3))) . '.'
        : 'Cumples todos los requisitos de esta vacante.',
    'tamano'             => etiqueta($v['tamanio_empresa']),
    'empresa_desc'       => $v['empresa_desc'],
    'empresa_mision'     => $v['mision'],
    'empresa_vision'     => $v['vision'],
];

$titulo_pagina = $vac['titulo'];
$breadcrumb_actual = 'Bolsa de vacantes / <span>' . htmlspecialchars($vac['titulo']) . '</span>';
$menu_activo = 'vacantes';

include 'css/layout_inicio.php';
?>

<div style="margin-bottom:14px;">
    <!-- a vista 12 de Bolsa de vacantes -->
    <a href="alumno_vacantes.php" style="font-size:13px; font-weight:600; color:var(--texto-sec);">← Volver a resultados</a>
</div>

<?php if ($postulado): ?>
    <div class="callout callout-verde" data-estatus="<?php echo e($postulacion['estatus']); ?>" style="margin-bottom:16px; display:flex; justify-content:space-between; align-items:center;">
        <span>✓ Ya te postulaste a esta vacante · estatus: <strong><?php echo e(etiqueta($postulacion['estatus'])); ?></strong></span>
        <!-- a vista 14 de Mis postulaciones -->
        <a href="alumno_postulaciones.php" class="btn btn-secondary btn-sm">Ver en Mis postulaciones →</a>
    </div>
<?php endif; ?>

<section class="card" style="display:flex; justify-content:space-between; align-items:flex-start; gap:20px;">
    <div style="display:flex; gap:16px;">
        <div class="company-logo" style="width:52px; height:52px; font-size:17px; background:<?php echo $vac['color']; ?>; color:#fff;">
            <?php echo htmlspecialchars($vac['siglas'] ?: 'EM'); ?>
        </div>
        <div>
            <div style="display:flex; align-items:center; gap:10px; margin-bottom:4px;">
                <span class="badge-status badge-green">• Publicada</span>
                <span class="help-text"><?php echo htmlspecialchars($vac['cierre']); ?></span>
            </div>
            <h1 style="font-size:24px;"><?php echo htmlspecialchars($vac['titulo']); ?></h1>
            <div style="font-size:14px; margin-top:2px;">
                <strong><?php echo htmlspecialchars($vac['empresa']); ?></strong>
                <?php if ($vac['sector'] !== ''): ?>
                    · <span style="color:var(--texto-sec);"><?php echo htmlspecialchars($vac['sector']); ?></span>
                <?php endif; ?>
                <?php if (!empty($vac['verificada'])): ?>
                    · <span style="color:var(--verde); font-weight:600;">✓ Empresa verificada</span>
                <?php endif; ?>
            </div>
            <div style="font-size:13px; color:var(--texto-sec); margin-top:8px;">
                📍 <?php echo htmlspecialchars($vac['ubicacion'] ?: 'Ubicación por definir'); ?> ·
                💼 <?php echo htmlspecialchars(trim($vac['modalidad'] . ' · ' . $vac['horario'], ' ·')); ?> ·
                📄 <?php echo htmlspecialchars($vac['contrato'] . ' · ' . (int)$vac['plazas'] . ' plazas'); ?> ·
                <strong style="color:var(--texto);"><?php echo htmlspecialchars($vac['sueldo_texto']); ?> mensuales</strong>
            </div>
        </div>
    </div>

    <div style="display:flex; flex-direction:column; gap:8px; min-width:140px;">
        <form method="post" action="alumno_vacante_detalle.php?id=<?php echo (int)$vac['id']; ?>">
            <?php echo csrf_campo(); ?>
            <button type="submit" name="accion_postular" class="btn btn-primary" style="width:100%;" <?php echo ($postulado || $cerrada) ? 'disabled' : ''; ?>>
                <?php echo $postulado ? '✓ Postulado' : ($cerrada ? 'Vacante cerrada' : 'Postularme'); ?>
            </button>
        </form>
        <form method="post" action="alumno_guardar.php">
            <?php echo csrf_campo(); ?>
            <input type="hidden" name="id_vacante" value="<?php echo (int)$vac['id']; ?>">
            <input type="hidden" name="volver" value="alumno_vacante_detalle.php?id=<?php echo (int)$vac['id']; ?>">
            <button type="submit" class="btn btn-secondary" style="width:100%;"><?php echo $guardada ? '★ Guardada' : '☆ Guardar'; ?></button>
        </form>
    </div>
</section>

<div class="grid-2-1">
    <div>
        <div class="card">
            <h2 style="margin-bottom:10px;">Sobre el puesto</h2>
            <p style="font-size:14px; margin-bottom:14px;">
                <?php echo htmlspecialchars($vac['descripcion'] ?: 'Descripción de la vacante pendiente de cargar desde la base de datos.'); ?>
            </p>
            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
                <span class="help-text">Dirigida a:</span>
                <?php foreach ($vac['dirigida_a'] as $destino): ?>
                    <span class="badge-status badge-neutral"><?php echo htmlspecialchars($destino); ?></span>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-title-row">
                <h2>Requisitos frente a tu CV</h2>
                <span class="help-text">★ = excluyente (pesa el doble)</span>
            </div>

            <table class="nexo-table">
                <tbody>
                    <?php if (empty($vac['requisitos'])): ?>
                        <tr>
                            <td class="help-text">Sin requisitos cargados desde la base de datos.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($vac['requisitos'] as $req): ?>
                        <tr>
                            <td>
                                <?php if (($req['estado'] ?? '') === 'ok'): ?>
                                    <span class="badge-status badge-green">✓</span>
                                <?php elseif ($req['estado'] === 'medio'): ?>
                                    <span class="badge-status badge-amber">½</span>
                                <?php else: ?>
                                    <span class="badge-status" style="background:#FBE3E1;color:#B23B2E;">✕</span>
                                <?php endif; ?>
                                <strong style="margin-left:8px;"><?php echo htmlspecialchars($req['nombre']); ?></strong>
                                <?php if (!empty($req['excluyente'])): ?>
                                    <span style="color:var(--marino); font-weight:700;"> ★</span>
                                <?php endif; ?>
                            </td>
                            <td style="color:var(--texto-sec);">pide <?php echo htmlspecialchars($req['pide']); ?></td>
                            <td style="text-align:right;">
                                tú: <strong style="color:<?php echo ['ok' => 'var(--verde)', 'medio' => 'var(--ambar)', 'no' => '#B23B2E'][$req['estado']]; ?>;">
                                    <?php echo htmlspecialchars($req['tu']); ?>
                                </strong>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2 style="margin-bottom:12px;">Prestaciones</h2>
            <div style="display:flex; flex-wrap:wrap; gap:8px;">
                <?php if (empty($vac['prestaciones'])): ?>
                    <span class="help-text">Sin prestaciones registradas.</span>
                <?php else: ?>
                    <?php foreach ($vac['prestaciones'] as $prest): ?>
                        <span class="chip chip-turquesa"><?php echo htmlspecialchars($prest); ?></span>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div>
        <div class="card">
            <div class="nav-section-title" style="padding:0 0 10px; text-align:center;">TU COMPATIBILIDAD</div>
            <div class="compat-box" style="margin-bottom:12px;">
                <div class="compat-num" style="font-size:30px;"><?php echo (int)$vac['compatibilidad']; ?>%</div>
                <div class="compat-label">compatible</div>
                <div class="progress-track">
                    <div class="progress-fill" style="width:<?php echo (int)$vac['compatibilidad']; ?>%;"></div>
                </div>
            </div>
            <p style="font-size:13px; color:var(--texto-sec); margin-bottom:14px;">
                <?php echo htmlspecialchars($vac['resumen_compat']); ?>
            </p>

            <div style="margin-bottom:10px;">
                <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:4px;">
                    <span>Habilidades</span><strong><?php echo (int)$vac['compat_habilidades']; ?>%</strong>
                </div>
                <div class="progress-track">
                    <div class="progress-fill" style="width:<?php echo (int)$vac['compat_habilidades']; ?>%;"></div>
                </div>
            </div>

            <div>
                <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:4px;">
                    <span>Idiomas</span><strong><?php echo (int)$vac['compat_idiomas']; ?>%</strong>
                </div>
                <div class="progress-track">
                    <div class="progress-fill" style="width:<?php echo (int)$vac['compat_idiomas']; ?>%;"></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                <div class="company-logo" style="background:<?php echo $vac['color']; ?>;color:#fff;">
                    <?php echo htmlspecialchars($vac['siglas'] ?: 'EM'); ?>
                </div>
                <div>
                    <h3><?php echo htmlspecialchars($vac['empresa']); ?></h3>
                    <div class="help-text"><?php echo htmlspecialchars($vac['tamano']); ?></div>
                </div>
            </div>

            <p style="font-size:13px; margin-bottom:12px;"><?php echo htmlspecialchars($vac['empresa_desc']); ?></p>

            <div style="margin-bottom:10px;">
                <div class="nav-section-title" style="padding:0 0 2px;">MISIÓN</div>
                <p style="font-size:13px; color:var(--texto-sec);"><?php echo htmlspecialchars($vac['empresa_mision']); ?></p>
            </div>

            <div style="margin-bottom:14px;">
                <div class="nav-section-title" style="padding:0 0 2px;">VISIÓN</div>
                <p style="font-size:13px; color:var(--texto-sec);"><?php echo htmlspecialchars($vac['empresa_vision']); ?></p>
            </div>

            <a href="alumno_vacantes.php?empresa=<?php echo (int)$vac['id_empresa']; ?>" class="btn btn-secondary" style="width:100%;">Ver más vacantes de la empresa</a>
        </div>

        <!-- Nuevo: reportar la vacante a la escuela (alimenta la vista 09 de moderación) -->
        <details class="card">
            <summary style="cursor:pointer; font-weight:600; font-size:14px;">⚑ Reportar esta vacante</summary>
            <form method="post" action="alumno_vacante_detalle.php?id=<?php echo (int)$vac['id']; ?>" style="margin-top:12px;">
                <?php echo csrf_campo(); ?>
                <div class="form-group">
                    <label>Motivo</label>
                    <select name="motivo" class="form-control" required>
                        <?php echo opciones(array_intersect_key(ETIQUETAS, array_flip(['sueldo_distinto','cobro','discriminacion','informacion_falsa','otro']))); ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Detalle (opcional)</label>
                    <textarea name="detalle" class="form-control" maxlength="500" rows="3" placeholder="Cuéntanos qué pasó"></textarea>
                </div>
                <button type="submit" name="accion_reportar" class="btn btn-secondary btn-sm">Enviar reporte</button>
            </form>
        </details>
    </div>
</div>

<?php include 'css/layout_fin.php'; ?>