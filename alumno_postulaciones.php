<?php
// conexion a base de datos?

$filtro_tab = $_GET['tab'] ?? 'activas';
$sel_id     = isset($_GET['sel']) ? (int)$_GET['sel'] : 0;

// leer de base de datos postulaciones
$conteo_activas     = 0;
$conteo_finalizadas = 0;
$postulaciones      = [];
$actual             = null;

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
                            Aún no hay postulaciones cargadas desde la base de datos.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($postulaciones as $post): ?>
                    <tr class="<?php echo ($actual && $post['id'] === $actual['id']) ? 'selected-row' : ''; ?>">
                        <td>
                            <a href="alumno_postulaciones.php?tab=<?php echo htmlspecialchars($filtro_tab); ?>&sel=<?php echo (int)$post['id']; ?>" style="display:flex; align-items:center; gap:12px;">
                                <div class="company-logo <?php echo htmlspecialchars($post['color_logo'] ?? ''); ?>" style="width:36px; height:36px; font-size:12px;">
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
                    <div class="company-logo <?php echo htmlspecialchars($actual['color_logo'] ?? ''); ?>">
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
                    <a href="#" class="btn btn-primary btn-sm">Unirme</a>
                    <a href="#" class="btn btn-secondary btn-sm">Agregar al calendario</a>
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