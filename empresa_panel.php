<?php
require_once __DIR__ . '/includes/app.php';
requerir_rol('empresa');
$em = empresa_actual();
$idEm = (int)$em['id_empresa'];

if (es_post()) {
    csrf_verificar();
    $idV = (int)($_POST['id_vacante'] ?? 0);
    $nuevo = ['publicar' => 'publicada', 'pausar' => 'pausada', 'cerrar' => 'cerrada'][$_POST['accion'] ?? ''] ?? null;
    $v = fila('SELECT id_vacante, estatus, titulo, (SELECT count(*) FROM vacante_centro vc WHERE vc.id_vacante = v.id_vacante) AS centros
                 FROM vacante v WHERE id_vacante = ? AND id_empresa = ?', [$idV, $idEm]);
    if ($v && $nuevo && $v['estatus'] !== 'baja') {
        if ($nuevo === 'publicada' && $em['estatus_validacion'] !== 'aprobado') {
            flash('error', 'Podrás publicar cuando un administrador apruebe tu empresa.');
        } elseif ($nuevo === 'publicada' && !$v['centros']) {
            flash('error', 'Elige al menos un centro educativo antes de publicar.');
        } else {
            consulta('UPDATE vacante SET estatus = ?, fecha_publicacion = COALESCE(fecha_publicacion, CASE WHEN ? = \'publicada\' THEN CURRENT_DATE END) WHERE id_vacante = ?',
                [$nuevo, $nuevo, $idV]);
            bitacora('vacante_' . $nuevo, 'vacante', $idV);
            flash('ok', "«{$v['titulo']}» quedó " . mb_strtolower(etiqueta($nuevo)) . '.');
        }
    }
    redirigir('empresa_panel.php#vacantes');
}

$k = fila("SELECT COALESCE(SUM(CASE WHEN estatus IN ('publicada','pausada') THEN 1 ELSE 0 END), 0) AS publicadas,
                  COALESCE(SUM(CASE WHEN estatus = 'publicada' THEN 1 ELSE 0 END), 0) AS activas,
                  COALESCE(SUM(CASE WHEN estatus = 'pausada' THEN 1 ELSE 0 END), 0) AS pausadas
             FROM vacante WHERE id_empresa = ?", [$idEm]);
$p = fila("SELECT count(*) AS total,
                  COALESCE(SUM(CASE WHEN p.fecha_postulacion >= now() - INTERVAL 7 DAY THEN 1 ELSE 0 END), 0) AS semana,
                  COALESCE(SUM(CASE WHEN p.estatus = 'postulado' THEN 1 ELSE 0 END), 0) AS sin_revisar,
                  MIN(CASE WHEN p.estatus = 'postulado' THEN p.fecha_postulacion END) AS antigua,
                  COALESCE(SUM(CASE WHEN p.estatus = 'entrevista' THEN 1 ELSE 0 END), 0) AS entrevistas,
                  COALESCE(SUM(CASE WHEN p.estatus IN ('cv_visto','entrevista','seleccionado','no_seleccionado') THEN 1 ELSE 0 END), 0) AS vistos,
                  COALESCE(SUM(CASE WHEN p.estatus IN ('entrevista','seleccionado') THEN 1 ELSE 0 END), 0) AS en_entrevista,
                  COALESCE(SUM(CASE WHEN p.estatus = 'seleccionado' THEN 1 ELSE 0 END), 0) AS seleccionados
             FROM postulacion p JOIN vacante v USING (id_vacante) WHERE v.id_empresa = ?", [$idEm]);
$proxima = valor("SELECT min(en.fecha_hora) FROM entrevista en JOIN postulacion p USING (id_postulacion) JOIN vacante v USING (id_vacante)
                   WHERE v.id_empresa = ? AND en.estatus = 'agendada' AND en.fecha_hora >= now()", [$idEm]);
$kpis = [
    'publicadas'   => $k['publicadas'], 'activas' => $k['activas'], 'pausadas' => $k['pausadas'],
    'postulaciones'=> $p['total'], 'semana' => $p['semana'],
    'sin_revisar'  => $p['sin_revisar'], 'antigua' => $p['antigua'] ? str_replace('hace ', '', hace($p['antigua'])) : '—',
    'entrevistas'  => $p['entrevistas'], 'proxima' => $proxima ? fecha_hora($proxima) : 'sin agendar',
];

$vacantes = [];
foreach (filas("SELECT v.id_vacante, v.titulo, v.fecha_publicacion, v.fecha_cierre, v.estatus,
                       (SELECT count(*) FROM vacante_centro vc WHERE vc.id_vacante = v.id_vacante) AS centros,
                       count(p.id_postulacion) AS postulantes, COALESCE(SUM(CASE WHEN p.estatus = 'postulado' THEN 1 ELSE 0 END), 0) AS nuevos,
                       max(p.porcentaje_match) AS compat
                  FROM vacante v LEFT JOIN postulacion p USING (id_vacante)
                 WHERE v.id_empresa = ?
                 GROUP BY v.id_vacante, v.titulo, v.fecha_publicacion, v.fecha_cierre, v.estatus ORDER BY (v.estatus = 'borrador') DESC, v.fecha_publicacion IS NULL DESC, v.fecha_publicacion DESC", [$idEm]) as $v) {
    $vacantes[] = [
        'id' => $v['id_vacante'], 'titulo' => $v['titulo'],
        'fechas' => $v['fecha_publicacion'] ? 'publicada ' . fecha_corta($v['fecha_publicacion']) . ($v['fecha_cierre'] ? ' · cierra ' . fecha_corta($v['fecha_cierre']) : '') : 'sin publicar',
        'centros' => (int)$v['centros'], 'postulantes' => (int)$v['postulantes'], 'nuevos' => (int)$v['nuevos'],
        'compat' => $v['compat'] !== null ? (int)$v['compat'] : null, 'estatus' => $v['estatus'],
    ];
}

$embudo = ['Postulados' => (int)$p['total'], 'CV visto' => (int)$p['vistos'], 'Entrevista' => (int)$p['en_entrevista'], 'Seleccionados' => (int)$p['seleccionados']];

$altos = fila("SELECT count(*) AS n, GROUP_CONCAT(DISTINCT v.titulo SEPARATOR ' y ') AS vacantes
                 FROM postulacion p JOIN vacante v USING (id_vacante)
                WHERE v.id_empresa = ? AND p.estatus = 'postulado' AND p.porcentaje_match >= 80", [$idEm]);

$badge = ['publicada' => ['badge-green', 'Publicada'], 'pausada' => ['badge-amber', 'Pausada'], 'borrador' => ['badge-neutral', 'Borrador'],
          'cerrada' => ['badge-blue', 'Cerrada'], 'baja' => ['badge-neutral', 'Dada de baja']];

$titulo_pagina = 'Panel de la empresa';
$breadcrumb_actual = 'Reclutamiento / <span>Inicio</span>';
$menu_activo = 'inicio';

include 'css/layout_empresa_inicio.php';
?>

<div class="view-header">
    <div>
        <div class="eyebrow"><?php echo htmlspecialchars($empresa_header['nombre_comercial']); ?></div>
        <h1>Tu próximo gran equipo.</h1>
        <p class="view-subtitle">Así avanza la conexión entre tu empresa y el talento de las escuelas.</p>
    </div>
    <div class="header-actions">
        <a href="empresa_vacante.php?nueva=1" class="btn btn-primary">+ Publicar vacante</a>
    </div>
</div>

<div class="kpi-grid">
    <div class="card kpi">
        <div class="kpi-num"><?php echo $kpis['publicadas']; ?></div>
        <div class="kpi-label">Vacantes publicadas</div>
        <div class="kpi-sub"><?php echo $kpis['activas']; ?> activas · <?php echo $kpis['pausadas']; ?> pausadas</div>
    </div>
    <div class="card kpi turquesa">
        <div class="kpi-num"><?php echo $kpis['postulaciones']; ?></div>
        <div class="kpi-label">Postulaciones</div>
        <div class="kpi-sub">+<?php echo $kpis['semana']; ?> esta semana</div>
    </div>
    <div class="card kpi ambar">
        <div class="kpi-num"><?php echo $kpis['sin_revisar']; ?></div>
        <div class="kpi-label">Sin revisar</div>
        <div class="kpi-sub">la más antigua: <?php echo $kpis['antigua']; ?></div>
    </div>
    <div class="card kpi">
        <div class="kpi-num"><?php echo $kpis['entrevistas']; ?></div>
        <div class="kpi-label">Entrevistas</div>
        <div class="kpi-sub">próxima: <?php echo $kpis['proxima']; ?></div>
    </div>
</div>

<div class="grid-2-1">
    <div class="card" id="vacantes">
        <div class="card-title-row">
            <h3>Tus vacantes</h3>
            <a href="empresa_vacante.php?nueva=1" style="font-size:13px;">+ Nueva →</a>
        </div>
        <table class="nexo-table">
            <thead>
                <tr><th>Vacante</th><th>Centros</th><th>Postulantes</th><th>Mejor compat.</th><th>Estado</th><th>Acciones</th></tr>
            </thead>
            <tbody>
            <?php if (!$vacantes): ?>
                <tr><td colspan="6" class="muted">Aún no tienes vacantes. <a href="empresa_vacante.php?nueva=1">Crea la primera</a>.</td></tr>
            <?php endif; ?>
            <?php foreach ($vacantes as $v): ?>
                <tr>
                    <td>
                        <a href="empresa_vacante.php?id=<?php echo $v['id']; ?>"><strong><?php echo htmlspecialchars($v['titulo']); ?></strong></a>
                        <div class="muted"><?php echo htmlspecialchars($v['fechas']); ?></div>
                    </td>
                    <td><?php echo $v['centros'] ?: '—'; ?></td>
                    <td>
                        <?php if ($v['postulantes']): ?>
                            <a href="empresa_postulantes.php?vacante=<?php echo $v['id']; ?>"><?php echo $v['postulantes']; ?></a>
                            <?php if ($v['nuevos']): ?><span class="chip chip-turquesa"><?php echo $v['nuevos']; ?> nuevos</span><?php endif; ?>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><?php echo $v['compat'] !== null ? $v['compat'] . '%' : '—'; ?></td>
                    <td><span class="badge-status <?php echo $badge[$v['estatus']][0]; ?>"><?php echo $badge[$v['estatus']][1]; ?></span></td>
                    <td>
                        <?php if ($v['estatus'] !== 'baja'): ?>
                        <form method="post" action="empresa_panel.php" style="display:flex; gap:4px; margin:0;">
                            <?php echo csrf_campo(); ?>
                            <input type="hidden" name="id_vacante" value="<?php echo $v['id']; ?>">
                            <a class="btn btn-secondary btn-sm" href="empresa_vacante.php?id=<?php echo $v['id']; ?>" title="Editar">✎</a>
                            <?php if ($v['estatus'] !== 'publicada'): ?><button name="accion" value="publicar" class="btn btn-secondary btn-sm" title="Publicar">▶</button><?php endif; ?>
                            <?php if ($v['estatus'] === 'publicada'): ?><button name="accion" value="pausar" class="btn btn-secondary btn-sm" title="Pausar">❚❚</button><?php endif; ?>
                            <?php if (in_array($v['estatus'], ['publicada', 'pausada'])): ?><button name="accion" value="cerrar" class="btn btn-secondary btn-sm" title="Cerrar" onclick="return confirm('¿Cerrar la vacante? Ya no recibirá postulaciones.')">■</button><?php endif; ?>
                        </form>
                        <?php else: ?><span class="muted">—</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="stack">
        <div class="callout callout-verde">
            <div class="eyebrow">HOY</div>
            <strong><?php echo (int)$altos['n']; ?> candidato<?php echo $altos['n'] == 1 ? '' : 's'; ?> sin revisar con más de 80%</strong>
            <p class="muted"><?php echo $altos['vacantes'] ? 'En ' . e($altos['vacantes']) : 'Cuando lleguen postulaciones muy compatibles aparecerán aquí.'; ?></p>
            <a href="empresa_postulantes.php?estado=nuevo" class="btn btn-secondary btn-sm" style="margin-top:10px;">Revisar candidatos →</a>
        </div>

        <div class="card">
            <h3 style="margin-bottom:14px;">Embudo de procesos</h3>
            <div class="embudo">
                <?php $max = max(1, max($embudo)); foreach ($embudo as $etapa => $n): ?>
                    <div class="embudo-fila">
                        <span><?php echo $etapa; ?></span>
                        <div class="progress-track"><div class="progress-fill" style="width:<?php echo round($n / $max * 100); ?>%"></div></div>
                        <b><?php echo $n; ?></b>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="muted" style="margin-top:12px;">Personas por etapa en todas tus vacantes.</p>
        </div>
    </div>
</div>

<?php include 'css/layout_fin.php'; ?>
