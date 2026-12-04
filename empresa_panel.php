<?php
// Vista E · Panel de la empresa

// base de datos: indicadores de la empresa
// vacantes publicadas/pausadas: SELECT estatus, COUNT(*) FROM vacante WHERE id_empresa = ? GROUP BY estatus
// postulaciones, sin revisar y entrevistas: tablas postulacion y entrevista (entrega final)
$kpis = [
    'publicadas'   => 6, 'activas' => 4, 'pausadas' => 2,
    'postulaciones'=> 42, 'semana'  => 11,
    'sin_revisar'  => 18, 'antigua' => '3 días',
    'entrevistas'  => 6, 'proxima' => 'lun 10:00',
];

// base de datos: vacantes de la empresa
// SELECT v.id_vacante, v.titulo, v.fecha_publicacion, v.fecha_cierre, v.estatus,
//        (SELECT COUNT(*) FROM vacante_centro vc WHERE vc.id_vacante = v.id_vacante) AS centros
// FROM vacante v WHERE v.id_empresa = ? ORDER BY v.fecha_publicacion DESC
$vacantes = [
    ['id' => 1, 'titulo' => 'Frontend Jr.',            'fechas' => 'publicada 12 nov · cierra 4 dic', 'centros' => 2, 'postulantes' => 18, 'nuevos' => 7, 'compat' => 94, 'estatus' => 'publicada'],
    ['id' => 2, 'titulo' => 'QA Tester Jr.',           'fechas' => 'publicada 10 nov · cierra 1 dic', 'centros' => 3, 'postulantes' => 14, 'nuevos' => 0, 'compat' => 84, 'estatus' => 'publicada'],
    ['id' => 3, 'titulo' => 'Desarrollador/a Backend', 'fechas' => 'publicada 8 nov',                 'centros' => 1, 'postulantes' => 10, 'nuevos' => 0, 'compat' => 77, 'estatus' => 'pausada'],
    ['id' => 4, 'titulo' => 'Diseñador/a UX',          'fechas' => 'sin publicar',                    'centros' => 0, 'postulantes' => 0,  'nuevos' => 0, 'compat' => null, 'estatus' => 'borrador'],
];

$embudo = ['Postulados' => 42, 'CV visto' => 24, 'Entrevista' => 6, 'Seleccionados' => 2];

$badge = ['publicada' => ['badge-green', 'Publicada'], 'pausada' => ['badge-amber', 'Pausada'], 'borrador' => ['badge-neutral', 'Borrador'], 'cerrada' => ['badge-blue', 'Cerrada']];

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
        <!-- a la vista 16 para crear una vacante -->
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
    <div class="card">
        <div class="card-title-row">
            <h3>Tus vacantes</h3>
            <a href="empresa_vacante.php" style="font-size:13px;">Administrar →</a>
        </div>
        <table class="nexo-table">
            <thead>
                <tr><th>Vacante</th><th>Centros</th><th>Postulantes</th><th>Mejor compat.</th><th>Estado</th></tr>
            </thead>
            <tbody>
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
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="stack">
        <div class="callout callout-verde">
            <div class="eyebrow">HOY</div>
            <strong>7 candidatos nuevos con más de 80%</strong>
            <p class="muted">En Frontend Jr. y QA Tester Jr.</p>
            <a href="empresa_postulantes.php?estado=nuevo" class="btn btn-secondary btn-sm" style="margin-top:10px;">Revisar candidatos →</a>
        </div>

        <div class="card">
            <h3 style="margin-bottom:14px;">Embudo de procesos</h3>
            <div class="embudo">
                <?php $max = max($embudo); foreach ($embudo as $etapa => $n): ?>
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
