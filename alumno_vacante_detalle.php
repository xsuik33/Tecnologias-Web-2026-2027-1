<?php
// conexion a base de datos?

$id_vacante = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$postulado = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_postular'])) {
    // base de datos postulaciones?
    $postulado = true;
}

// leer base de datos de vacabte
$vac = [
    'id'                 => $id_vacante,
    'id_empresa'         => 0,
    'siglas'             => '',
    'color_logo'         => '',
    'titulo'             => 'Título de la vacante',
    'cierre'             => '',
    'empresa'            => 'Nombre de la empresa',
    'sector'             => '',
    'verificada'         => false,
    'ubicacion'          => '',
    'modalidad'          => '',
    'horario'            => '',
    'contrato'           => '',
    'plazas'             => 0,
    'sueldo_texto'       => '$0',
    'descripcion'        => '',
    'dirigida_a'         => [],
    'requisitos'         => [],
    'prestaciones'       => [],
    'compatibilidad'     => 0,
    'compat_habilidades' => 0,
    'compat_idiomas'     => 0,
    'resumen_compat'     => '',
    'tamano'             => '',
    'empresa_desc'       => '',
    'empresa_mision'     => '',
    'empresa_vision'     => '',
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
    <div class="callout callout-verde" style="margin-bottom:16px; display:flex; justify-content:space-between; align-items:center;">
        <span>✓ Postulación registrada correctamente.</span>
        <!-- a vista 14 de Mis postulaciones -->
        <a href="alumno_postulaciones.php" class="btn btn-secondary btn-sm">Ver en Mis postulaciones →</a>
    </div>
<?php endif; ?>

<section class="card" style="display:flex; justify-content:space-between; align-items:flex-start; gap:20px;">
    <div style="display:flex; gap:16px;">
        <div class="company-logo <?php echo htmlspecialchars($vac['color_logo']); ?>" style="width:52px; height:52px; font-size:17px;">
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
            <button type="submit" name="accion_postular" class="btn btn-primary" style="width:100%;">
                <?php echo $postulado ? '✓ Postulado' : 'Postularme'; ?>
            </button>
        </form>
        <!-- a vista 15 de Guardar vacante -->
        <button type="button" class="btn btn-secondary" style="width:100%;">☆ Guardar</button>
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
                                <?php else: ?>
                                    <span class="badge-status badge-amber">½</span>
                                <?php endif; ?>
                                <strong style="margin-left:8px;"><?php echo htmlspecialchars($req['nombre']); ?></strong>
                                <?php if (!empty($req['excluyente'])): ?>
                                    <span style="color:var(--marino); font-weight:700;"> ★</span>
                                <?php endif; ?>
                            </td>
                            <td style="color:var(--texto-sec);">pide <?php echo htmlspecialchars($req['pide']); ?></td>
                            <td style="text-align:right;">
                                tú: <strong style="color:<?php echo (($req['estado'] ?? '') === 'ok') ? 'var(--verde)' : 'var(--ambar)'; ?>;">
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
                <div class="company-logo <?php echo htmlspecialchars($vac['color_logo']); ?>">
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

            <!-- a vista 16 Perfil de empresa visto por alumno -->
            <a href="#" class="btn btn-secondary" style="width:100%;">Ver perfil de la empresa</a>
        </div>
    </div>
</div>

<?php include 'css/layout_fin.php'; ?>