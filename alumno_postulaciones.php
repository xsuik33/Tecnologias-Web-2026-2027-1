<?php
/* VISTA 14 · MIS POSTULACIONES — Andrés. Conectada a la base por Kukulkán Nexus. */
require_once __DIR__ . '/includes/app.php';
requerir_rol('alumno_egresado');
$al = alumno_actual();

$filtro_tab = in_array($_GET['tab'] ?? '', ['activas', 'finalizadas', 'todas'], true) ? $_GET['tab'] : 'activas';
$sel_id     = isset($_GET['sel']) ? (int)$_GET['sel'] : 0;

$FINALES = ['seleccionado', 'no_seleccionado'];
$BADGE = ['postulado' => 'badge-neutral', 'cv_visto' => 'badge-blue', 'entrevista' => 'badge-amber',
          'seleccionado' => 'badge-green', 'no_seleccionado' => 'badge-neutral'];

$todas = filas("SELECT p.id_postulacion, p.id_vacante, p.fecha_postulacion, p.porcentaje_match, p.estatus,
                       p.retroalimentacion, v.titulo, em.nombre_comercial, em.id_empresa
                  FROM postulacion p JOIN vacante v USING (id_vacante) JOIN empresa em USING (id_empresa)
                 WHERE p.id_egresado = ? ORDER BY p.fecha_postulacion DESC", [$al['id_egresado']]);

$conteo_activas     = count(array_filter($todas, fn($p) => !in_array($p['estatus'], $FINALES, true)));
$conteo_finalizadas = count($todas) - $conteo_activas;

$postulaciones = [];
foreach ($todas as $p) {
    $final = in_array($p['estatus'], $FINALES, true);
    if (($filtro_tab === 'activas' && $final) || ($filtro_tab === 'finalizadas' && !$final)) continue;
    $postulaciones[] = [
        'id'         => (int)$p['id_postulacion'],
        'vacante_id' => (int)$p['id_vacante'],
        'vacante'    => $p['titulo'],
        'empresa'    => $p['nombre_comercial'],
        'siglas'     => siglas_empresa($p['nombre_comercial']),
        'color'      => color_empresa((int)$p['id_empresa']),
        'fecha'      => fecha_corta($p['fecha_postulacion']),
        'compat'     => (int)$p['porcentaje_match'],
        'estado'     => etiqueta($p['estatus']),
        'estatus'    => $p['estatus'],
        'badge'      => $BADGE[$p['estatus']],
        'mensaje'    => $p['retroalimentacion'],
    ];
}

// Detalle: la seleccionada o la primera de la lista
$actual = null;
foreach ($postulaciones as $p) {
    if ($p['id'] === $sel_id || ($sel_id === 0 && $actual === null)) $actual = $p;
}
if ($actual) {
    $hist = filas('SELECT estatus, fecha, comentario FROM postulacion_historial WHERE id_postulacion = ? ORDER BY fecha', [$actual['id']]);
    $hechos = array_column($hist, null, 'estatus');
    $camino = $actual['estatus'] === 'no_seleccionado'
        ? array_merge(array_keys($hechos), in_array('no_seleccionado', array_keys($hechos)) ? [] : ['no_seleccionado'])
        : ['postulado', 'cv_visto', 'entrevista', 'seleccionado'];
    $actual['pasos'] = [];
    foreach (array_unique($camino) as $paso) {
        $h = $hechos[$paso] ?? null;
        $actual['pasos'][] = [
            'clase'   => $paso === $actual['estatus'] ? 'current' : ($h ? '' : 'pending'),
            'titulo'  => etiqueta($paso),
            'detalle' => $h ? fecha_hora($h['fecha']) . ($h['comentario'] ? ' · ' . $h['comentario'] : '') : 'Pendiente',
        ];
    }
    $ent = fila("SELECT fecha_hora, modalidad, lugar_enlace FROM entrevista
                  WHERE id_postulacion = ? AND estatus = 'agendada' ORDER BY fecha_hora DESC LIMIT 1", [$actual['id']]);
    if ($ent) {
        $inicio = strtotime($ent['fecha_hora']);
        $actual['entrevista'] = [
            'titulo'     => 'ENTREVISTA ' . ($ent['modalidad'] === 'en_linea' ? 'EN LÍNEA' : 'PRESENCIAL'),
            'fecha'      => fecha_hora($ent['fecha_hora']),
            'plataforma' => $ent['lugar_enlace'],
            'enlace'     => str_starts_with($ent['lugar_enlace'], 'http') ? $ent['lugar_enlace'] : null,
            // Enlace para agregar a Google Calendar (1 hora de duración)
            'calendario' => 'https://calendar.google.com/calendar/render?action=TEMPLATE'
                . '&text=' . rawurlencode('Entrevista: ' . $actual['vacante'] . ' · ' . $actual['empresa'])
                . '&dates=' . gmdate('Ymd\THis\Z', $inicio) . '/' . gmdate('Ymd\THis\Z', $inicio + 3600)
                . '&location=' . rawurlencode($ent['lugar_enlace']),
        ];
    }
    if (!$actual['mensaje']) {
        $actual['mensaje'] = match ($actual['estatus']) {
            'postulado'       => 'La empresa aún no revisa tu CV.',
            'cv_visto'        => 'La empresa ya revisó tu CV.',
            'entrevista'      => 'La empresa te invitó a una entrevista.',
            'seleccionado'    => '¡Felicidades! La empresa te seleccionó.',
            default           => 'La empresa cerró tu proceso.',
        };
    }
}

$titulo_pagina = 'Mis postulaciones';
$breadcrumb_actual = 'Mi espacio / <span>Mis postulaciones</span>';
$menu_activo = 'postulaciones';

include 'css/layout_inicio.php';
?>

<div class="view-header">
    <div>
        <div class="eyebrow">SEGUIMIENTO</div>
        <h1>Mis postulaciones</h1>
        <p class="view-subtitle">Aquí ves en qué etapa va cada proceso y lo que te dijo la empresa.</p>
    </div>
</div>

<div class="pill-tabs">
    <a href="alumno_postulaciones.php?tab=activas" class="pill-tab <?php echo ($filtro_tab === 'activas') ? 'active' : ''; ?>">
        Activas · <?php echo (int)$conteo_activas; ?>
    </a>
    <a href="alumno_postulaciones.php?tab=finalizadas" class="pill-tab <?php echo ($filtro_tab === 'finalizadas') ? 'active' : ''; ?>">
        Finalizadas · <?php echo (int)$conteo_finalizadas; ?>
    </a>
    <a href="alumno_postulaciones.php?tab=todas" class="pill-tab <?php echo ($filtro_tab === 'todas') ? 'active' : ''; ?>">
        Todas
    </a>
</div>

<div class="grid-master-detail">
    <div class="card" style="padding:0; overflow:hidden;">
        <table class="nexo-table">
            <thead>
                <tr>
                    <th>Vacante</th>
                    <th>Postulación</th>
                    <th>Compat.</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($postulaciones)): ?>
                    <tr>
                        <td colspan="4" class="help-text">
                            <?php echo $filtro_tab === 'todas' ? 'Aún no te postulas a ninguna vacante. <a href="alumno_vacantes.php">Explora la bolsa</a>.' : 'No hay postulaciones en esta pestaña.'; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($postulaciones as $post): ?>
                    <tr class="<?php echo ($actual && $post['id'] === $actual['id']) ? 'selected-row' : ''; ?>">
                        <td>
                            <a href="alumno_postulaciones.php?tab=<?php echo htmlspecialchars($filtro_tab); ?>&sel=<?php echo (int)$post['id']; ?>" style="display:flex; align-items:center; gap:12px;">
                                <div class="company-logo" style="width:36px; height:36px; font-size:12px; background:<?php echo $post['color']; ?>; color:#fff;">
                                    <?php echo htmlspecialchars($post['siglas'] ?? 'EM'); ?>
                                </div>
                                <div>
                                    <strong style="display:block; color:var(--texto);"><?php echo htmlspecialchars($post['vacante']); ?></strong>
                                    <span class="help-text"><?php echo htmlspecialchars($post['empresa']); ?></span>
                                </div>
                            </a>
                        </td>
                        <td><?php echo htmlspecialchars($post['fecha']); ?></td>
                        <td><strong><?php echo (int)$post['compat']; ?>%</strong></td>
                        <td>
                            <span class="badge-status <?php echo htmlspecialchars($post['badge'] ?? 'badge-neutral'); ?>">
                                • <?php echo htmlspecialchars($post['estado']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <aside class="card">
        <?php if (empty($actual)): ?>
            <h3>Detalle de postulación</h3>
            <p class="help-text" style="margin-top:8px;">
                Selecciona una postulación de la tabla para ver su línea de tiempo, entrevista agendada y mensajes de la empresa.
            </p>
        <?php else: ?>
            <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; padding-bottom:14px; border-bottom:1px solid var(--borde); margin-bottom:16px;">
                <div style="display:flex; align-items:center; gap:12px;">
                    <div class="company-logo" style="background:<?php echo $actual['color']; ?>; color:#fff;">
                        <?php echo htmlspecialchars($actual['siglas'] ?? 'EM'); ?>
                    </div>
                    <div>
                        <h3><?php echo htmlspecialchars($actual['vacante']); ?></h3>
                        <div class="help-text"><?php echo htmlspecialchars($actual['empresa'] . ' · postulada el ' . $actual['fecha']); ?></div>
                    </div>
                </div>
                <!-- a vista 13 a Ver detalle de la vacante -->
                <a href="alumno_vacante_detalle.php?id=<?php echo (int)($actual['vacante_id'] ?? 0); ?>" class="btn btn-secondary btn-sm">Ver vacante</a>
            </div>

            <ul class="timeline" style="margin-bottom:18px;">
                <?php foreach (($actual['pasos'] ?? []) as $paso): ?>
                <li class="<?php echo htmlspecialchars($paso['clase']); ?>">
                    <strong style="display:block; font-size:14px; color:<?php echo ($paso['clase'] === 'pending') ? 'var(--texto-sec)' : 'var(--texto)'; ?>;">
                        <?php echo htmlspecialchars($paso['titulo']); ?>
                    </strong>
                    <span class="help-text"><?php echo htmlspecialchars($paso['detalle']); ?></span>
                </li>
                <?php endforeach; ?>
            </ul>

            <?php if (!empty($actual['entrevista'])): ?>
            <div style="background-color:var(--fondo); border:1px solid var(--borde); border-radius:6px; padding:14px; margin-bottom:14px;">
                <div class="nav-section-title" style="padding:0 0 4px; color:var(--marino);">
                    <?php echo htmlspecialchars($actual['entrevista']['titulo']); ?>
                </div>
                <strong style="display:block; font-size:14px;"><?php echo htmlspecialchars($actual['entrevista']['fecha']); ?></strong>
                <div class="help-text" style="margin-bottom:12px;"><?php echo htmlspecialchars($actual['entrevista']['plataforma']); ?></div>
                <div style="display:flex; gap:8px;">
                    <?php if ($actual['entrevista']['enlace']): ?>
                        <a href="<?php echo e($actual['entrevista']['enlace']); ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Unirme</a>
                    <?php endif; ?>
                    <a href="<?php echo e($actual['entrevista']['calendario']); ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">Agregar al calendario</a>
                </div>
            </div>
            <?php endif; ?>

            <div style="background-color:var(--fondo); border:1px solid var(--borde); border-radius:6px; padding:14px;">
                <div class="nav-section-title" style="padding:0 0 4px;">MENSAJE DE LA EMPRESA</div>
                <p style="font-size:13px; color:var(--texto-sec);"><?php echo htmlspecialchars($actual['mensaje'] ?? ''); ?></p>
            </div>
        <?php endif; ?>
    </aside>
</div>

<?php include 'css/layout_fin.php'; ?>